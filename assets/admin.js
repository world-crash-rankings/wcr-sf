import Quill from 'quill';

// Only offer formats that app.rich_text_sanitizer keeps (config/packages/html_sanitizer.yaml).
const TOOLBAR = [
    [{ header: [2, 3, 4, false] }],
    ['bold', 'italic', 'underline', 'strike'],
    [{ list: 'ordered' }, { list: 'bullet' }],
    [{ align: [] }],
    ['blockquote', 'code-block'],
    ['link', 'image'],
    ['clean'],
];

function initQuillEditors() {
    document.querySelectorAll('textarea.rich-text-editor:not(.quill-initialized)').forEach(function (textarea) {
        textarea.classList.add('quill-initialized');

        const editorDiv = document.createElement('div');
        textarea.parentNode.insertBefore(editorDiv, textarea);
        textarea.hidden = true;

        const quill = new Quill(editorDiv, {
            theme: 'snow',
            modules: { toolbar: TOOLBAR },
        });

        if (textarea.value) {
            // Never assign stored HTML to innerHTML: convert() parses it in an
            // inert document and keeps only what the editor model supports.
            quill.setContents(quill.clipboard.convert({ html: textarea.value }), 'silent');
        }

        quill.on('text-change', function () {
            textarea.value = quill.getSemanticHTML().replace(/&nbsp;/g, ' ');
            textarea.dispatchEvent(new Event('change', { bubbles: true }));
        });
    });
}

document.addEventListener('turbo:load', initQuillEditors);
document.addEventListener('turbo:render', initQuillEditors);
initQuillEditors();
