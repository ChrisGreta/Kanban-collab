<?php
$memberEditor = !empty($memberEditor);
$description = (string) ($description ?? '');
$formAttribute = !empty($formId) ? ' form="' . e($formId) . '"' : '';
?>
<div class="field" data-rich-editor>
    <span class="field__label">Description</span>
    <div class="editor-toolbar" role="group" aria-label="Mise en forme de la description" data-editor-toolbar hidden>
        <button type="button" class="editor-toolbar__button" data-editor-command="bold" aria-label="Gras" title="Gras"><strong>G</strong></button>
        <button type="button" class="editor-toolbar__button" data-editor-command="italic" aria-label="Italique" title="Italique"><em>I</em></button>
        <button type="button" class="editor-toolbar__button" data-editor-command="underline" aria-label="Souligné" title="Souligné"><u>S</u></button>
        <button type="button" class="editor-toolbar__button" data-editor-command="insertUnorderedList" aria-label="Liste à puces" title="Liste à puces">• Liste</button>
        <button type="button" class="editor-toolbar__button" data-editor-command="insertHorizontalRule" aria-label="Insérer un séparateur" title="Insérer un séparateur">―</button>
    </div>
    <div class="editor" data-editor contenteditable="true" role="textbox" aria-label="Description"
         aria-multiline="true" data-placeholder="Ajouter une description…" hidden><?= $memberEditor ? \App\Support\Sanitizer::rich($description) : '' ?></div>
    <?php if ($memberEditor): ?>
        <textarea name="description" data-editor-input maxlength="20000" aria-label="Description"<?= $formAttribute ?>><?= e(\App\Support\Sanitizer::plain($description)) ?></textarea>
        <input type="hidden" name="description_format" value="plain" data-editor-format<?= $formAttribute ?>>
    <?php else: ?>
        <input type="hidden" name="description" data-editor-input>
    <?php endif; ?>
    <span class="hint" role="status" data-editor-status></span>
</div>
