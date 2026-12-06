import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

test('semester choices and results follow the active exam and class', () => {
    const blade = readFileSync(new URL('../../resources/views/partials/exam-schedules.blade.php', import.meta.url), 'utf8');
    const expression = blade.match(/x-data="([^"]+)"/s)[1].replace(/@js\(\$exam\w+\)/g, 'null');
    const state = Function('return (' + expression + ')')();
    const row = (semester, kelas = 'Reguler') => ({semester, kelas, course: 'Course', code: 'K'});
    state.catalog = {UTS: {rows: [row(7), row(1), row(3, 'Sore')]}, UAS: {rows: [row(2)]}};
    Object.assign(state, {jenis: 'UTS', kelas: 'Reguler'});
    const watchers = {};
    state.$watch = (key, callback) => { watchers[key] = callback; };
    state.init();
    assert.deepEqual(state.semesters, [1, 7]);
    state.semester = '7';
    assert.deepEqual(state.visibleRows, [row(7)]);
    state.kelas = 'Sore';
    watchers.kelas();
    assert.deepEqual(state.visibleRows, [row(3, 'Sore')]);
    state.semester = '3';
    state.jenis = 'UAS';
    watchers.jenis();
    assert.equal(state.semester, '');
    state.kelas = 'Reguler';
    assert.deepEqual(state.semesters, [2]);
});
