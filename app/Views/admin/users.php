<?php /** Gestion des utilisateurs. */ ?>
<?= \App\Core\View::partial('admin/_tabs', ['tab' => 'users']) ?>
<section class="panel">
    <header class="panel__head">
        <h2>Utilisateurs</h2>
        <p class="panel__sub">Les administrateurs gèrent tout ; les contributeurs ne voient que leur tableau ; les contributeurs juniors ont un accès réduit (créer des cartes et les affecter).</p>
    </header>
    <form class="inlineform" data-user-form>
        <input type="text" name="name" placeholder="Nom complet" required maxlength="120">
        <input type="email" name="email" placeholder="Email (facultatif pour les contributeurs)" maxlength="190">
        <select name="role">
            <option value="contributor">Contributeur</option>
            <option value="junior">Contributeur junior</option>
            <option value="admin">Administrateur</option>
        </select>
        <input type="password" name="password" placeholder="Mot de passe" required minlength="8">
        <button class="btn btn--primary btn--sm" type="submit">Créer</button>
    </form>
    <div class="users-table-wrap">
    <table class="table users-table">
        <thead><tr><th>Utilisateur</th><th>Email</th>        <th>Rôle</th><th>Tableau responsable</th><th>Dernière connexion</th><th></th></tr></thead>        <tbody>
            <?php foreach ($users as $user): ?>
                <tr data-user-id="<?= (int) $user['id'] ?>">
                    <td>
                        <div data-user-display><span class="avatar avatar--sm" style="--avatar: <?= e($user['color']) ?>" title="<?= e($user['name']) ?>">
                            <?php if (!empty($user['avatar_url'])): ?><img class="avatar__image" src="<?= e($user['avatar_url']) ?>" alt=""><?php else: ?><?= e($user['initials']) ?><?php endif; ?>
                        </span> <?= e($user['name']) ?></div>
                        <div class="user-edit-fields" data-user-edit hidden>
                            <input type="text" data-user-name value="<?= e($user['name']) ?>" aria-label="Nom de l'utilisateur" required minlength="2" maxlength="120">
                            <input type="password" data-user-password aria-label="Nouveau mot de passe" placeholder="Nouveau mot de passe (facultatif)" minlength="8" maxlength="200" autocomplete="new-password">
                        </div>
                    </td>
                    <td>
                        <span data-user-display><?= e($user['email'] ?? '—') ?></span>
                        <input type="email" data-user-edit data-user-email value="<?= e($user['email'] ?? '') ?>" aria-label="Adresse email"<?= $user['role'] === 'admin' ? ' required' : '' ?> maxlength="190" hidden>
                    </td>
                    <td>
                        <span data-user-display><?= ['admin' => 'Administrateur', 'junior' => 'Contributeur junior'][$user['role']] ?? 'Contributeur' ?></span>
                        <select data-user-edit data-user-role aria-label="Rôle" hidden>
                            <option value="contributor"<?= $user['role'] === 'contributor' ? ' selected' : '' ?>>Contributeur</option>
                            <option value="junior"<?= $user['role'] === 'junior' ? ' selected' : '' ?>>Contributeur junior</option>
                            <option value="admin"<?= $user['role'] === 'admin' ? ' selected' : '' ?>>Administrateur</option>
                        </select>
                    </td>
                    <td>
                        <?php if (in_array($user['role'], ['contributor', 'junior'], true)): ?>
                            <?php $current = $assignments[(int) $user['id']] ?? null; ?>
                            <select data-user-board aria-label="Tableau dont il est responsable">
                                <option value="">Aucun tableau</option>
                                <?php foreach ($boards as $board): ?>
                                    <option value="<?= (int) $board['id'] ?>"<?= $current === (int) $board['id'] ? ' selected' : '' ?>>
                                        <?= e($board['title']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <span class="muted">Tous les tableaux</span>
                        <?php endif; ?>
                    </td>
                    <td><?= e(relative_time($user['last_login_at'] ?? null) ?: '—') ?></td>
                    <td>
                        <div class="user-actions">
                            <button class="iconbtn iconbtn--sm" type="button" data-action="edit-user" aria-label="Modifier l'utilisateur" title="Modifier">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4z"/></svg>
                            </button>
                            <button class="iconbtn iconbtn--sm" type="button" data-action="save-user" aria-label="Enregistrer les modifications" title="Enregistrer" hidden>
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 3h13l3 3v15H4zM7 3v6h9V3M7 21v-8h10v8"/></svg>
                            </button>
                            <button class="iconbtn iconbtn--sm" type="button" data-action="cancel-user" aria-label="Annuler les modifications" title="Annuler" hidden>
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                            </button>
                            <button class="iconbtn iconbtn--sm" type="button" data-action="delete-user" aria-label="Supprimer l'utilisateur" title="Supprimer">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M10 3h4M6 7l1 14h10l1-14M10 11v6M14 11v6"/></svg>
                            </button>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</section>
