export default (state) => ({
    ...state,
    divisionSwitch: false,
    headerHeight: 0,
    observer: null,

    init() {
        const header = document.querySelector('header');
        if (header) {
            const measure = () => { this.headerHeight = header.getBoundingClientRect().height; };
            measure();
            this.observer = new ResizeObserver(measure);
            this.observer.observe(header);
        }
    },

    destroy() {
        this.observer?.disconnect();
    },

    selectDivision(id, button) {
        if (id === this.activeDiv) return;
        const anchor = this.$refs.divisionAnchor;
        const reset = id !== 'koordinator' && anchor.getBoundingClientRect().top < this.headerHeight;
        this.divisionSwitch = this.activeDiv !== 'koordinator' && id !== 'koordinator';
        this.activeDiv = id;
        if (reset) this.$nextTick(() => {
            if (id !== this.activeDiv) return;
            button.focus({ preventScroll: true });
            window.scrollTo({
                top: window.scrollY + anchor.getBoundingClientRect().top - this.headerHeight,
                behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth',
            });
        });
    },
});
