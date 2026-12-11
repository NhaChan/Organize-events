const serviceUpload = document.querySelector('[data-service-video-upload]');
if (serviceUpload) {
    const file = serviceUpload.querySelector('[data-service-video-file]');
    const preview = serviceUpload.querySelector('[data-service-video-upload-preview]');
    const submit = serviceUpload.querySelector('[data-service-video-upload-submit]');
    const status = serviceUpload.querySelector('[data-service-video-upload-status]');
    let videoUrl;
    file.addEventListener('change', () => {
        file.setCustomValidity('');
        preview.pause();
        preview.removeAttribute('src');
        preview.load();
        preview.hidden = true;
        if (videoUrl) URL.revokeObjectURL(videoUrl);
        const selected = file.files[0];
        if (!selected) return;
        if (selected.size > 15 * 1024 * 1024) file.setCustomValidity('Video không được vượt quá 15 MB.');
        else if (!/\.(mp4|webm)$/i.test(selected.name)) file.setCustomValidity('Vui lòng chọn video MP4 hoặc WebM.');
        if (!file.checkValidity()) { file.reportValidity(); return; }
        videoUrl = URL.createObjectURL(selected);
        preview.src = videoUrl;
        preview.hidden = false;
    });
    serviceUpload.addEventListener('submit', () => {
        submit.disabled = true;
        submit.textContent = 'Đang tải video lên…';
        status.textContent = 'Vui lòng giữ trang mở cho đến khi lưu xong.';
    });
    window.addEventListener('pageshow', () => { submit.disabled = false; submit.textContent = 'Thêm video'; });
    window.addEventListener('pagehide', event => {
        if (!event.persisted) {
            if (videoUrl) URL.revokeObjectURL(videoUrl);
        }
    });
}
