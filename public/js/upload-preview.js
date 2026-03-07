(function () {
    const input = document.getElementById('upload-images-input');
    const previewShell = document.getElementById('upload-selected-preview');
    const previewGrid = document.getElementById('upload-selected-grid');

    if (!input || !previewShell || !previewGrid) {
        return;
    }

    let activeObjectUrls = [];

    function clearPreviews() {
        activeObjectUrls.forEach(function (url) {
            URL.revokeObjectURL(url);
        });
        activeObjectUrls = [];
        previewGrid.innerHTML = '';
    }

    function formatFileSize(bytes) {
        if (!Number.isFinite(bytes) || bytes <= 0) {
            return '0 B';
        }

        const units = ['B', 'KB', 'MB', 'GB'];
        let value = bytes;
        let unitIndex = 0;
        while (value >= 1024 && unitIndex < units.length - 1) {
            value /= 1024;
            unitIndex += 1;
        }

        const rounded = value >= 10 ? Math.round(value) : Math.round(value * 10) / 10;
        return String(rounded) + ' ' + units[unitIndex];
    }

    function createCard(file, objectUrl) {
        const card = document.createElement('article');
        card.className = 'recent-upload-card upload-selected-card';

        const thumbLink = document.createElement('span');
        thumbLink.className = 'recent-upload-thumb-link upload-selected-thumb-link';

        const thumb = document.createElement('img');
        thumb.className = 'recent-upload-thumb upload-selected-thumb';
        thumb.src = objectUrl;
        thumb.alt = file.name;

        const hoverPreview = document.createElement('span');
        hoverPreview.className = 'recent-upload-hover-preview upload-selected-hover-preview';
        hoverPreview.setAttribute('aria-hidden', 'true');

        const hoverImage = document.createElement('img');
        hoverImage.src = objectUrl;
        hoverImage.alt = file.name + ' full preview';
        hoverPreview.appendChild(hoverImage);

        thumbLink.append(thumb, hoverPreview);

        const body = document.createElement('div');
        body.className = 'recent-upload-body upload-selected-body';

        const title = document.createElement('h3');
        title.className = 'recent-upload-title';
        title.title = file.name;

        const titleText = document.createElement('span');
        titleText.textContent = file.name;
        title.appendChild(titleText);

        const meta = document.createElement('p');
        meta.className = 'meta';
        meta.textContent = formatFileSize(file.size);

        thumb.addEventListener('load', function () {
            if (thumb.naturalWidth > 0 && thumb.naturalHeight > 0) {
                meta.textContent = thumb.naturalWidth + 'x' + thumb.naturalHeight + ' · ' + formatFileSize(file.size);
            }
        });

        body.append(title, meta);
        card.append(thumbLink, body);

        return card;
    }

    function renderPreviews() {
        clearPreviews();

        const files = Array.from(input.files || []);
        if (files.length === 0) {
            previewShell.classList.add('hidden');
            return;
        }

        previewShell.classList.remove('hidden');

        files.forEach(function (file) {
            if (!file.type.startsWith('image/')) {
                return;
            }

            const objectUrl = URL.createObjectURL(file);
            activeObjectUrls.push(objectUrl);
            previewGrid.appendChild(createCard(file, objectUrl));
        });
    }

    input.addEventListener('change', renderPreviews);
    window.addEventListener('beforeunload', clearPreviews);
})();
