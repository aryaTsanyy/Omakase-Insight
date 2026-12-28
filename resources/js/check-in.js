const isPlainClick = (event) => event.button === 0 && ! (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey);
const isEditable = (element) => element.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(element.tagName);
const hasOpenDialog = () => [...document.querySelectorAll('[role="dialog"]')].some((dialog) => dialog.getClientRects().length > 0);

async function refreshLiveSections() {
    const sections = document.querySelectorAll('[data-live]');
    if (! sections.length) {
        return;
    }

    const response = await fetch(location.href);
    const page = new DOMParser().parseFromString(await response.text(), 'text/html');

    sections.forEach((section) => {
        const fresh = page.querySelector(`[data-live="${section.dataset.live}"]`);
        if (fresh) {
            section.replaceWith(fresh);
        }
    });
}

export default (url) => ({
    busy: false,
    opener: null,

    init() {
        const open = () => this.$dispatch('open-modal', 'check-in');

        document.addEventListener('click', (event) => {
            if (event.target.closest('a[data-check-in]') && isPlainClick(event)) {
                event.preventDefault();
                open();
            }
        });

        document.addEventListener('keydown', (event) => {
            const isShortcut = event.key.toLowerCase() === 'c' && ! (event.metaKey || event.ctrlKey || event.altKey || event.repeat);
            if (isShortcut && ! isEditable(event.target) && ! hasOpenDialog()) {
                event.preventDefault();
                open();
            }
        });
    },

    get input() {
        return this.$root.querySelector('[name="code"]');
    },

    opened() {
        this.opener = document.activeElement;
        this.input.value = '';
        this.load(url);
    },

    closed() {
        this.opener?.focus({ preventScroll: true });
    },

    follow(event) {
        const link = event.target.closest('a');
        if (! link || link.pathname !== new URL(url).pathname || ! isPlainClick(event)) {
            return;
        }

        event.preventDefault();
        this.input.value = new URL(link.href).searchParams.get('code') ?? '';
        this.load(link.href);
    },

    submit({ target: form, submitter }) {
        const data = new FormData(form, submitter);

        return form.method === 'get'
            ? this.load(`${url}?${new URLSearchParams(data)}`)
            : this.load(form.action, { method: 'POST', body: data });
    },

    async load(target, options = {}) {
        if (this.busy) {
            return;
        }
        this.busy = true;

        try {
            const response = await fetch(target, { ...options, headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' } });

            // Sesi login atau PIN habis: lanjutkan di halaman yang diminta server.
            if (response.status === 419 || (response.ok && ! response.url.startsWith(url))) {
                location.assign(response.ok ? response.url : location.href);
                return;
            }
            if (! response.ok) {
                throw new Error(response.statusText);
            }

            this.render(await response.text());
            if (options.method === 'POST') {
                refreshLiveSections();
            }
        } catch {
            this.render('<p class="text-sm text-danger" role="alert">Gagal memuat. Periksa koneksi, lalu coba lagi.</p>');
        } finally {
            this.busy = false;
        }

        this.input.setAttribute('aria-invalid', this.$refs.result.querySelector('[role="alert"]') !== null);
        const confirm = this.$refs.result.querySelector('button[name="settle"]');
        (confirm ?? this.input).focus({ preventScroll: true });
        if (! confirm) {
            this.input.select();
        }
    },

    render(html) {
        const { result } = this.$refs;
        const before = result.offsetHeight;
        result.innerHTML = html;

        if (! matchMedia('(prefers-reduced-motion: reduce)').matches) {
            result.animate(
                [{ height: `${before}px`, opacity: 0 }, { height: `${result.offsetHeight}px`, opacity: 1 }],
                { duration: 300, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' },
            );
        }
    },
});
