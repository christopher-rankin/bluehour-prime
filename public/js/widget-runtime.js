(function () {
    function isPlainObject(value) {
        return value !== null && typeof value === 'object' && !Array.isArray(value);
    }

    function cloneValue(value) {
        if (Array.isArray(value)) {
            return value.map(cloneValue);
        }

        if (isPlainObject(value)) {
            return Object.keys(value).reduce(function (result, key) {
                result[key] = cloneValue(value[key]);
                return result;
            }, {});
        }

        return value;
    }

    function deepEqual(a, b) {
        if (a === b) {
            return true;
        }

        if (Array.isArray(a) && Array.isArray(b)) {
            if (a.length !== b.length) {
                return false;
            }

            return a.every(function (entry, index) {
                return deepEqual(entry, b[index]);
            });
        }

        if (isPlainObject(a) && isPlainObject(b)) {
            const keys = new Set(Object.keys(a).concat(Object.keys(b)));

            return Array.from(keys).every(function (key) {
                return deepEqual(a[key], b[key]);
            });
        }

        return false;
    }

    function mergeDeep(target, patch) {
        if (Array.isArray(patch)) {
            return patch.map(cloneValue);
        }

        if (!isPlainObject(patch)) {
            return cloneValue(patch);
        }

        const base = isPlainObject(target) ? cloneValue(target) : {};

        Object.keys(patch).forEach(function (key) {
            const nextValue = patch[key];
            if (isPlainObject(nextValue) && isPlainObject(base[key])) {
                base[key] = mergeDeep(base[key], nextValue);
                return;
            }

            base[key] = mergeDeep(base[key], nextValue);
        });

        return base;
    }

    function collectChangedPaths(previousValue, nextValue, basePath, changedPaths) {
        if (deepEqual(previousValue, nextValue)) {
            return;
        }

        if (!isPlainObject(previousValue) || !isPlainObject(nextValue)) {
            if (basePath) {
                changedPaths.add(basePath);
            }
            return;
        }

        const keys = new Set(Object.keys(previousValue).concat(Object.keys(nextValue)));
        keys.forEach(function (key) {
            const childPath = basePath ? basePath + '.' + key : key;
            collectChangedPaths(previousValue[key], nextValue[key], childPath, changedPaths);
        });
    }

    function getValueAtPath(source, path) {
        if (!path) {
            return source;
        }

        return String(path).split('.').reduce(function (value, key) {
            if (value === null || value === undefined) {
                return undefined;
            }

            return value[key];
        }, source);
    }

    function pathIntersects(subscribedPath, changedPath) {
        return subscribedPath === changedPath
            || subscribedPath.indexOf(changedPath + '.') === 0
            || changedPath.indexOf(subscribedPath + '.') === 0;
    }

    function widgetIdForElement(element) {
        return element.closest('.dash-widget')?.dataset.widgetId || '';
    }

    function parseJsonAttribute(value, fallback) {
        if (!value) {
            return fallback;
        }

        try {
            return JSON.parse(value);
        } catch (_error) {
            return fallback;
        }
    }

    class PageContextStore {
        constructor(pageId, initialState, onChanged) {
            this.pageId = pageId;
            this.state = cloneValue(initialState || {});
            this.onChanged = typeof onChanged === 'function' ? onChanged : function () {};
            this.subscribers = new Set();
        }

        getState() {
            return cloneValue(this.state);
        }

        get(path) {
            return cloneValue(getValueAtPath(this.state, path));
        }

        patch(partial, meta) {
            if (!isPlainObject(partial) || Object.keys(partial).length === 0) {
                return [];
            }

            const nextState = mergeDeep(this.state, partial);
            return this.commit(nextState, meta);
        }

        replace(nextState, meta) {
            if (!isPlainObject(nextState) || Object.keys(nextState).length === 0) {
                return [];
            }

            return this.commit(cloneValue(nextState), meta);
        }

        commit(nextState, meta) {
            const previousState = this.getState();
            const changedPaths = new Set();
            collectChangedPaths(this.state, nextState, '', changedPaths);
            if (changedPaths.size === 0) {
                return [];
            }

            this.state = nextState;
            const changedPathList = Array.from(changedPaths).filter(Boolean);
            const details = {
                pageId: this.pageId,
                sourceWidgetId: meta?.sourceWidgetId || 'runtime.system',
                changedPaths: changedPathList,
                previousState: previousState,
                nextState: this.getState(),
            };

            this.subscribers.forEach(function (subscriber) {
                const shouldNotify = subscriber.paths.length === 0
                    || subscriber.paths.some(function (path) {
                        return changedPathList.some(function (changedPath) {
                            return pathIntersects(path, changedPath);
                        });
                    });

                if (!shouldNotify) {
                    return;
                }

                subscriber.callback(details);
            });

            this.onChanged(details);

            return changedPathList;
        }

        subscribe(paths, callback, meta) {
            const subscriber = {
                widgetId: meta?.widgetId || '',
                paths: Array.isArray(paths) ? paths.filter(Boolean) : [],
                callback: callback,
            };
            this.subscribers.add(subscriber);

            return () => {
                this.subscribers.delete(subscriber);
            };
        }
    }

    class WidgetEventBus {
        constructor(pageId, onEmitted) {
            this.pageId = pageId;
            this.onEmitted = typeof onEmitted === 'function' ? onEmitted : function () {};
            this.subscribers = new Map();
            this.recentEvents = [];
            this.recentSignatures = new Map();
        }

        subscribe(eventName, callback, meta) {
            const listeners = this.subscribers.get(eventName) || new Set();
            const listener = {
                widgetId: meta?.widgetId || '',
                callback: callback,
            };

            listeners.add(listener);
            this.subscribers.set(eventName, listeners);

            return () => {
                listeners.delete(listener);
                if (listeners.size === 0) {
                    this.subscribers.delete(eventName);
                }
            };
        }

        emit(eventName, payload, meta) {
            const event = {
                event: eventName,
                timestamp: new Date().toISOString(),
                sourceWidgetId: meta?.sourceWidgetId || 'runtime.system',
                pageId: this.pageId,
                payload: cloneValue(payload || {}),
                correlationId: meta?.correlationId || ('evt-' + Date.now() + '-' + Math.random().toString(36).slice(2, 8)),
                scope: meta?.scope || 'page',
                userInitiated: meta?.userInitiated === true,
            };
            const isInternal = event.scope === 'internal';

            if (!isInternal) {
                const signature = [
                    event.event,
                    event.sourceWidgetId,
                    JSON.stringify(event.payload || {}),
                ].join('|');
                const now = Date.now();
                const lastSeen = this.recentSignatures.get(signature) || 0;

                if (now - lastSeen < 250) {
                    return null;
                }

                this.recentSignatures.set(signature, now);
                this.recentEvents.unshift(event);
                this.recentEvents = this.recentEvents.slice(0, 25);
                this.onEmitted(event);
            }

            const listeners = this.subscribers.get(eventName);
            if (listeners) {
                listeners.forEach(function (listener) {
                    listener.callback(cloneValue(event));
                });
            }

            return cloneValue(event);
        }

        getRecentEvents() {
            return cloneValue(this.recentEvents);
        }
    }

    class WidgetRegistry {
        constructor(pageId, onChanged) {
            this.pageId = pageId;
            this.onChanged = typeof onChanged === 'function' ? onChanged : function () {};
            this.widgets = new Map();
        }

        register(metadata) {
            this.widgets.set(metadata.widgetId, cloneValue(metadata));
            this.onChanged(this.list());
        }

        unregister(widgetId) {
            this.widgets.delete(widgetId);
            this.onChanged(this.list());
        }

        list() {
            return Array.from(this.widgets.values()).sort(function (left, right) {
                return String(left.widgetId).localeCompare(String(right.widgetId));
            });
        }
    }

    class WidgetContract {
        constructor(runtime, element) {
            this.runtime = runtime;
            this.element = element;
            this.widgetId = widgetIdForElement(element) || element.dataset.pageWidget || ('widget-' + Math.random().toString(36).slice(2, 8));
            this.widgetType = element.dataset.pageWidget || 'widget';
            this.localState = {};
            this.unsubscribers = [];
        }

        contract() {
            return {
                consumedContextPaths: [],
                producedContextPaths: [],
                emittedEvents: [],
                subscribedEvents: [],
            };
        }

        mount() {
            const contract = this.contract();

            this.runtime.registry.register({
                widgetId: this.widgetId,
                widgetType: this.widgetType,
                consumedContextPaths: contract.consumedContextPaths || [],
                producedContextPaths: contract.producedContextPaths || [],
                emittedEvents: contract.emittedEvents || [],
                subscribedEvents: contract.subscribedEvents || [],
            });

            this.unsubscribers.push(this.runtime.contextStore.subscribe(
                contract.consumedContextPaths || [],
                this.onContextChanged.bind(this),
                { widgetId: this.widgetId }
            ));

            (contract.subscribedEvents || []).forEach((eventName) => {
                this.unsubscribers.push(this.runtime.eventBus.subscribe(
                    eventName,
                    this.onEvent.bind(this),
                    { widgetId: this.widgetId }
                ));
            });

            this.bindEvents();
            this.onMount();
            this.onContextChanged({
                pageId: this.runtime.pageId,
                sourceWidgetId: 'runtime.system',
                changedPaths: [],
                previousState: this.runtime.contextStore.getState(),
                nextState: this.runtime.contextStore.getState(),
            });
        }

        unmount() {
            this.unsubscribers.forEach(function (unsubscribe) {
                if (typeof unsubscribe === 'function') {
                    unsubscribe();
                }
            });
            this.unsubscribers = [];
            this.onUnmount();
            this.runtime.registry.unregister(this.widgetId);
        }

        setLocalState(partial) {
            this.localState = mergeDeep(this.localState, partial || {});
            this.render();
        }

        readContext(path) {
            return this.runtime.contextStore.get(path);
        }

        patchContext(partial) {
            return this.runtime.contextStore.patch(partial, { sourceWidgetId: this.widgetId });
        }

        emitEvent(eventName, payload, meta) {
            return this.runtime.eventBus.emit(eventName, payload, Object.assign({}, meta || {}, {
                sourceWidgetId: this.widgetId,
            }));
        }

        getResource(type, id) {
            return this.runtime.getResource(type, id);
        }

        bindEvents() {}

        onMount() {}

        onUnmount() {}

        onRuntimeSync() {}

        onContextChanged() {
            this.render();
        }

        onEvent() {
            this.render();
        }

        render() {}
    }

    class ArchiveSelectorWidget extends WidgetContract {
        contract() {
            return {
                consumedContextPaths: ['selection.archiveId'],
                producedContextPaths: ['selection.archiveId', 'selection.imageId', 'selection.imageIds', 'search.archiveId'],
                emittedEvents: ['archive.selected', 'archive.cleared'],
                subscribedEvents: ['images.refreshed'],
            };
        }

        bindEvents() {
            this.widgetFrame = this.element.closest('.dash-widget');
            this.searchOpenButton = this.widgetFrame?.querySelector('[data-archive-selector-search-open]') || this.element.querySelector('[data-archive-selector-search-open]');
            this.searchModal = this.element.querySelector('[data-archive-search-modal]');
            this.searchForm = this.element.querySelector('[data-archive-search-form]');
            this.searchTitleInput = this.element.querySelector('[data-archive-search-title]');
            this.searchCancelButton = this.element.querySelector('[data-archive-search-cancel]');
            this.list = this.element.querySelector('[data-archive-selector-list]');
            this.noResults = this.element.querySelector('[data-archive-selector-no-results]');
            this.activeSearches = this.element.querySelector('[data-archive-active-searches]');
            this.searchTitleClearButton = this.element.querySelector('[data-archive-search-clear="title"]');
            this.searchTitlePillLabel = this.element.querySelector('[data-archive-search-pill-label]');
            this.searchModalOriginalParent = this.searchModal?.parentElement || null;
            this.contentShell = document.querySelector('.content-shell');
            this.searchModalHost = document.body;
            this.boundSearchModalPositionSync = this.positionSearchModal.bind(this);

            window.addEventListener('resize', this.boundSearchModalPositionSync);
            window.addEventListener('scroll', this.boundSearchModalPositionSync, { passive: true });
            this.contentShell?.addEventListener('scroll', this.boundSearchModalPositionSync, { passive: true });

            this.searchOpenButton?.addEventListener('click', () => {
                this.openSearchModal();
            });

            this.searchCancelButton?.addEventListener('click', () => {
                this.closeSearchModal(true);
            });

            this.searchForm?.addEventListener('submit', (event) => {
                event.preventDefault();
                this.applyArchiveSearch();
            });

            this.searchTitleClearButton?.addEventListener('click', (event) => {
                event.preventDefault();
                this.clearArchiveSearchField('title');
            });

            this.searchModal?.addEventListener('click', (event) => {
                if (event.target === this.searchModal) {
                    this.closeSearchModal(true);
                }
            });

            this.searchModal?.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    event.preventDefault();
                    this.closeSearchModal(true);
                }
            });

            this.list?.addEventListener('click', (event) => {
                const button = event.target.closest('[data-archive-selector-item]');
                if (!button) {
                    return;
                }

                const archiveId = Number.parseInt(button.dataset.archiveId || '', 10) || null;
                const currentArchiveId = this.readContext('selection.archiveId');

                if (archiveId && currentArchiveId === archiveId) {
                    this.clearArchiveSelection();
                    return;
                }

                this.patchContext({
                    selection: {
                        archiveId: archiveId,
                        imageId: null,
                        imageIds: [],
                    },
                    search: {
                        archiveId: archiveId,
                    },
                    view: {
                        page: 1,
                    },
                });

                this.emitEvent('archive.selected', {
                    archiveId: archiveId,
                }, {
                    userInitiated: true,
                });
            });
        }

        onRuntimeSync() {
            this.widgetFrame = this.element.closest('.dash-widget');
            this.searchOpenButton = this.widgetFrame?.querySelector('[data-archive-selector-search-open]') || this.element.querySelector('[data-archive-selector-search-open]');
            this.list = this.element.querySelector('[data-archive-selector-list]');
            this.noResults = this.element.querySelector('[data-archive-selector-no-results]');
            this.activeSearches = this.element.querySelector('[data-archive-active-searches]');
            this.searchTitleClearButton = this.element.querySelector('[data-archive-search-clear="title"]');
            this.searchTitlePillLabel = this.element.querySelector('[data-archive-search-pill-label]');
            const nextContentShell = document.querySelector('.content-shell');

            if (this.contentShell !== nextContentShell) {
                this.contentShell?.removeEventListener('scroll', this.boundSearchModalPositionSync);
                this.contentShell = nextContentShell;
                this.contentShell?.addEventListener('scroll', this.boundSearchModalPositionSync, { passive: true });
            }

            this.searchModalHost = document.body;

            if (!this.searchModal || !document.body.contains(this.searchModal)) {
                this.searchModal = this.element.querySelector('[data-archive-search-modal]');
                this.searchForm = this.searchModal?.querySelector('[data-archive-search-form]') || null;
                this.searchTitleInput = this.searchModal?.querySelector('[data-archive-search-title]') || null;
                this.searchCancelButton = this.searchModal?.querySelector('[data-archive-search-cancel]') || null;
                this.searchModalOriginalParent = this.searchModal?.parentElement || this.searchModalOriginalParent;
            }
        }

        onUnmount() {
            window.removeEventListener('resize', this.boundSearchModalPositionSync);
            window.removeEventListener('scroll', this.boundSearchModalPositionSync);
            this.contentShell?.removeEventListener('scroll', this.boundSearchModalPositionSync);
            if (this.searchModal && this.searchModal.parentElement && this.searchModal.parentElement !== this.searchModalOriginalParent) {
                this.searchModal.remove();
            }
        }

        normalizedSearchTitle(value) {
            return String(value || '').trim().toLowerCase();
        }

        archiveMatchesSearch(archiveTitle, searchTitle) {
            const normalizedSearchTitle = this.normalizedSearchTitle(searchTitle);
            const normalizedArchiveTitle = String(archiveTitle || '').toLowerCase();

            return normalizedSearchTitle === '' || normalizedArchiveTitle.indexOf(normalizedSearchTitle) !== -1;
        }

        clearArchiveSelection() {
            this.patchContext({
                selection: {
                    archiveId: null,
                    imageId: null,
                    imageIds: [],
                },
                search: {
                    archiveId: null,
                },
            });
            this.emitEvent('archive.cleared', {
                archiveId: null,
            }, {
                userInitiated: true,
            });
        }

        clearArchiveSearchField(fieldName) {
            if (fieldName !== 'title') {
                return;
            }

            this.setLocalState({
                searchTitle: '',
            });

            if (this.searchTitleInput) {
                this.searchTitleInput.value = '';
            }
        }

        openSearchModal() {
            if (!this.searchModal || !this.searchTitleInput) {
                return;
            }

            if (this.searchModalHost && this.searchModal.parentElement !== this.searchModalHost) {
                this.searchModalHost.appendChild(this.searchModal);
            }

            this.searchTitleInput.value = String(this.localState.searchTitle || '');
            this.positionSearchModal();
            this.searchModal.hidden = false;
            this.searchOpenButton?.setAttribute('aria-expanded', 'true');
            window.requestAnimationFrame(() => {
                this.positionSearchModal();
                this.searchTitleInput?.focus();
                this.searchTitleInput?.select();
            });
        }

        closeSearchModal(restoreFocus) {
            if (!this.searchModal) {
                return;
            }

            this.searchModal.hidden = true;
            this.searchOpenButton?.setAttribute('aria-expanded', 'false');
            this.searchModal.style.removeProperty('left');
            this.searchModal.style.removeProperty('top');
            this.searchModal.style.removeProperty('width');
            this.searchModal.style.removeProperty('height');
            if (restoreFocus) {
                this.searchOpenButton?.focus();
            }
        }

        positionSearchModal() {
            if (!this.searchModal) {
                return;
            }

            const rect = this.contentShell?.getBoundingClientRect();

            if (!rect) {
                this.searchModal.style.left = '0px';
                this.searchModal.style.top = '0px';
                this.searchModal.style.width = '100vw';
                this.searchModal.style.height = '100vh';
                return;
            }

            this.searchModal.style.left = rect.left + 'px';
            this.searchModal.style.top = rect.top + 'px';
            this.searchModal.style.width = rect.width + 'px';
            this.searchModal.style.height = rect.height + 'px';
        }

        applyArchiveSearch() {
            const searchTitle = this.searchTitleInput?.value || '';
            const selectedArchiveId = this.readContext('selection.archiveId');
            const selectedArchive = selectedArchiveId ? this.getResource('archive', selectedArchiveId) : null;

            this.setLocalState({
                searchTitle: searchTitle,
            });
            this.closeSearchModal(true);

            if (selectedArchiveId && !this.archiveMatchesSearch(selectedArchive?.title || '', searchTitle)) {
                this.clearArchiveSelection();
            }
        }

        render() {
            const selectedArchiveId = this.readContext('selection.archiveId');
            const searchTitle = String(this.localState.searchTitle || '');
            let visibleCount = 0;

            this.element.querySelectorAll('[data-archive-selector-item]').forEach(function (item) {
                const archiveId = Number.parseInt(item.dataset.archiveId || '', 10) || null;
                const archiveTitle = item.dataset.archiveTitle || '';
                const matchesFilter = this.archiveMatchesSearch(archiveTitle, searchTitle);

                item.hidden = !matchesFilter;
                item.classList.toggle('is-selected', selectedArchiveId !== null && archiveId === selectedArchiveId);
                item.setAttribute('aria-pressed', archiveId === selectedArchiveId ? 'true' : 'false');
                if (matchesFilter) {
                    visibleCount += 1;
                }
            }.bind(this));

            if (this.noResults) {
                this.noResults.hidden = visibleCount > 0;
            }

            if (this.activeSearches && this.searchTitleClearButton && this.searchTitlePillLabel) {
                const hasSearchTitle = this.normalizedSearchTitle(searchTitle) !== '';
                this.activeSearches.hidden = !hasSearchTitle;
                this.searchTitleClearButton.hidden = !hasSearchTitle;
                this.searchTitlePillLabel.textContent = hasSearchTitle ? 'Title: ' + searchTitle : '';
            }
        }
    }

    class ImageGridWidget extends WidgetContract {
        contract() {
            return {
                consumedContextPaths: ['selection.archiveId', 'selection.imageId', 'selection.imageIds', 'search.text'],
                producedContextPaths: ['selection.imageId', 'selection.imageIds'],
                emittedEvents: ['image.selected', 'image.cleared', 'image.multiselect.changed'],
                subscribedEvents: ['archive.selected', 'archive.cleared', 'images.refreshed', 'search.submitted', 'search.cleared'],
            };
        }

        bindEvents() {
            this.summary = this.element.querySelector('[data-page-image-grid-summary]');
            this.emptyMessage = this.element.querySelector('[data-page-image-grid-empty]');
            this.emptyMessageNoSelection = this.element.dataset.emptyMessageNoSelection || 'Select an archive in the Archive Selector to view images.';
            this.emptyMessageNoResults = this.element.dataset.emptyMessageNoResults || 'There are no images to display from the selected archive.';

            this.element.addEventListener('click', (event) => {
                const selectButton = event.target.closest('[data-image-select]');
                if (!selectButton) {
                    return;
                }

                event.preventDefault();

                const imageId = Number.parseInt(selectButton.dataset.imageId || '', 10) || null;
                if (!imageId) {
                    return;
                }

                const currentSelection = Array.isArray(this.readContext('selection.imageIds'))
                    ? this.readContext('selection.imageIds')
                    : [];
                const isMultiSelect = event.metaKey || event.ctrlKey;

                if (isMultiSelect) {
                    const nextSelection = currentSelection.includes(imageId)
                        ? currentSelection.filter(function (entry) {
                            return entry !== imageId;
                        })
                        : currentSelection.concat([imageId]);

                    this.patchContext({
                        selection: {
                            imageId: nextSelection[0] || null,
                            imageIds: nextSelection,
                        },
                    });
                    this.emitEvent('image.multiselect.changed', {
                        imageIds: nextSelection,
                    }, {
                        userInitiated: true,
                    });
                    return;
                }

                this.patchContext({
                    selection: {
                        imageId: imageId,
                        imageIds: [imageId],
                    },
                });
                this.emitEvent('image.selected', {
                    imageId: imageId,
                }, {
                    userInitiated: true,
                });
            });
        }

        render() {
            const selectedArchiveId = this.readContext('selection.archiveId');
            const selectedImageId = this.readContext('selection.imageId');
            const selectedImageIds = Array.isArray(this.readContext('selection.imageIds'))
                ? this.readContext('selection.imageIds')
                : [];
            const searchText = String(this.readContext('search.text') || '').trim().toLowerCase();
            let visibleCount = 0;
            let selectedImageStillVisible = false;

            this.element.querySelectorAll('[data-managed-image-card]').forEach((card) => {
                const cardArchiveIds = parseJsonAttribute(card.dataset.imageArchiveIds, []);
                const cardImageId = Number.parseInt(card.dataset.imageId || '', 10) || null;
                const imageTitle = String(card.dataset.imageTitle || '').toLowerCase();
                const matchesArchive = selectedArchiveId === null || cardArchiveIds.includes(selectedArchiveId);
                const matchesSearch = searchText === '' || imageTitle.indexOf(searchText) !== -1;
                const isVisible = matchesArchive && matchesSearch;
                const isSelected = selectedImageIds.includes(cardImageId) || (selectedImageId !== null && cardImageId === selectedImageId);

                card.hidden = !isVisible;
                card.classList.toggle('is-page-selected', isVisible && isSelected);

                const selectButton = card.querySelector('[data-image-select]');
                if (selectButton) {
                    selectButton.setAttribute('aria-pressed', isVisible && isSelected ? 'true' : 'false');
                }

                if (isVisible) {
                    visibleCount += 1;
                }

                if (isVisible && selectedImageId !== null && cardImageId === selectedImageId) {
                    selectedImageStillVisible = true;
                }
            });

            if (this.summary) {
                if (visibleCount > 0) {
                    this.summary.hidden = false;
                    this.summary.textContent = visibleCount + ' image' + (visibleCount === 1 ? '' : 's') + ' visible';
                } else {
                    this.summary.hidden = true;
                    this.summary.textContent = '';
                }
            }

            if (this.emptyMessage) {
                this.emptyMessage.hidden = visibleCount !== 0;
                if (visibleCount === 0) {
                    this.emptyMessage.textContent = selectedArchiveId === null
                        ? this.emptyMessageNoSelection
                        : this.emptyMessageNoResults;
                }
            }

            if (selectedImageId !== null && !selectedImageStillVisible) {
                this.patchContext({
                    selection: {
                        imageId: null,
                        imageIds: [],
                    },
                });
                this.emitEvent('image.cleared', {
                    imageId: selectedImageId,
                });
            }
        }
    }

    class ImageInspectorWidget extends WidgetContract {
        contract() {
            return {
                consumedContextPaths: ['selection.imageId'],
                producedContextPaths: ['selection.imageId', 'selection.imageIds'],
                emittedEvents: ['image.cleared'],
                subscribedEvents: ['archive.selected', 'archive.cleared', 'image.selected', 'image.cleared', 'images.refreshed'],
            };
        }

        bindEvents() {
            this.emptyState = this.element.querySelector('[data-image-inspector-empty]');
            this.card = this.element.querySelector('[data-image-inspector-card]');
            this.thumbShell = this.element.querySelector('[data-image-inspector-thumb-shell]');
            this.thumb = this.element.querySelector('[data-image-inspector-thumb]');
            this.copy = this.element.querySelector('[data-image-inspector-copy]');
            this.actions = this.element.querySelector('[data-image-inspector-actions]');
            this.title = this.element.querySelector('[data-image-inspector-title]');
            this.dimensions = this.element.querySelector('[data-image-inspector-dimensions]');
            this.uploaded = this.element.querySelector('[data-image-inspector-uploaded]');
            this.owner = this.element.querySelector('[data-image-inspector-owner]');
            this.archives = this.element.querySelector('[data-image-inspector-archives]');
            this.manage = this.element.querySelector('[data-image-inspector-manage]');
            this.clearButton = this.element.querySelector('[data-image-inspector-clear]');

            this.clearButton?.addEventListener('click', () => {
                const imageId = this.readContext('selection.imageId');
                this.patchContext({
                    selection: {
                        imageId: null,
                        imageIds: [],
                    },
                });
                this.emitEvent('image.cleared', {
                    imageId: imageId,
                }, {
                    userInitiated: true,
                });
            });
        }

        clearDisplay(message) {
            if (this.thumb) {
                this.thumb.src = '';
                this.thumb.alt = '';
                this.thumb.hidden = true;
            }
            if (this.title) {
                this.title.textContent = '';
            }
            if (this.dimensions) {
                this.dimensions.textContent = '';
            }
            if (this.uploaded) {
                this.uploaded.textContent = '';
            }
            if (this.owner) {
                this.owner.textContent = '';
            }
            if (this.archives) {
                this.archives.textContent = '';
            }
            if (this.manage) {
                this.manage.href = '#';
            }
            if (this.card) {
                this.card.hidden = false;
                this.card.classList.add('is-empty');
            }
            if (this.thumbShell) {
                this.thumbShell.hidden = true;
            }
            if (this.copy) {
                this.copy.hidden = true;
            }
            if (this.actions) {
                this.actions.hidden = true;
            }
            if (this.emptyState) {
                this.emptyState.hidden = false;
                const messageTarget = this.emptyState.querySelector('p');
                if (messageTarget) {
                    messageTarget.textContent = message || 'Select an image to inspect it here.';
                }
            }
        }

        onEvent(event) {
            if (event?.event === 'archive.selected' || event?.event === 'archive.cleared') {
                const imageId = this.readContext('selection.imageId');
                this.clearDisplay('Select an image to inspect it here.');

                if (imageId !== null) {
                    this.patchContext({
                        selection: {
                            imageId: null,
                            imageIds: [],
                        },
                    });
                    this.emitEvent('image.cleared', {
                        imageId: imageId,
                    });
                }

                return;
            }

            this.render();
        }

        render() {
            const imageId = this.readContext('selection.imageId');
            const image = imageId !== null ? this.getResource('image', imageId) : null;

            if (!image) {
                this.clearDisplay(imageId
                    ? 'The selected image is no longer available on this page.'
                    : 'Select an image to inspect it here.');
                return;
            }

            if (this.emptyState) {
                this.emptyState.hidden = true;
            }
            if (this.card) {
                this.card.hidden = false;
                this.card.classList.remove('is-empty');
            }
            if (this.thumbShell) {
                this.thumbShell.hidden = false;
            }
            if (this.thumb) {
                this.thumb.hidden = false;
            }
            if (this.copy) {
                this.copy.hidden = false;
            }
            if (this.actions) {
                this.actions.hidden = false;
            }

            if (this.thumb) {
                this.thumb.src = image.thumbUrl;
                this.thumb.alt = image.title;
            }
            if (this.title) {
                this.title.textContent = image.title;
            }
            if (this.dimensions) {
                this.dimensions.textContent = 'Dimensions: ' + image.dimensions;
            }
            if (this.uploaded) {
                this.uploaded.textContent = 'Uploaded: ' + image.uploadedLabel;
            }
            if (this.owner) {
                this.owner.textContent = 'Owner: ' + image.ownerName;
            }
            if (this.archives) {
                const archiveNames = Array.isArray(image.archiveTitles) && image.archiveTitles.length > 0
                    ? image.archiveTitles.join(', ')
                    : 'No archive assignments';
                this.archives.textContent = 'Archives: ' + archiveNames;
            }
            if (this.manage) {
                this.manage.href = image.manageUrl;
            }
        }
    }

    class RuntimeDebugWidget extends WidgetContract {
        contract() {
            return {
                consumedContextPaths: [],
                producedContextPaths: [],
                emittedEvents: [],
                subscribedEvents: ['runtime.debug.changed'],
            };
        }

        bindEvents() {
            this.output = this.element.querySelector('[data-runtime-debug-output]');
            this.kind = this.element.dataset.runtimeDebugKind || 'context';
        }

        onRuntimeSync() {
            this.bindEvents();
        }

        render() {
            if (!this.output) {
                return;
            }

            const snapshot = this.runtime.debugSnapshot();
            let value = {};

            if (this.kind === 'events') {
                value = snapshot.recentEvents;
            } else if (this.kind === 'registry') {
                value = snapshot.widgets;
            } else {
                value = snapshot.context;
            }

            this.output.textContent = JSON.stringify(value, null, 2);
        }
    }

    class PageWidgetRuntime {
        constructor(options) {
            this.grid = options.grid;
            this.pageId = options.pageId;
            this.eventCatalog = Array.isArray(options.eventCatalog) ? options.eventCatalog.slice() : [];
            this.resources = {
                archivesById: new Map(),
                imagesById: new Map(),
            };
            this.instances = new Map();
            this.factories = {
                'archive-selector': ArchiveSelectorWidget,
                'image-grid': ImageGridWidget,
                'image-inspector': ImageInspectorWidget,
                'runtime-debug-context': RuntimeDebugWidget,
                'runtime-debug-events': RuntimeDebugWidget,
                'runtime-debug-registry': RuntimeDebugWidget,
            };

            this.contextStore = new PageContextStore(this.pageId, options.initialContext || {}, () => {
                this.broadcastRuntimeDebugChange('context');
            });
            this.eventBus = new WidgetEventBus(this.pageId, () => {
                this.broadcastRuntimeDebugChange('events');
            });
            this.registry = new WidgetRegistry(this.pageId, () => {
                this.broadcastRuntimeDebugChange('registry');
            });
        }

        broadcastRuntimeDebugChange(reason) {
            this.eventBus.emit('runtime.debug.changed', {
                reason: reason || 'sync',
            }, {
                sourceWidgetId: 'runtime.system',
                scope: 'internal',
            });
        }

        getResource(type, id) {
            if (type === 'archive') {
                return cloneValue(this.resources.archivesById.get(Number(id)) || null);
            }

            if (type === 'image') {
                return cloneValue(this.resources.imagesById.get(Number(id)) || null);
            }

            return null;
        }

        scanResources() {
            const archivesById = new Map();
            const imagesById = new Map();

            this.grid.querySelectorAll('[data-archive-selector-item]').forEach(function (item) {
                const archiveId = Number.parseInt(item.dataset.archiveId || '', 10) || null;
                if (!archiveId) {
                    return;
                }

                archivesById.set(archiveId, {
                    id: archiveId,
                    title: item.dataset.archiveTitle || '',
                });
            });

            this.grid.querySelectorAll('[data-managed-image-card]').forEach(function (card) {
                const imageId = Number.parseInt(card.dataset.imageId || '', 10) || null;
                if (!imageId) {
                    return;
                }

                imagesById.set(imageId, {
                    id: imageId,
                    title: card.dataset.imageTitle || '',
                    dimensions: card.dataset.imageDimensions || 'Unknown size',
                    ownerName: card.dataset.imageOwner || 'Unknown owner',
                    uploadedLabel: card.dataset.imageUploadedLabel || 'recently',
                    uploadedIso: card.dataset.imageUploadedIso || '',
                    thumbUrl: card.dataset.imageThumbUrl || '',
                    manageUrl: card.dataset.imageManageUrl || '#',
                    deleteUrl: card.dataset.imageDeleteUrl || '',
                    archiveIds: parseJsonAttribute(card.dataset.imageArchiveIds, []),
                    archiveTitles: parseJsonAttribute(card.dataset.imageArchiveTitles, []),
                });
            });

            this.resources = {
                archivesById: archivesById,
                imagesById: imagesById,
            };
        }

        sync() {
            this.scanResources();

            this.instances.forEach((instance, key) => {
                if (!document.body.contains(instance.element)) {
                    instance.unmount();
                    this.instances.delete(key);
                }
            });

            this.grid.querySelectorAll('[data-page-widget]').forEach((element) => {
                const widgetType = element.dataset.pageWidget || '';
                const factory = this.factories[widgetType];
                if (!factory) {
                    return;
                }

                const widgetKey = (widgetIdForElement(element) || widgetType) + '::' + widgetType;
                const existing = this.instances.get(widgetKey);

                if (existing && existing.element === element) {
                    existing.onRuntimeSync();
                    return;
                }

                if (existing) {
                    existing.unmount();
                    this.instances.delete(widgetKey);
                }

                const instance = new factory(this, element);
                instance.mount();
                this.instances.set(widgetKey, instance);
            });

            this.validateSelections();
            this.broadcastRuntimeDebugChange('sync');
        }

        validateSelections() {
            const selectedArchiveId = this.contextStore.get('selection.archiveId');
            const selectedImageId = this.contextStore.get('selection.imageId');
            let didPatch = false;

            if (selectedArchiveId !== null && !this.resources.archivesById.has(Number(selectedArchiveId))) {
                this.contextStore.patch({
                    selection: {
                        archiveId: null,
                    },
                    search: {
                        archiveId: null,
                    },
                }, {
                    sourceWidgetId: 'runtime.system',
                });
                this.eventBus.emit('archive.cleared', {
                    archiveId: selectedArchiveId,
                }, {
                    sourceWidgetId: 'runtime.system',
                });
                didPatch = true;
            }

            if (selectedImageId !== null && !this.resources.imagesById.has(Number(selectedImageId))) {
                this.contextStore.patch({
                    selection: {
                        imageId: null,
                        imageIds: [],
                    },
                }, {
                    sourceWidgetId: 'runtime.system',
                });
                this.eventBus.emit('image.cleared', {
                    imageId: selectedImageId,
                }, {
                    sourceWidgetId: 'runtime.system',
                });
                didPatch = true;
            }

            if (didPatch) {
                this.broadcastRuntimeDebugChange('validation');
            }
        }

        patchContext(partial, meta) {
            return this.contextStore.patch(partial, meta);
        }

        replaceContext(nextState, meta) {
            return this.contextStore.replace(nextState, meta);
        }

        emit(eventName, payload, meta) {
            return this.eventBus.emit(eventName, payload, meta);
        }

        getContext() {
            return this.contextStore.getState();
        }

        debugSnapshot() {
            return {
                pageId: this.pageId,
                eventCatalog: this.eventCatalog.slice(),
                context: this.contextStore.getState(),
                recentEvents: this.eventBus.getRecentEvents(),
                widgets: this.registry.list(),
            };
        }
    }

    window.BluehourWidgetRuntime = {
        boot: function (grid) {
            if (!grid) {
                return null;
            }

            const pageId = grid.dataset.pageId || '';
            const initialContext = parseJsonAttribute(grid.dataset.pageContext, {});
            const eventCatalog = parseJsonAttribute(grid.dataset.eventCatalog, []);
            if (!pageId || !isPlainObject(initialContext) || Object.keys(initialContext).length === 0) {
                return null;
            }

            const runtime = new PageWidgetRuntime({
                grid: grid,
                pageId: pageId,
                initialContext: initialContext,
                eventCatalog: eventCatalog,
            });

            window.BluehourWidgetPages = window.BluehourWidgetPages || {};
            window.BluehourWidgetPages[pageId] = runtime;

            runtime.sync();

            return runtime;
        },
    };
})();
