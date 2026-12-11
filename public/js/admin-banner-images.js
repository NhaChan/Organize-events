const bannerUploadForm = document.querySelector('[data-banner-upload-form]');
if (bannerUploadForm) {
    const input = bannerUploadForm.querySelector('[data-banner-images-file]');
    const previews = bannerUploadForm.querySelector('[data-banner-previews]');
    const status = bannerUploadForm.querySelector('[data-banner-upload-status]');
    const submit = bannerUploadForm.querySelector('[data-banner-upload-submit]');
    const submitLabel = submit.textContent;
    let urls = [];
    input.addEventListener('change', () => {
        urls.forEach(url => URL.revokeObjectURL(url));
        urls = [];
        previews.replaceChildren();
        status.textContent = '';
        const files = Array.from(input.files);
        input.setCustomValidity('');
        if (files.length > 5) input.setCustomValidity('Mỗi lần được tải tối đa 5 ảnh.');
        else if (files.some(file => file.size > 4 * 1024 * 1024)) input.setCustomValidity('Mỗi ảnh không được vượt quá 4 MB.');
        else if (files.some(file => !['image/jpeg', 'image/png', 'image/webp'].includes(file.type))) input.setCustomValidity('Vui lòng chọn ảnh JPG, PNG hoặc WebP.');
        if (!input.checkValidity()) { input.reportValidity(); return; }
        files.forEach(file => {
            const img = new Image();
            const url = URL.createObjectURL(file);
            urls.push(url);
            img.src = url;
            img.alt = file.name;
            previews.appendChild(img);
        });
        if (files.length) status.textContent = `Đã chọn ${files.length} ảnh. Bấm thêm để lưu lên trang chủ.`;
    });
    bannerUploadForm.addEventListener('submit', () => {
        submit.disabled = true;
        submit.textContent = 'Đang tải ảnh lên…';
        status.textContent = 'Vui lòng giữ trang mở cho đến khi lưu xong.';
    });
    window.addEventListener('pagehide', event => { if (!event.persisted) urls.forEach(url => URL.revokeObjectURL(url)); });
    window.addEventListener('pageshow', () => { submit.disabled = false; submit.textContent = submitLabel; });
}
const bannerList = document.querySelector('[data-banner-list]');
if (bannerList) {
    const updatePositions = () => {
        const rows = Array.from(bannerList.querySelectorAll('[data-banner-row]'));
        rows.forEach((row, index) => {
            row.querySelector('[data-banner-number]').textContent = index + 1;
            row.querySelector('[data-banner-move="up"]').disabled = index === 0;
            row.querySelector('[data-banner-move="down"]').disabled = index === rows.length - 1;
        });
    };
    bannerList.addEventListener('click', event => {
        const button = event.target.closest('[data-banner-move]');
        if (!button) return;
        const row = button.closest('[data-banner-row]');
        if (button.dataset.bannerMove === 'up' && row.previousElementSibling) bannerList.insertBefore(row, row.previousElementSibling);
        else if (button.dataset.bannerMove === 'down' && row.nextElementSibling) bannerList.insertBefore(row.nextElementSibling, row);
        updatePositions();
        button.focus();
    });
}
