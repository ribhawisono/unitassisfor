import Quill from 'quill';
import { FigureBlot, safeImageUrl } from './figure-blot';
import { notify } from './content-form';
import { checkUploads, maxUploadBytes, showUploadError, uploadSizeError } from './upload-guard';
const Delta = Quill.import('delta');

const toolbarTips = {
    '.ql-picker-label': 'Format Teks — Pilih ukuran judul atau paragraf normal',
    '.ql-bold': 'Tebal (Bold) — Menebalkan teks penting',
    '.ql-italic': 'Miring (Italic) — Memiringkan teks atau istilah asing',
    '.ql-underline': 'Garis Bawah (Underline) — Memberi garis bawah pada teks',
    '.ql-strike': 'Coret (Strikethrough) — Mencoret teks yang direvisi',
    '.ql-list[value="ordered"]': 'Daftar Bernomor — Membuat poin berurutan 1, 2, 3',
    '.ql-list[value="bullet"]': 'Daftar Poin — Membuat daftar dengan titik bullet',
    '.ql-blockquote': 'Kutipan — Menandai kutipan tokoh atau catatan penting',
    '.ql-link': 'Sisipkan Tautan — Menambahkan link URL ke teks yang dipilih',
    '.ql-image': 'Sisipkan Gambar — Mengunggah foto ke dalam isi tulisan',
    '.ql-clean': 'Hapus Format — Mengembalikan teks ke format polos standar',
};

function addToolbarTips(toolbar, listen, cleanup) {
    const tip = document.createElement('div');
    tip.className = 'pointer-events-none fixed z-50 w-max max-w-64 rounded-lg bg-slate-900 px-3 py-2 text-xs text-white shadow-lg';
    tip.setAttribute('aria-hidden', 'true');
    tip.hidden = true;
    document.body.append(tip);
    cleanup.push(() => tip.remove());

    const hide = () => { tip.hidden = true; };
    for (const [selector, text] of Object.entries(toolbarTips)) {
        const control = toolbar.querySelector(selector);
        if (!control) continue;

        control.title = text;
        control.setAttribute('aria-label', text);
        const show = () => {
            const bounds = control.getBoundingClientRect();
            tip.textContent = text;
            tip.hidden = false;
            tip.style.left = `${Math.max(8, Math.min(bounds.left, document.documentElement.clientWidth - tip.offsetWidth - 8))}px`;
            tip.style.top = `${bounds.top > tip.offsetHeight + 8 ? bounds.top - tip.offsetHeight - 6 : bounds.bottom + 6}px`;
        };
        listen(control, 'mouseenter', show);
        listen(control, 'mouseleave', hide);
        listen(control, 'focus', show);
        listen(control, 'blur', hide);
        listen(control, 'click', hide);
    }
    listen(toolbar, 'keydown', event => { if (event.key === 'Escape') hide(); });
    listen(window, 'scroll', hide, true);
}

export default (initialValue = '', options = {}) => {
    let editor, form, sync, onChange;
    let disposed = false;
    let captionBefore = null;
    const cleanup = [];
    const listen = (target, type, handler, capture = false) => {
        target.addEventListener(type, handler, capture);
        cleanup.push(() => target.removeEventListener(type, handler, capture));
    };
    return {
        value: initialValue, ready: false, uploading: false,
        init() {
            this.$nextTick(() => {
                if (disposed) return;
                form = this.$el.closest('form');
                const uploadEnabled = Boolean(options.uploadUrl);
                editor = new Quill(this.$refs.canvas, {
                    theme: 'snow', placeholder: this.$refs.canvas.dataset.placeholder,
                    formats: ['header', 'bold', 'italic', 'underline', 'strike', 'list', 'blockquote', 'link', 'figure'],
                    modules: { toolbar: {
                        container: [[{ header: [false, 2, 3] }], ['bold', 'italic', 'underline', 'strike'],
                            [{ list: 'ordered' }, { list: 'bullet' }], ['blockquote', 'link', ...(uploadEnabled ? ['image'] : [])], ['clean']],
                        handlers: { image: () => this.$refs.upload.click() },
                    } },
                });
                addToolbarTips(editor.getModule('toolbar').container, listen, cleanup);
                // Clipboard matchers also remove base64 images embedded in pasted HTML (not just image files).
                editor.clipboard.addMatcher('IMG', (node) => safeImageUrl(node.getAttribute('src')) && uploadEnabled
                    ? new Delta().insert({ figure: { src: node.getAttribute('src'), alt: node.alt || '', caption: '' } }) : new Delta());
                editor.clipboard.addMatcher('FIGURE', (node) => {
                    const value = FigureBlot.value(node);
                    return safeImageUrl(value.src) ? new Delta().insert({ figure: value }) : new Delta();
                });
                editor.clipboard.dangerouslyPasteHTML(this.value || '', 'silent');
                editor.root.id = this.$refs.canvas.id + '-input';
                editor.root.setAttribute('role', 'textbox');
                editor.root.setAttribute('aria-multiline', 'true');
                editor.root.setAttribute('aria-labelledby', this.$refs.label.id);
                this.$refs.label.htmlFor = editor.root.id;
                sync = () => {
                    this.value = editor.getText().trim() || editor.root.querySelector('figure') ? editor.getSemanticHTML() : '';
                    this.$refs.field.value = this.value;
                };
                listen(this.$refs.field, 'editor-restore', () => {
                    editor.clipboard.dangerouslyPasteHTML(this.$refs.field.value, 'silent');
                    editor.history.clear();
                    sync();
                });
                const changed = () => this.$el.dispatchEvent(new CustomEvent('editor-dirty', { bubbles: true }));
                onChange = (_delta, _old, source) => { sync(); if (source === 'user') changed(); };
                editor.on('text-change', onChange);
                if (form) { listen(form, 'submit', sync); listen(form, 'editor-sync', sync); }
                listen(editor.root, 'input', (event) => {
                    if (event.target.closest('figcaption')) { sync(); changed(); }
                });
                listen(editor.root, 'focusin', (event) => {
                    const figure = event.target.closest('figure');
                    if (figure) captionBefore = { ...FigureBlot.value(figure) };
                });
                listen(editor.root, 'focusout', (event) => {
                    const figure = event.target.closest('figure');
                    if (!figure || !captionBefore) return;
                    const value = FigureBlot.value(figure);
                    if (value.caption !== captionBefore.caption) {
                        // Commit the edited caption into Quill's Delta so undo/redo and future exports agree.
                        const index = editor.getIndex(Quill.find(figure));
                        editor.updateContents(new Delta().retain(index).delete(1).insert({ figure: value }), 'user');
                    }
                    captionBefore = null;
                });
                const intercept = (event) => {
                    const transfer = event.clipboardData || event.dataTransfer;
                    const files = Array.from(transfer?.files || []).filter(file => file.type.startsWith('image/'));
                    const html = transfer?.getData('text/html') || '';
                    if (!files.length && !/<img|<figure|data:image\//i.test(html)) return;
                    event.preventDefault(); event.stopImmediatePropagation();
                    if (!uploadEnabled) { notify('Foto sisipan hanya tersedia untuk admin. Gunakan kolom unggah foto di bawah.'); return; }
                    if (event.target.closest('figcaption')) { notify('Letakkan foto di antara paragraf, bukan di dalam keterangan.'); return; }
                    if (files.length) { this.uploadFiles(files); return; }
                    // Pasted data images are decoded only in memory, then uploaded as ordinary files.
                    const document = new DOMParser().parseFromString(html, 'text/html');
                    const embedded = [];
                    try {
                        for (const image of document.querySelectorAll('img')) {
                            const match = image.getAttribute('src')?.match(/^data:(image\/(?:jpeg|png|webp));base64,([a-z0-9+/=\s]+)$/i);
                            if (!match) continue;
                            const encoded = match[2].replace(/\s/g, '');
                            const size = Math.floor(encoded.replace(/=+$/, '').length * 3 / 4);
                            if (size > maxUploadBytes) {
                                this.uploadFeedback(uploadSizeError(size));
                                return;
                            }
                            const bytes = Uint8Array.from(atob(encoded), c => c.charCodeAt(0));
                            embedded.push(new File([bytes], 'tempel.' + match[1].split('/')[1], { type: match[1] }));
                        }
                        if (embedded.length) this.uploadFiles(embedded);
                        else notify('Gunakan tombol foto untuk mengunggah gambar dari perangkat.', 'warning');
                    } catch (error) { notify(error.message || 'Gambar tempelan tidak valid.'); }
                };
                listen(editor.root, 'paste', intercept, true);
                listen(editor.root, 'drop', intercept, true);
                listen(editor.root, 'dragover', (event) => { if (event.dataTransfer?.types.includes('Files')) event.preventDefault(); });
                this.$watch('value', html => {
                    if (html !== editor.getSemanticHTML() && html !== (this.$refs.field.value || '')) {
                        editor.clipboard.dangerouslyPasteHTML(html || '', 'silent');
                    }
                    this.$refs.field.value = html || '';
                });
                this.ready = true;
                sync();
                this.$refs.field.setAttribute('data-editor-ready', '');
                this.$el.dispatchEvent(new CustomEvent('editor-ready', { bubbles: true }));
            });
        },
        uploadFeedback(message) {
            showUploadError(this.$refs.upload, message, editor.getModule('toolbar').container.querySelector('.ql-image'));
        },
        async uploadFiles(files) {
            if (!options.uploadUrl) { notify('Unggah foto sisipan hanya tersedia untuk admin.'); return; }
            if (this.uploading || !files.length) return;
            const input = this.$refs.upload;
            const error = checkUploads(input, files);
            this.uploadFeedback(error);
            if (error) {
                input.value = '';
                return;
            }
            this.uploading = true;
            let index = editor.getSelection(true)?.index ?? Math.max(0, editor.getLength() - 1);
            const dispatch = delta => this.$el.dispatchEvent(new CustomEvent('content-upload', { bubbles: true, detail: delta }));
            dispatch(1);
            editor.enable(false);
            try {
                for (const file of files) {
                    const body = new FormData(); body.append('image', file);
                    const response = await fetch(options.uploadUrl, { method: 'POST', body, credentials: 'same-origin', headers: {
                        Accept: 'application/json', 'X-CSRF-TOKEN': form?.querySelector('[name="_token"]')?.value || document.querySelector('meta[name="csrf-token"]')?.content || '',
                    } });
                    const data = await response.json().catch(() => ({}));
                    if (!response.ok) throw new Error(Object.values(data.errors || {}).flat()[0] || 'Foto gagal diunggah. Periksa koneksi atau muat ulang untuk memperbarui sesi.');
                    if (!safeImageUrl(data.url)) throw new Error('Alamat foto dari server tidak valid.');
                    if (disposed) return;
                    editor.insertEmbed(index, 'figure', { src: data.url, caption: '', alt: '' }, 'api');
                    editor.insertText(index + 1, '\n', 'api'); index += 2;
                    sync(); this.$el.dispatchEvent(new CustomEvent('editor-dirty', { bubbles: true }));
                }
                notify('Foto berhasil diunggah. Tambahkan keterangan di bawah foto.', 'success');
            } catch (error) { notify(error.message || 'Foto gagal diunggah. Coba kembali.'); }
            finally {
                if (!disposed) { this.uploading = false; editor.enable(true); editor.setSelection(index, 0, 'silent'); dispatch(-1); this.$refs.upload.value = ''; }
            }
        },
        destroy() {
            disposed = true;
            cleanup.forEach(remove => remove());
            editor?.off('text-change', onChange);
        },
    };
};
