<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\ApiResult;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Session;
use App\Models\User;
use App\Support\Throttle;
use App\Support\Validator;
use App\Core\Config;
use App\Core\Database;
use App\Models\Board;
use App\Models\BoardMember;

/** Authentification, profil et administration des comptes. */
final class AuthApiController extends BaseApiController
{
    /** Connexion : limitation par IP et par compte ou identifiant. */
    public function login(): ApiResult
    {
        $identifier = Request::str('email');
        $throttleKey = User::loginThrottleKey($identifier);
        $password = (string) Request::input('password', '');

        $max = (int) Config::get('security.login_max_attempts', 10);
        $window = (int) Config::get('security.login_window', 900);

        if (Throttle::tooMany('login', $throttleKey, $max, $window)) {
            throw HttpException::tooManyRequests('Trop de tentatives de connexion. Réessayez dans quelques minutes.');
        }

        $user = User::verifyPassword($identifier, $password);
        if ($user === null) {
            Throttle::hit('login', $throttleKey, false);
            throw HttpException::unprocessable('Identifiants incorrects.');
        }

        Throttle::hit('login', $throttleKey, true);
        Session::regenerate();
        Session::set('user_id', (int) $user['id']);
        Session::set('show_tour', true);
        Session::rotateCsrf();
        User::touchLogin((int) $user['id']);
        User::resetCurrent();

        return ApiResult::ok([
            'user'       => User::present($user),
            'csrf_token' => Session::csrfToken(),
        ]);
    }

    public function logout(): ApiResult
    {
        Session::destroy();
        return ApiResult::noContent();
    }

    /** Inscription publique : uniquement si aucun compte n'existe encore. */
    public function register(): ApiResult
    {
        if (User::countAll() > 0) {
            $this->requireAdmin();
        }

        $input = $this->input();
        if (isset($input['email']) && !is_string($input['email'])) {
            throw HttpException::unprocessable('Données invalides.', ['email' => 'L’adresse email est invalide.']);
        }
        $validator = Validator::make($input)
            ->requireString('name', 'Le nom', 2, 120)
            ->email('email', 'L\'adresse email')
            ->password('password');
        $data = $validator->validateOrFail();

        if ($data['email'] !== null && User::byEmail($data['email']) !== null) {
            throw HttpException::unprocessable('Données invalides.', ['email' => 'Cette adresse email est déjà utilisée.']);
        }

        $role = User::countAll() === 0
            ? User::ROLE_ADMIN
            : Validator::make($input)->in('role', 'Le rôle', ['admin', 'contributor', 'junior'], 'contributor')->validateOrFail()['role'];

        $id = User::createUser(
            (string) $data['name'],
            $data['email'],
            (string) $data['password'],
            $role
        );

        return ApiResult::created(User::present(User::find($id)));
    }

    public function me(): ApiResult
    {
        return ApiResult::ok([
            'user'       => $this->user,
            'csrf_token' => Session::csrfToken(),
            'features'   => Config::get('features', []),
        ]);
    }

    /** Mise à jour du profil : thème, nom (l'email ne se change pas ici). */
    public function updateMe(): ApiResult
    {
        $validator = Validator::make($this->input())
            ->optionalString('name', 'Le nom', 120)
            ->in('theme', 'Le thème', ['light', 'dark'], null);
        $data = $validator->validated();

        $patch = [];
        if (!empty($data['name'])) {
            $patch['name'] = $data['name'];
        }
        if (isset($data['theme'])) {
            $patch['theme'] = $data['theme'];
        }
        if ($patch !== []) {
            $patch['updated_at'] = now();
            User::modify((int) $this->user['id'], $patch);
        }

        User::resetCurrent();
        return ApiResult::ok(User::present(User::find((int) $this->user['id'])));
    }

    public function changePassword(): ApiResult
    {
        $current = (string) Request::input('current_password', '');
        $raw = User::find((int) $this->user['id']);

        if ($raw === null || !password_verify($current, (string) $raw['password_hash'])) {
            throw HttpException::unprocessable('Données invalides.', ['current_password' => 'Le mot de passe actuel est incorrect.']);
        }

        $data = Validator::make($this->input())->password('password')->validateOrFail();
        $confirm = (string) Request::input('password_confirm', (string) $data['password']);
        if ($confirm !== (string) $data['password']) {
            throw HttpException::unprocessable('Données invalides.', ['password_confirm' => 'La confirmation ne correspond pas.']);
        }

        User::updatePassword((int) $this->user['id'], (string) $data['password']);
        Session::rotateCsrf();

        return ApiResult::ok(['csrf_token' => Session::csrfToken()]);
    }

    // -----------------------------------------------------------------
    // Administration des comptes
    // -----------------------------------------------------------------

    public function users(): ApiResult
    {
        $this->requireAdmin();
        return ApiResult::ok(User::listAll());
    }

    public function updateUser(string $id): ApiResult
    {
        $this->requireAdmin();
        $userId = $this->id($id, 'Utilisateur');
        if (User::find($userId) === null) {
            throw HttpException::notFound('Utilisateur introuvable.');
        }

        $input = $this->input();
        $validator = Validator::make($input);
        if (array_key_exists('name', $input)) {
            $validator->requireString('name', 'Le nom', 2, 120);
        }
        if (array_key_exists('email', $input)) {
            if ($input['email'] !== null && !is_string($input['email'])) {
                throw HttpException::unprocessable('Données invalides.', ['email' => 'L’adresse email est invalide.']);
            }
            $validator->email('email', 'L\'adresse email');
        }
        if (array_key_exists('password', $input)) {
            if (!is_string($input['password'])) {
                throw HttpException::unprocessable('Données invalides.', ['password' => 'Le mot de passe est invalide.']);
            }
            $validator->password('password');
        }
        if (array_key_exists('role', $input)) {
            $validator->in('role', 'Le rôle', ['admin', 'contributor', 'junior']);
        }
        if (array_key_exists('is_active', $input)) {
            $validator->boolean('is_active');
        }
        $data = $validator->validateOrFail();

        if (isset($data['email'])) {
            $existing = User::byEmail($data['email']);
            if ($existing !== null && (int) $existing['id'] !== $userId) {
                throw HttpException::unprocessable('Données invalides.', ['email' => 'Cette adresse email est déjà utilisée.']);
            }
        }

        $patch = ['updated_at' => now()];
        if (!empty($data['name'])) {
            $patch['name'] = $data['name'];
            $patch['avatar_initials'] = \App\Support\Avatar::initials((string) $data['name']);
            $patch['avatar_color'] = \App\Support\Avatar::color((string) $data['name']);
        }
        if (array_key_exists('email', $data)) {
            $patch['email'] = $data['email'];
        }
        if (isset($data['role'])) {
            $patch['role'] = $data['role'];
        }
        if (array_key_exists('is_active', $data)) {
            $patch['is_active'] = $data['is_active'] ? 1 : 0;
        }

        Database::transaction(static function () use ($userId, $data, $patch): void {
            $target = Database::fetch(
                'SELECT id, role FROM `' . User::tableName() . '` WHERE id = :id FOR UPDATE',
                ['id' => $userId]
            );
            if ($target === null) {
                throw HttpException::notFound('Utilisateur introuvable.');
            }
            if (User::isBoundToBoard((string) ($data['role'] ?? '')) && $target['role'] === User::ROLE_ADMIN) {
                if (User::countAdmins() <= 1) {
                    throw HttpException::unprocessable('Impossible de retirer le dernier administrateur.');
                }
                $membership = Database::fetch(
                    'SELECT id FROM `' . BoardMember::tableName() . '` WHERE user_id = :id LIMIT 1 FOR UPDATE',
                    ['id' => $userId]
                );
                if ($membership !== null) {
                    throw HttpException::unprocessable('Retirez les accès aux tableaux avant de transformer cet administrateur en contributeur.');
                }
            }
            User::modify($userId, $patch);
            $membership = Database::fetch(
                'SELECT board_id FROM `' . BoardMember::tableName() . '` WHERE user_id = :id LIMIT 1',
                ['id' => $userId]
            );
            if ($membership !== null) {
                $role = (string) ($data['role'] ?? $target['role']);
                if ($role === User::ROLE_CONTRIBUTOR) {
                    \App\Models\Member::syncContributor((int) $membership['board_id'], $userId);
                } elseif ($target['role'] === User::ROLE_CONTRIBUTOR) {
                    \App\Models\Member::removeContributor((int) $membership['board_id'], $userId);
                }
            }
            if (isset($data['password'])) {
                User::updatePassword($userId, $data['password']);
            }
        });
        return ApiResult::ok(User::present(User::find($userId)));
    }

    /** Désigne le tableau dont un contributeur est responsable (board_id nul = aucun). */
    public function assignBoard(string $id): ApiResult
    {
        $this->requireAdmin();
        $userId = $this->id($id, 'Utilisateur');
        $target = User::find($userId);
        if ($target === null) {
            throw HttpException::notFound('Utilisateur introuvable.');
        }
        if (!User::isBoundToBoard((string) $target['role'])) {
            throw HttpException::unprocessable('Seuls les contributeurs sont rattachés à un tableau.');
        }

        $raw = $this->input()['board_id'] ?? null;
        $boardId = null;
        if ($raw !== null && $raw !== '') {
            $boardId = $this->id((string) $raw, 'Tableau');
            if (Database::fetch('SELECT id FROM `' . Board::tableName() . '` WHERE id = :id', ['id' => $boardId]) === null) {
                throw HttpException::notFound('Tableau introuvable.');
            }
        }

        Database::transaction(static function () use ($userId, $boardId): void {
            $memberships = Database::fetchAll(
                'SELECT board_id FROM `' . BoardMember::tableName() . '` WHERE user_id = :user',
                ['user' => $userId]
            );
            foreach ($memberships as $membership) {
                BoardMember::removeMember((int) $membership['board_id'], $userId);
            }
            if ($boardId !== null) {
                BoardMember::add($boardId, $userId, 'contributor');
            }
        });
        return ApiResult::ok(['user_id' => $userId, 'board_id' => $boardId]);
    }

    public function deleteUser(string $id): ApiResult
    {
        $this->requireAdmin();
        $userId = $this->id($id, 'Utilisateur');

        if ($userId === (int) $this->user['id']) {
            throw HttpException::unprocessable('Vous ne pouvez pas supprimer votre propre compte.');
        }
        $target = User::find($userId);
        if ($target === null) {
            throw HttpException::notFound('Utilisateur introuvable.');
        }
        if ($target['role'] === User::ROLE_ADMIN && User::countAdmins() <= 1) {
            throw HttpException::unprocessable('Impossible de supprimer le dernier administrateur.');
        }

        if (User::remove($userId) === 0) {
            throw HttpException::notFound('Utilisateur introuvable.');
        }
        return ApiResult::noContent();
    }
}
