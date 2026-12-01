import { formDraft } from './form-draft';

export const notify = (message, type = 'error') => window.dispatchEvent(new CustomEvent('toast', { detail: { message, type } }));

export default () => {
    let draft;

    return {
        dirty: false, submitting: false, uploads: 0,
        init() {
            if (this.$el.hasAttribute('data-content-draft')) {
                draft = formDraft(this.$el, () => { this.dirty = true; });
            }
        },
        destroy() {
            draft?.destroy();
        },
        changed(event) {
            // Editor initialization updates its hidden field silently; only real edits mark the form dirty.
            if (!event.target.matches('[data-editor-field]')) this.dirty = true;
        },
        guardLeave(event) {
            if ((this.dirty || this.uploads > 0) && !this.submitting) {
                event.preventDefault(); event.returnValue = '';
            }
        },
        handleSubmit(event) {
            if (event.defaultPrevented) return;
            if (this.submitting || this.uploads > 0) {
                event.preventDefault();
                if (this.uploads > 0) notify('Tunggu sampai semua foto selesai diunggah.', 'warning');
                return;
            }
            this.$el.dispatchEvent(new CustomEvent('editor-sync'));
            draft?.prepareSubmit();
            this.submitting = true;
        },
    };
};
