document.querySelectorAll('[data-product-gallery]').forEach(gallery => {
    const trigger = gallery.querySelector('[data-image-expand]');
    const main = gallery.querySelector('[data-product-main]');
    const dialog = gallery.querySelector('[data-image-lightbox]');
    if (!trigger || !main || !dialog) return;
    const image = dialog.querySelector('[data-lightbox-image]');
    const viewport = dialog.querySelector('[data-lightbox-viewport]');
    const zoom = dialog.querySelector('[data-lightbox-zoom]');
    const thumbs = Array.from(gallery.querySelectorAll('[data-product-src]'));
    let zoomed = false;
    let start = null;
    let dragged = false;
    const setZoom = value => {
        zoomed = value;
        viewport.classList.toggle('is-zoomed', value);
        zoom.setAttribute('aria-pressed', String(value));
        zoom.textContent = value ? 'Thu nhỏ' : 'Phóng to hơn';
        viewport.scrollTop = 0;
        viewport.scrollLeft = 0;
    };
    const sync = () => {
        image.src = main.src;
        image.alt = main.alt;
        const index = Math.max(0, thumbs.findIndex(thumb => thumb.classList.contains('active')));
        dialog.querySelector('[data-lightbox-caption]').textContent = `${index + 1} / ${thumbs.length || 1} · ${main.alt}`;
        setZoom(false);
    };
    const navigate = direction => {
        const index = Math.max(0, thumbs.findIndex(thumb => thumb.classList.contains('active')));
        if (thumbs.length > 1) thumbs[(index + direction + thumbs.length) % thumbs.length].click();
        sync();
    };
    trigger.addEventListener('pointerdown', event => { start = {x: event.clientX, y: event.clientY}; dragged = false; });
    trigger.addEventListener('pointermove', event => {
        if (start && Math.hypot(event.clientX - start.x, event.clientY - start.y) > 15) dragged = true;
    });
    trigger.addEventListener('pointerup', event => {
        if (start && Math.hypot(event.clientX - start.x, event.clientY - start.y) > 15) dragged = true;
        start = null;
    });
    trigger.addEventListener('pointercancel', () => { start = null; dragged = true; });
    trigger.addEventListener('click', event => {
        if (event.detail && dragged) { dragged = false; return; }
        sync();
        dialog.showModal();
        document.documentElement.classList.add('event-lightbox-open');
    });
    dialog.querySelector('[data-lightbox-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        document.documentElement.classList.remove('event-lightbox-open');
        setZoom(false);
        trigger.focus({preventScroll: true});
    });
    dialog.addEventListener('click', event => { if (event.target === dialog || event.target === viewport) dialog.close(); });
    dialog.querySelector('[data-lightbox-previous]')?.addEventListener('click', () => navigate(-1));
    dialog.querySelector('[data-lightbox-next]')?.addEventListener('click', () => navigate(1));
    zoom.addEventListener('click', () => setZoom(!zoomed));
    image.addEventListener('click', () => setZoom(!zoomed));
    dialog.addEventListener('keydown', event => {
        if (zoomed || !['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
        event.preventDefault();
        navigate(event.key === 'ArrowRight' ? 1 : -1);
    });
});
