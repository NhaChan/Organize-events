document.querySelectorAll('[data-home-carousel]').forEach(carousel => {
    const photos = JSON.parse(carousel.querySelector('[data-banner-photos]').textContent);
    const tiles = Array.from(carousel.querySelectorAll('[data-banner-tile]'));
    if (photos.length < 2) return;
    const pause = carousel.querySelector('[data-carousel-pause]');
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let current = 0;
    let timer;
    let changing = false;
    let paused = motion.matches;
    let touching = false;
    let touchStart = null;
    let inView = !('IntersectionObserver' in window);
    const focusedPhoto = () => tiles.some(tile => tile.contains(document.activeElement));
    const schedule = () => {
        clearTimeout(timer);
        if (!paused && !touching && !changing && inView && !document.hidden && !focusedPhoto()) {
            timer = setTimeout(() => show(current + 1), 5000);
        }
    };
    const observer = 'IntersectionObserver' in window
        ? new IntersectionObserver(entries => { inView = entries.some(entry => entry.isIntersecting); schedule(); })
        : null;
    observer?.observe(carousel);

    const show = async index => {
        if (changing) return;
        clearTimeout(timer);
        changing = true;
        const next = (index + photos.length) % photos.length;
        const batch = tiles.map((_, i) => photos[(next + i) % photos.length]);
        try {
            await Promise.all(batch.map(async photo => {
                const image = new Image();
                image.src = photo.src;
                await image.decode();
            }));
            if (focusedPhoto()) return;
            tiles.forEach((tile, i) => {
                const image = tile.querySelector('img');
                if (batch[i].href) tile.href = batch[i].href;
                image.src = batch[i].src;
                image.alt = batch[i].alt;
                if (!motion.matches) image.animate?.([{opacity: .3}, {opacity: 1}], {duration: 650, easing: 'ease-out'});
            });
            current = next;
        } catch {
            // Keep the existing mosaic if a replacement image cannot load.
        } finally {
            changing = false;
            schedule();
        }
    };
    const updatePause = () => {
        pause.setAttribute('aria-pressed', String(paused));
        pause.setAttribute('aria-label', paused ? 'Tiếp tục chuyển ảnh' : 'Tạm dừng chuyển ảnh');
        pause.querySelector('[data-carousel-pause-icon]').textContent = paused ? '▶' : 'Ⅱ';
        schedule();
    };
    carousel.querySelector('[data-carousel-controls]').hidden = false;
    carousel.querySelector('[data-carousel-previous]').addEventListener('click', () => show(current - 1));
    carousel.querySelector('[data-carousel-next]').addEventListener('click', () => show(current + 1));
    pause.addEventListener('click', () => { paused = !paused; updatePause(); });
    carousel.addEventListener('focusin', schedule);
    carousel.addEventListener('focusout', () => setTimeout(schedule, 0));
    document.addEventListener('visibilitychange', schedule);
    motion.addEventListener('change', () => { paused = motion.matches; updatePause(); });
    carousel.addEventListener('keydown', event => {
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
        event.preventDefault();
        if (focusedPhoto()) carousel.focus();
        show(current + (event.key === 'ArrowRight' ? 1 : -1));
    });
    carousel.addEventListener('touchstart', event => {
        touching = true;
        touchStart = event.touches.length === 1 ? {x: event.touches[0].clientX, y: event.touches[0].clientY} : null;
        schedule();
    }, {passive: true});
    carousel.addEventListener('touchend', event => {
        touching = false;
        if (touchStart && event.changedTouches.length) {
            const dx = event.changedTouches[0].clientX - touchStart.x;
            const dy = event.changedTouches[0].clientY - touchStart.y;
            if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy)) show(current + (dx < 0 ? 1 : -1));
        }
        touchStart = null;
        schedule();
    }, {passive: true});
    carousel.addEventListener('touchcancel', () => { touching = false; touchStart = null; schedule(); }, {passive: true});
    window.addEventListener('pagehide', event => {
        if (!event.persisted) { clearTimeout(timer); observer?.disconnect(); }
    });
    updatePause();
});
