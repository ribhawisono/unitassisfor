export default (initial = []) => ({
    items: [], nextId: 0, timers: new Map(),
    init() { initial.forEach(item => this.add(item)); },
    add(detail) {
        if (!detail || typeof detail.message !== 'string' || !detail.message.trim()) return;
        const id = ++this.nextId;
        const type = ['success', 'warning', 'error'].includes(detail.type) ? detail.type : 'error';
        this.items.push({ id, type, message: detail.message });
        if (this.items.length > 4) this.remove(this.items[0].id);
        this.timers.set(id, setTimeout(() => this.remove(id), type === 'error' ? 12000 : 7000));
    },
    remove(id) { clearTimeout(this.timers.get(id)); this.timers.delete(id); this.items = this.items.filter(item => item.id !== id); },
    destroy() { this.timers.forEach(timer => clearTimeout(timer)); },
});
