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

    function createWidgetResizeIcon(isRestore) {
        const svgNamespace = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(svgNamespace, 'svg');
        svg.setAttribute('class', isRestore ? 'dash-widget-restore-icon' : 'dash-widget-maximize-icon');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('focusable', 'false');

        const paths = isRestore
            ? [
                'M5 5 9.5 9.5',
                'M9.5 5v4.5H5',
                'M19 5 14.5 9.5',
                'M14.5 5v4.5H19',
                'M5 19 9.5 14.5',
                'M9.5 19v-4.5H5',
                'M19 19 14.5 14.5',
                'M14.5 19v-4.5H19',
            ]
            : [
                'M9.5 9.5 4.5 4.5',
                'M4.5 8.5v-4h4',
                'M14.5 9.5 19.5 4.5',
                'M15.5 4.5h4v4',
                'M9.5 14.5 4.5 19.5',
                'M4.5 15.5v4h4',
                'M14.5 14.5 19.5 19.5',
                'M15.5 19.5h4v-4',
            ];

        paths.forEach(function (d) {
            const path = document.createElementNS(svgNamespace, 'path');
            path.setAttribute('d', d);
            svg.appendChild(path);
        });

        return svg;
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

        mountRoot() {
            return this.widgetFrame instanceof HTMLElement ? this.widgetFrame : this.element;
        }

        render() {}
    }

    class ArchiveSelectorWidget extends WidgetContract {
        contract() {
            return {
                consumedContextPaths: ['selection.archiveId', 'archiveSearch.titleFilters', 'archiveSearch.scope'],
                producedContextPaths: ['selection.archiveId', 'selection.imageId', 'selection.imageIds', 'search.archiveId', 'archiveSearch.titleFilters', 'archiveSearch.scope'],
                emittedEvents: ['archive.selected', 'archive.cleared'],
                subscribedEvents: ['images.refreshed'],
            };
        }

        bindEvents() {
            this.widgetFrame = this.element.closest('.dash-widget');
            this.searchOpenButton = this.widgetFrame?.querySelector('[data-archive-selector-search-open]') || this.element.querySelector('[data-archive-selector-search-open]');
            this.searchClearButton = this.widgetFrame?.querySelector('[data-archive-selector-search-clear]') || null;
            this.maximizeToggleButton = this.widgetFrame?.querySelector('[data-archive-selector-maximize-toggle]') || null;
            this.searchModal = this.element.querySelector('[data-archive-search-modal]');
            this.searchForm = this.element.querySelector('[data-archive-search-form]');
            this.searchCloseButton = this.element.querySelector('[data-archive-search-close]');
            this.searchTitleRows = this.element.querySelector('[data-archive-search-title-rows]');
            this.searchTitleRowTemplate = this.element.querySelector('[data-archive-search-title-row-template]');
            this.searchScopeInputs = this.element.querySelectorAll('[data-archive-search-scope]');
            this.searchCancelButton = this.element.querySelector('[data-archive-search-cancel]');
            this.list = this.element.querySelector('[data-archive-selector-list]');
            this.noResults = this.element.querySelector('[data-archive-selector-no-results]');
            this.activeSearches = this.element.querySelector('[data-archive-active-searches]');
            this.searchPillTemplate = this.element.querySelector('[data-archive-search-pill-template]');
            this.searchModalOriginalParent = this.searchModal?.parentElement || null;
            this.contentShell = document.querySelector('.content-shell');
            this.searchModalHost = document.body;
            this.boundSearchModalPositionSync = this.positionSearchModal.bind(this);
            this.boundMaximizedWidgetSync = this.positionMaximizedWidget.bind(this);
            this.boundMaximizedWidgetEscape = this.handleMaximizedWidgetEscape.bind(this);
            this.maximizeShell = null;
            this.originalWidgetParent = null;
            this.originalWidgetNextSibling = null;
            this.originalWidgetPlaceholder = null;

            window.addEventListener('resize', this.boundSearchModalPositionSync);
            window.addEventListener('scroll', this.boundSearchModalPositionSync, { passive: true });
            window.addEventListener('resize', this.boundMaximizedWidgetSync);
            window.addEventListener('scroll', this.boundMaximizedWidgetSync, { passive: true });
            window.addEventListener('keydown', this.boundMaximizedWidgetEscape);
            this.contentShell?.addEventListener('scroll', this.boundSearchModalPositionSync, { passive: true });
            this.contentShell?.addEventListener('scroll', this.boundMaximizedWidgetSync, { passive: true });

            this.searchOpenButton?.addEventListener('click', () => {
                this.openSearchModal();
            });

            this.searchClearButton?.addEventListener('click', () => {
                this.clearAllArchiveSearchFilters();
            });

            this.maximizeToggleButton?.addEventListener('click', () => {
                this.toggleMaximizedWidget();
            });

            this.searchCancelButton?.addEventListener('click', () => {
                this.closeSearchModal(true);
            });

            this.searchCloseButton?.addEventListener('click', () => {
                this.closeSearchModal(true);
            });

            this.searchForm?.addEventListener('submit', (event) => {
                event.preventDefault();
                this.applyArchiveSearch();
            });

            this.searchTitleRows?.addEventListener('click', (event) => {
                const addButton = event.target.closest('[data-archive-search-add-row]');
                if (addButton) {
                    event.preventDefault();
                    this.appendTitleSearchRow({
                        joiner: 'and',
                        value: '',
                    });
                    this.syncTitleSearchRowState();
                    const inputs = this.searchTitleRows?.querySelectorAll('[data-archive-search-title]');
                    const newestInput = inputs && inputs.length > 0 ? inputs[inputs.length - 1] : null;
                    newestInput?.focus();
                    return;
                }

                const removeButton = event.target.closest('[data-archive-search-remove-row]');
                if (!removeButton) {
                    return;
                }

                event.preventDefault();
                const row = removeButton.closest('[data-archive-search-row]');
                if (!row) {
                    return;
                }

                const rows = Array.from(this.searchTitleRows?.querySelectorAll('[data-archive-search-row]') || []);
                if (rows.length <= 1) {
                    const titleInput = row.querySelector('[data-archive-search-title]');
                    if (titleInput instanceof HTMLInputElement) {
                        titleInput.value = '';
                        titleInput.focus();
                    }
                    return;
                }

                row.remove();
                this.syncTitleSearchRowState();
            });

            this.activeSearches?.addEventListener('click', (event) => {
                const clearButton = event.target.closest('[data-archive-search-clear]');
                if (!clearButton) {
                    return;
                }

                event.preventDefault();
                const filterIndex = Number.parseInt(clearButton.dataset.archiveSearchClearIndex || '', 10);
                this.clearArchiveSearchField(clearButton.dataset.archiveSearchClear || '', filterIndex);
            });

            this.searchModal?.addEventListener('click', (event) => {
                if (event.target === this.searchModal) {
                    this.closeSearchModal(true);
                }
            });

            this.searchModal?.addEventListener('keydown', (event) => {
                if (this.getActiveInteractionArea() !== 'search-modal') {
                    return;
                }

                event.stopPropagation();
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
                    if (this.localState.isMaximized) {
                        this.restoreWidget(false);
                    }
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
                        imageGridLoadedPages: 1,
                    },
                });

                this.emitEvent('archive.selected', {
                    archiveId: archiveId,
                }, {
                    userInitiated: true,
                });

                if (this.localState.isMaximized) {
                    this.restoreWidget(false);
                }
            });

            this.syncMaximizeToggleState();
        }

        onRuntimeSync() {
            this.widgetFrame = this.element.closest('.dash-widget');
            this.searchOpenButton = this.widgetFrame?.querySelector('[data-archive-selector-search-open]') || this.element.querySelector('[data-archive-selector-search-open]');
            this.searchClearButton = this.widgetFrame?.querySelector('[data-archive-selector-search-clear]') || this.searchClearButton;
            this.maximizeToggleButton = this.widgetFrame?.querySelector('[data-archive-selector-maximize-toggle]') || this.maximizeToggleButton;
            this.list = this.element.querySelector('[data-archive-selector-list]');
            this.noResults = this.element.querySelector('[data-archive-selector-no-results]');
            this.activeSearches = this.element.querySelector('[data-archive-active-searches]');
            this.searchPillTemplate = this.element.querySelector('[data-archive-search-pill-template]');
            const nextContentShell = document.querySelector('.content-shell');

            if (this.contentShell !== nextContentShell) {
                this.contentShell?.removeEventListener('scroll', this.boundSearchModalPositionSync);
                this.contentShell?.removeEventListener('scroll', this.boundMaximizedWidgetSync);
                this.contentShell = nextContentShell;
                this.contentShell?.addEventListener('scroll', this.boundSearchModalPositionSync, { passive: true });
                this.contentShell?.addEventListener('scroll', this.boundMaximizedWidgetSync, { passive: true });
            }

            this.searchModalHost = document.body;

            if (!this.searchModal || !document.body.contains(this.searchModal)) {
                this.searchModal = this.element.querySelector('[data-archive-search-modal]');
                this.searchForm = this.searchModal?.querySelector('[data-archive-search-form]') || null;
                this.searchCloseButton = this.searchModal?.querySelector('[data-archive-search-close]') || null;
                this.searchTitleRows = this.searchModal?.querySelector('[data-archive-search-title-rows]') || null;
                this.searchTitleRowTemplate = this.searchModal?.querySelector('[data-archive-search-title-row-template]') || null;
                this.searchScopeInputs = this.searchModal?.querySelectorAll('[data-archive-search-scope]') || this.searchScopeInputs;
                this.searchCancelButton = this.searchModal?.querySelector('[data-archive-search-cancel]') || null;
                this.searchModalOriginalParent = this.searchModal?.parentElement || this.searchModalOriginalParent;
            }

            this.syncMaximizeToggleState();
            this.positionMaximizedWidget();
        }

        onUnmount() {
            window.removeEventListener('resize', this.boundSearchModalPositionSync);
            window.removeEventListener('scroll', this.boundSearchModalPositionSync);
            window.removeEventListener('resize', this.boundMaximizedWidgetSync);
            window.removeEventListener('scroll', this.boundMaximizedWidgetSync);
            window.removeEventListener('keydown', this.boundMaximizedWidgetEscape);
            this.contentShell?.removeEventListener('scroll', this.boundSearchModalPositionSync);
            this.contentShell?.removeEventListener('scroll', this.boundMaximizedWidgetSync);
            if (this.localState.isMaximized) {
                this.restoreWidget(false);
            }
            if (this.searchModal && this.searchModal.parentElement && this.searchModal.parentElement !== this.searchModalOriginalParent) {
                this.searchModal.remove();
            }
        }

        normalizedSearchTitle(value) {
            return String(value || '').trim().toLowerCase();
        }

        sanitizeArchiveTitleFilters(filters) {
            const rawFilters = Array.isArray(filters)
                ? filters
                : this.normalizedSearchTitle(filters) !== ''
                    ? [{ joiner: 'and', value: filters }]
                    : [];

            const normalizedFilters = rawFilters.reduce((result, filter) => {
                const value = String(filter?.value || '').trim();
                if (value === '') {
                    return result;
                }

                result.push({
                    joiner: filter?.joiner === 'or' ? 'or' : 'and',
                    value: value,
                });

                return result;
            }, []);

            if (normalizedFilters.length > 0) {
                normalizedFilters[0].joiner = 'and';
            }

            return normalizedFilters;
        }

        activeArchiveTitleFilters() {
            return this.sanitizeArchiveTitleFilters(this.readContext('archiveSearch.titleFilters'));
        }

        normalizeArchiveSearchScope(scope) {
            return scope === 'public' || scope === 'private' ? scope : 'all';
        }

        activeArchiveSearchScope() {
            return this.normalizeArchiveSearchScope(this.readContext('archiveSearch.scope'));
        }

        archiveMatchesSearch(archiveTitle, archiveVisibility, titleFilters, searchScope) {
            const normalizedFilters = this.sanitizeArchiveTitleFilters(titleFilters).map((filter) => ({
                joiner: filter.joiner,
                value: this.normalizedSearchTitle(filter.value),
            }));
            const normalizedArchiveTitle = String(archiveTitle || '').toLowerCase();
            const normalizedScope = this.normalizeArchiveSearchScope(searchScope);
            const normalizedVisibility = String(archiveVisibility || '').toLowerCase();

            if (normalizedScope === 'public' && normalizedVisibility !== 'public') {
                return false;
            }

            if (normalizedScope === 'private' && normalizedVisibility === 'public') {
                return false;
            }

            if (normalizedFilters.length === 0) {
                return true;
            }

            let matches = normalizedArchiveTitle.indexOf(normalizedFilters[0].value) !== -1;

            normalizedFilters.slice(1).forEach((filter) => {
                const filterMatches = normalizedArchiveTitle.indexOf(filter.value) !== -1;
                matches = filter.joiner === 'or'
                    ? matches || filterMatches
                    : matches && filterMatches;
            });

            return matches;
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
                view: {
                    imageGridLoadedPages: 1,
                },
            });
            this.emitEvent('archive.cleared', {
                archiveId: null,
            }, {
                userInitiated: true,
            });
        }

        clearArchiveSearchField(fieldName, filterIndex) {
            if (fieldName === 'scope') {
                this.patchContext({
                    archiveSearch: {
                        scope: 'all',
                    },
                });
                this.syncArchiveSelectionForFilters(this.activeArchiveTitleFilters(), 'all');
                return;
            }

            if (fieldName !== 'title') {
                return;
            }

            const nextFilters = this.activeArchiveTitleFilters().filter(function (_filter, index) {
                return index !== filterIndex;
            });

            this.patchContext({
                archiveSearch: {
                    titleFilters: nextFilters,
                },
            });

            this.syncArchiveSelectionForFilters(nextFilters, this.activeArchiveSearchScope());
        }

        clearAllArchiveSearchFilters() {
            this.patchContext({
                archiveSearch: {
                    titleFilters: [],
                    scope: 'all',
                },
            });

            this.syncArchiveSelectionForFilters([], 'all');
        }

        animateWidgetFrameTransition(fromRect, toRect) {
            if (!this.widgetFrame || !fromRect || !toRect || typeof this.widgetFrame.animate !== 'function') {
                return;
            }

            if (this.widgetFrameTransitionAnimation) {
                this.widgetFrameTransitionAnimation.cancel();
                this.widgetFrameTransitionAnimation = null;
            }

            const safeWidth = Math.max(toRect.width, 1);
            const safeHeight = Math.max(toRect.height, 1);
            const deltaX = fromRect.left - toRect.left;
            const deltaY = fromRect.top - toRect.top;
            const scaleX = Math.max(fromRect.width, 1) / safeWidth;
            const scaleY = Math.max(fromRect.height, 1) / safeHeight;

            this.widgetFrameTransitionAnimation = this.widgetFrame.animate([
                {
                    transformOrigin: 'top left',
                    transform: 'translate(' + deltaX + 'px, ' + deltaY + 'px) scale(' + scaleX + ', ' + scaleY + ')',
                },
                {
                    transformOrigin: 'top left',
                    transform: 'translate(0px, 0px) scale(1, 1)',
                },
            ], {
                duration: 240,
                easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
            });

            this.widgetFrameTransitionAnimation.addEventListener('finish', () => {
                this.widgetFrameTransitionAnimation = null;
                this.positionMaximizedWidget();
            }, { once: true });
        }

        createArchiveSelectorResizeIcon(isRestore) {
            return createWidgetResizeIcon(isRestore);
        }

        syncMaximizeToggleState() {
            if (!this.maximizeToggleButton) {
                return;
            }

            const isMaximized = Boolean(
                this.localState.isMaximized
                || this.widgetFrame?.classList.contains('is-maximized')
            );
            this.maximizeToggleButton.setAttribute('aria-label', isMaximized ? 'Restore widget' : 'Maximize widget');
            this.maximizeToggleButton.setAttribute('aria-pressed', isMaximized ? 'true' : 'false');
            this.maximizeToggleButton.title = isMaximized ? 'Restore widget' : 'Maximize widget';
            this.maximizeToggleButton.replaceChildren(this.createArchiveSelectorResizeIcon(isMaximized));
        }

        ensureMaximizeShell() {
            if (this.maximizeShell && document.body.contains(this.maximizeShell)) {
                return this.maximizeShell;
            }

            const shell = document.createElement('div');
            shell.className = 'dashboard-widget-maximize-shell';
            shell.dataset.dashboardWidgetMaximizeShell = '';
            shell.hidden = true;
            document.body.appendChild(shell);
            this.maximizeShell = shell;

            return shell;
        }

        toggleMaximizedWidget() {
            if (this.localState.isMaximized) {
                this.restoreWidget(true);
                return;
            }

            this.maximizeWidget();
        }

        maximizeWidget() {
            if (!this.widgetFrame || this.localState.isMaximized) {
                return;
            }

            const previousRect = this.widgetFrame.getBoundingClientRect();
            this.originalWidgetParent = this.widgetFrame.parentNode;
            this.originalWidgetNextSibling = this.widgetFrame.nextSibling;
            this.originalWidgetPlaceholder = document.createComment('archive-selector-maximize-placeholder');
            this.originalWidgetParent?.insertBefore(this.originalWidgetPlaceholder, this.widgetFrame);

            const shell = this.ensureMaximizeShell();
            shell.hidden = false;
            shell.appendChild(this.widgetFrame);
            this.widgetFrame.classList.add('is-maximized');
            this.localState.isMaximized = true;
            this.syncMaximizeToggleState();
            this.positionMaximizedWidget();
            this.render();
            window.requestAnimationFrame(() => {
                if (!this.localState.isMaximized) {
                    return;
                }

                this.positionMaximizedWidget();
                this.render();
            });
            this.animateWidgetFrameTransition(previousRect, this.widgetFrame.getBoundingClientRect());
        }

        restoreWidget(restoreFocus) {
            if (!this.widgetFrame || !this.localState.isMaximized) {
                return;
            }

            const previousRect = this.widgetFrame.getBoundingClientRect();
            if (this.originalWidgetPlaceholder?.parentNode) {
                this.originalWidgetPlaceholder.parentNode.replaceChild(this.widgetFrame, this.originalWidgetPlaceholder);
                this.originalWidgetPlaceholder = null;
            } else if (this.originalWidgetParent) {
                this.originalWidgetParent.insertBefore(this.widgetFrame, this.originalWidgetNextSibling);
            }

            this.widgetFrame.classList.remove('is-maximized');
            if (this.maximizeShell) {
                this.maximizeShell.hidden = true;
            }
            this.localState.isMaximized = false;
            this.syncMaximizeToggleState();
            this.render();
            this.animateWidgetFrameTransition(previousRect, this.widgetFrame.getBoundingClientRect());
            if (restoreFocus) {
                this.maximizeToggleButton?.focus();
            }
        }

        positionMaximizedWidget() {
            if (!this.localState.isMaximized || !this.maximizeShell) {
                return;
            }

            const rect = this.contentShell?.getBoundingClientRect();

            if (!rect) {
                this.maximizeShell.style.left = '0px';
                this.maximizeShell.style.top = '0px';
                this.maximizeShell.style.width = '100vw';
                this.maximizeShell.style.height = '100vh';
                return;
            }

            this.maximizeShell.style.left = rect.left + 'px';
            this.maximizeShell.style.top = rect.top + 'px';
            this.maximizeShell.style.width = rect.width + 'px';
            this.maximizeShell.style.height = rect.height + 'px';
            if (this.currentPreviewImage) {
                this.syncPreviewShellSizing(this.currentPreviewImage);
            }
        }

        getActiveInteractionArea() {
            if (this.searchModal?.hidden === false) {
                return 'search-modal';
            }

            if (this.localState.isMaximized) {
                return 'maximized-widget';
            }

            return null;
        }

        handleMaximizedWidgetEscape(event) {
            if (event.key !== 'Escape' || this.getActiveInteractionArea() !== 'maximized-widget') {
                return;
            }

            event.preventDefault();
            this.restoreWidget(true);
        }

        openSearchModal() {
            if (!this.searchModal || !this.searchTitleRows) {
                return;
            }

            if (this.searchModalHost && this.searchModal.parentElement !== this.searchModalHost) {
                this.searchModalHost.appendChild(this.searchModal);
            }

            this.populateTitleSearchRows(this.activeArchiveTitleFilters());
            this.populateSearchScope(this.activeArchiveSearchScope());
            this.positionSearchModal();
            this.searchModal.hidden = false;
            this.searchOpenButton?.setAttribute('aria-expanded', 'true');
            window.requestAnimationFrame(() => {
                this.positionSearchModal();
                const firstTitleInput = this.searchTitleRows?.querySelector('[data-archive-search-title]');
                firstTitleInput?.focus();
                firstTitleInput?.select();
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

        createTitleSearchRow(filter) {
            if (!this.searchTitleRowTemplate) {
                return null;
            }

            const row = this.searchTitleRowTemplate.content.firstElementChild?.cloneNode(true);
            if (!(row instanceof HTMLElement)) {
                return null;
            }

            const joinerInputs = row.querySelectorAll('[data-archive-search-joiner]');
            const titleInput = row.querySelector('[data-archive-search-title]');

            const joinerName = 'archive-search-joiner-' + Math.random().toString(36).slice(2, 10);
            joinerInputs.forEach((input) => {
                if (input instanceof HTMLInputElement) {
                    input.name = joinerName;
                    input.checked = input.value === (filter?.joiner === 'or' ? 'or' : 'and');
                }
            });

            if (titleInput instanceof HTMLInputElement) {
                titleInput.value = String(filter?.value || '');
            }

            return row;
        }

        appendTitleSearchRow(filter) {
            if (!this.searchTitleRows) {
                return;
            }

            const row = this.createTitleSearchRow(filter);
            if (!row) {
                return;
            }

            this.searchTitleRows.appendChild(row);
        }

        populateTitleSearchRows(filters) {
            if (!this.searchTitleRows) {
                return;
            }

            this.searchTitleRows.innerHTML = '';

            const nextFilters = this.sanitizeArchiveTitleFilters(filters);
            const rowsToRender = nextFilters.length > 0
                ? nextFilters
                : [{ joiner: 'and', value: '' }];

            rowsToRender.forEach((filter) => {
                this.appendTitleSearchRow(filter);
            });

            this.syncTitleSearchRowState();
        }

        syncTitleSearchRowState() {
            if (!this.searchTitleRows) {
                return;
            }

            const rows = Array.from(this.searchTitleRows.querySelectorAll('[data-archive-search-row]'));
            if (rows.length === 0) {
                this.appendTitleSearchRow({ joiner: 'and', value: '' });
                this.syncTitleSearchRowState();
                return;
            }

            rows.forEach((row, index) => {
                const joinerGroup = row.querySelector('[data-archive-search-joiner-group]');
                const addButton = row.querySelector('[data-archive-search-add-row]');
                const removeButton = row.querySelector('[data-archive-search-remove-row]');
                const isPrimaryRow = index === 0;
                const isLastRow = index === rows.length - 1;

                row.classList.toggle('is-primary', isPrimaryRow);
                joinerGroup?.querySelectorAll('[data-archive-search-joiner]').forEach((input) => {
                    if (input instanceof HTMLInputElement) {
                        input.disabled = isPrimaryRow;
                        input.tabIndex = isPrimaryRow ? -1 : 0;
                    }
                });
                if (addButton instanceof HTMLButtonElement) {
                    addButton.hidden = !isLastRow;
                    addButton.disabled = !isLastRow;
                }
                if (removeButton instanceof HTMLButtonElement) {
                    removeButton.hidden = false;
                    removeButton.disabled = false;
                }
            });
        }

        readTitleSearchFiltersFromModal() {
            if (!this.searchTitleRows) {
                return [];
            }

            const rows = Array.from(this.searchTitleRows.querySelectorAll('[data-archive-search-row]'));

            return this.sanitizeArchiveTitleFilters(rows.map((row, index) => {
                const titleInput = row.querySelector('[data-archive-search-title]');
                const joinerInput = row.querySelector('[data-archive-search-joiner]:checked');

                return {
                    joiner: index === 0
                        ? 'and'
                        : joinerInput instanceof HTMLInputElement && joinerInput.value === 'or'
                            ? 'or'
                            : 'and',
                    value: titleInput instanceof HTMLInputElement ? titleInput.value : '',
                };
            }));
        }

        populateSearchScope(scope) {
            const normalizedScope = this.normalizeArchiveSearchScope(scope);
            this.searchScopeInputs?.forEach((input) => {
                if (input instanceof HTMLInputElement) {
                    input.checked = input.value === normalizedScope;
                }
            });
        }

        readSearchScopeFromModal() {
            const selectedInput = Array.from(this.searchScopeInputs || []).find((input) => {
                return input instanceof HTMLInputElement && input.checked;
            });

            return this.normalizeArchiveSearchScope(selectedInput instanceof HTMLInputElement ? selectedInput.value : 'all');
        }

        syncArchiveSelectionForFilters(titleFilters, searchScope) {
            const selectedArchiveId = this.readContext('selection.archiveId');
            const selectedArchive = selectedArchiveId ? this.getResource('archive', selectedArchiveId) : null;

            if (selectedArchiveId && !this.archiveMatchesSearch(
                selectedArchive?.title || '',
                selectedArchive?.visibility || '',
                titleFilters,
                searchScope
            )) {
                this.clearArchiveSelection();
            }
        }

        applyArchiveSearch() {
            const titleFilters = this.readTitleSearchFiltersFromModal();
            const searchScope = this.readSearchScopeFromModal();

            this.patchContext({
                archiveSearch: {
                    titleFilters: titleFilters,
                    scope: searchScope,
                },
            });
            this.closeSearchModal(true);
            this.syncArchiveSelectionForFilters(titleFilters, searchScope);
        }

        renderActiveSearches(titleFilters, searchScope) {
            if (!this.activeSearches) {
                return;
            }

            Array.from(this.activeSearches.querySelectorAll('[data-archive-search-clear]')).forEach(function (pill) {
                pill.remove();
            });

            const hasScopeFilter = this.normalizeArchiveSearchScope(searchScope) !== 'all';

            if ((titleFilters.length === 0 && !hasScopeFilter) || !this.searchPillTemplate) {
                this.activeSearches.hidden = true;
                return;
            }

            titleFilters.forEach((filter, index) => {
                const pill = this.searchPillTemplate.content.firstElementChild?.cloneNode(true);
                if (!(pill instanceof HTMLElement)) {
                    return;
                }

                const pillLabel = pill.querySelector('[data-archive-search-pill-label]');
                pill.dataset.archiveSearchClearIndex = String(index);
                if (pillLabel) {
                    pillLabel.textContent = index === 0
                        ? 'Title: ' + filter.value
                        : filter.joiner.toUpperCase() + ' Title: ' + filter.value;
                }
                this.activeSearches.appendChild(pill);
            });

            if (hasScopeFilter) {
                const pill = this.searchPillTemplate.content.firstElementChild?.cloneNode(true);
                if (pill instanceof HTMLElement) {
                    const pillLabel = pill.querySelector('[data-archive-search-pill-label]');
                    pill.dataset.archiveSearchClear = 'scope';
                    pill.dataset.archiveSearchClearIndex = '';
                    if (pillLabel) {
                        pillLabel.textContent = 'Search Scope: ' + (
                            searchScope === 'public'
                                ? 'Public'
                                : 'Private'
                        );
                    }
                    this.activeSearches.appendChild(pill);
                }
            }

            this.activeSearches.hidden = false;
        }

        render() {
            const selectedArchiveId = this.readContext('selection.archiveId');
            const titleFilters = this.activeArchiveTitleFilters();
            const searchScope = this.activeArchiveSearchScope();
            const hasActiveFilters = titleFilters.length > 0 || searchScope !== 'all';
            let visibleCount = 0;

            this.element.querySelectorAll('[data-archive-selector-item]').forEach(function (item) {
                const archiveId = Number.parseInt(item.dataset.archiveId || '', 10) || null;
                const archiveTitle = item.dataset.archiveTitle || '';
                const archiveVisibility = item.dataset.archiveVisibility || '';
                const matchesFilter = this.archiveMatchesSearch(archiveTitle, archiveVisibility, titleFilters, searchScope);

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

            if (this.searchClearButton) {
                this.searchClearButton.hidden = !hasActiveFilters;
            }

            this.renderActiveSearches(titleFilters, searchScope);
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
            this.widgetFrame = this.element.closest('.dash-widget');
            this.maximizeToggleButton = this.widgetFrame?.querySelector('[data-image-grid-maximize-toggle]') || null;
            this.summary = this.element.querySelector('[data-page-image-grid-summary]');
            this.emptyMessage = this.element.querySelector('[data-page-image-grid-empty]');
            this.emptyMessageNoSelection = this.element.dataset.emptyMessageNoSelection || 'Select an archive in the Archive Selector to view images.';
            this.emptyMessageNoResults = this.element.dataset.emptyMessageNoResults || 'There are no images to display from the selected archive.';
            this.contentShell = document.querySelector('.content-shell');
            this.boundMaximizedWidgetSync = this.positionMaximizedWidget.bind(this);
            this.boundMaximizedWidgetEscape = this.handleMaximizedWidgetEscape.bind(this);
            this.maximizeShell = null;
            this.originalWidgetParent = null;
            this.originalWidgetNextSibling = null;
            this.originalWidgetPlaceholder = null;

            window.addEventListener('resize', this.boundMaximizedWidgetSync);
            window.addEventListener('scroll', this.boundMaximizedWidgetSync, { passive: true });
            window.addEventListener('keydown', this.boundMaximizedWidgetEscape);
            this.contentShell?.addEventListener('scroll', this.boundMaximizedWidgetSync, { passive: true });

            this.maximizeToggleButton?.addEventListener('click', () => {
                this.toggleMaximizedWidget();
            });

            this.boundGridClick = this.handleGridClick.bind(this);
            this.widgetFrame?.addEventListener('click', this.boundGridClick);

            this.syncMaximizeToggleState();
        }

        onRuntimeSync() {
            this.widgetFrame = this.element.closest('.dash-widget');
            this.maximizeToggleButton = this.widgetFrame?.querySelector('[data-image-grid-maximize-toggle]') || this.maximizeToggleButton;
            this.summary = this.element.querySelector('[data-page-image-grid-summary]');
            this.emptyMessage = this.element.querySelector('[data-page-image-grid-empty]');
            this.emptyMessageNoSelection = this.element.dataset.emptyMessageNoSelection || this.emptyMessageNoSelection || 'Select an archive in the Archive Selector to view images.';
            this.emptyMessageNoResults = this.element.dataset.emptyMessageNoResults || this.emptyMessageNoResults || 'There are no images to display from the selected archive.';
            const nextContentShell = document.querySelector('.content-shell');

            if (this.contentShell !== nextContentShell) {
                this.contentShell?.removeEventListener('scroll', this.boundMaximizedWidgetSync);
                this.contentShell = nextContentShell;
                this.contentShell?.addEventListener('scroll', this.boundMaximizedWidgetSync, { passive: true });
            }

            this.syncMaximizeToggleState();
            this.positionMaximizedWidget();
        }

        onUnmount() {
            this.widgetFrame?.removeEventListener('click', this.boundGridClick);
            window.removeEventListener('resize', this.boundMaximizedWidgetSync);
            window.removeEventListener('scroll', this.boundMaximizedWidgetSync);
            window.removeEventListener('keydown', this.boundMaximizedWidgetEscape);
            this.contentShell?.removeEventListener('scroll', this.boundMaximizedWidgetSync);
            if (this.localState.isMaximized) {
                this.restoreWidget(false);
            }
        }

        handleGridClick(event) {
            const selectButton = event.target.closest('[data-image-select]');
            if (!selectButton || !this.widgetFrame?.contains(selectButton)) {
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
                if (this.localState.isMaximized) {
                    this.restoreWidget(false);
                }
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
            if (this.localState.isMaximized) {
                this.restoreWidget(false);
            }
        }

        createImageGridResizeIcon(isRestore) {
            return createWidgetResizeIcon(isRestore);
        }

        syncMaximizeToggleState() {
            if (!this.maximizeToggleButton) {
                return;
            }

            const isMaximized = Boolean(
                this.localState.isMaximized
                || this.widgetFrame?.classList.contains('is-maximized')
            );
            this.maximizeToggleButton.setAttribute('aria-label', isMaximized ? 'Restore widget' : 'Maximize widget');
            this.maximizeToggleButton.setAttribute('aria-pressed', isMaximized ? 'true' : 'false');
            this.maximizeToggleButton.title = isMaximized ? 'Restore widget' : 'Maximize widget';
            this.maximizeToggleButton.replaceChildren(this.createImageGridResizeIcon(isMaximized));
        }

        ensureMaximizeShell() {
            if (this.maximizeShell && document.body.contains(this.maximizeShell)) {
                return this.maximizeShell;
            }

            const shell = document.createElement('div');
            shell.className = 'dashboard-widget-maximize-shell';
            shell.dataset.dashboardWidgetMaximizeShell = '';
            shell.hidden = true;
            document.body.appendChild(shell);
            this.maximizeShell = shell;

            return shell;
        }

        toggleMaximizedWidget() {
            if (this.localState.isMaximized) {
                this.restoreWidget(true);
                return;
            }

            this.maximizeWidget();
        }

        maximizeWidget() {
            if (!this.widgetFrame || this.localState.isMaximized) {
                return;
            }

            const previousRect = this.widgetFrame.getBoundingClientRect();
            this.originalWidgetParent = this.widgetFrame.parentNode;
            this.originalWidgetNextSibling = this.widgetFrame.nextSibling;
            this.originalWidgetPlaceholder = document.createComment('image-grid-maximize-placeholder');
            this.originalWidgetParent?.insertBefore(this.originalWidgetPlaceholder, this.widgetFrame);

            const shell = this.ensureMaximizeShell();
            shell.hidden = false;
            shell.appendChild(this.widgetFrame);
            this.widgetFrame.classList.add('is-maximized');
            this.localState.isMaximized = true;
            this.syncMaximizeToggleState();
            this.render();
            this.positionMaximizedWidget();
            this.animateWidgetFrameTransition(previousRect, this.widgetFrame.getBoundingClientRect());
        }

        restoreWidget(restoreFocus) {
            if (!this.widgetFrame || !this.localState.isMaximized) {
                return;
            }

            const previousRect = this.widgetFrame.getBoundingClientRect();
            if (this.originalWidgetPlaceholder?.parentNode) {
                this.originalWidgetPlaceholder.parentNode.replaceChild(this.widgetFrame, this.originalWidgetPlaceholder);
                this.originalWidgetPlaceholder = null;
            } else if (this.originalWidgetParent) {
                this.originalWidgetParent.insertBefore(this.widgetFrame, this.originalWidgetNextSibling);
            }

            this.widgetFrame.classList.remove('is-maximized');
            if (this.maximizeShell) {
                this.maximizeShell.hidden = true;
            }
            this.localState.isMaximized = false;
            this.syncMaximizeToggleState();
            this.render();
            this.animateWidgetFrameTransition(previousRect, this.widgetFrame.getBoundingClientRect());
            if (restoreFocus) {
                this.maximizeToggleButton?.focus();
            }
        }

        positionMaximizedWidget() {
            if (!this.localState.isMaximized || !this.maximizeShell) {
                return;
            }

            const rect = this.contentShell?.getBoundingClientRect();

            if (!rect) {
                this.maximizeShell.style.left = '0px';
                this.maximizeShell.style.top = '0px';
                this.maximizeShell.style.width = '100vw';
                this.maximizeShell.style.height = '100vh';
                return;
            }

            this.maximizeShell.style.left = rect.left + 'px';
            this.maximizeShell.style.top = rect.top + 'px';
            this.maximizeShell.style.width = rect.width + 'px';
            this.maximizeShell.style.height = rect.height + 'px';
        }

        animateWidgetFrameTransition(previousRect, nextRect) {
            if (!this.widgetFrame || !previousRect || !nextRect) {
                return;
            }

            const deltaX = previousRect.left - nextRect.left;
            const deltaY = previousRect.top - nextRect.top;
            const safeWidth = nextRect.width || 1;
            const safeHeight = nextRect.height || 1;
            const scaleX = previousRect.width / safeWidth;
            const scaleY = previousRect.height / safeHeight;
            const shouldAnimate = Math.abs(deltaX) > 0.5
                || Math.abs(deltaY) > 0.5
                || Math.abs(scaleX - 1) > 0.01
                || Math.abs(scaleY - 1) > 0.01;

            if (!shouldAnimate || typeof this.widgetFrame.animate !== 'function') {
                return;
            }

            if (this.widgetFrameTransitionAnimation) {
                this.widgetFrameTransitionAnimation.cancel();
            }

            this.widgetFrameTransitionAnimation = this.widgetFrame.animate([
                {
                    transformOrigin: 'top left',
                    transform: 'translate(' + deltaX + 'px, ' + deltaY + 'px) scale(' + scaleX + ', ' + scaleY + ')',
                },
                {
                    transformOrigin: 'top left',
                    transform: 'translate(0, 0) scale(1, 1)',
                },
            ], {
                duration: 240,
                easing: 'cubic-bezier(0.2, 0.82, 0.24, 1)',
            });

            this.widgetFrameTransitionAnimation.addEventListener('finish', () => {
                this.widgetFrameTransitionAnimation = null;
            }, { once: true });
        }

        getActiveInteractionArea() {
            return this.localState.isMaximized ? 'maximized-widget' : null;
        }

        handleMaximizedWidgetEscape(event) {
            if (event.key !== 'Escape' || this.getActiveInteractionArea() !== 'maximized-widget') {
                return;
            }

            event.preventDefault();
            this.restoreWidget(true);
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
                this.summary.hidden = true;
                this.summary.textContent = '';
            }

            if (this.emptyMessage) {
                this.emptyMessage.hidden = visibleCount !== 0;
                if (visibleCount === 0) {
                    this.emptyMessage.textContent = selectedArchiveId === null
                        ? this.emptyMessageNoSelection
                        : this.emptyMessageNoResults;
                }
            }

            if (
                selectedImageId !== null
                && !selectedImageStillVisible
                && !this.runtime.shouldDeferImageSelectionValidation()
            ) {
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
            this.widgetFrame = this.element.closest('.dash-widget');
            this.maximizeToggleButton = this.widgetFrame?.querySelector('[data-image-inspector-maximize-toggle]') || null;
            this.contentShell = document.querySelector('.content-shell');
            this.boundMaximizedWidgetSync = this.positionMaximizedWidget.bind(this);
            this.boundMaximizedWidgetEscape = this.handleMaximizedWidgetEscape.bind(this);
            this.boundClearSelectionClick = this.handleClearSelectionClick.bind(this);
            this.maximizeShell = null;
            this.originalWidgetParent = null;
            this.originalWidgetNextSibling = null;
            this.originalWidgetPlaceholder = null;
            this.displayPreviewRequestedUrl = '';
            this.displayPreviewReadyUrl = '';
            this.displayPreviewRequestToken = 0;
            this.displayPreviewLoader = null;
            this.currentPreviewImage = null;
            this.previewLayoutSyncFrame = null;
            this.previewLayoutSyncTimeout = null;
            this.previewLayoutObserver = typeof window.ResizeObserver === 'function'
                ? new window.ResizeObserver(() => {
                    this.syncCurrentPreviewShellSizing();
                })
                : null;

            this.syncElementRefs();

            window.addEventListener('resize', this.boundMaximizedWidgetSync);
            window.addEventListener('scroll', this.boundMaximizedWidgetSync, { passive: true });
            window.addEventListener('keydown', this.boundMaximizedWidgetEscape);
            this.contentShell?.addEventListener('scroll', this.boundMaximizedWidgetSync, { passive: true });

            this.maximizeToggleButton?.addEventListener('click', () => {
                this.toggleMaximizedWidget();
            });

            this.syncMaximizeToggleState();
        }

        onRuntimeSync() {
            this.widgetFrame = this.element.closest('.dash-widget');
            this.maximizeToggleButton = this.widgetFrame?.querySelector('[data-image-inspector-maximize-toggle]') || this.maximizeToggleButton;
            this.syncElementRefs();
            const nextContentShell = document.querySelector('.content-shell');

            if (this.contentShell !== nextContentShell) {
                this.contentShell?.removeEventListener('scroll', this.boundMaximizedWidgetSync);
                this.contentShell = nextContentShell;
                this.contentShell?.addEventListener('scroll', this.boundMaximizedWidgetSync, { passive: true });
            }

            this.syncMaximizeToggleState();
            this.positionMaximizedWidget();
            if (this.currentPreviewImage) {
                this.schedulePreviewLayoutSync();
            }
        }

        onUnmount() {
            this.clearButton?.removeEventListener('click', this.boundClearSelectionClick);
            window.removeEventListener('resize', this.boundMaximizedWidgetSync);
            window.removeEventListener('scroll', this.boundMaximizedWidgetSync);
            window.removeEventListener('keydown', this.boundMaximizedWidgetEscape);
            this.contentShell?.removeEventListener('scroll', this.boundMaximizedWidgetSync);
            this.previewLayoutObserver?.disconnect();
            if (this.localState.isMaximized) {
                this.restoreWidget(false);
            }
            if (this.previewLayoutSyncFrame) {
                window.cancelAnimationFrame(this.previewLayoutSyncFrame);
                this.previewLayoutSyncFrame = null;
            }
            if (this.previewLayoutSyncTimeout) {
                window.clearTimeout(this.previewLayoutSyncTimeout);
                this.previewLayoutSyncTimeout = null;
            }
        }

        syncElementRefs() {
            this.widgetBody = this.widgetFrame?.querySelector('[data-widget-body]') || null;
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

            const nextClearButton = this.element.querySelector('[data-image-inspector-clear]');
            if (this.clearButton !== nextClearButton) {
                this.clearButton?.removeEventListener('click', this.boundClearSelectionClick);
                this.clearButton = nextClearButton;
                this.clearButton?.addEventListener('click', this.boundClearSelectionClick);
            }

            if (this.previewLayoutObserver) {
                this.previewLayoutObserver.disconnect();
                [
                    this.widgetBody,
                    this.element,
                    this.card,
                    this.copy,
                    this.actions,
                ].forEach((node) => {
                    if (node instanceof window.Element) {
                        this.previewLayoutObserver.observe(node);
                    }
                });
            }
        }

        handleClearSelectionClick() {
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
        }

        syncMaximizeToggleState() {
            if (!this.maximizeToggleButton) {
                return;
            }

            const isMaximized = Boolean(
                this.localState.isMaximized
                || this.widgetFrame?.classList.contains('is-maximized')
            );
            this.maximizeToggleButton.setAttribute('aria-label', isMaximized ? 'Restore widget' : 'Maximize widget');
            this.maximizeToggleButton.setAttribute('aria-pressed', isMaximized ? 'true' : 'false');
            this.maximizeToggleButton.title = isMaximized ? 'Restore widget' : 'Maximize widget';
            this.maximizeToggleButton.replaceChildren(createWidgetResizeIcon(isMaximized));
        }

        ensureMaximizeShell() {
            if (this.maximizeShell && document.body.contains(this.maximizeShell)) {
                return this.maximizeShell;
            }

            const shell = document.createElement('div');
            shell.className = 'dashboard-widget-maximize-shell';
            shell.dataset.dashboardWidgetMaximizeShell = '';
            shell.hidden = true;
            document.body.appendChild(shell);
            this.maximizeShell = shell;

            return shell;
        }

        toggleMaximizedWidget() {
            if (this.localState.isMaximized) {
                this.restoreWidget(true);
                return;
            }

            this.maximizeWidget();
        }

        maximizeWidget() {
            if (!this.widgetFrame || this.localState.isMaximized) {
                return;
            }

            const previousRect = this.widgetFrame.getBoundingClientRect();
            this.originalWidgetParent = this.widgetFrame.parentNode;
            this.originalWidgetNextSibling = this.widgetFrame.nextSibling;
            this.originalWidgetPlaceholder = document.createComment('image-inspector-maximize-placeholder');
            this.originalWidgetParent?.insertBefore(this.originalWidgetPlaceholder, this.widgetFrame);

            const shell = this.ensureMaximizeShell();
            shell.hidden = false;
            shell.appendChild(this.widgetFrame);
            this.widgetFrame.classList.add('is-maximized');
            this.localState.isMaximized = true;
            this.syncMaximizeToggleState();
            this.render();
            this.positionMaximizedWidget();
            this.animateWidgetFrameTransition(previousRect, this.widgetFrame.getBoundingClientRect());
            this.schedulePreviewLayoutSync();
        }

        restoreWidget(restoreFocus) {
            if (!this.widgetFrame || !this.localState.isMaximized) {
                return;
            }

            const previousRect = this.widgetFrame.getBoundingClientRect();
            if (this.originalWidgetPlaceholder?.parentNode) {
                this.originalWidgetPlaceholder.parentNode.replaceChild(this.widgetFrame, this.originalWidgetPlaceholder);
                this.originalWidgetPlaceholder = null;
            } else if (this.originalWidgetParent) {
                this.originalWidgetParent.insertBefore(this.widgetFrame, this.originalWidgetNextSibling);
            }

            this.widgetFrame.classList.remove('is-maximized');
            if (this.maximizeShell) {
                this.maximizeShell.hidden = true;
            }
            this.localState.isMaximized = false;
            this.syncMaximizeToggleState();
            this.render();
            this.animateWidgetFrameTransition(previousRect, this.widgetFrame.getBoundingClientRect());
            this.schedulePreviewLayoutSync();
            if (restoreFocus) {
                this.maximizeToggleButton?.focus();
            }
        }

        positionMaximizedWidget() {
            if (!this.localState.isMaximized || !this.maximizeShell) {
                return;
            }

            const rect = this.contentShell?.getBoundingClientRect();

            if (!rect) {
                this.maximizeShell.style.left = '0px';
                this.maximizeShell.style.top = '0px';
                this.maximizeShell.style.width = '100vw';
                this.maximizeShell.style.height = '100vh';
                return;
            }

            this.maximizeShell.style.left = rect.left + 'px';
            this.maximizeShell.style.top = rect.top + 'px';
            this.maximizeShell.style.width = rect.width + 'px';
            this.maximizeShell.style.height = rect.height + 'px';
        }

        animateWidgetFrameTransition(previousRect, nextRect) {
            if (!this.widgetFrame || !previousRect || !nextRect) {
                return;
            }

            const deltaX = previousRect.left - nextRect.left;
            const deltaY = previousRect.top - nextRect.top;
            const safeWidth = nextRect.width || 1;
            const safeHeight = nextRect.height || 1;
            const scaleX = previousRect.width / safeWidth;
            const scaleY = previousRect.height / safeHeight;
            const shouldAnimate = Math.abs(deltaX) > 0.5
                || Math.abs(deltaY) > 0.5
                || Math.abs(scaleX - 1) > 0.01
                || Math.abs(scaleY - 1) > 0.01;

            if (!shouldAnimate || typeof this.widgetFrame.animate !== 'function') {
                return;
            }

            if (this.widgetFrameTransitionAnimation) {
                this.widgetFrameTransitionAnimation.cancel();
            }

            this.widgetFrameTransitionAnimation = this.widgetFrame.animate([
                {
                    transformOrigin: 'top left',
                    transform: 'translate(' + deltaX + 'px, ' + deltaY + 'px) scale(' + scaleX + ', ' + scaleY + ')',
                },
                {
                    transformOrigin: 'top left',
                    transform: 'translate(0, 0) scale(1, 1)',
                },
            ], {
                duration: 240,
                easing: 'cubic-bezier(0.2, 0.82, 0.24, 1)',
            });

            this.widgetFrameTransitionAnimation.addEventListener('finish', () => {
                this.widgetFrameTransitionAnimation = null;
            }, { once: true });
        }

        getActiveInteractionArea() {
            return this.localState.isMaximized ? 'maximized-widget' : null;
        }

        handleMaximizedWidgetEscape(event) {
            if (event.key !== 'Escape' || this.getActiveInteractionArea() !== 'maximized-widget') {
                return;
            }

            event.preventDefault();
            this.restoreWidget(true);
        }

        clearDisplay(message) {
            if (this.thumb) {
                this.thumb.src = '';
                this.thumb.alt = '';
                this.thumb.style.removeProperty('max-width');
                this.thumb.style.removeProperty('max-height');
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
                this.thumbShell.classList.remove('is-loading-display');
                this.resetPreviewShellSizing();
            }
            this.currentPreviewImage = null;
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

            if (
                event?.event === 'image.cleared'
                && typeof event?.payload?.emptyMessage === 'string'
                && event.payload.emptyMessage.trim() !== ''
            ) {
                this.clearDisplay(event.payload.emptyMessage);
                return;
            }

            this.render();
        }

        render() {
            const imageId = this.readContext('selection.imageId');
            const image = imageId !== null ? this.getResource('image', imageId) : null;

            if (!image) {
                if (imageId && this.runtime.shouldDeferImageSelectionValidation()) {
                    this.clearDisplay('Restoring previous image selection...');
                    return;
                }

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

            if (this.title) {
                this.title.textContent = image.title;
            }
            if (this.dimensions) {
                this.dimensions.textContent = image.dimensions;
            }
            if (this.uploaded) {
                this.uploaded.textContent = image.uploadedLabel;
            }
            if (this.owner) {
                this.owner.textContent = image.ownerName;
            }
            if (this.archives) {
                const archiveNames = Array.isArray(image.archiveTitles) && image.archiveTitles.length > 0
                    ? image.archiveTitles.join(', ')
                    : 'No archive assignments';
                this.archives.textContent = archiveNames;
            }
            if (this.manage) {
                this.manage.href = image.manageUrl;
            }
            this.renderPreviewImage(image);
        }

        renderPreviewImage(image) {
            if (!this.thumb) {
                return;
            }

            const thumbUrl = image.thumbUrl || '';
            const displayUrl = image.displayUrl || thumbUrl;
            const wantsDisplayImage = Boolean(
                this.localState.isMaximized
                || this.widgetFrame?.classList.contains('is-maximized')
            ) && displayUrl !== '';
            const hasDisplayImageReady = displayUrl !== '' && this.displayPreviewReadyUrl === displayUrl;
            const nextSrc = wantsDisplayImage && hasDisplayImageReady
                ? displayUrl
                : thumbUrl;

            if (nextSrc !== '' && this.thumb.getAttribute('src') !== nextSrc) {
                this.thumb.src = nextSrc;
            }

            this.thumb.alt = image.title;
            if (image.width) {
                this.thumb.style.maxWidth = image.width + 'px';
            } else {
                this.thumb.style.removeProperty('max-width');
            }
            if (image.height) {
                this.thumb.style.maxHeight = image.height + 'px';
            } else {
                this.thumb.style.removeProperty('max-height');
            }

            if (this.thumbShell) {
                this.thumbShell.classList.toggle(
                    'is-loading-display',
                    wantsDisplayImage && displayUrl !== thumbUrl && !hasDisplayImageReady
                );
            }

            this.currentPreviewImage = image;
            this.syncPreviewShellSizing(image);
            this.preloadDisplayPreview(displayUrl);
        }

        syncCurrentPreviewShellSizing() {
            if (!this.currentPreviewImage || !this.thumbShell || this.thumbShell.hidden) {
                return;
            }

            this.syncPreviewShellSizing(this.currentPreviewImage);
        }

        schedulePreviewLayoutSync() {
            if (!this.currentPreviewImage) {
                return;
            }

            if (this.previewLayoutSyncFrame) {
                window.cancelAnimationFrame(this.previewLayoutSyncFrame);
                this.previewLayoutSyncFrame = null;
            }

            if (this.previewLayoutSyncTimeout) {
                window.clearTimeout(this.previewLayoutSyncTimeout);
                this.previewLayoutSyncTimeout = null;
            }

            let remainingPasses = 2;
            const runPass = () => {
                this.previewLayoutSyncFrame = null;
                this.positionMaximizedWidget();
                this.render();
                this.syncCurrentPreviewShellSizing();
                remainingPasses -= 1;
                if (remainingPasses > 0) {
                    this.previewLayoutSyncFrame = window.requestAnimationFrame(runPass);
                }
            };

            this.previewLayoutSyncFrame = window.requestAnimationFrame(runPass);
            this.previewLayoutSyncTimeout = window.setTimeout(() => {
                this.previewLayoutSyncTimeout = null;
                this.positionMaximizedWidget();
                this.render();
                this.syncCurrentPreviewShellSizing();
            }, 180);
        }

        resetPreviewShellSizing() {
            if (!this.thumbShell) {
                return;
            }

            this.thumbShell.style.removeProperty('width');
            this.thumbShell.style.removeProperty('height');
            this.thumbShell.style.removeProperty('aspect-ratio');
        }

        syncPreviewShellSizing(image) {
            if (!this.thumbShell) {
                return;
            }

            const imageWidth = Number.parseInt(String(image?.width ?? ''), 10) || 0;
            const imageHeight = Number.parseInt(String(image?.height ?? ''), 10) || 0;
            if (imageWidth <= 0 || imageHeight <= 0) {
                this.resetPreviewShellSizing();
                return;
            }

            const widgetBodyRect = this.widgetBody?.getBoundingClientRect();
            if (!widgetBodyRect || widgetBodyRect.width <= 0 || widgetBodyRect.height <= 0) {
                return;
            }

            const widgetBodyStyles = window.getComputedStyle(this.widgetBody);
            const cardStyles = window.getComputedStyle(this.card);
            const isMaximized = Boolean(
                this.localState.isMaximized
                || this.widgetFrame?.classList.contains('is-maximized')
            );
            const bodyHorizontalInset = [
                widgetBodyStyles.paddingLeft,
                widgetBodyStyles.paddingRight,
            ].reduce(function (sum, value) {
                return sum + (Number.parseFloat(value || '0') || 0);
            }, 0);
            const bodyVerticalInset = [
                widgetBodyStyles.paddingTop,
                widgetBodyStyles.paddingBottom,
            ].reduce(function (sum, value) {
                return sum + (Number.parseFloat(value || '0') || 0);
            }, 0);
            const columnGap = Number.parseFloat(cardStyles.columnGap || cardStyles.gap || '0') || 0;
            const rowGap = Number.parseFloat(cardStyles.rowGap || cardStyles.gap || '0') || 0;
            const detailsRect = this.copy?.getBoundingClientRect();
            const actionsRect = this.actions?.getBoundingClientRect();
            const detailsWidth = detailsRect?.width || 0;
            const detailsHeight = detailsRect?.height || 0;
            const actionsHeight = actionsRect?.height || 0;
            const normalModeRows = [this.copy, this.actions].filter(function (element) {
                return element && !element.hidden;
            }).length;
            const maxShellWidth = Math.max(
                1,
                widgetBodyRect.width
                    - bodyHorizontalInset
                    - (isMaximized ? (detailsWidth + columnGap) : 0)
            );
            const maxShellHeight = Math.max(
                1,
                widgetBodyRect.height
                    - bodyVerticalInset
                    - (isMaximized ? 0 : (detailsHeight + actionsHeight + (rowGap * normalModeRows)))
            );
            const shellStyles = window.getComputedStyle(this.thumbShell);
            const horizontalInset = [
                shellStyles.paddingLeft,
                shellStyles.paddingRight,
                shellStyles.borderLeftWidth,
                shellStyles.borderRightWidth,
            ].reduce(function (sum, value) {
                return sum + (Number.parseFloat(value || '0') || 0);
            }, 0);
            const verticalInset = [
                shellStyles.paddingTop,
                shellStyles.paddingBottom,
                shellStyles.borderTopWidth,
                shellStyles.borderBottomWidth,
            ].reduce(function (sum, value) {
                return sum + (Number.parseFloat(value || '0') || 0);
            }, 0);
            const maxImageWidth = Math.max(1, Math.min(imageWidth, maxShellWidth - horizontalInset));
            const maxImageHeight = Math.max(1, Math.min(imageHeight, maxShellHeight - verticalInset));
            const imageRatio = imageWidth / imageHeight;
            const heightBoundWidth = maxImageHeight * imageRatio;
            const widthBoundHeight = maxImageWidth / imageRatio;
            const canFitByHeight = heightBoundWidth <= maxImageWidth;
            const canFitByWidth = widthBoundHeight <= maxImageHeight;
            let nextImageWidth = maxImageWidth;
            let nextImageHeight = widthBoundHeight;

            if (
                canFitByHeight
                && (!canFitByWidth || (heightBoundWidth * maxImageHeight) >= (maxImageWidth * widthBoundHeight))
            ) {
                nextImageWidth = heightBoundWidth;
                nextImageHeight = maxImageHeight;
            }

            this.thumbShell.style.width = (nextImageWidth + horizontalInset) + 'px';
            this.thumbShell.style.height = (nextImageHeight + verticalInset) + 'px';
            this.thumbShell.style.aspectRatio = String(imageWidth) + ' / ' + String(imageHeight);
        }

        preloadDisplayPreview(displayUrl) {
            if (displayUrl === '') {
                this.displayPreviewRequestedUrl = '';
                this.displayPreviewReadyUrl = '';
                this.displayPreviewRequestToken += 1;
                this.displayPreviewLoader = null;
                return;
            }

            if (this.displayPreviewReadyUrl === displayUrl || this.displayPreviewRequestedUrl === displayUrl) {
                return;
            }

            const requestToken = this.displayPreviewRequestToken + 1;
            const loader = new window.Image();
            this.displayPreviewRequestToken = requestToken;
            this.displayPreviewRequestedUrl = displayUrl;
            this.displayPreviewLoader = loader;
            loader.decoding = 'async';
            loader.src = displayUrl;

            const decodePromise = typeof loader.decode === 'function'
                ? loader.decode()
                : new Promise(function (resolve, reject) {
                    loader.addEventListener('load', resolve, { once: true });
                    loader.addEventListener('error', reject, { once: true });
                });

            Promise.resolve(decodePromise)
                .catch(function () {
                    if (!loader.complete || loader.naturalWidth <= 0) {
                        throw new Error('Image preview decode failed.');
                    }
                })
                .then(() => {
                    if (this.displayPreviewRequestToken !== requestToken) {
                        return;
                    }

                    this.displayPreviewReadyUrl = displayUrl;
                    this.displayPreviewLoader = null;
                    this.render();
                })
                .catch(() => {
                    if (this.displayPreviewRequestToken !== requestToken) {
                        return;
                    }

                    this.displayPreviewReadyUrl = '';
                    this.displayPreviewLoader = null;
                    if (this.thumbShell) {
                        this.thumbShell.classList.remove('is-loading-display');
                    }
                });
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

        shouldDeferImageSelectionValidation() {
            const selectedArchiveId = this.contextStore.get('selection.archiveId');
            if (selectedArchiveId === null || selectedArchiveId === undefined) {
                return false;
            }

            const hasImageGrid = this.grid.querySelector('.dash-widget[data-widget-type="my_images_grid"]') !== null
                || this.grid.querySelector('[data-page-widget="image-grid"]') !== null
                || document.querySelector('.dashboard-widget-maximize-shell [data-page-widget="image-grid"]') !== null;

            return hasImageGrid && this.resources.imagesById.size === 0;
        }

        shouldDeferArchiveSelectionValidation() {
            const selectedArchiveId = this.contextStore.get('selection.archiveId');
            if (selectedArchiveId === null || selectedArchiveId === undefined) {
                return false;
            }

            const hasArchiveSelector = this.grid.querySelector('.dash-widget[data-widget-type="archive_selector"]') !== null
                || this.grid.querySelector('[data-page-widget="archive-selector"]') !== null
                || document.querySelector('.dashboard-widget-maximize-shell [data-page-widget="archive-selector"]') !== null;

            return hasArchiveSelector && this.resources.archivesById.size === 0;
        }

        scanResources() {
            const archivesById = new Map();
            const imagesById = new Map();
            const resourceRoots = [this.grid].concat(Array.from(document.querySelectorAll('.dashboard-widget-maximize-shell:not([hidden])')));

            resourceRoots.forEach(function (root) {
                root.querySelectorAll('[data-archive-selector-item]').forEach(function (item) {
                    const archiveId = Number.parseInt(item.dataset.archiveId || '', 10) || null;
                    if (!archiveId) {
                        return;
                    }

                    archivesById.set(archiveId, {
                        id: archiveId,
                        title: item.dataset.archiveTitle || '',
                        visibility: item.dataset.archiveVisibility || '',
                    });
                });
            });

            resourceRoots.forEach(function (root) {
                root.querySelectorAll('[data-managed-image-card]').forEach(function (card) {
                    const imageId = Number.parseInt(card.dataset.imageId || '', 10) || null;
                    if (!imageId) {
                        return;
                    }

                    imagesById.set(imageId, {
                        id: imageId,
                        title: card.dataset.imageTitle || '',
                        dimensions: card.dataset.imageDimensions || 'Unknown size',
                        width: Number.parseInt(card.dataset.imageWidth || '', 10) || 0,
                        height: Number.parseInt(card.dataset.imageHeight || '', 10) || 0,
                        ownerName: card.dataset.imageOwner || 'Unknown owner',
                        uploadedLabel: card.dataset.imageUploadedLabel || 'recently',
                        uploadedIso: card.dataset.imageUploadedIso || '',
                        thumbUrl: card.dataset.imageThumbUrl || '',
                        displayUrl: card.dataset.imageDisplayUrl || card.dataset.imageThumbUrl || '',
                        manageUrl: card.dataset.imageManageUrl || '#',
                        deleteUrl: card.dataset.imageDeleteUrl || '',
                        archiveIds: parseJsonAttribute(card.dataset.imageArchiveIds, []),
                        archiveTitles: parseJsonAttribute(card.dataset.imageArchiveTitles, []),
                    });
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
                if (!document.body.contains(instance.mountRoot())) {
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
                    existing.render();
                    return;
                }

                if (existing && existing.mountRoot() === element.closest('.dash-widget')) {
                    existing.element = element;
                    existing.onRuntimeSync();
                    existing.render();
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

            if (
                selectedArchiveId !== null
                && !this.resources.archivesById.has(Number(selectedArchiveId))
                && !this.shouldDeferArchiveSelectionValidation()
            ) {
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

            if (
                selectedImageId !== null
                && !this.resources.imagesById.has(Number(selectedImageId))
                && !this.shouldDeferImageSelectionValidation()
            ) {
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
