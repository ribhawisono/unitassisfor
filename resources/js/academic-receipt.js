const blue = {
    mat: '#F8FAFC', card: '#FFFFFF', border: '#E2E8F0', header: '#334EAC', ink: '#FFFFFF',
    primary: '#0F172A', secondary: '#475569', muted: '#64748B', badge: '#EEF2FF', accent: '#334EAC',
};
const themes = {
    biru: blue,
    putih: { ...blue, mat: '#F1F5F9', border: '#CBD5E1', header: '#F8FAFC', ink: '#0F172A', badge: '#F1F5F9', accent: '#1E293B' },
    hitam: { mat: '#060911', card: '#111827', border: '#1F2937', header: '#090D16', ink: '#F8FAFC', primary: '#F1F5F9', secondary: '#CBD5E1', muted: '#94A3B8', badge: '#1E293B', accent: '#93C5FD' },
    hijau: { ...blue, header: '#166534', badge: '#DCFCE7', accent: '#166534' },
    pink: { ...blue, header: '#BE185D', badge: '#FCE7F3', accent: '#BE185D' },
};
const join = parts => parts.filter(Boolean).join(' · ');
const group = (label, rows) => ({ label, rows });
const slug = text => text.toLowerCase().normalize('NFKD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');

export function scheduleReceipt(state, year) {
    const { kelas, semester, mode } = state;
    const groups = state.grupkan(state.aktif?.[mode] || []).map(day => group(day.hari, day.items.map(item => ({
        title: item.mata_kuliah,
        details: [join([item.mulai + '–' + item.selesai, item.ruang || (mode === 'praktikum' && 'Lab Komputer'), item.sks && item.sks + ' SKS']), item.dosen,
            ...state.tanggalGrup(item).filter(g => g.tanggal.length).map(g => g.nama + ' · ' + g.tanggal.map(t => t.label).join(', '))],
    }))));
    if (!kelas || !groups.length) return null;
    const category = mode === 'praktikum' ? 'Jadwal Praktikum' : 'Jadwal Kuliah';
    return { category, title: category + ' Kelas ' + kelas, filename: category + ' ' + kelas,
        subtitle: join([/^R\d/i.test(kelas) && 'Reguler', 'Semester ' + semester, year && 'TA ' + year]),
        params: { tab: 'jadwal', kelas, semester, ...(mode === 'praktikum' && { mode }) }, groups };
}

export function examReceipt(state) {
    const { jenis, kelas, semester } = state;
    const rows = state.rowsFor(kelas).filter(r => semester && String(r.semester) === String(semester));
    if (!rows.length) return null;
    return { category: 'Jadwal Ujian', title: 'Jadwal ' + jenis + ' Semester ' + semester,
        subtitle: join([kelas, state.catalog[jenis]?.period]), params: { tab: 'jadwal-ujian', jenis, kelas, semester },
        groups: [group('', rows.map(r => ({ title: r.course, details: [join([r.day, r.slot, r.code]), join([r.method, r.building, ...r.rooms])] })))] };
}

export function calendarReceipt(state, labels) {
    const { semester, year } = state;
    const groups = Object.entries(labels).filter(([key]) => semester === 'semua' || semester === key)
        .map(([key, label]) => group(label, state.rows.filter(r => r.year === year && r.semester === key)
            .map(r => ({ title: r.title, details: [r.date, r.description] })))).filter(g => g.rows.length);
    if (!groups.length) return null;
    return { category: 'Kalender Akademik', title: 'Kalender Akademik ' + year, subtitle: labels[semester],
        params: { tab: 'kalender-akademik', tahun: year, paritas: semester }, groups, notes: state.notes };
}

export function curriculumReceipts(catalog, selected) {
    const unit = catalog.find(s => String(s.semester) === String(selected));
    if (!unit) return {};
    const params = { tab: 'kurikulum', module_semester: selected };
    const subtitle = 'Semester ' + selected;
    const rows = unit.courses.map(c => ({ title: c.name, details: [join([c.code, c.total_sks + ' SKS',
        ...['teori', 'praktikum', 'praktek'].filter(k => Number(c[k])).map(k => c[k] + ' SKS ' + k)])] }));
    return {
        curriculum: rows.length && { category: 'Kurikulum', title: 'Kurikulum ' + subtitle, subtitle: rows.length + ' mata kuliah', params, groups: [group('', rows)] },
        material: unit.has_module && { category: 'Materi Kuliah', title: 'Materi Kuliah ' + subtitle, subtitle: 'Modul perkuliahan', params,
            groups: [group('', [{ title: 'Modul Perkuliahan ' + subtitle, details: [unit.module_url] }]), ...(rows.length ? [group('Mata kuliah', rows)] : [])] },
    };
}

// Measure with the very same font and wrapping used to draw. Split overlong URLs too.
function wrap(ctx, value, width) {
    const lines = [];
    let line = '';
    for (const word of String(value).trim().split(/\s+/)) {
        const candidate = line ? line + ' ' + word : word;
        if (ctx.measureText(candidate).width <= width) { line = candidate; continue; }
        if (line) lines.push(line);
        line = '';
        for (const char of word) {
            if (ctx.measureText(line + char).width > width) { lines.push(line); line = ''; }
            line += char;
        }
    }
    if (line) lines.push(line);
    return lines;
}

async function render(receipt, theme) {
    await document.fonts.load('700 32px "Plus Jakarta Sans"');
    await document.fonts.ready;
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');
    const palette = themes[theme];
    const commands = [];
    let y = 84;
    function text(value, size, weight, color, x = 84) {
        if (!value) return;
        const font = weight + ' ' + size + 'px "Plus Jakarta Sans"';
        ctx.font = font;
        for (const line of wrap(ctx, value, 1080 - 84 - x)) {
            const top = y;
            commands.push(() => {
                ctx.font = font; ctx.fillStyle = color; ctx.textBaseline = 'top';
                ctx.fillText(line, x, top);
            });
            y += Math.ceil(size * 1.45);
        }
    }
    function rule(dashed = false) {
        const top = y;
        commands.push(() => {
            ctx.strokeStyle = palette.border; ctx.lineWidth = 2; ctx.setLineDash(dashed ? [9, 8] : []);
            ctx.beginPath(); ctx.moveTo(84, top); ctx.lineTo(996, top); ctx.stroke(); ctx.setLineDash([]);
        });
    }
    function box(x, top, width, height, radius, fill) {
        ctx.beginPath(); ctx.roundRect(x, top, width, height, radius); ctx.fillStyle = fill; ctx.fill();
    }
    text('UNITAS SISTEM INFORMASI', 23, 800, palette.ink);
    y += 26;
    const category = receipt.category.toUpperCase();
    ctx.font = '700 18px "Plus Jakarta Sans"';
    const badgeTop = y, badgeWidth = ctx.measureText(category).width + 36;
    commands.push(() => box(84, badgeTop, badgeWidth, 42, 21, palette.badge));
    y += 9;
    text(category, 18, 700, palette.accent, 102);
    y += 25;
    text(receipt.title, 50, 800, palette.ink);
    text(receipt.subtitle, 26, 500, palette.ink);
    const headerEnd = y + 34;
    y = headerEnd + 30;
    for (const section of receipt.groups) {
        if (section.label) { y += 14; text(section.label.toUpperCase(), 24, 800, palette.accent); }
        section.rows.forEach((row, i) => {
            if (i) rule();
            y += 16;
            text(row.title, 32, 700, palette.primary);
            row.details.forEach(detail => text(detail, 24, 500, palette.secondary));
            y += 16;
        });
    }
    for (const note of receipt.notes || []) { y += 12; text(note, 22, 500, palette.secondary); }
    y += 16; rule(true); y += 24;
    const now = new Date();
    const format = options => new Intl.DateTimeFormat('id-ID', { ...options, timeZone: 'Asia/Jakarta' }).format(now);
    text('Diunduh pada ' + format({ day: '2-digit', month: 'short', year: 'numeric' }) + ', ' +
        format({ hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).replace('.', ':') + ' WIB', 21, 600, palette.muted);
    const source = new URL(window.location.pathname, window.location.origin);
    source.search = new URLSearchParams(receipt.params);
    text(source.href, 21, 500, palette.secondary);

    const bottom = y + 32;
    canvas.width = 2160;
    canvas.height = (bottom + 40) * 2;
    ctx.scale(2, 2);
    ctx.fillStyle = palette.mat; ctx.fillRect(0, 0, 1080, bottom + 40);
    box(40, 40, 1000, bottom - 40, 24, palette.card);
    ctx.strokeStyle = palette.border; ctx.lineWidth = 2; ctx.stroke();
    box(41, 41, 998, headerEnd - 41, [23, 23, 0, 0], palette.header);
    ctx.fillStyle = palette.border; ctx.fillRect(41, headerEnd, 998, 1);
    commands.forEach(draw => draw());
    return new Promise((resolve, reject) => canvas.toBlob(blob => blob ? resolve(blob) : reject(new Error('PNG')), 'image/png'));
}

export function receiptPreview() {
    return {
        receipt: null, theme: 'biru', url: '', error: '', sequence: 0,
        async open(receipt) {
            this.receipt = receipt;
            this.$refs.dialog.showModal();
            await this.selectTheme('biru');
        },
        clear() {
            this.sequence++;
            if (this.url) URL.revokeObjectURL(this.url);
            this.url = '';
        },
        async selectTheme(theme) {
            this.clear();
            this.theme = theme; this.error = '';
            const sequence = this.sequence;
            try {
                const blob = await render(this.receipt, theme);
                if (sequence === this.sequence) this.url = URL.createObjectURL(blob);
            } catch {
                if (sequence === this.sequence) this.error = 'Gambar gagal dibuat. Coba pilih tema lagi.';
            }
        },
        save() {
            if (!this.url) return;
            const a = document.createElement('a');
            a.href = this.url;
            a.download = slug(this.receipt.filename || this.receipt.title) + '-' + this.theme + '-unitas-si.png';
            a.click();
        },
    };
}
