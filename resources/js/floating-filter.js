// Draggable floating filter button (<x-floating-filter>). It snaps to the nearest
// left/right edge when dropped; the side and height are kept in localStorage and
// shared by every page. The panel opens towards the free side of the screen and
// becomes a bottom sheet on small screens. Default spot: top right.

const STORAGE_KEY = 'floating-filter-position-v2';
const SIZE = 52;          // button diameter (px), matches .floating-filter__button
const EDGE = 16;          // gap to the screen edge
const DRAG_THRESHOLD = 5; // px of movement before a press counts as a drag
const PANEL_WIDTH = 340;
const DEFAULT_TOP = 88;   // default position: top right, below the top bar

function readPosition() {
    try {
        const saved = JSON.parse(localStorage.getItem(STORAGE_KEY));
        if (saved && (saved.side === 'left' || saved.side === 'right') && typeof saved.ratio === 'number') {
            return saved;
        }
    } catch (e) { /* ignore broken storage */ }
    return null;
}

export function registerFloatingFilter(Alpine) {
    Alpine.data('floatingFilter', () => ({
        open: false,
        dragging: false,
        side: 'right',
        y: 0,
        dragX: 0,
        press: null,
        vw: window.innerWidth,
        vh: window.innerHeight,

        init() {
            const saved = readPosition();
            this.side = saved?.side ?? 'right';
            this.y = saved ? saved.ratio * window.innerHeight : this.defaultY();
            this.clamp();
            this.markSide();
            this.$watch('side', () => this.markSide());
        },

        // Lets CSS keep a gutter on that side so the button never covers page buttons.
        markSide() {
            document.body.dataset.floatingFilter = this.side;
        },

        // Top right, just below the top bar.
        defaultY() {
            return DEFAULT_TOP;
        },

        maxY() {
            return Math.max(EDGE, window.innerHeight - SIZE - EDGE);
        },

        clamp() {
            this.vw = window.innerWidth;
            this.vh = window.innerHeight;
            this.y = Math.min(Math.max(this.y, EDGE), this.maxY());
        },

        save() {
            try {
                localStorage.setItem(STORAGE_KEY, JSON.stringify({ side: this.side, ratio: this.y / window.innerHeight }));
            } catch (e) { /* storage may be unavailable */ }
        },

        // Objects, not strings: a string :style replaces the whole style attribute and
        // would wipe the display:none that x-show puts on the closed panel.
        get buttonStyle() {
            if (this.dragging) {
                return { left: `${this.dragX}px`, right: 'auto', top: `${this.y}px` };
            }
            return this.side === 'left'
                ? { left: `${EDGE}px`, right: 'auto', top: `${this.y}px` }
                : { right: `${EDGE}px`, left: 'auto', top: `${this.y}px` };
        },

        get panelStyle() {
            const none = { left: '', right: '', top: '', bottom: '', width: '', maxHeight: '' };
            if (this.vw < 640) return none; // bottom sheet, laid out by CSS

            const width = Math.min(PANEL_WIDTH, this.vw - 2 * EDGE);
            const style = { ...none, width: `${width}px`, [this.side]: `${EDGE + SIZE + 10}px` };
            const opensUp = this.y + SIZE / 2 > this.vh / 2;

            if (opensUp) {
                const bottom = Math.max(EDGE, this.vh - this.y - SIZE);
                return { ...style, bottom: `${bottom}px`, maxHeight: `${this.vh - bottom - EDGE}px` };
            }
            return { ...style, top: `${this.y}px`, maxHeight: `${this.vh - this.y - EDGE}px` };
        },

        toggle() {
            this.open = ! this.open;
        },

        close() {
            this.open = false;
        },

        down(event) {
            if (event.button !== 0) return;
            const rect = this.$refs.button.getBoundingClientRect();
            this.press = { x: event.clientX, y: event.clientY, offX: event.clientX - rect.left, offY: event.clientY - rect.top };
            this.$refs.button.setPointerCapture?.(event.pointerId);
        },

        move(event) {
            if (! this.press) return;
            if (! this.dragging && Math.hypot(event.clientX - this.press.x, event.clientY - this.press.y) < DRAG_THRESHOLD) return;

            this.dragging = true;
            this.dragX = Math.min(Math.max(event.clientX - this.press.offX, 0), window.innerWidth - SIZE);
            this.y = Math.min(Math.max(event.clientY - this.press.offY, EDGE), this.maxY());
        },

        up(event) {
            if (! this.press) return;
            this.press = null;
            if (this.$refs.button.hasPointerCapture?.(event.pointerId)) {
                this.$refs.button.releasePointerCapture(event.pointerId);
            }

            if (this.dragging) {
                this.side = this.dragX + SIZE / 2 < window.innerWidth / 2 ? 'left' : 'right';
                this.dragging = false;
                this.save();
                return;
            }
            if (event.type === 'pointerup') this.toggle();
        },

        reset() {
            this.side = 'right';
            this.y = this.defaultY();
            this.clamp();
            this.open = false;
            try { localStorage.removeItem(STORAGE_KEY); } catch (e) { /* ignore */ }
        },
    }));
}
