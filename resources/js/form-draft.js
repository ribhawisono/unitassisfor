const prefix = 'unitas_draft:';
const wib = new Intl.DateTimeFormat('id-ID', {
    timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
});

function readDraft(key) {
    try {
        const draft = JSON.parse(localStorage.getItem(key));
        if (typeof draft?.revision === 'string' && Number.isFinite(Date.parse(draft.savedAt))
            && draft.fields && Object.values(draft.fields).some(value => value === true
                || (typeof value === 'string' && value.trim()))) {
            return draft;
        }
    } catch {
        // The form remains usable if browser storage is unavailable.
    }
    return null;
}

function removeDraft(key) {
    try {
        localStorage.removeItem(key);
    } catch {
        // Browser storage may be disabled.
    }
}

export function clearSavedDraft() {
    const saved = document.querySelector('[data-saved-draft-path]');
    if (!saved) return;

    const key = prefix + saved.dataset.savedDraftPath;
    if (readDraft(key)?.revision === saved.dataset.savedDraftRevision) removeDraft(key);
}

export function formDraft(form, onRestore) {
    const key = prefix + window.location.pathname;
    const banner = form.querySelector('[data-draft-banner]');
    const notice = banner.querySelector('[data-draft-time]');
    const revision = form.elements.namedItem('_draft_revision');
    const fields = Array.from(form.elements).filter(field => field.name && field.matches(
        'textarea, select, input[type="text"], input[type="date"], input[type="datetime-local"], input[type="checkbox"]',
    ));
    let pending;
    let timer;
    let changed = false;
    let restoring = false;

    const showDraft = () => {
        pending = readDraft(key);
        banner.hidden = !pending;
        if (pending) {
            const time = wib.format(new Date(pending.savedAt)).replace('.', ':');
            notice.textContent = `Draft lokal tersimpan pukul ${time} WIB ditemukan.`;
        }
    };

    function save() {
        clearTimeout(timer);
        if (!changed) return;
        form.dispatchEvent(new CustomEvent('editor-sync'));
        const draft = {
            revision: Array.from(crypto.getRandomValues(new Uint32Array(4))).join('-'),
            savedAt: new Date().toISOString(),
            fields: Object.fromEntries(fields.map(field => [
                field.name, field.type === 'checkbox' ? field.checked : field.value,
            ])),
        };
        changed = false;
        try {
            localStorage.setItem(key, JSON.stringify(draft));
            revision.value = draft.revision;
        } catch {
            revision.value = '';
        }
    }

    function schedule(event) {
        if (restoring || (event.type !== 'editor-dirty' && !fields.includes(event.target))) return;
        changed = true;
        clearTimeout(timer);
        timer = setTimeout(save, 2000);
    }

    function restore() {
        restoring = true;
        for (const field of fields) {
            const value = pending?.fields[field.name];
            if (field.type === 'checkbox' && typeof value === 'boolean') field.checked = value;
            else if (typeof value === 'string') field.value = value;
            else continue;

            const type = field.matches('[data-editor-field]') ? 'editor-restore'
                : field.matches('select, input[type="checkbox"]') ? 'change' : 'input';
            field.dispatchEvent(new Event(type, { bubbles: true }));
        }
        restoring = false;
        changed = true;
        save();
        banner.hidden = true;
        onRestore();
    }

    function discard() {
        clearTimeout(timer);
        changed = false;
        removeDraft(key);
        pending = null;
        revision.value = '';
        banner.hidden = true;
    }

    function prepareSubmit() {
        save();
        // A successful save acknowledges only the revision this page submitted.
        revision.value ||= pending?.revision ?? '';
    }

    const events = [
        [form, 'input', schedule],
        [form, 'change', schedule],
        [form, 'editor-dirty', schedule],
        [banner.querySelector('[data-draft-restore]'), 'click', restore],
        [banner.querySelector('[data-draft-discard]'), 'click', discard],
        [window, 'pagehide', save],
        [window, 'pageshow', event => {
            if (!event.persisted) return;
            revision.value = '';
            showDraft();
        }],
    ];
    for (const [target, event, handler] of events) target.addEventListener(event, handler);
    showDraft();

    return {
        prepareSubmit,
        destroy() {
            save();
            for (const [target, event, handler] of events) target.removeEventListener(event, handler);
        },
    };
}
