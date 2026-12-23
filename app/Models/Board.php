<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\HttpException;
use App\Support\Str;

/** Tableau Kanban. */
final class Board extends Model
{
    protected static string $table = 'boards';
    protected static array $fillable = [
        'folder_id', 'title', 'slug', 'description', 'color', 'owner_id',
        'position', 'is_archived', 'archived_at', 'created_at', 'updated_at',
    ];

    public const DEFAULT_COLUMNS = ['À faire', 'En cours', 'À vérifier', 'Terminé'];

    /** Identifiant public utilisé dans les URL. */
    public static function generateSlug(string $title): string
    {
        $base = Str::limit(slugify($title) ?: 'tableau', 40);
        $candidate = $base;
        $i = 1;
        while (self::slugExists($candidate)) {
            $candidate = $base . '-' . (++$i);
        }
        return $candidate;
    }

    public static function slugExists(string $slug): bool
    {
        return (int) Database::fetchColumn(
            'SELECT COUNT(*) FROM `' . self::tableName() . '` WHERE slug = :slug',
            ['slug' => $slug]
        ) > 0;
    }

    public static function nextPosition(?int $folderId): int
    {
        if ($folderId === null) {
            return (int) Database::fetchColumn(
                'SELECT COALESCE(MAX(position), -1) + 1 FROM `' . self::tableName() . '` WHERE folder_id IS NULL'
            );
        }
        return (int) Database::fetchColumn(
            'SELECT COALESCE(MAX(position), -1) + 1 FROM `' . self::tableName() . '` WHERE folder_id = :fid',
            ['fid' => $folderId]
        );
    }

    /** Tableaux accessibles, avec compteurs pour la vue « Mes tableaux ». */
    public static function listFor(array $user, bool $includeArchived = false, ?string $folderFilter = null): array
    {
        $counters = '
            (SELECT COUNT(*) FROM `' . Card::tableName() . '` c WHERE c.board_id = b.id AND c.archived_at IS NULL) AS card_count,
            (SELECT COUNT(*) FROM `' . Card::tableName() . '` c WHERE c.board_id = b.id AND c.archived_at IS NULL AND c.completed_at IS NOT NULL) AS done_count,
            (SELECT COUNT(*) FROM `' . Card::tableName() . '` c WHERE c.board_id = b.id AND c.archived_at IS NULL
                AND c.completed_at IS NULL AND c.due_date IS NOT NULL AND c.due_date < CURDATE()) AS late_count';

        $params = [];
        if ($user['role'] === User::ROLE_ADMIN) {
            $sql = 'SELECT b.*, f.name AS folder_name, f.color AS folder_color, u.name AS owner_name, ' . $counters . '
                    FROM `' . self::tableName() . '` b
                    LEFT JOIN `' . Folder::tableName() . '` f ON f.id = b.folder_id
                    LEFT JOIN `' . User::tableName() . '` u ON u.id = b.owner_id
                    WHERE 1' . ($includeArchived ? '' : ' AND b.is_archived = 0');
        } else {
            $sql = 'SELECT DISTINCT b.*, f.name AS folder_name, f.color AS folder_color, u.name AS owner_name, ' . $counters . '
                    FROM `' . self::tableName() . '` b
                    LEFT JOIN `' . Folder::tableName() . '` f ON f.id = b.folder_id
                    LEFT JOIN `' . User::tableName() . '` u ON u.id = b.owner_id
                    INNER JOIN `' . BoardMember::tableName() . '` bm ON bm.board_id = b.id AND bm.user_id = :uid
                    WHERE 1' . ($includeArchived ? '' : ' AND b.is_archived = 0');
            $params['uid'] = (int) $user['id'];
        }

        if ($folderFilter !== null && ctype_digit($folderFilter)) {
            $sql .= ' AND b.folder_id = :fid';
            $params['fid'] = (int) $folderFilter;
        } elseif ($folderFilter === 'none') {
            $sql .= ' AND b.folder_id IS NULL';
        }

        $sql .= ' ORDER BY b.is_archived ASC, f.position ASC, b.position ASC, b.title ASC';

        $rows = Database::fetchAll($sql, $params);
        foreach ($rows as &$row) {
            $row['id'] = (int) $row['id'];
            $row['folder_id'] = $row['folder_id'] !== null ? (int) $row['folder_id'] : null;
            $row['card_count'] = (int) $row['card_count'];
            $row['done_count'] = (int) $row['done_count'];
            $row['late_count'] = (int) $row['late_count'];
            $row['is_archived'] = (int) $row['is_archived'] === 1;
        }
        return $rows;
    }

    public static function bySlug(string $slug): ?array
    {
        return self::findBy('slug', $slug);
    }

    /** Contrôle d'accès central : un admin voit tout, sinon il faut être membre. */
    public static function requireAccess(int|string $boardId, array $user): array
    {
        $board = self::resolve($boardId);
        if ($board === null) {
            throw HttpException::notFound('Tableau introuvable.');
        }
        $id = (int) $board['id'];
        if ($user['role'] !== User::ROLE_ADMIN && !BoardMember::isMember($id, (int) $user['id'])) {
            throw HttpException::forbidden('Vous n\'avez pas accès à ce tableau.');
        }
        return $board;
    }

    /**
     * Retrouve un tableau par identifiant numérique ou par slug.
     *
     * Le front navigue avec des slugs dans les URL web, tandis que l'API est
     * adressée par identifiant. Accepter les deux évite qu'un slug présenté à
     * une route d'API soit interprété comme un identifiant inexistant.
     */
    public static function resolve(int|string $identifier): ?array
    {
        if (is_int($identifier) || ctype_digit((string) $identifier)) {
            return self::find((int) $identifier);
        }
        $slug = (string) $identifier;
        return preg_match('/^[a-z0-9-]{1,170}$/', $slug) === 1 ? self::bySlug($slug) : null;
    }

    /** Vue complète d'un tableau : colonnes, cartes, membres, étiquettes. */
    public static function fullView(int $boardId, array $user): array
    {
        $board = self::requireAccess($boardId, $user);
        $board['id'] = (int) $board['id'];
        $board['folder_id'] = $board['folder_id'] !== null ? (int) $board['folder_id'] : null;
        $board['is_archived'] = (int) $board['is_archived'] === 1;

        $columns = Column::listForBoard($boardId);
        $cards = Card::listForBoard($boardId);
        $byColumn = [];
        foreach ($cards as $card) {
            $byColumn[(int) $card['column_id']][] = $card;
        }
        foreach ($columns as &$column) {
            $column['cards'] = $byColumn[(int) $column['id']] ?? [];
            $column['card_count'] = count($column['cards']);
        }
        unset($column);

        $members = Member::listForBoard($boardId);
        $users = User::listFor($user);
        if ($user['role'] === User::ROLE_JUNIOR) {
            // Un junior ne voit aucune adresse email.
            $strip = static function (array $row): array {
                unset($row['email']);
                return $row;
            };
            $members = array_map($strip, $members);
            $users = array_map($strip, $users);
        }

        return [
            'board'         => $board,
            'columns'       => $columns,
            'members'       => $members,
            'labels'        => Label::listForBoard($boardId),
            'users'         => $users,
            'archivedCards' => Card::listArchived($boardId),
        ];
    }

    public static function stats(): array
    {
        return [
            'boards'         => (int) Database::fetchColumn('SELECT COUNT(*) FROM `' . self::tableName() . '` WHERE is_archived = 0'),
            'boardsArchived' => (int) Database::fetchColumn('SELECT COUNT(*) FROM `' . self::tableName() . '` WHERE is_archived = 1'),
            'folders'        => (int) Database::fetchColumn('SELECT COUNT(*) FROM `' . Folder::tableName() . '`'),
            'openCards'      => (int) Database::fetchColumn('SELECT COUNT(*) FROM `' . Card::tableName() . '` WHERE archived_at IS NULL AND completed_at IS NULL'),
            'doneCards'      => (int) Database::fetchColumn('SELECT COUNT(*) FROM `' . Card::tableName() . '` WHERE archived_at IS NULL AND completed_at IS NOT NULL'),
            'lateCards'      => (int) Database::fetchColumn('SELECT COUNT(*) FROM `' . Card::tableName() . '` WHERE archived_at IS NULL AND completed_at IS NULL AND due_date IS NOT NULL AND due_date < CURDATE()'),
            'users'          => User::countAll(),
        ];
    }

    /**
     * Crée un tableau avec ses quatre colonnes par défaut.
     * Utilisé par l'API et par le jeu de démonstration.
     */
    public static function createWithDefaults(array $attributes, array $columnTitles = self::DEFAULT_COLUMNS): int
    {
        return Database::transaction(function () use ($attributes, $columnTitles): int {
            $boardId = self::create(array_merge([
                'slug'       => self::generateSlug((string) $attributes['title']),
                'created_at' => now(),
                'updated_at' => now(),
            ], $attributes));

            $colors = ['#2563eb', '#ea580c', '#7c3aed', '#16a34a', '#0891b2', '#db2777'];
            foreach (array_values($columnTitles) as $index => $title) {
                Column::create([
                    'board_id'   => $boardId,
                    'title'      => $title,
                    'color'      => $colors[$index % count($colors)],
                    'position'   => $index,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            return $boardId;
        });
    }

    /** Duplique les colonnes et toutes les cartes, sans commentaires ni pièces jointes. */
    public static function duplicate(int $boardId, array $user): int
    {
        if ($user['role'] !== User::ROLE_ADMIN) {
            throw HttpException::forbidden('Cette action est réservée aux administrateurs.');
        }
        $source = self::requireAccess($boardId, $user);

        return Database::transaction(function () use ($source, $user): int {
            $suffix = ' (copie)';
            $title = rtrim(mb_substr((string) $source['title'], 0, 150 - mb_strlen($suffix))) . $suffix;
            $newId = self::create([
                'folder_id'   => $source['folder_id'],
                'title'       => $title,
                'slug'        => self::generateSlug($title),
                'description' => $source['description'],
                'color'       => $source['color'],
                'owner_id'    => $source['owner_id'],
                'position'    => self::nextPosition($source['folder_id'] !== null ? (int) $source['folder_id'] : null),
                'is_archived' => $source['is_archived'],
                'archived_at' => $source['archived_at'],
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            $columnMap = [];
            foreach (Column::listForBoard((int) $source['id']) as $column) {
                $columnMap[(int) $column['id']] = Column::create([
                    'board_id'   => $newId,
                    'title'      => $column['title'],
                    'color'      => $column['color'],
                    'position'   => $column['position'],
                    'wip_limit'  => $column['wip_limit'],
                    'created_at' => $column['created_at'],
                    'updated_at' => $column['updated_at'],
                ]);
            }

            $labelMap = [];
            foreach (Label::listForBoard((int) $source['id']) as $label) {
                $labelMap[(int) $label['id']] = Label::create([
                    'board_id'   => $newId,
                    'name'       => $label['name'],
                    'color'      => $label['color'],
                    'created_at' => $label['created_at'],
                ]);
            }

            $memberMap = [];
            foreach (Member::listForBoard((int) $source['id']) as $member) {
                $memberMap[(int) $member['id']] = Member::create([
                    'board_id'   => $newId,
                    'name'       => $member['name'],
                    'initials'   => $member['initials'],
                    'color'      => $member['color'],
                    'email'      => $member['email'],
                    'created_by' => $member['created_by'],
                    'created_at' => $member['created_at'],
                ]);
            }

            $cards = Database::fetchAll(
                'SELECT * FROM `' . Card::tableName() . '` WHERE board_id = :board ORDER BY column_id, position, id',
                ['board' => (int) $source['id']]
            );
            foreach ($cards as $row) {
                $card = Card::hydrate($row);
                $targetColumn = $columnMap[(int) $card['column_id']] ?? null;
                if ($targetColumn === null) {
                    throw new \RuntimeException('Impossible de dupliquer une carte dont la colonne appartient à un autre tableau.');
                }
                $newCardId = Card::create([
                    'board_id'     => $newId,
                    'column_id'    => $targetColumn,
                    'title'        => $card['title'],
                    'description'  => $card['description'],
                    'emoji'        => $card['emoji'],
                    'due_date'     => $card['due_date'],
                    'priority'     => $card['priority'],
                    'completed_at' => $card['completed_at'],
                    'position'     => (int) $card['position'],
                    'created_by'   => $card['created_by'],
                    'archived_at'  => $card['archived_at'],
                    'created_at'   => $card['created_at'],
                    'updated_at'   => $card['updated_at'],
                ]);
                $memberIds = [];
                foreach ($card['assignees'] as $assignee) {
                    if (!isset($memberMap[$assignee['id']])) {
                        throw new \RuntimeException('Impossible de dupliquer une affectation externe au tableau.');
                    }
                    $memberIds[] = $memberMap[$assignee['id']];
                }
                Card::setAssignees($newCardId, $memberIds);
                if ($row['assigned_member_id'] !== null) {
                    $assignedId = (int) $row['assigned_member_id'];
                    if (!isset($memberMap[$assignedId])) {
                        throw new \RuntimeException('Impossible de dupliquer une affectation externe au tableau.');
                    }
                    Card::modify($newCardId, ['assigned_member_id' => $memberMap[$assignedId], 'updated_at' => $card['updated_at']]);
                } else {
                    Card::modify($newCardId, ['assigned_member_id' => null, 'updated_at' => $card['updated_at']]);
                }
                foreach ($card['labels'] ?? [] as $label) {
                    if (!isset($labelMap[(int) $label['id']])) {
                        throw new \RuntimeException('Impossible de dupliquer une étiquette externe au tableau.');
                    }
                    Card::attachLabel($newCardId, $labelMap[(int) $label['id']]);
                }
                foreach ($card['checklist'] ?? [] as $item) {
                    ChecklistItem::create([
                        'card_id'    => $newCardId,
                        'content'    => $item['content'],
                        'is_done'    => (int) $item['is_done'],
                        'position'   => (int) $item['position'],
                        'created_at' => $item['created_at'],
                    ]);
                }
            }

            // Membres utilisateurs du tableau source
            foreach (BoardMember::listForBoard((int) $source['id']) as $member) {
                $memberUser = User::find((int) $member['user_id']);
                if ($memberUser !== null && $memberUser['role'] === User::ROLE_ADMIN) {
                    BoardMember::add($newId, (int) $member['user_id'], (string) $member['role']);
                }
            }
            if ($user['role'] === User::ROLE_ADMIN) {
                BoardMember::add($newId, (int) $user['id'], 'admin');
            }

            Activity::log($newId, (int) $user['id'], 'board.duplicated', null, 'Tableau dupliqué depuis « ' . $source['title'] . ' »');
            return $newId;
        });
    }

    public static function setArchived(int $boardId, bool $archived, array $user): void
    {
        self::requireAccess($boardId, $user);
        self::modify($boardId, [
            'is_archived' => $archived ? 1 : 0,
            'archived_at' => $archived ? now() : null,
            'updated_at'  => now(),
        ]);
    }

    public static function move(int $boardId, ?int $folderId, int $position, array $user): void
    {
        self::requireAccess($boardId, $user);
        self::modify($boardId, [
            'folder_id'  => $folderId,
            'position'   => $position,
            'updated_at' => now(),
        ]);
    }

    /** Cartes liées à un tableau, tous filtres confondus (export CSV). */
    public static function allCards(int $boardId, array $user): array
    {
        self::requireAccess($boardId, $user);
        return Card::listForBoard($boardId);
    }
}
