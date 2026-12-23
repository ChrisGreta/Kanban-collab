<dialog class="modal" id="modal-board-statistics" aria-labelledby="board-statistics-title" data-statistics-module="<?= e(asset('js/core/board-statistics.js')) ?>">
    <header class="modal__head">
        <h2 id="board-statistics-title">Statistiques du tableau</h2>
        <button class="iconbtn" type="button" data-action="close-modal" aria-label="Fermer">×</button>
    </header>
    <div class="modal__body modal__body--stack">
        <p class="hint">Cartes non archivées du tableau, indépendamment des filtres du tableau.</p>
        <label class="field">
            <span class="field__label">Membre</span>
            <select data-statistics-member disabled>
                <option value="">Tous les membres</option>
            </select>
        </label>
        <p role="status" data-statistics-status>Chargement…</p>
        <div data-statistics-content hidden>
            <div class="board-statistics__charts">
                <section>
                    <h3>Nombre de cartes par colonne</h3>
                    <div class="board-statistics__bars" data-statistics-bars aria-hidden="true"></div>
                </section>
                <section>
                    <h3>Répartition des cartes</h3>
                    <div class="board-statistics__pie" data-statistics-pie aria-hidden="true"></div>
                </section>
            </div>
            <table class="table board-statistics__table">
                <caption>Nombre et pourcentage de cartes par colonne</caption>
                <thead><tr><th>Colonne</th><th>Cartes</th><th>Part du total</th></tr></thead>
                <tbody data-statistics-rows></tbody>
            </table>
        </div>
    </div>
</dialog>
