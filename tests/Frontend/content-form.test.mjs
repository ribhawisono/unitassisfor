import test from 'node:test';
import assert from 'node:assert/strict';
import contentForm from '../../resources/js/content-form.js';

// These tests exercise state transitions without launching a browser or installing test packages.
globalThis.window = new EventTarget();

test('uploads block submit and emit an actionable toast', () => {
    const form = contentForm();
    form.uploads = 1;
    const submit = new Event('submit', { cancelable: true });
    let toast;
    window.addEventListener('toast', event => { toast = event.detail; }, { once: true });
    form.handleSubmit(submit);
    assert.equal(submit.defaultPrevented, true);
    assert.equal(form.submitting, false);
    assert.equal(toast.type, 'warning');
});

test('first submit synchronizes editors; a second submission is blocked', () => {
    const form = contentForm();
    form.$el = new EventTarget();
    let syncs = 0;
    form.$el.addEventListener('editor-sync', () => syncs++);
    const first = new Event('submit', { cancelable: true });
    form.handleSubmit(first);
    assert.equal(first.defaultPrevented, false);
    assert.equal(form.submitting, true);
    const second = new Event('submit', { cancelable: true });
    form.handleSubmit(second);
    assert.equal(second.defaultPrevented, true);
    assert.equal(syncs, 1);
});

test('unsaved-change warning respects clean, dirty, uploading and submitted states', () => {
    const form = contentForm();
    const warning = () => { let blocked = false; form.guardLeave({ preventDefault() { blocked = true; } }); return blocked; };
    assert.equal(warning(), false);
    form.dirty = true;
    assert.equal(warning(), true);
    form.submitting = true;
    assert.equal(warning(), false);
    form.submitting = false; form.dirty = false; form.uploads = 1;
    assert.equal(warning(), true);
});

test('editor initialization does not mark the form dirty but field edits do', () => {
    const form = contentForm();
    form.changed({ target: { matches: () => true } });
    assert.equal(form.dirty, false);
    form.changed({ target: { matches: () => false } });
    assert.equal(form.dirty, true);
});
