export function initRichEditor(root) {
    const editor = root.querySelector('[data-editor]');
    const input = root.querySelector('[data-editor-input]');
    const toolbar = root.querySelector('[data-editor-toolbar]');
    const format = root.querySelector('[data-editor-format]');
    const status = root.querySelector('[data-editor-status]');
    const commands = new Set(['bold', 'italic', 'underline', 'insertUnorderedList', 'insertHorizontalRule']);
    let savedRange = null;

    const sync = () => { input.value = editor.innerHTML; };
    const saveSelection = () => {
        const selection = window.getSelection();
        if (selection?.rangeCount && editor.contains(selection.anchorNode) && editor.contains(selection.focusNode)) {
            savedRange = selection.getRangeAt(0).cloneRange();
        }
    };

    document.addEventListener('selectionchange', saveSelection);
    editor.addEventListener('input', sync);
    editor.addEventListener('paste', (event) => {
        const text = event.clipboardData?.getData('text/plain');
        if (text === undefined) return;
        event.preventDefault();
        if (!document.execCommand('insertText', false, text)) {
            status.textContent = 'Impossible de coller le texte dans cet éditeur.';
            return;
        }
        status.textContent = '';
        sync();
    });

    toolbar.addEventListener('mousedown', (event) => {
        if (event.target.closest('[data-editor-command]')) event.preventDefault();
    });
    toolbar.addEventListener('click', (event) => {
        const command = event.target.closest('[data-editor-command]')?.dataset.editorCommand;
        if (!commands.has(command)) return;

        editor.focus();
        const selection = window.getSelection();
        if (selection) {
            const range = savedRange && editor.contains(savedRange.commonAncestorContainer)
                ? savedRange : document.createRange();
            if (range !== savedRange) {
                range.selectNodeContents(editor);
                range.collapse(false);
            }
            selection.removeAllRanges();
            selection.addRange(range);
        }
        if (!document.execCommand(command, false, null)) {
            status.textContent = 'Cette mise en forme n’est pas disponible dans votre navigateur.';
            return;
        }
        status.textContent = '';
        sync();
        saveSelection();
    });

    toolbar.hidden = false;
    editor.hidden = false;
    if (format) {
        input.hidden = true;
        format.value = 'html';
        sync();
    }
}
