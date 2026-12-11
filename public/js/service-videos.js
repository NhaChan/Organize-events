document.querySelectorAll('[data-service-videos]').forEach(section => {
    const dialog = section.querySelector('[data-service-video-modal]');
    const player = section.querySelector('[data-service-video-player]');
    const error = section.querySelector('[data-service-video-error]');
    let opener = null;
    const releaseVideo = () => {
        player.pause();
        player.removeAttribute('src');
        player.removeAttribute('poster');
        player.load();
    };
    section.querySelectorAll('[data-service-video-src]').forEach(button => {
        button.addEventListener('click', () => {
            opener = button;
            dialog.setAttribute('aria-label', button.dataset.serviceVideoTitle);
            player.setAttribute('aria-label', button.dataset.serviceVideoTitle);
            error.hidden = true;
            // The video URL is assigned only after a visitor explicitly opens a card.
            player.src = button.dataset.serviceVideoSrc;
            if (button.dataset.serviceVideoPoster) player.poster = button.dataset.serviceVideoPoster;
            dialog.showModal();
            document.documentElement.classList.add('service-video-open');
            const playback = player.play();
            playback?.catch(() => { /* Controls remain available when playback needs another tap. */ });
        });
    });
    section.querySelector('[data-service-video-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => { if (event.target === dialog) dialog.close(); });
    dialog.addEventListener('close', () => {
        releaseVideo();
        document.documentElement.classList.remove('service-video-open');
        opener?.focus({preventScroll: true});
    });
    player.addEventListener('error', () => { if (dialog.open && player.hasAttribute('src')) error.hidden = false; });
    window.addEventListener('pagehide', () => { player.pause(); });
});
