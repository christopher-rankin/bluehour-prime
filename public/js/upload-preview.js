(function () {
    const input = document.getElementById('upload-images-input');
    const folderInput = document.getElementById('upload-folder-input');
    const previewShell = document.getElementById('upload-selected-preview');
    const previewGrid = document.getElementById('upload-selected-grid');
    const summary = document.querySelector('[data-upload-selection-summary]');
    const modeFields = Array.from(document.querySelectorAll('[data-upload-filter-mode]'));
    const typeFields = Array.from(document.querySelectorAll('[data-upload-type-filter]'));
    const dateStartField = document.querySelector('[data-upload-date-start]');
    const dateEndField = document.querySelector('[data-upload-date-end]');
    const filterPanels = Array.from(document.querySelectorAll('[data-upload-filter-panel]'));
    const allowedExtensions = Array.from(new Set(typeFields.map(function (field) {
        return field instanceof HTMLInputElement ? field.value.toLowerCase() : '';
    }).filter(Boolean)));

    if (!input || !previewShell || !previewGrid || !summary) {
        return;
    }

    let activeObjectUrls = [];
    let folderEntries = [];
    let folderFiles = [];
    let activeSource = 'manual';

    function extensionOf(file) {
        const name = (file && typeof file.name === 'string') ? file.name : '';
        const parts = name.split('.');

        return parts.length > 1 ? parts.pop().toLowerCase() : '';
    }

    function isPreviewableImage(file) {
        const extension = extensionOf(file);
        const type = typeof file.type === 'string' ? file.type.toLowerCase() : '';

        return type.startsWith('image/')
            || ['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(extension);
    }

    function isUploadableFile(file) {
        return allowedExtensions.includes(extensionOf(file));
    }

    function selectedMode() {
        const checked = modeFields.find(function (field) {
            return field instanceof HTMLInputElement && field.checked;
        });

        return checked instanceof HTMLInputElement ? checked.value : 'all';
    }

    function selectedTypes() {
        return typeFields.reduce(function (types, field) {
            if (field instanceof HTMLInputElement && field.checked) {
                types.push(field.value.toLowerCase());
            }

            return types;
        }, []);
    }

    function normalizeDateValue(field) {
        if (!(field instanceof HTMLInputElement) || !field.value) {
            return null;
        }

        const value = new Date(field.value + 'T00:00:00');
        return Number.isFinite(value.getTime()) ? value : null;
    }

    function lastModifiedDate(file) {
        const value = Number(file && file.lastModified);
        if (!Number.isFinite(value) || value <= 0) {
            return null;
        }

        const date = new Date(value);
        return Number.isFinite(date.getTime()) ? date : null;
    }

    function setInputFiles(files) {
        const transfer = new DataTransfer();

        files.forEach(function (file) {
            transfer.items.add(file);
        });

        input.files = transfer.files;
    }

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

    function renderPreviews(files, details) {
        clearPreviews();

        if (files.length === 0) {
            previewShell.classList.add('hidden');
            if (details && typeof details.message === 'string') {
                summary.textContent = details.message;
            }
            return;
        }

        previewShell.classList.remove('hidden');

        files.forEach(function (file) {
            if (!isPreviewableImage(file)) {
                return;
            }

            const objectUrl = URL.createObjectURL(file);
            activeObjectUrls.push(objectUrl);
            previewGrid.appendChild(createCard(file, objectUrl));
        });

        if (details && typeof details.message === 'string') {
            summary.textContent = details.message;
        }
    }

    function syncFilterPanels() {
        const mode = selectedMode();

        filterPanels.forEach(function (panel) {
            if (!(panel instanceof HTMLElement)) {
                return;
            }

            panel.hidden = panel.dataset.uploadFilterPanel !== mode;
        });
    }

    function summaryMessage(details) {
        const matched = details.matchedCount || 0;
        const total = details.totalCount || 0;
        const previewable = details.previewableCount || 0;
        const skipped = details.skippedCount || 0;
        const ignored = details.ignoredCount || 0;

        if (activeSource !== 'folder') {
            return matched === 0
                ? 'Choose files directly or point to a folder to start.'
                : matched + ' file' + (matched === 1 ? '' : 's') + ' selected for upload.';
        }

        let message = matched + ' of ' + total + ' uploadable image file' + (total === 1 ? '' : 's') + ' match the current folder filter.';

        if (previewable !== matched) {
            const unsupported = matched - previewable;
            message += ' ' + unsupported + ' non-previewable file' + (unsupported === 1 ? '' : 's') + ' will still be submitted.';
        }

        if (skipped > 0) {
            message += ' ' + skipped + ' uploadable image file' + (skipped === 1 ? '' : 's') + ' did not match the current filter.';
        }

        if (ignored > 0) {
            message += ' ' + ignored + ' other folder item' + (ignored === 1 ? '' : 's') + ' were ignored because they are not supported image uploads.';
        }

        return message;
    }

    function applyFolderFilters() {
        if (folderEntries.length === 0) {
            setInputFiles([]);
            renderPreviews([], {
                message: 'Choose a folder to start filtering files for upload.',
            });
            return;
        }

        if (folderFiles.length === 0) {
            setInputFiles([]);
            renderPreviews([], {
                message: 'No supported image uploads were found in the selected folder.',
            });
            return;
        }

        const mode = selectedMode();
        const types = selectedTypes();
        const startDate = normalizeDateValue(dateStartField);
        const endDate = normalizeDateValue(dateEndField);
        let filteredFiles = folderFiles.slice();

        if (mode === 'types') {
            filteredFiles = filteredFiles.filter(function (file) {
                return types.includes(extensionOf(file));
            });
        }

        if (mode === 'dates') {
            filteredFiles = filteredFiles.filter(function (file) {
                const modified = lastModifiedDate(file);
                if (!(modified instanceof Date)) {
                    return false;
                }

                if (startDate instanceof Date && modified < startDate) {
                    return false;
                }

                if (endDate instanceof Date) {
                    const inclusiveEnd = new Date(endDate.getTime());
                    inclusiveEnd.setDate(inclusiveEnd.getDate() + 1);

                    if (modified >= inclusiveEnd) {
                        return false;
                    }
                }

                return true;
            });
        }

        setInputFiles(filteredFiles);

        const previewableFiles = filteredFiles.filter(isPreviewableImage);
        renderPreviews(previewableFiles, {
            message: summaryMessage({
                totalCount: folderFiles.length,
                matchedCount: filteredFiles.length,
                previewableCount: previewableFiles.length,
                skippedCount: Math.max(0, folderFiles.length - filteredFiles.length),
                ignoredCount: Math.max(0, folderEntries.length - folderFiles.length),
            }),
        });
    }

    function handleManualSelection() {
        activeSource = 'manual';
        folderEntries = [];
        folderFiles = [];

        if (folderInput instanceof HTMLInputElement) {
            folderInput.value = '';
        }

        syncFilterPanels();
        renderPreviews(Array.from(input.files || []).filter(isPreviewableImage), {
            message: summaryMessage({
                matchedCount: Array.from(input.files || []).length,
            }),
        });
    }

    function handleFolderSelection() {
        if (!(folderInput instanceof HTMLInputElement)) {
            return;
        }

        activeSource = 'folder';
        folderEntries = Array.from(folderInput.files || []);
        folderFiles = folderEntries.filter(isUploadableFile);
        syncFilterPanels();
        applyFolderFilters();
    }

    modeFields.forEach(function (field) {
        field.addEventListener('change', function () {
            syncFilterPanels();
            if (activeSource === 'folder') {
                applyFolderFilters();
            }
        });
    });

    typeFields.forEach(function (field) {
        field.addEventListener('change', function () {
            if (activeSource === 'folder' && selectedMode() === 'types') {
                applyFolderFilters();
            }
        });
    });

    [dateStartField, dateEndField].forEach(function (field) {
        if (!(field instanceof HTMLInputElement)) {
            return;
        }

        field.addEventListener('change', function () {
            if (activeSource === 'folder' && selectedMode() === 'dates') {
                applyFolderFilters();
            }
        });
    });

    input.addEventListener('change', handleManualSelection);
    if (folderInput instanceof HTMLInputElement) {
        folderInput.addEventListener('change', handleFolderSelection);
    }

    syncFilterPanels();
    renderPreviews([], {
        message: 'Choose files directly or point to a folder to start.',
    });
    window.addEventListener('beforeunload', clearPreviews);
})();
