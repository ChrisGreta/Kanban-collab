<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\ApiResult;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Config;
use App\Models\Member;
use App\Models\MemberViewLink;
use App\Support\Validator;
use App\Support\Mailer;

/**
 * Membres d'équipe : entités propres au tableau, sans compte utilisateur.
 * N'importe quel contributeur du tableau peut en créer.
 */
final class MemberApiController extends BaseApiController
{
    public function index(string $boardId): ApiResult
    {
        $id = $this->boardId($boardId);
        $this->requireBoardAccess($id);
        $members = Member::listForBoard($id);
        if ($this->user['role'] === \App\Models\User::ROLE_JUNIOR) {
            $members = array_map(static function (array $member): array {
                unset($member['email']);
                return $member;
            }, $members);
        }
        return ApiResult::ok($members);
    }

    public function store(string $boardId): ApiResult
    {
        $id = $this->boardId($boardId);
        $this->requireBoardAccess($id);

        $input = $this->input();
        $isJunior = $this->user['role'] === \App\Models\User::ROLE_JUNIOR;
        if ($isJunior) {
            unset($input['email']);
        }
        $data = Validator::make($input)
            ->requireString('name', 'Le nom du membre', 2, 120)
            ->email('email', 'L\'adresse email')
            ->validateOrFail();

        $member = Member::addWithAvatar($id, (string) $data['name'], $data['email'], (int) $this->user['id']);
        $this->log($id, 'member.created', null, 'a ajouté le membre ' . $data['name']);
        if ($isJunior) {
            unset($member['email']);
        }

        return ApiResult::created($member);
    }

    public function update(string $id): ApiResult
    {
        $memberId = $this->id($id, 'Membre');
        $boardId = Member::boardIdOf($memberId);
        if ($boardId === null) {
            throw HttpException::notFound('Membre introuvable.');
        }
        $board = $this->requireBoardAccess($boardId);

        $data = Validator::make($this->input())
            ->requireString('name', 'Le nom du membre', 2, 120)
            ->email('email', 'L\'adresse email')
            ->validateOrFail();

        // Les initiales et la couleur suivent le nom.
        Member::modify($memberId, [
            'name'     => $data['name'],
            'initials' => \App\Support\Avatar::initials((string) $data['name']),
            'color'    => \App\Support\Avatar::color((string) $data['name']),
            'email'    => $data['email'],
        ]);
        $this->log((int) $board['id'], 'member.created', null, 'a modifié le membre ' . $data['name']);

        return ApiResult::ok(Member::present(Member::find($memberId) ?? []));
    }

    public function destroy(string $id): ApiResult
    {
        $memberId = $this->id($id, 'Membre');
        $boardId = Member::boardIdOf($memberId);
        if ($boardId === null) {
            throw HttpException::notFound('Membre introuvable.');
        }
        $board = $this->requireBoardAccess($boardId);

        $member = $this->requireStandaloneMember($memberId);
        Member::remove($memberId);
        $this->log((int) $board['id'], 'member.deleted', null, 'a supprimé le membre ' . ($member['name'] ?? ''));

        return ApiResult::noContent();
    }

    public function issueViewLink(string $id): ApiResult
    {
        $memberId = $this->id($id, 'Membre');
        $member = $this->requireStandaloneMember($memberId);
        $this->requireBoardAccess((int) $member['board_id']);
        MemberViewLink::issue($memberId, Request::bool('replace_legacy', false));
        return ApiResult::ok(['created' => true]);
    }

    public function revokeViewLink(string $id): ApiResult
    {
        $memberId = $this->id($id, 'Membre');
        $member = $this->requireStandaloneMember($memberId);
        $this->requireBoardAccess((int) $member['board_id']);
        MemberViewLink::revoke($memberId);
        return ApiResult::noContent();
    }

    public function showViewLink(string $id): ApiResult
    {
        $memberId = $this->id($id, 'Membre');
        $member = $this->requireStandaloneMember($memberId);
        $this->requireBoardAccess((int) $member['board_id']);
        $token = MemberViewLink::tokenForMember($memberId);
        $publicUrl = (string) Config::get('app.public_url', '');
        return ApiResult::ok(['url' => $publicUrl !== '' ? $this->publicBaseUrl() . '/view/' . $token : url('/view/' . $token)]);
    }

    public function emailViewLink(string $id): ApiResult
    {
        $memberId = $this->id($id, 'Membre');
        $member = $this->requireStandaloneMember($memberId);
        $board = $this->requireBoardAccess((int) $member['board_id']);
        if (empty($member['email']) || !filter_var($member['email'], FILTER_VALIDATE_EMAIL)) {
            throw HttpException::unprocessable('Ce membre ne possède pas d’adresse email valide.');
        }
        if (!(bool) Config::get('mail.member_links_enabled', false)
            || !filter_var((string) Config::get('mail.from', ''), FILTER_VALIDATE_EMAIL)) {
            throw new HttpException(503, 'L’envoi par email n’est pas configuré.');
        }
        $publicBase = $this->publicBaseUrl();
        $link = $publicBase . '/view/' . MemberViewLink::tokenForMember($memberId);
        $subject = 'Accès à votre tableau Kanban';
        $body = "Bonjour " . $member['name'] . ",\n\n"
            . "Vous pouvez accéder au tableau « " . $board['title'] . " » avec ce lien personnel :\n"
            . $link . "\n\nCe lien donne accès à vos cartes. Ne le partagez pas.\n";
        $accepted = Mailer::sendMemberLink((string) $member['email'], $subject, $body);
        if (!$accepted) {
            throw new HttpException(503, 'Le serveur n’a pas accepté l’email. Vérifiez la configuration de PHP mail().');
        }
        return ApiResult::ok(['accepted' => true]);
    }

    private function requireStandaloneMember(int $memberId): array
    {
        $member = Member::find($memberId);
        if ($member === null) {
            throw HttpException::notFound('Membre introuvable.');
        }
        if ($member['user_id'] !== null) {
            throw HttpException::unprocessable('Les comptes contributeurs ne peuvent pas être gérés comme des membres externes.');
        }
        return $member;
    }

    private function publicBaseUrl(): string
    {
        $base = (string) Config::get('app.public_url', '');
        $parts = parse_url($base);
        if (!filter_var($base, FILTER_VALIDATE_URL) || !is_array($parts)
            || strtolower($parts['scheme'] ?? '') !== 'https'
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            throw new HttpException(503, 'Configurez une adresse publique HTTPS valide pour l’application.');
        }
        $publicPath = rtrim((string) ($parts['path'] ?? ''), '/');
        $basePath = rtrim((string) (parse_url((string) Config::get('app.base_url', ''), PHP_URL_PATH) ?: ''), '/');
        if ($publicPath !== $basePath) {
            throw new HttpException(503, 'Le chemin de l’adresse publique doit correspondre à app.base_url.');
        }
        return rtrim($base, '/');
    }
}
