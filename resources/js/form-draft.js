const prefix = 'unitas_draft:';
const wib = new Intl.DateTimeFormat('id-ID', {
    timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
});

function newRevision() {
    return Array.from(crypto.getRandomValues(new Uint32Array(4))).join('-');
}

function draftKeys(key) {
    return Object.keys(localStorage).filter(candidate => candidate === key || candidate.startsWith(key + ':'));
}

function readDraft(key) {
    try {
        const draft = JSON.parse(localStorage.getItem(key));
        const time = Date.parse(draft?.savedAt);
        if (typeof draft?.revision === 'string' && Number.isFinite(time) && draft.fields
            && typeof draft.fields === 'object' && !Array.isArray(draft.fields)) {
            return { ...draft, key, version: Number.isSafeInteger(draft.version) ? draft.version : time };
        }
    } catch {
        // The form remains usable if browser storage is unavailable.
    }
    return null;
}

function readDrafts(key) {
    try {
        return draftKeys(key).map(readDraft).filter(Boolean)
            .sort((a, b) => b.version - a.version || b.revision.localeCompare(a.revision));
    } catch {
        return [];
    }
}

function removeDraft(draft) {
    if (draft && readDraft(draft.key)?.revision === draft.revision) {
        try {
            localStorage.removeItem(draft.key);
        } catch {
            // Leave the recovery copy available if browser storage cannot be changed.
        }
    }
}

export function clearSavedDraft() {
    const saved = document.querySelector('[data-saved-draft-path]');
    if (!saved) return;

    removeDraft(readDrafts(prefix + saved.dataset.savedDraftPath)
        .find(draft => draft.revision === saved.dataset.savedDraftRevision));
}

export function formDraft(form, onRestore) {
    const key = prefix + window.location.pathname;
    // Each write uses a fresh key so simultaneous edits and deletions cannot replace another revision.
    const tabPrefix = key + ':' + newRevision();
    const banner = form.querySelector('[data-draft-banner]');
    const notice = banner.querySelector('[data-draft-time]');
    const warning = form.querySelector('[data-draft-warning]');
    const picker = banner.querySelector('[data-draft-choices]');
    const revision = form.elements.namedItem('_draft_revision');
    const fields = Array.from(form.elements).filter(field => field.name && field.matches(
        'textarea, select, input[type="text"], input[type="date"], input[type="datetime-local"], input[type="checkbox"]',
    ));
    let known = readDrafts(key)[0]?.revision;
    let baseline;
    let choices = [];
    let own;
    let timer;
    let changed = false;
    let restoring = false;
    let lastVersion = 0;

    const snapshot = () => Object.fromEntries(fields.map(field => [
        field.name, field.type === 'checkbox' ? field.checked : field.value,
    ]));
    const format = draft => wib.format(new Date(draft.savedAt)).replace('.', ':');
    const showWarning = message => {
        warning.hidden = false;
        warning.textContent = message;
    };
    const conflict = () => showWarning('Draft berubah di tab lain. Salinan tetap tersedia untuk dipulihkan secara terpisah.');
    const selected = () => choices[Number(picker.value)];
    const updateNotice = () => {
        if (selected()) notice.textContent = `Draft lokal tersimpan pukul ${format(selected())} WIB ditemukan.`;
    };

    const belongsToTab = draft => draft.key.startsWith(tabPrefix + ':');

    function showDrafts(preserveSelection = false) {
        const previous = selected();
        choices = readDrafts(key).filter(draft => !belongsToTab(draft));
        if (preserveSelection && choices.length && previous && !choices.some(draft => draft.revision === previous.revision)) {
            choices.push(previous);
        }
        picker.replaceChildren(...choices.map((draft, index) =>
            new Option(`Salinan ${index + 1} · ${format(draft)} WIB`, index)));
        const index = choices.findIndex(draft => draft.revision === previous?.revision);
        picker.selectedIndex = Math.max(0, index);
        picker.hidden = choices.length < 2;
        banner.hidden = choices.length === 0;
        updateNotice();
    }

    function captureBaseline() {
        if (!baseline && fields.every(field => !field.matches('[data-editor-field]') || field.hasAttribute('data-editor-ready'))) {
            baseline = JSON.stringify(snapshot());
        }
    }

    function writeDraft(storagePrefix, values, latest) {
        const version = Math.max(Date.now(), lastVersion + 1, (latest?.version ?? 0) + 1);
        const draft = { revision: newRevision(), version, savedAt: new Date().toISOString(), fields: values };
        const storageKey = storagePrefix + ':' + draft.revision;
        try {
            localStorage.setItem(storageKey, JSON.stringify(draft));
            lastVersion = version;
            return { ...draft, key: storageKey };
        } catch {
            showWarning('Draft tidak dapat disimpan di browser. Simpan perubahan sebelum meninggalkan halaman.');
            return null;
        }
    }

    function save() {
        clearTimeout(timer);
        if (!changed || !baseline) return;
        form.dispatchEvent(new CustomEvent('editor-sync'));
        const values = snapshot();
        const latest = readDrafts(key)[0];
        if (latest && latest.revision !== known && !belongsToTab(latest)) conflict();

        if (JSON.stringify(values) === baseline) {
            removeDraft(own);
            own = null;
        } else {
            const draft = writeDraft(tabPrefix, values, latest);
            if (!draft) return;
            removeDraft(own);
            own = draft;
        }
        known = readDrafts(key)[0]?.revision;
        changed = false;
        revision.value = own?.revision ?? '';
    }

    function schedule(event) {
        if (restoring || (event.type !== 'editor-dirty' && !fields.includes(event.target))) return;
        changed = true;
        clearTimeout(timer);
        timer = setTimeout(save, 2000);
    }

    function restore() {
        const draft = selected();
        if (!draft) return;
        const latest = readDrafts(key)[0];
        const stale = readDraft(draft.key)?.revision !== draft.revision;
        if (stale || (latest && latest.revision !== known && !belongsToTab(latest))) conflict();

        // Flush this tab's current work before applying another snapshot.
        save();
        if (changed) return;
        if (own && JSON.stringify(own.fields) !== JSON.stringify(draft.fields)
            && !writeDraft(key + ':' + newRevision(), own.fields, readDrafts(key)[0])) return;

        restoring = true;
        for (const field of fields) {
            const value = draft.fields[field.name];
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
        if (own && !changed && !stale && latest?.revision === draft.revision) removeDraft(draft);
        showDrafts();
        onRestore();
    }

    function discard() {
        const draft = selected();
        if (!draft) return;
        const latest = readDrafts(key)[0];
        if (readDraft(draft.key)?.revision !== draft.revision) {
            conflict();
            writeDraft(key + ':' + newRevision(), draft.fields, latest);
        } else if (latest && latest.revision !== known && !belongsToTab(latest)) {
            // The banner may still show the snapshot the user saw before the other tab wrote.
            conflict();
            known = latest.revision;
        } else {
            removeDraft(draft);
        }
        showDrafts();
    }

    function storageChanged(event) {
        if (event.storageArea !== localStorage
            || (event.key !== null && event.key !== key && !event.key.startsWith(key + ':'))) return;
        const latest = readDrafts(key)[0];
        if (latest?.revision !== known || selected()) {
            if (latest && latest.revision !== known) conflict();
            showDrafts(true);
        }
    }

    const events = [
        [form, 'editor-ready', captureBaseline],
        [form, 'input', schedule],
        [form, 'change', schedule],
        [form, 'editor-dirty', schedule],
        [picker, 'change', updateNotice],
        [banner.querySelector('[data-draft-restore]'), 'click', restore],
        [banner.querySelector('[data-draft-discard]'), 'click', discard],
        [window, 'storage', storageChanged],
        [window, 'pagehide', save],
        [window, 'pageshow', event => { if (event.persisted) showDrafts(); }],
    ];
    for (const [target, event, handler] of events) target.addEventListener(event, handler);
    captureBaseline();
    showDrafts();

    return {
        prepareSubmit() {
            save();
            const current = readDrafts(key)[0];
            const matchesForm = current && current.revision === known
                && JSON.stringify(current.fields) === JSON.stringify(snapshot());
            revision.value = own?.revision ?? (matchesForm ? current.revision : '');
        },
        destroy() {
            save();
            for (const [target, event, handler] of events) target.removeEventListener(event, handler);
        },
    };
}
