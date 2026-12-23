<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\App;
use App\Core\Request;
use App\Models\Board;
use App\Models\Folder;

/** Liste des tableaux et vue Kanban. */
final class BoardController extends BaseController
{
    public function index(): never
    {
        $user = App::requireUser();
        $showArchived = Request::bool('archived', false);

        $boards = Board::listFor($user, $showArchived);

        // Regroupement par dossier pour l'affichage
        $grouped = [];
        foreach ($boards as $board) {
            $key = $board['folder_id'] === null ? 'none' : (string) $board['folder_id'];
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'id'     => $board['folder_id'],
                    'name'   => $board['folder_name'] ?? 'Sans dossier',
                    'color'  => $board['folder_color'] ?? '#64748b',
                    'boards' => [],
                ];
            }
            $grouped[$key]['boards'][] = $board;
        }

        $this->render('boards/index', [
            'pageTitle'    => 'Mes tableaux',
            'activeNav'    => 'boards',
            'pageScripts'  => ['boards.js'],
            'boards'       => $boards,
            'grouped'      => array_values($grouped),
            'showArchived' => $showArchived,
            'folders'      => Folder::listFor($user),
        ]);
    }

    public function show(string $slug): never
    {
        // Le slug n'accepte que des caractères sûrs.
        if (!preg_match('/^[a-z0-9-]{1,170}$/', $slug)) {
            throw \App\Core\HttpException::notFound('Tableau introuvable.');
        }

        $board = Board::bySlug($slug);
        if ($board === null) {
            throw \App\Core\HttpException::notFound('Tableau introuvable.');
        }

        // Lien de partage : un visiteur non connecté s'identifie comme membre.
        if (\App\Models\User::current() === null) {
            $this->memberAccess($board);
        }

        $user = App::requireUser();
        $view = Board::fullView((int) $board['id'], $user);

        $this->render('boards/show', [
            'pageTitle'    => $board['title'],
            'activeNav'    => 'boards',
            'pageScripts'  => ['board.js'],
            'board'        => $view['board'],
            'columns'      => $view['columns'],
            'members'      => $view['members'],
            'labels'       => $view['labels'],
            'users'        => $view['users'],
            'archivedCards'=> $view['archivedCards'],
            'focusCard'    => (int) Request::query('card', '0'),
        ]);
    }

    /** Saisie du nom d'un membre pour ouvrir sa vue dédiée. */
    private function memberAccess(array $board): never
    {
        $error = '';
        $max = (int) \App\Core\Config::get('security.invite_max_attempts', 8);
        $window = (int) \App\Core\Config::get('security.invite_window', 900);
        $throttleKey = (string) $board['slug'];

        if (Request::isWrite()) {
            $this->verifyCsrf();
            if (\App\Support\Throttle::tooMany('share', $throttleKey, $max, $window)) {
                $error = 'Trop de tentatives. Réessayez dans quelques minutes.';
            } else {
                $member = \App\Models\Member::findByName((int) $board['id'], Request::str('identifier'));
                if ($member !== null) {
                    \App\Support\Throttle::hit('share', $throttleKey, true);
                    $token = \App\Models\MemberViewLink::viewToken((int) $member['id']);
                    \App\Models\MemberViewLink::grantSession($token);
                    $this->redirect('/view/' . $token);
                }
                \App\Support\Throttle::hit('share', $throttleKey, false);
                $error = 'Aucun membre de ce tableau ne correspond à cette saisie.';
            }
        }

        $this->render('boards/access', [
            'pageTitle' => $board['title'],
            'layout'    => null,
            'board'     => $board,
            'error'     => $error,
        ], $error !== '' ? 403 : 200);
    }
}
