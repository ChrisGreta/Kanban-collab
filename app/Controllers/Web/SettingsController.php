<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\App;
use App\Core\Request;
use App\Models\User;
use App\Support\AvatarImage;

/** Espace « Mon compte » : profil, thème, mot de passe. */
final class SettingsController extends BaseController
{
    public function index(): never
    {
        $user = App::requireUser();

        if (!Request::isWrite()) {
            $this->render('auth/password', [
                'pageTitle' => 'Mon compte',
                'activeNav' => '',
                'profile'   => $user,
                'flashes'   => \App\Core\Session::takeFlashes(),
            ]);
        }

        $this->verifyCsrf();

        $name = Request::str('name');
        $theme = Request::str('theme');

        $patch = ['updated_at' => now()];
        if ($user['role'] !== User::ROLE_JUNIOR && $name !== '' && mb_strlen($name) >= 2) {
            $patch['name'] = mb_substr($name, 0, 120);
            $patch['avatar_initials'] = \App\Support\Avatar::initials($name);
            $patch['avatar_color'] = \App\Support\Avatar::color($name);
        }
        if ($user['role'] !== User::ROLE_JUNIOR && in_array($theme, ['light', 'dark'], true)) {
            $patch['theme'] = $theme;
        }

        $oldAvatar = User::find((int) $user['id'])['avatar_path'] ?? null;
        $newAvatar = null;
        try {
            $avatarFile = $_FILES['avatar'] ?? null;
            if (is_array($avatarFile) && (int) ($avatarFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $newAvatar = AvatarImage::store($avatarFile);
                $patch['avatar_path'] = $newAvatar;
            }
            User::modify((int) $user['id'], $patch);
        } catch (\App\Core\HttpException $e) {
            AvatarImage::delete($newAvatar);
            $this->flash('error', $e->getMessage());
            $this->redirect('/settings');
        } catch (\Throwable $e) {
            AvatarImage::delete($newAvatar);
            throw $e;
        }
        if ($newAvatar !== null) {
            AvatarImage::delete($oldAvatar);
        }
        self::refreshUser();
        $this->flash('success', $newAvatar !== null ? 'Avatar mis à jour.' : 'Profil mis à jour.');
        $this->redirect('/settings');
    }
}
