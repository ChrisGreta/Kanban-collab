<?php
declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Request;
use App\Models\Activity;
use App\Models\Board;
use App\Models\BoardMember;
use App\Models\Card;
use App\Models\Folder;
use App\Models\Notification;
use App\Models\User;

/** Tableau de bord, calendrier et recherche. */
final class DashboardController extends BaseController
{
    public function index(): never
    {
        $user = \App\Core\App::requireUser();

        if ($user['role'] !== User::ROLE_ADMIN) {
            $boards = BoardMember::boardsOf((int) $user['id']);
            $this->redirect(count($boards) === 1 ? '/boards/' . $boards[0]['slug'] : '/boards');
        }

        $this->render('dashboard/index', [
            'pageTitle'  => 'Tableau de bord',
            'activeNav'  => 'dashboard',
            'pageScripts'=> ['dashboard.js', 'boards.js'],
            'stats'      => Board::stats(),
            'boards'     => Board::listFor($user, false),
            'activities' => Activity::recentFor($user, 20),
            'notificationsEnabled' => Notification::isEnabled(),
            'unreadNotifications'  => Notification::unreadCount((int) $user['id']),
        ]);
    }

    /** Vue calendrier : mois affiché, cartes par jour. */
    public function calendar(): never
    {
        $user = \App\Core\App::requireUser();
        $boardId = Request::query('board', '');
        $board = $boardId !== '' ? Board::requireAccess($boardId, $user) : null;

        $month = Request::query('month', date('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = date('Y-m');
        }

        $first = \DateTimeImmutable::createFromFormat('Y-m-d', $month . '-01') ?: new \DateTimeImmutable('first day of this month');
        $last = $first->modify('last day of this month');

        // Grille complète : du lundi de la première semaine au dimanche de la dernière.
        $gridStart = $first->modify('monday this week');
        $gridEnd = $last->modify('sunday this week');

        $cards = Card::forCalendar($user, $gridStart->format('Y-m-d'), $gridEnd->format('Y-m-d'), $board !== null ? (int) $board['id'] : null);

        $days = [];
        $cursor = $gridStart;
        $today = (new \DateTimeImmutable('today'))->format('Y-m-d');
        while ($cursor <= $gridEnd) {
            $key = $cursor->format('Y-m-d');
            $days[] = [
                'date'     => $key,
                'number'   => (int) $cursor->format('j'),
                'inMonth'  => $cursor->format('Y-m') === $first->format('Y-m'),
                'isToday'  => $key === $today,
                'cards'    => $cards[$key] ?? [],
            ];
            $cursor = $cursor->modify('+1 day');
        }

        $this->render('calendar/index', [
            'pageTitle'  => 'Calendrier',
            'activeNav'  => 'calendar',
            'pageScripts'=> ['calendar.js'],
            'monthLabel' => (new \DateTimeImmutable($month . '-01'))->format('m/Y'),
            'prevMonth'  => $first->modify('-1 month')->format('Y-m'),
            'nextMonth'  => $first->modify('+1 month')->format('Y-m'),
            'board'      => $board,
            'days'       => $days,
        ]);
    }

    /** Recherche globale : titre, description, membre, étiquette + filtres. */
    public function search(): never
    {
        $user = \App\Core\App::requireUser();

        $filters = [
            'q'         => Request::query('q', ''),
            'status'    => Request::query('status', ''),
            'due'       => Request::query('due', ''),
            'member_id' => Request::query('member_id', ''),
            'label_id'  => Request::query('label_id', ''),
            'board_id'  => Request::query('board', ''),
        ];

        $hasQuery = trim($filters['q']) !== '' || $filters['status'] !== '' || $filters['due'] !== ''
            || $filters['member_id'] !== '' || $filters['label_id'] !== '';

        $this->render('search/index', [
            'pageTitle'  => 'Recherche',
            'activeNav'  => '',
            'pageScripts'=> ['search.js'],
            'q'          => (string) $filters['q'],
            'filters'    => $filters,
            'results'    => $hasQuery ? Card::search($user, $filters) : [],
            'hasQuery'   => $hasQuery,
        ]);
    }
}
