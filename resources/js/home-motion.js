const HERO_SPEED = 0.18;

export default () => {
    const home = document.querySelector('[data-home]');

    if (!home || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    revealOnScroll(home);
    heroParallax(home.querySelector('[data-hero]'));
};

function revealOnScroll(home) {
    const items = [...home.querySelectorAll('[data-reveal]')].flatMap((group) => {
        const selector = group.dataset.reveal;

        return selector ? [...group.querySelectorAll(selector)] : [group];
    });

    const observer = new IntersectionObserver((entries) => {
        entries.filter((entry) => entry.isIntersecting).forEach(({ target }, index) => {
            observer.unobserve(target);
            target.removeAttribute('data-waiting');
            target.animate(
                [{ opacity: 0, transform: 'translateY(32px)' }, { opacity: 1, transform: 'none' }],
                { duration: 900, delay: Math.min(index, 5) * 90, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', fill: 'backwards' },
            );
        });
    }, { rootMargin: '0px 0px -10% 0px' });

    // Yang sudah terlihat saat halaman dibuka tidak disembunyikan, supaya tidak berkedip.
    items.filter((item) => item.getBoundingClientRect().top > window.innerHeight).forEach((item) => {
        item.setAttribute('data-waiting', '');
        observer.observe(item);
    });
}

function heroParallax(hero) {
    const image = hero.querySelector('img');
    const text = hero.querySelector('[data-hero-text]');
    let ticking = false;

    const update = () => {
        ticking = false;
        const y = Math.min(Math.max(window.scrollY, 0), hero.offsetHeight);

        image.style.transform = `translateY(${y * HERO_SPEED}px)`;
        text.style.opacity = 1 - (y / hero.offsetHeight) * 0.8;
    };

    window.addEventListener('scroll', () => {
        if (!ticking) {
            ticking = true;
            requestAnimationFrame(update);
        }
    }, { passive: true });

    update();
}
