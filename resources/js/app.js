import './bootstrap';

/*
 * @mention autocomplete for answer / reply boxes (Livewire bundles Alpine).
 * The Livewire component must expose searchMembers(term).
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('mentionBox', () => ({
        results: [],
        open: false,
        active: 0,
        start: null,
        seq: 0,

        async onInput() {
            const el = this.$refs.input;
            const before = el.value.slice(0, el.selectionStart);
            const match = /(^|[^\w@/])@([A-Za-z0-9_.]{1,30})$/.exec(before);

            if (!match) {
                this.close();
                return;
            }

            this.start = el.selectionStart - match[2].length;
            const seq = ++this.seq;
            const results = await this.$wire.searchMembers(match[2]);

            if (seq !== this.seq) return; // a newer keystroke won

            this.results = results;
            this.active = 0;
            this.open = results.length > 0;
        },

        onKeydown(event) {
            if (!this.open) return;

            if (event.key === 'ArrowDown') {
                event.preventDefault();
                this.active = (this.active + 1) % this.results.length;
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                this.active = (this.active - 1 + this.results.length) % this.results.length;
            } else if (event.key === 'Enter' || event.key === 'Tab') {
                event.preventDefault();
                this.pick(this.results[this.active]);
            } else if (event.key === 'Escape') {
                this.close();
            }
        },

        pick(user) {
            const el = this.$refs.input;
            const end = el.selectionStart;
            const insert = user.username + ' ';

            el.value = el.value.slice(0, this.start) + insert + el.value.slice(end);
            el.dispatchEvent(new Event('input', { bubbles: true }));

            const caret = this.start + insert.length;
            el.focus();
            el.setSelectionRange(caret, caret);
            this.close();
        },

        close() {
            this.open = false;
            this.results = [];
        },
    }));
});
