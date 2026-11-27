import Quill from 'quill';

export default (initialValue = '') => {
    // Keep Quill outside Alpine's reactive proxy; only the HTML value is shared with forms/modals.
    let editor;
    let form;
    let onSubmit;
    let onChange;
    return {
        value: initialValue,
        ready: false,
        init() {
            this.$nextTick(() => {
                editor = new Quill(this.$refs.canvas, {
                    theme: 'snow',
                    placeholder: this.$refs.canvas.dataset.placeholder,
                    formats: ['header', 'bold', 'italic', 'underline', 'strike', 'list', 'blockquote', 'link'],
                    modules: { toolbar: [
                        [{ header: [2, 3, false] }],
                        ['bold', 'italic', 'underline', 'strike'],
                        [{ list: 'ordered' }, { list: 'bullet' }],
                        ['blockquote', 'link'], ['clean'],
                    ] },
                });
                editor.clipboard.dangerouslyPasteHTML(this.value || '', 'silent');
                editor.root.id = this.$refs.canvas.id + '-input';
                editor.root.setAttribute('role', 'textbox');
                editor.root.setAttribute('aria-multiline', 'true');
                editor.root.setAttribute('aria-labelledby', this.$refs.label.id);
                this.$refs.label.htmlFor = editor.root.id;
                const sync = () => {
                    // Semantic HTML converts Quill's internal list markup into real ul/ol elements.
                    this.value = editor.getText().trim() ? editor.getSemanticHTML() : '';
                    this.$refs.field.value = this.value;
                    this.$refs.field.dispatchEvent(new Event('input', { bubbles: true }));
                };
                onChange = sync;
                editor.on('text-change', onChange);
                form = this.$el.closest('form');
                onSubmit = sync;
                form?.addEventListener('submit', onSubmit);
                this.$watch('value', (html) => {
                    const current = editor.getText().trim() ? editor.getSemanticHTML() : '';
                    if (html !== current) editor.clipboard.dangerouslyPasteHTML(html || '', 'silent');
                    this.$refs.field.value = html || '';
                });
                this.ready = true;
                sync();
            });
        },
        destroy() {
            form?.removeEventListener('submit', onSubmit);
            editor?.off('text-change', onChange);
        },
    };
};
