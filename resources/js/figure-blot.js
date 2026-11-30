import Quill from 'quill';

const BlockEmbed = Quill.import('blots/block/embed');
export function safeImageUrl(src) {
    if (typeof src !== 'string' || /[\s\\]/.test(src)) return false;
    return /^\/(storage|images)\/[\w./%\-]+$/.test(src) || /^https?:\/\//i.test(src);
}

export class FigureBlot extends BlockEmbed {
    static blotName = 'figure';
    static tagName = 'figure';
    static className = 'article-figure';

    static create(value) {
        const node = super.create();
        node.setAttribute('contenteditable', 'false');
        const image = document.createElement('img');
        image.src = safeImageUrl(value.src) ? value.src : '/images/content-placeholder.svg';
        image.alt = value.alt || '';
        const caption = document.createElement('figcaption');
        caption.setAttribute('contenteditable', 'plaintext-only');
        caption.setAttribute('role', 'textbox');
        caption.setAttribute('aria-label', 'Keterangan foto');
        caption.dataset.placeholder = 'Tulis keterangan foto (opsional)';
        caption.textContent = value.caption || '';
        // Keep Quill's paragraph shortcuts away from the nested caption editor.
        caption.addEventListener('keydown', (event) => {
            if (event.key !== 'Tab') event.stopPropagation();
            if (event.key === 'Enter') { event.preventDefault(); caption.blur(); }
        });
        node.append(image, caption);
        return node;
    }

    static value(node) {
        return { src: node.querySelector('img')?.dataset.originalSrc || node.querySelector('img')?.getAttribute('src') || '',
            alt: node.querySelector('img')?.alt || '', caption: node.querySelector('figcaption')?.textContent || '' };
    }

    html() {
        // Export clean semantic HTML, never contenteditable or editor-only attributes.
        const value = FigureBlot.value(this.domNode);
        const figure = document.createElement('figure');
        figure.className = 'article-figure';
        const image = document.createElement('img');
        image.setAttribute('src', value.src); image.alt = value.alt;
        figure.append(image);
        if (value.caption.trim()) {
            const caption = document.createElement('figcaption');
            caption.textContent = value.caption; figure.append(caption);
        }
        return figure.outerHTML;
    }
}
Quill.register(FigureBlot);
