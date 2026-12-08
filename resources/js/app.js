import { clearSavedDraft } from './form-draft';
import { installUploadGuard } from './upload-guard';
import installSubmitGuard from './submit-guard';
import './bootstrap';
import Alpine from 'alpinejs';
import { scheduleReceipt, examReceipt, calendarReceipt, curriculumReceipts, receiptPreview } from './academic-receipt';
Alpine.data('receiptPreview', receiptPreview);
Alpine.magic('receipts', () => ({ scheduleReceipt, examReceipt, calendarReceipt, curriculumReceipts }));
import divisionNavigation from './division-navigation';
Alpine.data('divisionNavigation', divisionNavigation);
import contentForm from './content-form';
import toastNotifications from './toast';
import './image-fallback';
Alpine.data('contentForm', contentForm);
Alpine.data('toastNotifications', toastNotifications);
import richEditor from './rich-editor';
Alpine.data('richEditor', richEditor);
import reactiveCatalog from './reactive-catalog';
Alpine.data('reactiveCatalog', reactiveCatalog);

Alpine.data('adminNavigation', () => ({
    open: false,
    media: null,
    onResize: null,
    init() {
        this.media = window.matchMedia('(min-width: 1024px)');
        this.onResize = () => { if (this.media.matches) this.close(false); };
        this.media.addEventListener('change', this.onResize);
    },
    show() {
        this.open = true;
        this.$refs.drawer.showModal();
        document.body.style.overflow = 'hidden';
    },
    close(restoreFocus = true) {
        this.$refs.drawer.close();
        this.open = false;
        document.body.style.overflow = '';
        if (restoreFocus) this.$refs.toggle.focus();
    },
    destroy() {
        this.media.removeEventListener('change', this.onResize);
        document.body.style.overflow = '';
    },
}));

clearSavedDraft();
installUploadGuard();
installSubmitGuard();
Alpine.magic('writeClipboard', (trigger) => async (text) => {
    if (window.isSecureContext && navigator.clipboard?.writeText) {
        try { await navigator.clipboard.writeText(text); return true; }
        catch { /* Try the selection-based clipboard below. */ }
    }
    const previous = document.activeElement;
    const field = document.createElement('textarea');
    field.value = text;
    field.readOnly = true;
    field.style.cssText = 'position:fixed;top:0;left:-10000px;opacity:0;pointer-events:none';
    // A modal dialog makes the rest of the document inert.
    (trigger.closest('dialog[open]') ?? previous?.closest('dialog[open]') ?? document.body).append(field);
    try {
        field.focus({preventScroll:true});
        field.select();
        field.setSelectionRange(0, text.length);
        if (!document.execCommand('copy')) throw new Error('copy failed');
        return true;
    } finally {
        field.remove();
        previous?.focus({preventScroll:true});
    }
});

window.Alpine = Alpine;
Alpine.start();
