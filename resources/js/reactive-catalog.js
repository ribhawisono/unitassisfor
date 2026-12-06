export default (config = {}) => ({
    pageName: config.pageName || 'page',
    section: config.section || '',
    loading: false,
    error: false,
    announcement: '',
    sequence: 0,
    controller: null,
    lastUrl: window.location.href,
    popHandler: null,

    init() {
        this.popHandler = () => {
            const url = new URL(window.location.href);
            this.syncForm(url);
            this.load(url, false);
        };

        window.addEventListener('popstate', this.popHandler);
    },

    submit(replaceSearch = false) {
        const url = new URL(window.location.href);

        for (const field of this.$refs.filters.elements) {
            if (!field.name || field.type === 'hidden' || field.type === 'submit') continue;
            if (field.value) url.searchParams.set(field.name, field.value);
            else url.searchParams.delete(field.name);
        }

        // A changed filter starts a fresh page while preserving unrelated schedule query fields.
        url.searchParams.delete(this.pageName);
        if (this.section && !url.hash) url.hash = this.section;
        this.load(url, replaceSearch ? 'replace' : 'push');
    },

    syncForm(url) {
        for (const field of this.$refs.filters.elements) {
            if (!field.name || field.type === 'hidden') continue;
            field.value = url.searchParams.get(field.name) ?? (field.name === 'sort' ? 'newest' : '');
        }
    },

    paginate(event) {
        const link = event.target.closest('a');
        if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        const url = new URL(link.href);
        if (url.origin !== window.location.origin
            || url.pathname !== window.location.pathname
            || !url.searchParams.has(this.pageName)) return;

        event.preventDefault();

        // Module pagination links carry academic filters; keep other schedule controls in the URL too.
        if (this.section) {
            for (const [key, value] of new URL(window.location.href).searchParams) {
                if (!key.startsWith('module_')) url.searchParams.set(key, value);
            }
        }

        this.syncForm(url);
        this.load(url, 'push');
    },

    async load(url, historyMode) {
        this.controller?.abort();
        const requestId = ++this.sequence;
        this.controller = new AbortController();
        this.loading = true;
        this.error = false;
        this.lastUrl = url.href;

        if (historyMode && url.href !== window.location.href) {
            window.history[`${historyMode}State`]({ catalog: true }, '', url.href);
        }

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                signal: this.controller.signal,
            });

            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            const payload = await response.json();
            if (requestId !== this.sequence) return;

            if (url.searchParams.has(this.pageName) && url.searchParams.get(this.pageName) !== String(payload.pagination.page)) {
                url.searchParams.set(this.pageName, payload.pagination.page);
                window.history.replaceState(window.history.state, '', url.href);
                this.lastUrl = url.href;
            }
            this.$refs.results.innerHTML = payload.html;
            this.announcement = `${payload.pagination.total} hasil ditemukan, halaman ${payload.pagination.page} dari ${payload.pagination.last_page}.`;
        } catch (error) {
            if (error.name !== 'AbortError' && requestId === this.sequence) {
                this.error = true;
                this.announcement = 'Hasil gagal dimuat.';
            }
        } finally {
            if (requestId === this.sequence) this.loading = false;
        }
    },

    retry() {
        this.load(new URL(this.lastUrl), '');
    },

    destroy() {
        this.controller?.abort();
        window.removeEventListener('popstate', this.popHandler);
    },
});
