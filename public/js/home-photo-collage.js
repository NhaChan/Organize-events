document.querySelectorAll('[data-photo-collage]').forEach(collage => {
    const photos = JSON.parse(collage.querySelector('[data-collage-photos]').textContent);
    const tiles = Array.from(collage.querySelectorAll('[data-collage-tile]'));
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    if (photos.length < 2) return;
    let cursor = 0;
    let changing = false;
    let inView = !('IntersectionObserver' in window);
    const observer = 'IntersectionObserver' in window
        ? new IntersectionObserver(entries => { inView = entries.some(entry => entry.isIntersecting); }, {rootMargin: '200px'})
        : null;
    observer?.observe(collage);

    const applyPhoto = (tile, index) => {
        const photo = photos[index];
        const image = tile.querySelector('img');
        tile.dataset.photoIndex = String(index);
        tile.href = photo.href;
        image.src = photo.src;
        image.alt = photo.alt;
        image.style.objectFit = photo.fit;
        image.style.objectPosition = `center ${photo.position}%`;
        image.animate?.([{opacity: .25}, {opacity: 1}], {duration: 650, easing: 'ease-out'});
    };

    const timer = setInterval(async () => {
        if (changing || !inView || document.hidden || motion.matches || collage.contains(document.activeElement)) return;
        const tile = tiles[cursor % tiles.length];
        const visible = tiles.map(item => Number(item.dataset.photoIndex));
        const available = photos.map((_, index) => index).filter(index => !visible.includes(index));
        const next = available.length ? available[Math.floor(Math.random() * available.length)] : visible[(cursor + 1) % tiles.length];
        changing = true;
        try {
            const preload = new Image();
            preload.src = photos[next].src;
            await preload.decode();
            if (!inView || document.hidden || motion.matches || collage.contains(document.activeElement)) return;
            // With a small library, swap two tiles to keep every visible photo unique.
            if (!available.length) {
                const other = tiles.find(item => Number(item.dataset.photoIndex) === next);
                applyPhoto(other, Number(tile.dataset.photoIndex));
            }
            applyPhoto(tile, next);
            cursor = (cursor + 1) % tiles.length;
        } catch {
            // Preserve the current image if the replacement cannot be loaded.
        } finally {
            changing = false;
        }
    }, 5000);
    window.addEventListener('pagehide', event => {
        if (!event.persisted) { clearInterval(timer); observer?.disconnect(); }
    });
});
