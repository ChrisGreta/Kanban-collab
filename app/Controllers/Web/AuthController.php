<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Config;
use App\Core\Request;
use App\Core\Session;
use App\Models\User;
use App\Support\Throttle;
use App\Support\Validator;

/** Connexion, inscription initiale, déconnexion, mot de passe. */
final class AuthController extends BaseController
{
    public function login(): never
    {
        if (User::current() !== null) {
            $this->redirect('/');
        }

        if (!Request::isWrite()) {
            if (!\App\Core\App::isInstalled() || User::countAll() === 0) {
                $this->redirect('/install');
            }
            $this->render('auth/login', [
                'pageTitle'         => 'Connexion',
                'activeNav'         => '',
                'layout'            => null,
                'redirect'          => Request::query('redirect', ''),
                'allowRegistration' => User::countAll() === 0,
                'flashes'           => Session::takeFlashes(),
                'currentUser'       => null,
                'isAdmin'           => false,
            ]);
        }

        $this->verifyCsrf();

        $identifier = Request::str('email');
        $throttleKey = User::loginThrottleKey($identifier);
        $password = (string) Request::input('password', '');
        $max = (int) Config::get('security.login_max_attempts', 10);
        $window = (int) Config::get('security.login_window', 900);

        if (Throttle::tooMany('login', $throttleKey, $max, $window)) {
            $this->flash('error', 'Trop de tentatives de connexion. Réessayez dans quelques minutes.');
            $this->redirect('/login');
        }

        $user = User::verifyPassword($identifier, $password);
        if ($user === null) {
            Throttle::hit('login', $throttleKey, false);
            $this->flash('error', 'Identifiants incorrects.');
            $this->redirect('/login');
        }

        Throttle::hit('login', $throttleKey, true);
        Session::regenerate();
        Session::set('user_id', (int) $user['id']);
        Session::set('show_tour', true);
        Session::rotateCsrf();
        User::touchLogin((int) $user['id']);
        User::resetCurrent();

        $redirect = Request::str('redirect', '');
        // On n'accepte qu'un chemin interne, jamais une URL absolue.
        if ($redirect !== '' && str_starts_with($redirect, '/') && !str_starts_with($redirect, '//')) {
            $this->redirect($redirect);
        }
        $this->redirect('/');
    }

    public function logout(): never
    {
        if (Request::isWrite()) {
            $this->verifyCsrf();
        }
        Session::destroy();
        Session::start(Config::all());
        Session::flash('success', 'Vous êtes déconnecté.');
        $this->redirect('/login');
    }

    /** Création du premier compte administrateur. */
    public function register(): never
    {
        if (User::countAll() > 0) {
            // Au-delà du premier compte, l'inscription est réservée à l'admin.
            $user = User::requireLogin();
            if ($user['role'] !== User::ROLE_ADMIN) {
                throw \App\Core\HttpException::forbidden('La création de comptes est réservée aux administrateurs.');
            }
        }

        if (!Request::isWrite()) {
            $this->render('auth/register', [
                'pageTitle' => 'Créer un compte',
                'layout'    => null,
                'flashes'   => Session::takeFlashes(),
                'currentUser' => null,
                'isAdmin'   => false,
                'isFirst'   => User::countAll() === 0,
            ]);
        }

        $this->verifyCsrf();

        $validator = Validator::make(Request::all())
            ->requireString('name', 'Le nom', 2, 120)
            ->email('email', 'L\'adresse email')
            ->password('password');
        $errors = $validator->errors();
        $isFirst = User::countAll() === 0;

        if ($isFirst && $validator->value('email') === null) {
            $errors['email'] = 'L’adresse email est obligatoire pour un administrateur.';
        }
        if ($errors === [] && $validator->value('email') !== null && User::byEmail((string) $validator->value('email')) !== null) {
            $errors['email'] = 'Cette adresse email est déjà utilisée.';
        }
        if ($errors !== []) {
            foreach ($errors as $message) {
                $this->flash('error', $message);
            }
            $this->redirect('/register');
        }

        try {
            $id = User::createUser(
                (string) $validator->value('name'),
                $validator->value('email'),
                (string) $validator->value('password'),
                $isFirst ? User::ROLE_ADMIN : User::ROLE_CONTRIBUTOR,
                User::current()['id'] ?? null
            );
        } catch (\App\Core\HttpException $e) {
            $this->flash('error', $e->getMessage());
            $this->redirect('/register');
        }

        if ($isFirst) {
            // Première installation : on connecte directement l'administrateur.
            Session::regenerate();
            Session::set('user_id', $id);
            Session::set('show_tour', true);
            Session::rotateCsrf();
            User::resetCurrent();
            $this->flash('success', 'Bienvenue ! Votre compte administrateur est créé.');
            $this->redirect('/');
        }

        $this->flash('success', 'Compte créé.');
        $this->redirect('/admin/users');
    }

    /** Changement de mot de passe (utilisateur connecté). */
    public function password(): never
    {
        $user = User::requireLogin();

        if (!Request::isWrite()) {
            $this->render('auth/password', [
                'pageTitle' => 'Mon compte',
                'activeNav' => '',
                'flashes'   => Session::takeFlashes(),
            ]);
        }

        $this->verifyCsrf();

        $current = (string) Request::input('current_password', '');
        $raw = User::find((int) $user['id']);

        if ($raw === null || !password_verify($current, (string) $raw['password_hash'])) {
            $this->flash('error', 'Le mot de passe actuel est incorrect.');
            $this->redirect('/password');
        }

        $validator = Validator::make(Request::all())->password('password');
        $confirm = (string) Request::input('password_confirm', '');

        if ($validator->fails() || $confirm !== (string) $validator->value('password')) {
            $this->flash('error', $validator->fails()
                ? (string) current($validator->errors())
                : 'La confirmation ne correspond pas au nouveau mot de passe.');
            $this->redirect('/password');
        }

        User::updatePassword((int) $user['id'], (string) $validator->value('password'));
        Session::rotateCsrf();
        $this->flash('success', 'Mot de passe mis à jour.');
        $this->redirect('/password');
    }
}
