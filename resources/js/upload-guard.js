const bytesPerMb = 1024 * 1024;
export const maxUploadBytes = 8 * bytesPerMb;
const number = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });

export function uploadSizeError(bytes, limit = maxUploadBytes) {
    // Round up so a file just over the limit still displays a size above it.
    const size = number.format(Math.ceil(bytes / bytesPerMb * 10) / 10);
    return `Ukuran berkas ${size} MB melebihi batas maksimal ${number.format(limit / bytesPerMb)} MB. Kompres atau perkecil resolusi berkas terlebih dahulu.`;
}

export function checkUploads(input, files = input.files) {
    const limit = Math.min(Number(input.dataset.maxUploadBytes) || maxUploadBytes, maxUploadBytes);
    const extensions = input.accept.toLowerCase().split(',').map(value => value.trim()).filter(value => value.startsWith('.'));

    for (const file of files) {
        if (file.size > limit) return uploadSizeError(file.size, limit);
        const extension = file.name.match(/\.[^.]+$/)?.[0].toLowerCase();
        if (extensions.length && !extensions.includes(extension)) {
            return `Format berkas tidak didukung. Gunakan berkas ${extensions.join(', ')}.`;
        }
    }
    return '';
}

const feedback = new WeakMap();
let nextId = 0;

export function showUploadError(input, message, control = input) {
    let details = feedback.get(input);
    if (!details && message) {
        const wrapper = document.createElement('div');
        wrapper.className = 'mt-2 text-sm text-red-700';
        const text = document.createElement('p');
        text.id = `upload-error-${++nextId}`;
        text.setAttribute('role', 'alert');
        wrapper.append(text);
        if (control === input) {
            const clear = document.createElement('button');
            clear.type = 'button';
            clear.className = 'mt-1 underline';
            clear.textContent = 'Hapus pilihan berkas';
            clear.addEventListener('click', () => {
                input.value = '';
                input.dispatchEvent(new Event('change', { bubbles: true }));
                input.focus();
            });
            wrapper.append(clear);
        }
        input.after(wrapper);
        details = { wrapper, text, description: control.getAttribute('aria-describedby') };
        feedback.set(input, details);
    }
    if (!details) return;
    details.wrapper.hidden = !message;
    details.text.textContent = message;
    if (message) {
        control.setAttribute('aria-invalid', 'true');
        control.setAttribute('aria-describedby', [details.description, details.text.id].filter(Boolean).join(' '));
    } else {
        control.removeAttribute('aria-invalid');
        if (details.description) control.setAttribute('aria-describedby', details.description);
        else control.removeAttribute('aria-describedby');
    }
}

function validateInput(input) {
    const error = checkUploads(input);
    showUploadError(input, error);
    return !error;
}

export function installUploadGuard() {
    const fileSelector = 'input[type="file"]:not([data-inline-upload])';
    document.addEventListener('change', event => {
        if (event.target.matches(fileSelector)) validateInput(event.target);
    });

    document.addEventListener('submit', event => {
        const inputs = Array.from(event.target.elements).filter(input => !input.disabled && input.matches(fileSelector));
        const invalid = inputs.filter(input => !validateInput(input));
        if (invalid.length) {
            event.preventDefault();
            invalid[0].focus();
        }
    }, true);
}
