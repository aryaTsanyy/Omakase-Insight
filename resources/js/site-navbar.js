// Navbar customer: transparan di paling atas, hilang saat gulir turun, muncul saat gulir naik.
const TOP_OFFSET = 8;
const HIDE_AFTER = 96;
const MIN_DELTA = 6; // supaya navbar tidak berkedip

export default () => ({
    open: false,
    solid: false,
    hidden: false,
    lastY: 0,
    ticking: false,

    init() {
        this.lastY = this.scrollY();
        this.solid = this.lastY > TOP_OFFSET;
    },

    onScroll() {
        if (this.ticking) {
            return;
        }

        this.ticking = true;
        requestAnimationFrame(() => {
            this.update();
            this.ticking = false;
        });
    },

    update() {
        const y = this.scrollY();
        const delta = y - this.lastY;

        this.solid = y > TOP_OFFSET;

        if (this.open || y <= TOP_OFFSET || this.$root.querySelector(':focus-visible')) {
            this.hidden = false;
            this.lastY = y;

            return;
        }

        if (Math.abs(delta) < MIN_DELTA) {
            return;
        }

        this.hidden = delta > 0 && y > HIDE_AFTER;
        this.lastY = y;
    },

    // Dibatasi supaya efek pantulan iOS tidak terbaca sebagai gulir.
    scrollY() {
        const max = document.documentElement.scrollHeight - window.innerHeight;

        return Math.min(Math.max(window.scrollY, 0), Math.max(max, 0));
    },
});
