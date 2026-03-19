(function () {
    const form = document.getElementById('upload-images-form');
    const input = document.getElementById('upload-images-input');
    const folderInput = document.getElementById('upload-folder-input');
    const submitButtons = Array.from(document.querySelectorAll('[form="upload-images-form"]'));
    const previewShell = document.getElementById('upload-selected-preview');
    const previewGrid = document.getElementById('upload-selected-grid');
    const summary = document.querySelector('[data-upload-selection-summary]');
    const progressShell = document.querySelector('[data-upload-progress-shell]');
    const progressTrack = document.querySelector('[data-upload-progress-track]');
    const progressBar = document.querySelector('[data-upload-progress-bar]');
    const progressLabel = document.querySelector('[data-upload-progress-label]');
    const progressPercent = document.querySelector('[data-upload-progress-percent]');
    const modeFields = Array.from(document.querySelectorAll('[data-upload-filter-mode]'));
    const typeFields = Array.from(document.querySelectorAll('[data-upload-type-filter]'));
    const dateStartField = document.querySelector('[data-upload-date-start]');
    const dateEndField = document.querySelector('[data-upload-date-end]');
    const filterPanels = Array.from(document.querySelectorAll('[data-upload-filter-panel]'));
    const allowedExtensions = Array.from(new Set(typeFields.map(function (field) {
        return field instanceof HTMLInputElement ? field.value.toLowerCase() : '';
    }).filter(Boolean)));

    if (!form || !input || !previewShell || !previewGrid || !summary) {
        return;
    }

    let activeObjectUrls = [];
    let folderEntries = [];
    let folderFiles = [];
    let stagedFiles = [];
    let excludedFolderFileKeys = new Set();
    let lastSelectionDetails = null;
    let activeSource = 'manual';
    let uploadInFlight = false;

    function extensionOf(file) {
        const name = (file && typeof file.name === 'string') ? file.name : '';
        const parts = name.split('.');

        return parts.length > 1 ? parts.pop().toLowerCase() : '';
    }

    function fileKey(file) {
        return [
            file && typeof file.webkitRelativePath === 'string' ? file.webkitRelativePath : '',
            file && typeof file.name === 'string' ? file.name : '',
            Number(file && file.size) || 0,
            Number(file && file.lastModified) || 0,
        ].join('::');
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

    function setStagedFiles(files) {
        stagedFiles = files.slice();
        setInputFiles(stagedFiles);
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

    function createCard(file, objectUrl, index) {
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

        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.className = 'quick-upload-thumb-discard recent-upload-delete';
        removeButton.dataset.uploadRemoveIndex = String(index);
        removeButton.setAttribute('aria-label', 'Remove ' + file.name + ' from upload');
        removeButton.title = 'Remove ' + file.name + ' from upload';
        removeButton.textContent = '×';

        thumbLink.append(removeButton, thumb, hoverPreview);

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

        files.forEach(function (file, index) {
            if (!isPreviewableImage(file)) {
                return;
            }

            const objectUrl = URL.createObjectURL(file);
            activeObjectUrls.push(objectUrl);
            previewGrid.appendChild(createCard(file, objectUrl, index));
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
        const payload = details || {};
        const matched = payload.matchedCount || 0;
        const total = payload.totalCount || 0;
        const previewable = payload.previewableCount || 0;
        const skipped = payload.skippedCount || 0;
        const ignored = payload.ignoredCount || 0;
        const removed = payload.removedCount || 0;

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

        if (removed > 0) {
            message += ' ' + removed + ' file' + (removed === 1 ? '' : 's') + ' removed from this staged upload.';
        }

        return message;
    }

    function renderCurrentSelection(details) {
        const previewableFiles = stagedFiles.filter(isPreviewableImage);
        const payload = details || {
            matchedCount: stagedFiles.length,
            previewableCount: previewableFiles.length,
        };

        lastSelectionDetails = payload;
        renderPreviews(previewableFiles, {
            message: summaryMessage(payload),
        });
    }

    function applyFolderFilters() {
        if (folderEntries.length === 0) {
            setStagedFiles([]);
            lastSelectionDetails = null;
            renderPreviews([], {
                message: 'Choose a folder to start filtering files for upload.',
            });
            return;
        }

        if (folderFiles.length === 0) {
            setStagedFiles([]);
            lastSelectionDetails = null;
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

        const matchedBeforeRemoval = filteredFiles.slice();
        filteredFiles = filteredFiles.filter(function (file) {
            return !excludedFolderFileKeys.has(fileKey(file));
        });

        setStagedFiles(filteredFiles);
        renderCurrentSelection({
            totalCount: folderFiles.length,
            matchedCount: stagedFiles.length,
            previewableCount: stagedFiles.filter(isPreviewableImage).length,
            skippedCount: Math.max(0, folderFiles.length - matchedBeforeRemoval.length),
            ignoredCount: Math.max(0, folderEntries.length - folderFiles.length),
            removedCount: Math.max(0, matchedBeforeRemoval.length - stagedFiles.length),
        });
    }

    function handleManualSelection() {
        activeSource = 'manual';
        folderEntries = [];
        folderFiles = [];
        excludedFolderFileKeys = new Set();

        if (folderInput instanceof HTMLInputElement) {
            folderInput.value = '';
        }

        setStagedFiles(Array.from(input.files || []).filter(isUploadableFile));
        syncFilterPanels();
        renderCurrentSelection({
            matchedCount: stagedFiles.length,
            previewableCount: stagedFiles.filter(isPreviewableImage).length,
        });
    }

    function handleFolderSelection() {
        if (!(folderInput instanceof HTMLInputElement)) {
            return;
        }

        activeSource = 'folder';
        folderEntries = Array.from(folderInput.files || []);
        folderFiles = folderEntries.filter(isUploadableFile);
        excludedFolderFileKeys = new Set();
        syncFilterPanels();
        applyFolderFilters();
    }

    function updateProgress(percent, label) {
        if (!(progressShell instanceof HTMLElement) || !(progressLabel instanceof HTMLElement)) {
            return;
        }

        progressShell.classList.remove('hidden');
        progressLabel.textContent = label;

        if (progressTrack instanceof HTMLElement) {
            progressTrack.hidden = false;
            progressTrack.setAttribute('aria-hidden', 'false');
        }

        if (progressBar instanceof HTMLElement) {
            progressBar.style.width = String(Math.max(0, Math.min(percent, 100))) + '%';
        }

        if (progressPercent instanceof HTMLElement) {
            progressPercent.textContent = String(Math.round(Math.max(0, Math.min(percent, 100)))) + '%';
        }
    }

    function showProgressError(message) {
        if (!(progressShell instanceof HTMLElement) || !(progressLabel instanceof HTMLElement)) {
            return;
        }

        progressShell.classList.remove('hidden');
        progressLabel.textContent = message;

        if (progressTrack instanceof HTMLElement) {
            progressTrack.hidden = true;
            progressTrack.setAttribute('aria-hidden', 'true');
        }

        if (progressBar instanceof HTMLElement) {
            progressBar.style.width = '0%';
        }

        if (progressPercent instanceof HTMLElement) {
            progressPercent.textContent = '';
        }
    }

    function setUploadBusyState(isBusy) {
        uploadInFlight = isBusy;
        form.setAttribute('aria-busy', isBusy ? 'true' : 'false');

        Array.from(form.elements).forEach(function (field) {
            if (
                field instanceof HTMLInputElement
                || field instanceof HTMLSelectElement
                || field instanceof HTMLTextAreaElement
                || field instanceof HTMLButtonElement
            ) {
                field.disabled = isBusy;
            }
        });

        submitButtons.forEach(function (button) {
            if (button instanceof HTMLButtonElement || button instanceof HTMLInputElement) {
                button.disabled = isBusy;
            }
        });
    }

    function parseJsonResponse(responseText) {
        if (!responseText || typeof responseText !== 'string') {
            return null;
        }

        try {
            return JSON.parse(responseText);
        } catch (_error) {
            return null;
        }
    }

    function uploadErrorMessage(payload) {
        if (payload && typeof payload.message === 'string' && payload.message) {
            return payload.message;
        }

        if (payload && payload.errors && typeof payload.errors === 'object') {
            const messages = Object.keys(payload.errors).reduce(function (carry, key) {
                const value = payload.errors[key];
                if (Array.isArray(value)) {
                    return carry.concat(value);
                }

                if (typeof value === 'string' && value) {
                    carry.push(value);
                }

                return carry;
            }, []);

            if (messages.length > 0) {
                return messages[0];
            }
        }

        return 'Upload failed.';
    }

    function submitUploadForm(formData) {
        return new Promise(function (resolve, reject) {
            const request = new XMLHttpRequest();
            request.open(form.method || 'POST', form.action);
            request.responseType = 'json';
            request.setRequestHeader('Accept', 'application/json');
            request.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

            request.upload.addEventListener('progress', function (event) {
                if (!event.lengthComputable) {
                    return;
                }

                const percent = event.total > 0 ? (event.loaded / event.total) * 100 : 0;
                updateProgress(percent, 'Uploading ' + stagedFiles.length + ' file' + (stagedFiles.length === 1 ? '' : 's') + '…');
            });

            request.addEventListener('load', function () {
                const payload = request.response && typeof request.response === 'object'
                    ? request.response
                    : parseJsonResponse(request.responseText);

                if (request.status < 200 || request.status >= 300) {
                    reject(new Error(uploadErrorMessage(payload)));
                    return;
                }

                resolve(payload || {});
            });

            request.addEventListener('error', function () {
                reject(new Error('Upload failed.'));
            });

            request.send(formData);
        });
    }

    function selectedGalleryCount() {
        return document.querySelectorAll('input[name="gallery_ids[]"]:checked').length;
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

    previewGrid.addEventListener('click', function (event) {
        const removeButton = event.target.closest('[data-upload-remove-index]');
        if (!(removeButton instanceof HTMLElement) || uploadInFlight) {
            return;
        }

        const index = Number(removeButton.dataset.uploadRemoveIndex);
        if (!Number.isInteger(index) || index < 0 || index >= stagedFiles.length) {
            return;
        }

        if (activeSource === 'folder') {
            excludedFolderFileKeys.add(fileKey(stagedFiles[index]));
            applyFolderFilters();
            return;
        }

        const nextFiles = stagedFiles.slice();
        nextFiles.splice(index, 1);
        setStagedFiles(nextFiles);
        renderCurrentSelection({
            matchedCount: stagedFiles.length,
            previewableCount: stagedFiles.filter(isPreviewableImage).length,
        });
    });

    form.addEventListener('submit', function (event) {
        if (uploadInFlight) {
            event.preventDefault();
            return;
        }

        if (typeof form.reportValidity === 'function' && !form.reportValidity()) {
            return;
        }

        event.preventDefault();

        if (selectedGalleryCount() === 0) {
            const message = 'Select at least one archive for this upload.';
            showProgressError(message);
            summary.textContent = message;
            const firstGalleryField = document.querySelector('input[name="gallery_ids[]"]');
            if (firstGalleryField instanceof HTMLElement) {
                firstGalleryField.focus();
            }
            return;
        }

        const formData = new FormData(form);
        setUploadBusyState(true);
        updateProgress(0, 'Uploading ' + stagedFiles.length + ' file' + (stagedFiles.length === 1 ? '' : 's') + '…');

        submitUploadForm(formData)
            .then(function (payload) {
                const message = payload && typeof payload.message === 'string' ? payload.message : 'Upload complete.';
                const redirectUrl = payload && typeof payload.redirect_url === 'string' && payload.redirect_url
                    ? payload.redirect_url
                    : window.location.href;

                updateProgress(100, message);

                try {
                    window.sessionStorage.setItem('bluehour-flash-success', message);
                } catch (_error) {
                }

                window.location.assign(redirectUrl);
            })
            .catch(function (error) {
                setUploadBusyState(false);
                showProgressError(error.message || 'Upload failed.');
                summary.textContent = error.message || 'Upload failed.';
            });
    });

    syncFilterPanels();
    setStagedFiles([]);
    renderPreviews([], {
        message: 'Choose files directly or point to a folder to start.',
    });
    window.addEventListener('beforeunload', clearPreviews);
})();
