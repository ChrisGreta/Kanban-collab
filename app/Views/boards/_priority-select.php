<label class="field">
    <span class="field__label">Priorité</span>
    <select name="priority" data-card-priority-input>
        <option value="">Aucune</option>
        <?php foreach (\App\Models\Card::PRIORITIES as $value => $label): ?>
            <option value="<?= e($value) ?>"<?= ($priority ?? null) === $value ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
</label>
