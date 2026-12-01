export default function installSubmitGuard() {
    const submitting = new Map();

    document.addEventListener('submit', event => {
        const form = event.target;
        if (submitting.has(form)) {
            event.preventDefault();
            return;
        }
        if (event.defaultPrevented || (event.submitter?.getAttribute('formmethod') ?? form.method).toLowerCase() !== 'post') return;

        const buttons = Array.from(form.elements).filter(button => !button.disabled
            && button.matches('button[type="submit"], button:not([type]), input[type="submit"], input[type="image"]'));
        const active = event.submitter ?? buttons[0];
        const loading = form.closest('[data-admin-shell]') ? 'Menyimpan...' : 'Mengirim...';
        const original = active?.matches('button') ? Array.from(active.childNodes) : active?.value;
        const busy = form.getAttribute('aria-busy');

        // Let the browser serialize the original submitter name and value first.
        const timer = setTimeout(() => {
            if (active?.matches('button')) active.textContent = loading;
            else if (active?.matches('input[type="submit"]')) active.value = loading;
            for (const button of buttons) button.disabled = true;
        });
        form.setAttribute('aria-busy', 'true');
        submitting.set(form, () => {
            clearTimeout(timer);
            for (const button of buttons) button.disabled = false;
            if (active?.matches('button')) active.replaceChildren(...original);
            else if (active?.matches('input[type="submit"]')) active.value = original;
            if (busy === null) form.removeAttribute('aria-busy');
            else form.setAttribute('aria-busy', busy);
        });
    });

    window.addEventListener('pageshow', () => {
        for (const restore of submitting.values()) restore();
        submitting.clear();
    });
}
