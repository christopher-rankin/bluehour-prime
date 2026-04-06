(function () {
    const grid = document.getElementById('dashboard-grid') || document.querySelector('.dashboard-grid');
    const shell = document.querySelector('.dashboard-shell');
    const addButton = document.getElementById('dashboard-add-widget');
    const resetButton = document.getElementById('dashboard-reset-layout');
    const widgetTypeSelect = document.getElementById('dashboard-widget-type');
    const toolbarStatus = document.getElementById('dashboard-toolbar-status');
    const workspaceSelect = document.getElementById('dashboard-workspace-select');
    const workspaceSaveButton = document.getElementById('dashboard-workspace-save');
    const workspaceSaveAsButton = document.getElementById('dashboard-workspace-save-as');
    const workspaceResetButton = document.getElementById('dashboard-workspace-reset');
    const workspaceStatus = document.getElementById('dashboard-workspace-status');
    const workspaceSaveAsModal = document.getElementById('dashboard-workspace-save-as-modal');
    const workspaceSaveAsNameInput = document.getElementById('dashboard-workspace-save-as-name');
    const workspaceSaveAsStatus = document.getElementById('dashboard-workspace-save-as-status');
    const workspaceSaveAsConfirmButton = document.getElementById('dashboard-workspace-save-as-confirm');
    const workspaceSaveAsCancelButton = document.getElementById('dashboard-workspace-save-as-cancel');
    const workspaceEditOnlyControls = Array.from(document.querySelectorAll('[data-workspace-edit-only]'));
    const editToggleButton = document.getElementById('dashboard-edit-toggle');
    const cancelButton = document.getElementById('dashboard-cancel-toggle');
    const contentShell = document.querySelector('.content-shell');
    const scrollTopButton = document.getElementById('dashboard-scroll-top');
    const liveStatsContainer = document.querySelector('.archive-stats-inline[data-live-stats-url]');
    let refreshLiveStats = function () {
        return Promise.resolve();
    };

    function setButtonLabel(button, label) {
        if (!button) {
            return;
        }

        const labelTarget = button.querySelector('[data-button-label]');
        if (labelTarget) {
            labelTarget.textContent = label;
            return;
        }

        button.textContent = label;
    }

    if (liveStatsContainer) {
        refreshLiveStats = startLiveStatsPolling(liveStatsContainer);
    }

    if (!grid || !shell) {
        if (editToggleButton) {
            editToggleButton.disabled = true;
            editToggleButton.title = 'Dashboard editor unavailable: grid not found.';
        }
        if (cancelButton) {
            cancelButton.hidden = true;
            cancelButton.disabled = true;
        }
        return;
    }

    const columns = Number.parseInt(grid.dataset.columns || '48', 10);
    const rowHeight = Number.parseInt(grid.dataset.rowHeight || '7', 10);
    const gap = Number.parseInt(grid.dataset.gridGap || '6', 10);
    const dashboardGridVersion = Number.parseInt(grid.dataset.gridVersion || '3', 10);
    let authoredWidthPx = sanitizeAuthoredWidthPx(grid.dataset.authoredWidthPx || '');
    const maxGridY = 800;
    const maxWidgetHeight = 240;
    const minimumVisibleGridRows = 12;
    const minimumVisibleGridPadding = 24;
    const defaultLayoutRaw = grid.dataset.defaultLayout || '[]';
    const widgetMetaRaw = grid.dataset.widgetMeta || '{}';
    const initialLayoutRaw = grid.dataset.initialLayout || '';
    const initialWidgetPreferencesRaw = grid.dataset.widgetPreferences || '{}';
    const workspacesRaw = grid.dataset.workspaces || '[]';
    const widgetCardStylesRaw = grid.dataset.widgetCardStyles || '{}';
    const availableWidgetTypesRaw = grid.dataset.availableWidgetTypes || '[]';
    const singleInstanceMessagesRaw = grid.dataset.singleInstanceMessages || '{}';
    const viewableGalleriesRaw = grid.dataset.viewableGalleries || '[]';
    const layoutSaveUrl = grid.dataset.layoutSaveUrl || '';
    const widgetRefreshBaseUrl = grid.dataset.widgetRefreshBaseUrl || '';
    const widgetInstanceBaseUrl = grid.dataset.widgetInstanceBaseUrl || '';
    const widgetSettingsBaseUrl = grid.dataset.widgetSettingsBaseUrl || '';
    const workspaceSaveUrl = grid.dataset.workspaceSaveUrl || '';
    const workspaceActivateBaseUrl = grid.dataset.workspaceActivateBaseUrl || '';
    const workspaceContextSaveUrl = grid.dataset.workspaceContextSaveUrl || '';
    const initialActiveWorkspaceId = Number.parseInt(grid.dataset.activeWorkspaceId || '', 10) || null;
    const csrfToken = grid.dataset.csrfToken || '';
    const fallbackMarkup = grid.innerHTML;
    const maxQuickUploadItems = 10;
    const quickUploadTargetStorageKey = (grid.dataset.storageKey || 'bluehour-atlas-dashboard') + '-quick-upload-target';
    const temporaryPageContextStorageKey = (grid.dataset.storageKey || 'bluehour-atlas-dashboard') + '-page-context';
    const temporaryPageContextTtlMs = 5 * 60 * 1000;
    const widgetTypeAliases = {
        gallery_updates: 'archive_updates',
    };
    const instanceWidgetTypes = new Set([
        'archive_viewer',
        'image_of_day',
        'my_archives',
        'recent_uploads',
    ]);
    const debugCopyWidgetTypes = new Set([
        'debug_shared_context',
        'debug_recent_events',
        'debug_registered_widgets',
    ]);
    const widgetMeta = parseJsonObject(widgetMetaRaw);
    const defaultLayout = normalizeDefaultLayout(parseJsonArray(defaultLayoutRaw));
    const singleInstanceWidgetMessages = parseJsonObject(singleInstanceMessagesRaw);
    const availableWidgetTypes = parseJsonArray(availableWidgetTypesRaw).filter(function (type) {
        return typeof type === 'string' && Boolean(widgetMeta[type]);
    });
    const availableWidgetTypeSet = new Set(availableWidgetTypes);

    const widgetCardStyles = parseJsonObject(widgetCardStylesRaw);
    const viewableGalleries = parseJsonArray(viewableGalleriesRaw);
    let widgetPreferences = normalizeWidgetPreferencesPayload(parseJsonObject(initialWidgetPreferencesRaw));
    let savedWorkspaces = parseJsonArray(workspacesRaw);
    let activeWorkspaceId = initialActiveWorkspaceId;
    let activeWorkspaceSnapshot = null;
    const copyFeedbackDelayMs = 2000;

    let layout = cloneLayout(defaultLayout);
    try {
        layout = sanitizeLayout(loadLayout());
    } catch (_error) {
        layout = cloneLayout(defaultLayout);
    }
    let interaction = null;
    let isEditMode = false;
    let saveInFlight = false;
    let isRenderRecovery = false;
    let editStartLayout = cloneLayout(layout);
    let activeWidgetSettingsRequest = null;
    let pageWidgetRuntime = null;
    let quickUploadProgressState = {
        active: false,
        percent: 0,
    };
    let workspaceContextSyncTimer = null;

    grid.dataset.pageContext = JSON.stringify(resolveInitialDashboardPageContext());

    applyAuthoredWidth();
    applyEditMode();
    if (!hydrateRenderedGrid()) {
        render();
    } else {
        finalizeRenderedGrid();
    }
    pageWidgetRuntime = bootPageWidgetRuntime();
    activeWorkspaceSnapshot = activeWorkspaceId ? currentWorkspaceComparableState() : null;
    bindWorkspaceControls();
    bindWorkspaceContextSync();
    bindMyImagesGridContextRefresh();
    bindScrollTopButton();
    bindTemporaryPageContextLifecycle();

    window.addEventListener('pageshow', function () {
        if (grid.childElementCount === 0) {
            layout = sanitizeLayout(loadLayout());
            render();
        }
    });

    window.addEventListener('resize', function () {
        if (isEditMode || interaction) {
            syncInteractionOverlay();
        }

        positionWorkspaceSaveAsDialog();
    });

    window.addEventListener('scroll', function () {
        if (isEditMode || interaction) {
            syncInteractionOverlay();
        }

        positionWorkspaceSaveAsDialog();
    }, { passive: true });

    window.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && workspaceSaveAsModal?.hidden === false) {
            event.preventDefault();
            closeWorkspaceSaveAsDialog();
        }
    });

    function handleEditToggleClick(event) {
        if (event) {
            event.preventDefault();
        }

        if (saveInFlight) {
            return;
        }

        if (!isEditMode) {
            editStartLayout = cloneLayout(layout);
            isEditMode = true;
            applyEditMode();
            render();
            return;
        }

        if (!isLayoutDirty()) {
            syncEditActionState();
            return;
        }

        saveLayoutToProfile();
    }

    editToggleButton?.addEventListener('click', handleEditToggleClick);
    cancelButton?.addEventListener('click', handleCancelClick);

    widgetTypeSelect?.addEventListener('change', function () {
        refreshWidgetPickerState();
    });

    addButton?.addEventListener('click', function (event) {
        if (event) {
            event.preventDefault();
        }

        if (!isEditMode) {
            return;
        }

        const type = widgetTypeSelect?.value || availableWidgetTypes[0] || '';
        if (!widgetMeta[type] || !availableWidgetTypeSet.has(type)) {
            return;
        }

        if (singleInstanceWidgetMessages[type] && layout.some(function (widget) { return widget.type === type; })) {
            setToolbarStatus(singleInstanceWidgetMessages[type]);
            return;
        }

        const model = createWidget(type);
        layout.push(model);
        settleLayout(model.id);
        ensureWidgetPreference(model);
        setToolbarStatus('');
        render();
    });

    resetButton?.addEventListener('click', function () {
        if (!isEditMode) {
            return;
        }

        layout = cloneLayout(defaultLayout);
        setToolbarStatus('');
        render();
    });

    function isLayoutDirty() {
        return JSON.stringify(layoutForSave()) !== JSON.stringify(cloneLayout(editStartLayout));
    }

    function createWidget(type) {
        const meta = widgetMeta[type];
        const suffix = Math.random().toString(36).slice(2, 8);
        const currentMaxY = layout.reduce(function (maxY, widget) {
            return Math.max(maxY, widget.y + widget.h);
        }, 0);

        return {
            id: type + '-' + Date.now() + '-' + suffix,
            type: type,
            x: 0,
            y: currentMaxY,
            w: clamp(meta.defaultW, meta.minW, columns),
            h: clamp(meta.defaultH, meta.minH, maxWidgetHeight),
            grid_version: dashboardGridVersion,
        };
    }

    function render() {
        try {
            const previousWidgetBodies = new Map(
                Array.from(grid.querySelectorAll('.dash-widget[data-widget-id]')).map(function (widgetElement) {
                    return [
                        widgetElement.dataset.widgetId || '',
                        widgetElement.querySelector('.dash-widget-body')?.innerHTML || '',
                    ];
                }).filter(function (entry) {
                    return Boolean(entry[0]);
                })
            );

            grid.innerHTML = '';

            const ordered = cloneLayout(layout).sort(function (a, b) {
                if (a.y !== b.y) {
                    return a.y - b.y;
                }
                return a.x - b.x;
            });

            ordered.forEach(function (widget) {
                const meta = widgetMeta[widget.type];
                if (!meta) {
                    return;
                }

                const widgetElement = document.createElement('article');
                widgetElement.className = 'dash-widget';
                if (interaction && interaction.id === widget.id) {
                    widgetElement.classList.add('is-dash-active');
                }
                widgetElement.dataset.widgetType = widget.type;
                widgetElement.dataset.widgetHeight = String(widget.h);
                widgetElement.dataset.widgetCompact = isQuickUploadCompact(widget) ? 'true' : 'false';
                widgetElement.dataset.widgetNarrow = isWidgetNarrow(widget) ? 'true' : 'false';
                widgetElement.style.gridColumn = String(widget.x + 1) + ' / span ' + String(widget.w);
                widgetElement.style.gridRow = String(widget.y + 1) + ' / span ' + String(widget.h);
                widgetElement.dataset.widgetId = widget.id;
                applyWidgetPresentation(widgetElement, widget);

                const header = document.createElement('header');
                header.className = 'dash-widget-header';
                if (isEditMode) {
                    header.title = 'Drag to move widget';
                }

                const headerMain = document.createElement('div');
                headerMain.className = 'dash-widget-header-main';

                const title = document.createElement('h3');
                title.className = 'dash-widget-title';
                title.textContent = widgetTitleForModel(widget);
                headerMain.appendChild(title);

                if (widget.type === 'quick_upload') {
                    const progress = document.createElement('div');
                    progress.className = 'dash-widget-header-progress';
                    progress.dataset.quickUploadProgress = '';
                    progress.hidden = true;
                    progress.setAttribute('aria-hidden', 'true');

                    const progressBar = document.createElement('span');
                    progressBar.className = 'dash-widget-header-progress-bar';
                    progressBar.dataset.quickUploadProgressBar = '';
                    progress.appendChild(progressBar);
                    headerMain.appendChild(progress);
                }

                const headerAside = document.createElement('div');
                headerAside.className = 'dash-widget-header-aside';

                const headerMeta = document.createElement('span');
                headerMeta.className = 'dash-widget-header-meta';
                headerMeta.dataset.widgetHeaderMeta = '';
                headerMeta.hidden = true;
                headerAside.appendChild(headerMeta);

                if (widgetHasSettingsButton(widget.type)) {
                    const tools = document.createElement('div');
                    tools.className = 'dash-widget-tools';
                    if (widgetHasRefreshButton(widget.type)) {
                        const refreshButton = createWidgetRefreshButton(widgetTitleForModel(widget));
                        tools.appendChild(refreshButton);
                    }
                    if (widgetHasCopyButton(widget.type)) {
                        tools.appendChild(createWidgetCopyButton(widgetTitleForModel(widget)));
                    }
                    if (widget.type === 'archive_selector') {
                        tools.appendChild(createArchiveSelectorClearSearchButton());
                        tools.appendChild(createArchiveSelectorSearchButton());
                        tools.appendChild(createArchiveSelectorMaximizeButton());
                    }
                    if (widget.type === 'my_images_grid') {
                        tools.appendChild(createImageGridMaximizeButton());
                    }
                    if (widget.type === 'image_inspector') {
                        tools.appendChild(createImageInspectorMaximizeButton());
                    }
                    tools.appendChild(createWidgetSettingsButton(widgetTitleForModel(widget)));
                    headerAside.appendChild(tools);
                }

                const controls = document.createElement('div');
                controls.className = 'dash-widget-controls';

                header.addEventListener('pointerdown', function (event) {
                    if (!isEditMode) {
                        return;
                    }

                    if (event.target.closest('button, a, input, select, textarea')) {
                        return;
                    }

                    beginInteraction(event, widget.id, 'move');
                });

                const removeButton = document.createElement('button');
                removeButton.type = 'button';
                removeButton.className = 'dash-widget-remove';
                removeButton.textContent = 'Remove';
                removeButton.addEventListener('click', function () {
                    if (!isEditMode) {
                        return;
                    }

                    layout = layout.filter(function (item) {
                        return item.id !== widget.id;
                    });
                    render();
                });

                controls.append(removeButton);
                headerAside.appendChild(controls);
                if (headerAside.childElementCount > 0) {
                    header.append(headerMain, headerAside);
                } else {
                    header.append(headerMain);
                }

                const body = document.createElement('div');
                body.className = 'dash-widget-body';
                body.dataset.widgetBody = '';

                if (previousWidgetBodies.has(widget.id)) {
                    body.innerHTML = previousWidgetBodies.get(widget.id) || '';
                } else {
                    body.innerHTML = widgetLoadingMarkup();
                }

                const leftResizeHandle = document.createElement('button');
                leftResizeHandle.type = 'button';
                leftResizeHandle.className = 'dash-widget-resize dash-widget-resize-left';
                leftResizeHandle.setAttribute('aria-label', 'Resize widget from lower left corner');
                leftResizeHandle.addEventListener('pointerdown', function (event) {
                    if (!isEditMode) {
                        return;
                    }
                    beginInteraction(event, widget.id, 'resize-left');
                });

                const rightResizeHandle = document.createElement('button');
                rightResizeHandle.type = 'button';
                rightResizeHandle.className = 'dash-widget-resize dash-widget-resize-right';
                rightResizeHandle.setAttribute('aria-label', 'Resize widget from lower right corner');
                rightResizeHandle.addEventListener('pointerdown', function (event) {
                    if (!isEditMode) {
                        return;
                    }
                    beginInteraction(event, widget.id, 'resize');
                });

                widgetElement.append(header, body, leftResizeHandle, rightResizeHandle);
                grid.appendChild(widgetElement);
                syncWidgetHeaderMetaFromBody(widgetElement);
            });
        } catch (_error) {
            restoreFallbackMarkup();
            return;
        }

        if (grid.childElementCount === 0 && !isRenderRecovery) {
            isRenderRecovery = true;
            layout = cloneLayout(defaultLayout);
            if (layout[0]) {
                settleLayout(layout[0].id);
                render();
            }
            isRenderRecovery = false;
        }

        finalizeRenderedGrid();
    }

    function hydrateRenderedGrid() {
        if (!grid || isEditMode) {
            return false;
        }

        const renderedWidgets = Array.from(grid.querySelectorAll('.dash-widget[data-widget-id]'));
        if (renderedWidgets.length !== layout.length) {
            return false;
        }

        const layoutById = new Map(layout.map(function (widget) {
            return [widget.id, widget];
        }));

        const canHydrate = renderedWidgets.every(function (widgetElement) {
            const widgetId = widgetElement.dataset.widgetId || '';
            const widget = layoutById.get(widgetId);

            return Boolean(widget && widgetMeta[widget.type]);
        });

        if (!canHydrate) {
            return false;
        }

        renderedWidgets.forEach(function (widgetElement) {
            const widgetId = widgetElement.dataset.widgetId || '';
            const widget = layoutById.get(widgetId);
            if (!widget) {
                return;
            }

            widgetElement.dataset.widgetType = widget.type;
            widgetElement.dataset.widgetHeight = String(widget.h);
            widgetElement.dataset.widgetCompact = isQuickUploadCompact(widget) ? 'true' : 'false';
            widgetElement.dataset.widgetNarrow = isWidgetNarrow(widget) ? 'true' : 'false';
            widgetElement.style.gridColumn = String(widget.x + 1) + ' / span ' + String(widget.w);
            widgetElement.style.gridRow = String(widget.y + 1) + ' / span ' + String(widget.h);
            widgetElement.classList.toggle('is-dash-active', Boolean(interaction && interaction.id === widget.id));
            applyWidgetPresentation(widgetElement, widget);
        });

        return true;
    }

    function finalizeRenderedGrid() {
        bindQuickUploadWidgets();
        bindManagedImageDeleteWidgets();
        bindWidgetRefreshButtons();
        bindWidgetCopyButtons();
        bindWidgetSettingsButtons();
        syncQuickUploadHeaderProgress();
        syncInteractionOverlay();
        if (!isEditMode) {
            refreshVisibleWidgetBodies();
        }
        if (pageWidgetRuntime) {
            pageWidgetRuntime.sync();
        }
        syncEditActionState();
    }

    function beginInteraction(event, widgetId, mode) {
        if (!isEditMode) {
            return;
        }

        event.preventDefault();
        const widget = layout.find(function (item) {
            return item.id === widgetId;
        });
        if (!widget) {
            return;
        }

        interaction = {
            id: widgetId,
            mode: mode,
            startX: event.clientX,
            startY: event.clientY,
            originX: widget.x,
            originY: widget.y,
            originW: widget.w,
            originH: widget.h,
        };

        document.body.classList.add('is-dash-interacting');
        showInteractionOverlay();
        window.addEventListener('pointermove', handlePointerMove);
        window.addEventListener('pointerup', endInteraction);
    }

    function handlePointerMove(event) {
        if (!interaction) {
            return;
        }

        const widget = layout.find(function (item) {
            return item.id === interaction.id;
        });
        if (!widget) {
            return;
        }

        const trackWidth = grid.clientWidth - gap * (columns - 1);
        const columnWidth = trackWidth > 0 ? trackWidth / columns : 1;
        const stepX = columnWidth + gap;
        const stepY = rowHeight + gap;

        const dx = event.clientX - interaction.startX;
        const dy = event.clientY - interaction.startY;

        if (interaction.mode === 'move') {
            const x = interaction.originX + Math.round(dx / stepX);
            const y = interaction.originY + Math.round(dy / stepY);
            widget.x = clamp(x, 0, columns - widget.w);
            widget.y = Math.max(0, y);
        } else if (interaction.mode === 'resize-left') {
            const meta = widgetMeta[widget.type];
            const rightEdge = interaction.originX + interaction.originW;
            const proposedLeft = interaction.originX + Math.round(dx / stepX);
            const maxLeft = Math.max(0, rightEdge - meta.minW);
            const x = clamp(proposedLeft, 0, maxLeft);
            const h = interaction.originH + Math.round(dy / stepY);

            widget.x = x;
            widget.w = clamp(rightEdge - x, meta.minW, columns - x);
            widget.h = clamp(h, meta.minH, maxWidgetHeight);
        } else {
            const meta = widgetMeta[widget.type];
            const w = interaction.originW + Math.round(dx / stepX);
            const h = interaction.originH + Math.round(dy / stepY);
            widget.w = clamp(w, meta.minW, columns - widget.x);
            widget.h = clamp(h, meta.minH, maxWidgetHeight);
        }

        resolveAnchorPlacement(widget.id);
        syncInteractionOverlay();
        render();
    }

    function endInteraction() {
        interaction = null;
        document.body.classList.remove('is-dash-interacting');
        hideInteractionOverlay();
        window.removeEventListener('pointermove', handlePointerMove);
        window.removeEventListener('pointerup', endInteraction);
    }

    function settleLayout(anchorId) {
        layout = cloneLayout(layout);

        const ordered = layout.sort(function (a, b) {
            if (a.id === anchorId) {
                return -1;
            }
            if (b.id === anchorId) {
                return 1;
            }
            if (a.y !== b.y) {
                return a.y - b.y;
            }
            return a.x - b.x;
        });

        const settled = [];
        ordered.forEach(function (item) {
            const meta = widgetMeta[item.type];
            if (!meta) {
                return;
            }

            item.w = clamp(item.w, meta.minW, columns);
            item.h = clamp(item.h, meta.minH, maxWidgetHeight);
            item.x = clamp(item.x, 0, columns - item.w);
            item.y = Math.max(0, item.y);

            while (settled.some(function (placed) {
                return collides(item, placed);
            })) {
                item.y += 1;
            }

            settled.push(item);
        });

        layout = settled;
    }

    function resolveAnchorPlacement(anchorId) {
        layout = cloneLayout(layout);

        const anchor = layout.find(function (item) {
            return item.id === anchorId;
        });
        if (!anchor) {
            return;
        }

        const meta = widgetMeta[anchor.type];
        if (!meta) {
            return;
        }

        anchor.w = clamp(anchor.w, meta.minW, columns);
        anchor.h = clamp(anchor.h, meta.minH, maxWidgetHeight);
        anchor.x = clamp(anchor.x, 0, columns - anchor.w);
        anchor.y = Math.max(0, anchor.y);

        while (layout.some(function (placed) {
            return placed.id !== anchor.id && collides(anchor, placed);
        })) {
            anchor.y += 1;
        }
    }

    function collides(a, b) {
        const aRight = a.x + a.w;
        const bRight = b.x + b.w;
        const aBottom = a.y + a.h;
        const bBottom = b.y + b.h;

        return !(aRight <= b.x || bRight <= a.x || aBottom <= b.y || bBottom <= a.y);
    }

    function sanitizeLayout(rawLayout) {
        if (!Array.isArray(rawLayout) || rawLayout.length === 0) {
            return cloneLayout(defaultLayout);
        }

        const upgradedLayout = upgradeLegacyLayout(rawLayout);

        const hasLegacyArchiveStats = upgradedLayout.some(function (item) {
            return item && item.type === 'archive_stats';
        });

        if (hasLegacyArchiveStats) {
            return cloneLayout(defaultLayout);
        }

        const hasOnlyFullWidthWidgets = upgradedLayout.length === 2 && upgradedLayout.every(function (item) {
            if (!item || typeof item !== 'object' || !widgetMeta[item.type] || !availableWidgetTypeSet.has(item.type)) {
                return false;
            }
            return (Number.parseInt(item.w, 10) || columns) >= columns;
        });

        if (hasOnlyFullWidthWidgets) {
            return cloneLayout(defaultLayout);
        }

        const clean = upgradedLayout
            .map(function (item) {
                if (!item || typeof item !== 'object') {
                    return item;
                }

                const canonicalType = canonicalWidgetType(item.type);
                const canonicalId = typeof item.id === 'string' && item.id.indexOf('gallery_updates-') === 0
                    ? 'archive_updates-' + item.id.slice('gallery_updates-'.length)
                    : item.id;

                return Object.assign({}, item, {
                    id: canonicalId,
                    type: canonicalType,
                });
            })
            .filter(function (item) {
                return item && typeof item === 'object' && widgetMeta[item.type] && availableWidgetTypeSet.has(item.type);
            })
            .map(function (item) {
                const meta = widgetMeta[item.type];
                return {
                    id: String(item.id || item.type + '-' + Date.now()),
                    type: item.type,
                    x: clamp(Number.parseInt(item.x, 10) || 0, 0, columns - meta.minW),
                    y: clamp(Number.parseInt(item.y, 10) || 0, 0, maxGridY),
                    w: clamp(Number.parseInt(item.w, 10) || meta.defaultW, meta.minW, columns),
                    h: clamp(Number.parseInt(item.h, 10) || meta.defaultH, meta.minH, maxWidgetHeight),
                    grid_version: Number.parseInt(item.grid_version, 10) || dashboardGridVersion,
                };
            });

        if (clean.length === 0) {
            return cloneLayout(defaultLayout);
        }

        layout = enforceSingleInstanceLayout(clean);
        settleLayout(clean[0].id);
        normalizeLayoutOrigin();

        return layout;
    }

    function upgradeLegacyLayout(rawLayout) {
        if (!Array.isArray(rawLayout) || rawLayout.length === 0) {
            return rawLayout;
        }

        const hasCurrentGridVersion = rawLayout.some(function (item) {
            return Number.parseInt(item?.grid_version, 10) >= dashboardGridVersion;
        });

        if (hasCurrentGridVersion) {
            return rawLayout;
        }

        const looksLegacy = rawLayout.every(function (item) {
            return item
                && typeof item === 'object'
                && Number.parseInt(item.x, 10) <= 11
                && Number.parseInt(item.w, 10) <= 12
                && Number.parseInt(item.h, 10) <= 24;
        });

        const looksTwentyFourColumnGrid = rawLayout.every(function (item) {
            return item
                && typeof item === 'object'
                && Number.parseInt(item.x, 10) <= 23
                && Number.parseInt(item.w, 10) <= 24
                && Number.parseInt(item.h, 10) <= 120;
        });

        if (!looksLegacy && !looksTwentyFourColumnGrid) {
            return rawLayout;
        }

        const scaleFactor = looksLegacy ? 4 : 2;

        return rawLayout.map(function (item) {
            return {
                id: item.id,
                type: item.type,
                x: Math.max(0, (Number.parseInt(item.x, 10) || 0) * scaleFactor),
                y: Math.max(0, (Number.parseInt(item.y, 10) || 0) * scaleFactor),
                w: Math.max(1, (Number.parseInt(item.w, 10) || 1) * scaleFactor),
                h: Math.max(1, (Number.parseInt(item.h, 10) || 1) * scaleFactor),
                grid_version: dashboardGridVersion,
            };
        });
    }

    function loadLayout() {
        try {
            if (!initialLayoutRaw) {
                return null;
            }
            const parsed = JSON.parse(initialLayoutRaw);
            return Array.isArray(parsed) ? parsed : null;
        } catch (_error) {
            return null;
        }
    }

    function normalizeDefaultLayout(layoutItems) {
        if (!Array.isArray(layoutItems)) {
            return [];
        }

        return layoutItems
            .map(function (item) {
                if (!item || typeof item !== 'object') {
                    return item;
                }

                return Object.assign({}, item, {
                    type: canonicalWidgetType(item.type),
                });
            })
            .filter(function (item) {
                return item && typeof item === 'object' && widgetMeta[item.type];
            })
            .map(function (item) {
                const meta = widgetMeta[item.type];
                return {
                    id: String(item.id || item.type + '-1'),
                    type: item.type,
                    x: clamp(Number.parseInt(item.x, 10) || 0, 0, columns - (meta.minW || 1)),
                    y: Math.max(0, Number.parseInt(item.y, 10) || 0),
                    w: clamp(Number.parseInt(item.w, 10) || meta.defaultW || 1, meta.minW || 1, columns),
                    h: clamp(Number.parseInt(item.h, 10) || meta.defaultH || 1, meta.minH || 1, maxWidgetHeight),
                    grid_version: Number.parseInt(item.grid_version, 10) || dashboardGridVersion,
                };
            });
    }

    function layoutForSave() {
        return cloneLayout(layout).map(function (item) {
            return {
                id: item.id,
                type: item.type,
                x: item.x,
                y: item.y,
                w: item.w,
                h: item.h,
                grid_version: dashboardGridVersion,
            };
        });
    }

    function sanitizeAuthoredWidthPx(value) {
        const parsed = Number.parseInt(value, 10);
        if (!Number.isFinite(parsed) || parsed < 320) {
            return null;
        }

        return Math.min(parsed, 10000);
    }

    function currentAuthoredWidthPx() {
        const width = Math.round(shell.getBoundingClientRect().width || grid.getBoundingClientRect().width || 0);
        return sanitizeAuthoredWidthPx(width);
    }

    function applyAuthoredWidth() {
        if (authoredWidthPx) {
            shell.style.setProperty('--dashboard-authored-width', authoredWidthPx + 'px');
            grid.dataset.authoredWidthPx = String(authoredWidthPx);
            return;
        }

        shell.style.removeProperty('--dashboard-authored-width');
        delete grid.dataset.authoredWidthPx;
    }

    function saveLayoutToProfile() {
        if (!layoutSaveUrl) {
            isEditMode = false;
            applyEditMode();
            render();
            return;
        }

        saveInFlight = true;
        if (editToggleButton) {
            editToggleButton.disabled = true;
            setButtonLabel(editToggleButton, 'Applying...');
        }
        if (cancelButton) {
            cancelButton.disabled = true;
        }

        fetch(layoutSaveUrl, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
                layout: layoutForSave(),
                authored_width_px: currentAuthoredWidthPx(),
            }),
        })
            .then(function (response) {
                return response.json().catch(function () {
                    return {};
                }).then(function (payload) {
                    if (!response.ok) {
                        throw new Error(payload && payload.message ? payload.message : 'Unable to save layout');
                    }
                    return payload;
                });
            })
            .then(function (payload) {
                authoredWidthPx = sanitizeAuthoredWidthPx(payload?.authored_width_px ?? currentAuthoredWidthPx());
                applyAuthoredWidth();
                editStartLayout = cloneLayout(layout);
                isEditMode = false;
                applyEditMode();
                setToolbarStatus('');
                render();
            })
            .catch(function (error) {
                setToolbarStatus(error.message || 'Could not save homepage layout.');
                applyEditMode();
            })
            .finally(function () {
                saveInFlight = false;
                syncEditActionState();
            });
    }

    function cloneLayout(source) {
        return source.map(function (item) {
            return {
                id: item.id,
                type: item.type,
                x: item.x,
                y: item.y,
                w: item.w,
                h: item.h,
                grid_version: item.grid_version || dashboardGridVersion,
            };
        });
    }

    function normalizeLayoutOrigin() {
        if (!Array.isArray(layout) || layout.length === 0) {
            return;
        }

        const minY = layout.reduce(function (lowest, item) {
            return Math.min(lowest, item.y);
        }, Number.POSITIVE_INFINITY);

        if (!Number.isFinite(minY) || minY <= 0) {
            return;
        }

        layout = layout.map(function (item) {
            return {
                id: item.id,
                type: item.type,
                x: item.x,
                y: Math.max(0, item.y - minY),
                w: item.w,
                h: item.h,
                grid_version: item.grid_version || dashboardGridVersion,
            };
        });
    }

    function restoreFallbackMarkup() {
        if (typeof fallbackMarkup !== 'string' || fallbackMarkup.trim() === '') {
            return;
        }
        grid.innerHTML = fallbackMarkup;
        bindQuickUploadWidgets();
        bindManagedImageDeleteWidgets();
        bindWidgetSettingsButtons();
        pageWidgetRuntime?.sync();
    }

    function bootPageWidgetRuntime() {
        if (!window.BluehourWidgetRuntime || typeof window.BluehourWidgetRuntime.boot !== 'function') {
            return null;
        }

        return window.BluehourWidgetRuntime.boot(grid);
    }

    function bindWorkspaceControls() {
        refreshWorkspaceControls();

        workspaceSaveButton?.addEventListener('click', function () {
            saveActiveWorkspaceSnapshot();
        });

        workspaceSaveAsButton?.addEventListener('click', function () {
            openWorkspaceSaveAsDialog();
        });

        workspaceResetButton?.addEventListener('click', function () {
            resetWorkspaceSnapshot();
        });

        workspaceSaveAsConfirmButton?.addEventListener('click', function () {
            saveWorkspaceSnapshot();
        });

        workspaceSaveAsCancelButton?.addEventListener('click', function () {
            closeWorkspaceSaveAsDialog();
        });

        workspaceSaveAsModal?.addEventListener('click', function (event) {
            if (event.target === workspaceSaveAsModal) {
                closeWorkspaceSaveAsDialog();
            }
        });

        workspaceSaveAsNameInput?.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                saveWorkspaceSnapshot();
                return;
            }

            if (event.key === 'Escape') {
                event.preventDefault();
                closeWorkspaceSaveAsDialog();
            }
        });

        workspaceSelect?.addEventListener('change', function () {
            const workspaceId = Number.parseInt(workspaceSelect.value || '', 10) || null;

            if (!workspaceId) {
                refreshWorkspaceControls();
                setWorkspaceStatus('');
                return;
            }

            if (workspaceId === activeWorkspaceId) {
                setWorkspaceStatus('');
                return;
            }

            activateWorkspaceSnapshot(workspaceId);
        });
    }

    function bindWorkspaceContextSync() {
        if (!pageWidgetRuntime || !pageWidgetRuntime.contextStore || typeof pageWidgetRuntime.contextStore.subscribe !== 'function') {
            return;
        }

        pageWidgetRuntime.contextStore.subscribe([], function () {
            persistTemporaryPageContext(currentPageContextSnapshot());

            if (!workspaceContextSaveUrl) {
                return;
            }

            window.clearTimeout(workspaceContextSyncTimer);
            workspaceContextSyncTimer = window.setTimeout(function () {
                persistActiveWorkspaceContext();
            }, 350);
        }, {
            widgetId: 'workspace.system',
        });
    }

    function resolveInitialDashboardPageContext() {
        const serverContext = parseJsonObject(grid.dataset.pageContext || '{}');
        const clientContext = readTemporaryPageContext();

        if (grid.dataset.pageId !== 'my-images' || !clientContext) {
            return serverContext;
        }

        return mergePlainObjects(serverContext, clientContext.context || {});
    }

    function mergePlainObjects(base, patch) {
        const normalizedBase = parsePlainObject(base);
        const normalizedPatch = parsePlainObject(patch);
        const next = Object.assign({}, normalizedBase);

        Object.keys(normalizedPatch).forEach(function (key) {
            const baseValue = normalizedBase[key];
            const patchValue = normalizedPatch[key];
            if (
                baseValue
                && typeof baseValue === 'object'
                && !Array.isArray(baseValue)
                && patchValue
                && typeof patchValue === 'object'
                && !Array.isArray(patchValue)
            ) {
                next[key] = mergePlainObjects(baseValue, patchValue);
                return;
            }

            next[key] = patchValue;
        });

        return next;
    }

    function readTemporaryPageContext() {
        if (grid.dataset.pageId !== 'my-images') {
            return null;
        }

        try {
            const raw = window.sessionStorage.getItem(temporaryPageContextStorageKey);
            if (!raw) {
                return null;
            }

            const payload = JSON.parse(raw);
            const expiresAt = Number.parseInt(payload?.expiresAt || '', 10) || 0;
            if (!payload || typeof payload !== 'object' || expiresAt <= Date.now()) {
                window.sessionStorage.removeItem(temporaryPageContextStorageKey);
                return null;
            }

            return payload;
        } catch (_error) {
            window.sessionStorage.removeItem(temporaryPageContextStorageKey);
            return null;
        }
    }

    function persistTemporaryPageContext(context) {
        if (grid.dataset.pageId !== 'my-images') {
            return;
        }

        try {
            window.sessionStorage.setItem(temporaryPageContextStorageKey, JSON.stringify({
                expiresAt: Date.now() + temporaryPageContextTtlMs,
                context: context || {},
            }));
        } catch (_error) {
            // Ignore storage failures and keep server-backed persistence.
        }
    }

    function clearTemporaryPageContext() {
        try {
            window.sessionStorage.removeItem(temporaryPageContextStorageKey);
        } catch (_error) {
            // Ignore storage failures.
        }
    }

    function bindTemporaryPageContextLifecycle() {
        if (grid.dataset.pageId !== 'my-images') {
            return;
        }

        window.addEventListener('pagehide', function () {
            persistTemporaryPageContext(currentPageContextSnapshot());
            persistActiveWorkspaceContext({
                keepalive: true,
            });
        });

        document.querySelectorAll('form[action$=\"/logout\"]').forEach(function (form) {
            form.addEventListener('submit', function () {
                clearTemporaryPageContext();
            });
        });
    }

    function currentMyImagesGridQuery(overrides) {
        const context = currentPageContextSnapshot();
        const archiveId = Number.parseInt(context?.selection?.archiveId || context?.search?.archiveId || '', 10) || null;
        const selectedImageId = Number.parseInt(context?.selection?.imageId || '', 10) || null;
        const searchText = String(context?.search?.text || '').trim();
        const query = Object.assign({}, overrides || {});
        const loadedPages = Number.parseInt(context?.view?.imageGridLoadedPages || '', 10) || 1;
        const pageSize = Number.parseInt(context?.view?.imageGridPageSize || '', 10) || 60;

        if (archiveId) {
            query.archive_id = archiveId;
        }

        if (searchText !== '') {
            query.search_text = searchText;
        }

        if (selectedImageId) {
            query.selected_image_id = selectedImageId;
        }

        if (!Object.prototype.hasOwnProperty.call(query, 'page') && loadedPages > 1) {
            query.page = 1;
        }

        if (!Object.prototype.hasOwnProperty.call(query, 'per_page') && loadedPages > 1) {
            query.per_page = Math.min(loadedPages * pageSize, 120);
        }

        return query;
    }

    function refreshMyImagesGridForCurrentContext() {
        return refreshWidgetInstancesByType(['my_images_grid'], {
            query: currentMyImagesGridQuery(),
        });
    }

    function syncImageInspectorSelectionForCurrentArchive() {
        const context = currentPageContextSnapshot();
        const selectedArchiveId = Number.parseInt(context?.selection?.archiveId || '', 10) || null;

        if (!selectedArchiveId) {
            return;
        }

        const imageGridRoot = document.querySelector('[data-managed-image-grid]');
        if (!imageGridRoot) {
            return;
        }

        const firstVisibleCard = Array.from(imageGridRoot.querySelectorAll('[data-managed-image-card]'))
            .find(function (card) {
                return !card.hidden;
            }) || null;

        if (firstVisibleCard) {
            const currentImageId = Number.parseInt(context?.selection?.imageId || '', 10) || null;
            const firstImageId = Number.parseInt(firstVisibleCard.dataset.imageId || '', 10) || null;

            if (!firstImageId) {
                return;
            }

            if (currentImageId !== firstImageId) {
                widgetRuntimePatchContext({
                    selection: {
                        imageId: firstImageId,
                        imageIds: [firstImageId],
                    },
                }, {
                    sourceWidgetId: 'my-images-grid.system',
                });
            }

            widgetRuntimeEmit('image.selected', {
                imageId: firstImageId,
            }, {
                sourceWidgetId: 'my-images-grid.system',
            });

            return;
        }

        const currentImageId = Number.parseInt(context?.selection?.imageId || '', 10) || null;
        const noResultsMessage = imageGridRoot.dataset.emptyMessageNoResults
            || 'There are no images to display from the selected archive.';

        if (currentImageId !== null) {
            widgetRuntimePatchContext({
                selection: {
                    imageId: null,
                    imageIds: [],
                },
            }, {
                sourceWidgetId: 'my-images-grid.system',
            });
        }

        widgetRuntimeEmit('image.cleared', {
            imageId: currentImageId,
            emptyMessage: noResultsMessage,
        }, {
            sourceWidgetId: 'my-images-grid.system',
        });
    }

    function bindMyImagesGridContextRefresh() {
        if (!pageWidgetRuntime || !pageWidgetRuntime.contextStore || typeof pageWidgetRuntime.contextStore.subscribe !== 'function') {
            return;
        }

        pageWidgetRuntime.contextStore.subscribe(['selection.archiveId'], function () {
            refreshMyImagesGridForCurrentContext().then(function () {
                pageWidgetRuntime?.sync();
                widgetRuntimeEmit('images.refreshed', {
                    reason: 'archive-selection',
                }, {
                    sourceWidgetId: 'runtime.system',
                });
                syncImageInspectorSelectionForCurrentArchive();
            });
        }, {
            widgetId: 'my-images-grid.system',
        });

        const initialContext = currentPageContextSnapshot();
        const initialArchiveId = Number.parseInt(initialContext?.selection?.archiveId || initialContext?.search?.archiveId || '', 10) || null;
        if (initialArchiveId) {
            refreshMyImagesGridForCurrentContext();
        }
    }

    function refreshWorkspaceControls() {
        const activeWorkspace = savedWorkspaces.find(function (workspace) {
            return Number.parseInt(workspace.id, 10) === activeWorkspaceId;
        });
        const workspaceIsDirty = activeWorkspaceId !== null && workspaceSnapshotIsDirty();

        if (workspaceSelect) {
            const previousValue = workspaceSelect.value;
            workspaceSelect.innerHTML = '';

            const currentOption = document.createElement('option');
            currentOption.value = '';
            currentOption.textContent = 'Current Desktop';
            workspaceSelect.appendChild(currentOption);

            savedWorkspaces.forEach(function (workspace) {
                const option = document.createElement('option');
                option.value = String(workspace.id);
                option.textContent = workspace.name;
                workspaceSelect.appendChild(option);
            });

            workspaceSelect.value = activeWorkspaceId ? String(activeWorkspaceId) : '';
            if (workspaceSelect.value === '' && previousValue && previousValue !== '') {
                workspaceSelect.value = '';
            }

            workspaceSelect.disabled = saveInFlight || isEditMode;
        }

        workspaceEditOnlyControls.forEach(function (control) {
            if (control instanceof HTMLElement) {
                control.hidden = !isEditMode;
            }
        });

        if (workspaceSaveButton) {
            workspaceSaveButton.disabled = saveInFlight || activeWorkspaceId === null || !workspaceIsDirty;
        }

        if (workspaceSaveAsButton) {
            workspaceSaveAsButton.disabled = saveInFlight;
        }

        if (workspaceResetButton) {
            workspaceResetButton.disabled = saveInFlight || activeWorkspaceId === null || !workspaceIsDirty;
        }

        syncWorkspaceSaveAsDialogState(activeWorkspace);
    }

    function currentPageContextSnapshot() {
        if (!pageWidgetRuntime || typeof pageWidgetRuntime.getContext !== 'function') {
            return parseJsonObject(grid.dataset.pageContext || '{}');
        }

        return pageWidgetRuntime.getContext();
    }

    function positionWorkspaceSaveAsDialog() {
        if (!workspaceSaveAsModal || workspaceSaveAsModal.hidden || !contentShell) {
            return;
        }

        const rect = contentShell.getBoundingClientRect();
        workspaceSaveAsModal.style.left = rect.left + 'px';
        workspaceSaveAsModal.style.top = rect.top + 'px';
        workspaceSaveAsModal.style.width = rect.width + 'px';
        workspaceSaveAsModal.style.height = rect.height + 'px';
    }

    function setWorkspaceSaveAsStatus(message) {
        if (workspaceSaveAsStatus) {
            workspaceSaveAsStatus.textContent = message || '';
        }
    }

    function syncWorkspaceSaveAsDialogState(activeWorkspace) {
        if (workspaceSaveAsNameInput) {
            workspaceSaveAsNameInput.disabled = saveInFlight;
        }

        if (workspaceSaveAsConfirmButton) {
            workspaceSaveAsConfirmButton.disabled = saveInFlight;
        }

        if (workspaceSaveAsCancelButton) {
            workspaceSaveAsCancelButton.disabled = saveInFlight;
        }

        if (workspaceSaveAsModal?.hidden === false) {
            positionWorkspaceSaveAsDialog();
        }

        if (workspaceSaveAsModal?.hidden === true && workspaceSaveAsNameInput && document.activeElement !== workspaceSaveAsNameInput) {
            workspaceSaveAsNameInput.value = activeWorkspace?.name || '';
            setWorkspaceSaveAsStatus('');
        }
    }

    function openWorkspaceSaveAsDialog() {
        if (!isEditMode) {
            setWorkspaceStatus('Enter layout edit mode to save a workspace.');
            return;
        }

        if (!workspaceSaveAsModal || !workspaceSaveAsNameInput) {
            setWorkspaceStatus('Save As is unavailable right now.');
            return;
        }

        const activeWorkspace = savedWorkspaces.find(function (workspace) {
            return Number.parseInt(workspace.id, 10) === activeWorkspaceId;
        });

        workspaceSaveAsNameInput.value = activeWorkspace?.name || '';
        setWorkspaceSaveAsStatus('');
        workspaceSaveAsModal.hidden = false;
        positionWorkspaceSaveAsDialog();
        window.requestAnimationFrame(function () {
            workspaceSaveAsNameInput.focus();
            workspaceSaveAsNameInput.select();
        });
    }

    function closeWorkspaceSaveAsDialog() {
        if (!workspaceSaveAsModal || saveInFlight) {
            return;
        }

        workspaceSaveAsModal.hidden = true;
        setWorkspaceSaveAsStatus('');
        workspaceSaveAsModal.style.removeProperty('left');
        workspaceSaveAsModal.style.removeProperty('top');
        workspaceSaveAsModal.style.removeProperty('width');
        workspaceSaveAsModal.style.removeProperty('height');
    }

    function saveWorkspaceSnapshot() {
        const workspaceName = (workspaceSaveAsNameInput?.value || '').trim().replace(/\s+/g, ' ').slice(0, 120);

        if (!workspaceSaveUrl) {
            setWorkspaceSaveAsStatus('Workspace saving is unavailable right now.');
            return;
        }

        if (!workspaceName) {
            setWorkspaceSaveAsStatus('Enter a workspace name first.');
            workspaceSaveAsNameInput?.focus();
            return;
        }

        setWorkspaceSaveAsStatus('Saving workspace...');
        refreshWorkspaceControls();

        fetch(workspaceSaveUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                name: workspaceName,
                layout: layoutForSave(),
                authored_width_px: currentAuthoredWidthPx(),
                widget_preferences: widgetPreferences,
                context: currentPageContextSnapshot(),
            }),
        })
            .then(handleJsonResponse('Could not save workspace.'))
            .then(function (payload) {
                applyWorkspacePayload(payload);
                closeWorkspaceSaveAsDialog();
                setWorkspaceStatus('Workspace saved as ' + (payload?.workspace?.name || workspaceName) + '.');
            })
            .catch(function (error) {
                setWorkspaceSaveAsStatus(error.message || 'Could not save workspace.');
            })
            .finally(function () {
                refreshWorkspaceControls();
            });
    }

    function saveActiveWorkspaceSnapshot() {
        const activeWorkspace = savedWorkspaces.find(function (workspace) {
            return Number.parseInt(workspace.id, 10) === activeWorkspaceId;
        });

        if (!activeWorkspaceId || !activeWorkspace) {
            setWorkspaceStatus('Select a saved workspace first.');
            return;
        }

        if (!workspaceSaveUrl) {
            setWorkspaceStatus('Workspace saving is unavailable right now.');
            return;
        }

        if (!workspaceSnapshotIsDirty()) {
            setWorkspaceStatus('No workspace changes to save.');
            return;
        }

        if (workspaceSaveButton) {
            workspaceSaveButton.disabled = true;
        }
        setWorkspaceStatus('Saving workspace...');

        fetch(workspaceSaveUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                workspace_id: activeWorkspaceId,
                name: activeWorkspace.name,
                layout: layoutForSave(),
                authored_width_px: currentAuthoredWidthPx(),
                widget_preferences: widgetPreferences,
                context: currentPageContextSnapshot(),
            }),
        })
            .then(handleJsonResponse('Could not save workspace.'))
            .then(function (payload) {
                applyWorkspacePayload(payload);
                setWorkspaceStatus('Workspace saved.');
            })
            .catch(function (error) {
                setWorkspaceStatus(error.message || 'Could not save workspace.');
            })
            .finally(function () {
                refreshWorkspaceControls();
            });
    }

    function activateWorkspaceSnapshot(workspaceId, options) {
        if (!workspaceActivateBaseUrl) {
            setWorkspaceStatus('Workspace switching is unavailable right now.');
            return;
        }

        if (isEditMode && options?.allowWhileEditing !== true) {
            setWorkspaceStatus('Apply or cancel layout edits before switching workspaces.');
            refreshWorkspaceControls();
            return;
        }

        if (workspaceSelect) {
            workspaceSelect.disabled = true;
        }
        setWorkspaceStatus(options?.loadingMessage || 'Loading workspace...');

        fetch(workspaceActivateBaseUrl + '/' + encodeURIComponent(String(workspaceId)) + '/activate', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
        })
            .then(handleJsonResponse('Could not load workspace.'))
            .then(function (payload) {
                applyWorkspacePayload(payload);
                setWorkspaceStatus(options?.successMessage || 'Workspace loaded.');
            })
            .catch(function (error) {
                setWorkspaceStatus(error.message || 'Could not load workspace.');
            })
            .finally(function () {
                refreshWorkspaceControls();
            });
    }

    function resetWorkspaceSnapshot() {
        if (!activeWorkspaceId) {
            setWorkspaceStatus('Select a saved workspace first.');
            return;
        }

        if (!workspaceSnapshotIsDirty()) {
            setWorkspaceStatus('No workspace changes to reset.');
            return;
        }

        activateWorkspaceSnapshot(activeWorkspaceId, {
            allowWhileEditing: true,
            loadingMessage: 'Resetting workspace...',
            successMessage: 'Workspace reset.',
        });
    }

    function persistActiveWorkspaceContext(options) {
        if (!workspaceContextSaveUrl) {
            return Promise.resolve();
        }

        return fetch(workspaceContextSaveUrl, {
            method: 'PUT',
            keepalive: options?.keepalive === true,
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                context: currentPageContextSnapshot(),
            }),
        }).then(function () {
            return null;
        }).catch(function () {
            return null;
        });
    }

    function applyWorkspacePayload(payload) {
        if (!payload || !Array.isArray(payload.layout)) {
            return;
        }

        authoredWidthPx = sanitizeAuthoredWidthPx(payload.authored_width_px || payload.workspace?.authored_width_px || '');
        applyAuthoredWidth();
        savedWorkspaces = Array.isArray(payload.workspaces) ? payload.workspaces : savedWorkspaces;
        activeWorkspaceId = Number.parseInt(payload.workspace?.id || '', 10) || null;
        widgetPreferences = normalizeWidgetPreferencesPayload(payload.widget_preferences || {});
        layout = sanitizeLayout(payload.layout);
        activeWorkspaceSnapshot = activeWorkspaceId
            ? comparableWorkspaceState(payload.layout, payload.widget_preferences || {}, payload.authored_width_px || payload.workspace?.authored_width_px || '')
            : null;
        editStartLayout = cloneLayout(layout);
        isEditMode = false;
        applyEditMode();
        render();

        if (payload.context && pageWidgetRuntime && typeof pageWidgetRuntime.replaceContext === 'function') {
            pageWidgetRuntime.replaceContext(payload.context, {
                sourceWidgetId: 'workspace.system',
            });
        }

        grid.dataset.pageContext = JSON.stringify(payload.context || {});
        refreshWorkspaceControls();
    }

    function handleJsonResponse(fallbackMessage) {
        return function (response) {
            return response.json().catch(function () {
                return {};
            }).then(function (payload) {
                if (!response.ok) {
                    throw new Error(payload && payload.message ? payload.message : fallbackMessage);
                }

                return payload;
            });
        };
    }

    function widgetRuntimePatchContext(partial, meta) {
        if (!pageWidgetRuntime || typeof pageWidgetRuntime.patchContext !== 'function') {
            return [];
        }

        return pageWidgetRuntime.patchContext(partial, meta || {});
    }

    function widgetRuntimeEmit(eventName, payload, meta) {
        if (!pageWidgetRuntime || typeof pageWidgetRuntime.emit !== 'function') {
            return null;
        }

        return pageWidgetRuntime.emit(eventName, payload, meta || {});
    }

    function dashboardWidgetIdForElement(element) {
        return element?.closest('.dash-widget')?.dataset.widgetId || 'runtime.system';
    }

    function parseJsonObject(value) {
        try {
            const parsed = JSON.parse(value || '{}');
            return parsed && typeof parsed === 'object' ? parsed : {};
        } catch (_error) {
            return {};
        }
    }

    function parseJsonArray(value) {
        try {
            const parsed = JSON.parse(value || '[]');
            return Array.isArray(parsed) ? parsed : [];
        } catch (_error) {
            return [];
        }
    }

    function canonicalWidgetType(widgetType) {
        return widgetTypeAliases[widgetType] || widgetType;
    }

    function setToolbarStatus(message) {
        if (toolbarStatus) {
            toolbarStatus.textContent = message || '';
        }
    }

    function setWorkspaceStatus(message) {
        if (workspaceStatus) {
            workspaceStatus.textContent = message || '';
        }
    }

    function normalizeWidgetPreferencesPayload(rawPreferences) {
        const normalized = parsePlainObject(rawPreferences);

        Object.keys(normalized).forEach(function (widgetId) {
            const preference = normalized[widgetId];
            if (!preference) {
                return;
            }

            const widgetType = canonicalWidgetType(preference.widget_type || '');

            normalized[widgetId] = {
                widget_id: preference.widget_id || widgetId,
                widget_type: widgetType,
                style_slug: preference.style_slug || defaultStyleSlugForWidgetType(widgetType),
                settings: normalizedWidgetSettingsForType(widgetType, preference.settings || {}),
            };
        });

        return normalized;
    }

    function parsePlainObject(value) {
        return value && typeof value === 'object' && !Array.isArray(value) ? value : {};
    }

    function syncEditActionState() {
        const layoutIsDirty = isLayoutDirty();

        if (editToggleButton) {
            editToggleButton.disabled = saveInFlight || (isEditMode && !layoutIsDirty);
        }

        if (cancelButton) {
            cancelButton.disabled = saveInFlight || !isEditMode;
        }

        refreshWidgetPickerState();
        refreshWorkspaceControls();
    }

    function comparableLayoutForWorkspaceState(layoutSource) {
        if (!Array.isArray(layoutSource)) {
            return [];
        }

        return layoutSource.map(function (item) {
            const widgetType = canonicalWidgetType(item?.type || '');
            return {
                id: String(item?.id || ''),
                type: widgetType,
                x: Number.parseInt(item?.x, 10) || 0,
                y: Number.parseInt(item?.y, 10) || 0,
                w: Number.parseInt(item?.w, 10) || 0,
                h: Number.parseInt(item?.h, 10) || 0,
                grid_version: Number.parseInt(item?.grid_version, 10) || dashboardGridVersion,
            };
        }).filter(function (item) {
            return item.id !== '' && item.type !== '';
        }).sort(function (left, right) {
            return left.id.localeCompare(right.id);
        });
    }

    function comparableWidgetPreferencesForWorkspaceState(preferenceSource, comparableLayout) {
        const preferences = parsePlainObject(preferenceSource);

        return comparableLayout.map(function (widget) {
            const preference = parsePlainObject(preferences[widget.id]);
            const widgetType = canonicalWidgetType(preference.widget_type || widget.type || '');

            return {
                widget_id: widget.id,
                widget_type: widgetType,
                style_slug: preference.style_slug || defaultStyleSlugForWidgetType(widgetType),
                settings: normalizedWidgetSettingsForType(widgetType, preference.settings || {}),
            };
        });
    }

    function comparableWorkspaceState(layoutSource, preferenceSource, workspaceAuthoredWidthPx) {
        const comparableLayout = comparableLayoutForWorkspaceState(layoutSource);

        return {
            authored_width_px: sanitizeAuthoredWidthPx(
                workspaceAuthoredWidthPx === undefined ? currentAuthoredWidthPx() : workspaceAuthoredWidthPx
            ),
            layout: comparableLayout,
            widget_preferences: comparableWidgetPreferencesForWorkspaceState(preferenceSource, comparableLayout),
        };
    }

    function currentWorkspaceComparableState() {
        return comparableWorkspaceState(layoutForSave(), widgetPreferences, currentAuthoredWidthPx());
    }

    function workspaceSnapshotIsDirty() {
        if (!activeWorkspaceSnapshot || activeWorkspaceId === null) {
            return false;
        }

        return JSON.stringify(currentWorkspaceComparableState()) !== JSON.stringify(activeWorkspaceSnapshot);
    }

    function widgetTypeCanBeAdded(type) {
        const widgetType = canonicalWidgetType(type || '');

        if (!widgetMeta[widgetType] || !availableWidgetTypeSet.has(widgetType)) {
            return false;
        }

        if (!singleInstanceWidgetMessages[widgetType]) {
            return true;
        }

        return !layout.some(function (widget) {
            return widget.type === widgetType;
        });
    }

    function refreshWidgetPickerState() {
        if (!widgetTypeSelect) {
            if (addButton) {
                addButton.disabled = saveInFlight || !isEditMode;
            }
            return;
        }

        const options = Array.from(widgetTypeSelect.options || []);
        let hasAddableOption = false;
        let selectedOptionIsAddable = false;

        options.forEach(function (option) {
            const canAdd = widgetTypeCanBeAdded(option.value || '');
            option.disabled = !canAdd;
            if (canAdd) {
                hasAddableOption = true;
                if (option.value === widgetTypeSelect.value) {
                    selectedOptionIsAddable = true;
                }
            }
        });

        if (!selectedOptionIsAddable) {
            const firstAddableOption = options.find(function (option) {
                return option.disabled !== true;
            });

            if (firstAddableOption) {
                widgetTypeSelect.value = firstAddableOption.value;
                selectedOptionIsAddable = true;
            }
        }

        widgetTypeSelect.disabled = saveInFlight || !isEditMode || !hasAddableOption;

        if (addButton) {
            addButton.disabled = saveInFlight || !isEditMode || !hasAddableOption || !selectedOptionIsAddable;
        }
    }

    function enforceSingleInstanceLayout(inputLayout) {
        const seen = {};

        return inputLayout.filter(function (item) {
            if (!singleInstanceWidgetMessages[item.type]) {
                return true;
            }
            if (seen[item.type]) {
                return false;
            }
            seen[item.type] = true;
            return true;
        });
    }

    function ensureWidgetPreference(widget) {
        if (!widget || !widget.id || !widget.type || widgetPreferences[widget.id]) {
            return;
        }

        widgetPreferences[widget.id] = {
            widget_id: widget.id,
            widget_type: widget.type,
            style_slug: defaultStyleSlugForWidgetType(widget.type),
            settings: normalizedWidgetSettingsForType(widget.type, {}),
        };
    }

    function applyWidgetPresentation(widgetElement, widget) {
        ensureWidgetPreference(widget);
        const preference = widgetPreferences[widget.id] || {};
        widgetElement.dataset.cardStyle = preference.style_slug || defaultStyleSlugForWidgetType(widget.type) || '';
        widgetElement.dataset.cardSize = normalizedWidgetCardSize(preference.settings?.card_size);
        widgetElement.dataset.imagesAcross = String(imagesAcrossForWidget(widget));
        widgetElement.dataset.widgetShadow = preference.settings?.show_shadow ? 'true' : 'false';
        widgetElement.dataset.widgetTransparent = preference.settings?.transparent_background ? 'true' : 'false';
    }

    function applyWidgetDraftPresentation(widgetId, draft) {
        if (!widgetId || !draft) {
            return;
        }

        document.querySelectorAll('.dash-widget[data-widget-id]').forEach(function (widgetElement) {
            if (widgetElement.dataset.widgetId !== widgetId) {
                return;
            }

            if (draft.style_slug) {
                widgetElement.dataset.cardStyle = draft.style_slug;
            }

            widgetElement.dataset.cardSize = normalizedWidgetCardSize(draft.settings?.card_size);
            widgetElement.dataset.widgetShadow = draft.settings?.show_shadow === true ? 'true' : 'false';
            widgetElement.dataset.widgetTransparent = draft.settings?.transparent_background === true ? 'true' : 'false';
        });
    }

    function imagesAcrossForWidget(widget) {
        const meta = widgetMeta[widget.type];
        if (!meta || widget.type !== 'recent_uploads') {
            return '';
        }

        const totalGapWidth = gap * Math.max(0, columns - 1);
        const trackWidth = grid.clientWidth > 0
            ? (grid.clientWidth - totalGapWidth) / columns
            : 48;
        const widgetPixelWidth = Math.max(0, (trackWidth * widget.w) + (gap * Math.max(0, widget.w - 1)));
        const cardMinWidth = 190;
        const estimatedAcross = Math.floor((widgetPixelWidth + gap) / (cardMinWidth + gap));

        return String(clamp(estimatedAcross || 2, 2, 8));
    }

    function defaultStyleSlugForWidgetType(widgetType) {
        const styles = Array.isArray(widgetCardStyles[widgetType]) ? widgetCardStyles[widgetType] : [];
        const defaultStyle = styles.find(function (style) {
            return style && style.is_default;
        });

        return defaultStyle && defaultStyle.slug ? defaultStyle.slug : '';
    }

    function widgetSupportsImmediateStyleApply(widgetType) {
        return widgetType === 'archive_viewer'
            || widgetType === 'archive_selector'
            || widgetType === 'archive_updates'
            || widgetType === 'my_images_grid'
            || widgetType === 'recent_uploads'
            || widgetType === 'image_of_day';
    }

    function widgetSupportsImmediateTitleModeApply(widgetType) {
        return widgetType === 'archive_viewer';
    }

    function widgetSupportsImmediateGalleryApply(widgetType) {
        return widgetType === 'archive_viewer';
    }

    function widgetSupportsImmediateRecentDaysApply(widgetType) {
        return widgetType === 'recent_uploads' || widgetType === 'archive_updates';
    }

    function widgetSupportsImmediateImageScopeApply(widgetType) {
        return widgetType === 'image_of_day';
    }

    function widgetSupportsImmediateArchiveSourceApply(widgetType) {
        return widgetType === 'my_archives';
    }

    function widgetSupportsImmediateShadowApply(_widgetType) {
        return true;
    }

    function widgetSupportsImmediateTransparentApply(_widgetType) {
        return true;
    }

    function widgetSettingsConfig(widgetType) {
        if (widgetType === 'archive_viewer') {
            return {
                fields: {
                    style: true,
                    cardSize: true,
                    gallery: true,
                    titleMode: true,
                    customTitle: true,
                    recentDays: false,
                    imageScope: false,
                    archiveSource: false,
                    shadow: true,
                    transparentBackground: true,
                },
                hasDeferredApply: true,
            };
        }

        if (widgetType === 'archive_updates') {
            return {
                fields: {
                    style: true,
                    cardSize: true,
                    gallery: false,
                    titleMode: false,
                    customTitle: false,
                    recentDays: true,
                    imageScope: false,
                    archiveSource: false,
                    shadow: true,
                    transparentBackground: true,
                },
                hasDeferredApply: false,
            };
        }

        if (widgetType === 'recent_uploads') {
            return {
                fields: {
                    style: true,
                    cardSize: true,
                    gallery: false,
                    titleMode: false,
                    customTitle: false,
                    recentDays: true,
                    imageScope: false,
                    archiveSource: false,
                    shadow: true,
                    transparentBackground: true,
                },
                hasDeferredApply: false,
            };
        }

        if (widgetType === 'image_of_day') {
            return {
                fields: {
                    style: true,
                    cardSize: true,
                    gallery: false,
                    titleMode: false,
                    customTitle: false,
                    recentDays: false,
                    imageScope: true,
                    archiveSource: false,
                    shadow: true,
                    transparentBackground: true,
                },
                hasDeferredApply: false,
            };
        }

        if (widgetType === 'my_archives') {
            return {
                fields: {
                    style: false,
                    cardSize: true,
                    gallery: false,
                    titleMode: false,
                    customTitle: false,
                    recentDays: false,
                    imageScope: false,
                    archiveSource: true,
                    shadow: true,
                    transparentBackground: true,
                },
                hasDeferredApply: false,
            };
        }

        if (widgetType === 'archive_selector') {
            return {
                fields: {
                    style: true,
                    cardSize: true,
                    gallery: false,
                    titleMode: false,
                    customTitle: false,
                    recentDays: false,
                    imageScope: false,
                    archiveSource: false,
                    shadow: true,
                    transparentBackground: true,
                },
                hasDeferredApply: false,
            };
        }

        if (widgetType === 'my_images_grid') {
            return {
                fields: {
                    style: true,
                    cardSize: true,
                    gallery: false,
                    titleMode: false,
                    customTitle: false,
                    recentDays: false,
                    imageScope: false,
                    archiveSource: false,
                    shadow: true,
                    transparentBackground: true,
                },
                hasDeferredApply: false,
            };
        }

        return {
            fields: {
                style: false,
                cardSize: false,
                gallery: false,
                titleMode: false,
                customTitle: false,
                recentDays: false,
                imageScope: false,
                archiveSource: false,
                shadow: true,
                transparentBackground: true,
            },
            hasDeferredApply: false,
        };
    }

    function normalizedArchiveViewerTitleMode(value) {
        return value === 'gallery' || value === 'archive_gallery' || value === 'combined' || value === 'custom'
            ? value
            : 'default';
    }

    function normalizedWidgetShadowSetting(value) {
        return value === true || value === 'true' || value === 1 || value === '1';
    }

    function normalizedWidgetTransparentBackgroundSetting(value) {
        return value === true || value === 'true' || value === 1 || value === '1';
    }

    function normalizedWidgetCardSize(value) {
        return value === 's' || value === 'l' ? value : 'm';
    }

    function normalizedArchiveViewerSettings(settings) {
        const customTitle = typeof settings?.custom_title === 'string'
            ? settings.custom_title.trim().replace(/\s+/g, ' ').slice(0, 120)
            : '';

        return {
            gallery_id: settings?.gallery_id ? Number.parseInt(settings.gallery_id, 10) || null : null,
            gallery_uuid_v7: typeof settings?.gallery_uuid_v7 === 'string' ? settings.gallery_uuid_v7 : '',
            title_mode: normalizedArchiveViewerTitleMode(settings?.title_mode),
            custom_title: customTitle,
            card_size: normalizedWidgetCardSize(settings?.card_size),
            show_shadow: normalizedWidgetShadowSetting(settings?.show_shadow),
            transparent_background: normalizedWidgetTransparentBackgroundSetting(settings?.transparent_background),
        };
    }

    function normalizedRecentUploadsSettings(settings) {
        const recentDays = Number.parseInt(settings?.recent_days, 10);

        return {
            recent_days: [1, 3, 7, 14].includes(recentDays) ? recentDays : 7,
            card_size: normalizedWidgetCardSize(settings?.card_size),
            show_shadow: normalizedWidgetShadowSetting(settings?.show_shadow),
            transparent_background: normalizedWidgetTransparentBackgroundSetting(settings?.transparent_background),
        };
    }

    function recentDaysLegendLabel(widgetType) {
        if (widgetType === 'archive_updates') {
            return 'Days of Recent Archive Updates';
        }

        return 'Days of Recent Images';
    }

    function normalizedImageOfDaySettings(settings) {
        const scope = settings?.image_scope;

        return {
            image_scope: scope === 'shared' || scope === 'all' ? scope : 'owned',
            card_size: normalizedWidgetCardSize(settings?.card_size),
            show_shadow: normalizedWidgetShadowSetting(settings?.show_shadow),
            transparent_background: normalizedWidgetTransparentBackgroundSetting(settings?.transparent_background),
        };
    }

    function normalizedMyArchivesSettings(settings) {
        return {
            archive_source: settings?.archive_source === 'public' ? 'public' : 'private',
            card_size: normalizedWidgetCardSize(settings?.card_size),
            show_shadow: normalizedWidgetShadowSetting(settings?.show_shadow),
            transparent_background: normalizedWidgetTransparentBackgroundSetting(settings?.transparent_background),
        };
    }

    function normalizedWidgetSettingsForType(widgetType, settings) {
        if (widgetType === 'archive_viewer') {
            return normalizedArchiveViewerSettings(settings);
        }

        if (widgetType === 'recent_uploads' || widgetType === 'archive_updates') {
            return normalizedRecentUploadsSettings(settings);
        }

        if (widgetType === 'image_of_day') {
            return normalizedImageOfDaySettings(settings);
        }

        if (widgetType === 'my_archives') {
            return normalizedMyArchivesSettings(settings);
        }

        return {
            card_size: normalizedWidgetCardSize(settings?.card_size),
            show_shadow: normalizedWidgetShadowSetting(settings?.show_shadow),
            transparent_background: normalizedWidgetTransparentBackgroundSetting(settings?.transparent_background),
        };
    }

    function archiveViewerGalleryTitle(settings) {
        const galleryId = settings && settings.gallery_id
            ? Number.parseInt(settings.gallery_id, 10)
            : 0;
        const gallery = viewableGalleries.find(function (item) {
            return Number.parseInt(item.id, 10) === galleryId;
        });

        return gallery && gallery.title ? gallery.title : '';
    }

    function archiveViewerWidgetTitle(settings) {
        const normalizedSettings = normalizedArchiveViewerSettings(settings);
        const defaultTitle = widgetMeta.archive_viewer.title;
        const galleryTitle = archiveViewerGalleryTitle(normalizedSettings);

        if (normalizedSettings.title_mode === 'gallery') {
            return galleryTitle || defaultTitle;
        }

        if (normalizedSettings.title_mode === 'archive_gallery') {
            return galleryTitle ? 'Archive [' + galleryTitle + ']' : defaultTitle;
        }

        if (normalizedSettings.title_mode === 'combined') {
            return galleryTitle ? defaultTitle + ' [' + galleryTitle + ']' : defaultTitle;
        }

        if (normalizedSettings.title_mode === 'custom') {
            return normalizedSettings.custom_title || defaultTitle;
        }

        return defaultTitle;
    }

    function widgetTitleForModel(widget) {
        if (!widget || widget.type !== 'archive_viewer') {
            return widgetMeta[widget?.type]?.title || 'Widget';
        }

        ensureWidgetPreference(widget);
        const preference = widgetPreferences[widget.id] || {};
        return archiveViewerWidgetTitle(preference.settings || {});
    }

    function widgetHeightStops(widget) {
        const meta = widgetMeta[widget?.type];
        if (!meta) {
            return [];
        }

        if (widget.type === 'recent_uploads') {
            return measuredCardHeightStops(
                widget,
                '.recent-upload-grid',
                '.recent-upload-card',
                meta.heightStops,
                meta.minH
            );
        }

        if (widget.type === 'archive_viewer') {
            return measuredCardHeightStops(
                widget,
                '.archive-viewer-grid',
                '.archive-viewer-card',
                meta.heightStops,
                meta.minH
            );
        }

        return meta.heightStops;
    }

    function measuredCardHeightStops(widget, gridSelector, cardSelector, fallbackStops, minUnits) {
        const widgetElement = widget && widget.id
            ? document.querySelector('.dash-widget[data-widget-id="' + widget.id + '"]')
            : null;
        const measurement = measureWidgetRowHeights(widgetElement, gridSelector, cardSelector);

        if (!measurement) {
            return fallbackStops;
        }
        const stops = measurement.rowBottoms.slice(0, 8).map(function (rowBottom) {
            const pixels = measurement.staticChrome
                + measurement.bodyBeforeGrid
                + measurement.bodyAfterGrid
                + rowBottom
                + measurement.gridTrailingSpace;
            return gridUnitsForPixels(pixels);
        });

        const normalized = Array.from(new Set(stops.filter(function (stop) {
            return Number.isFinite(stop) && stop >= minUnits;
        }))).sort(function (a, b) {
            return a - b;
        });

        return normalized.length > 0 ? normalized : fallbackStops;
    }

    function measureWidgetRowHeights(widgetElement, gridSelector, cardSelector) {
        if (!widgetElement) {
            return null;
        }

        const widgetWidth = Math.ceil(widgetElement.getBoundingClientRect().width);
        if (!widgetWidth) {
            return null;
        }

        const clone = widgetElement.cloneNode(true);
        clone.style.position = 'absolute';
        clone.style.left = '-99999px';
        clone.style.top = '0';
        clone.style.width = String(widgetWidth) + 'px';
        clone.style.height = 'auto';
        clone.style.minHeight = '0';
        clone.style.gridColumn = 'auto';
        clone.style.gridRow = 'auto';
        clone.style.visibility = 'hidden';
        clone.style.pointerEvents = 'none';
        clone.style.zIndex = '-1';

        const cloneBody = clone.querySelector('.dash-widget-body');
        if (cloneBody) {
            cloneBody.style.overflow = 'visible';
            cloneBody.style.height = 'auto';
            cloneBody.style.maxHeight = 'none';
            cloneBody.style.flex = '0 0 auto';
        }

        clone.querySelectorAll('.dash-widget-resize').forEach(function (handle) {
            handle.remove();
        });

        document.body.appendChild(clone);

        try {
            const measuredBody = clone.querySelector('.dash-widget-body');
            const measuredGrid = clone.querySelector(gridSelector);
            const cards = Array.from(clone.querySelectorAll(cardSelector));

            if (!measuredBody || !measuredGrid || cards.length === 0) {
                return null;
            }

            const widgetRect = clone.getBoundingClientRect();
            const bodyRect = measuredBody.getBoundingClientRect();
            const gridRect = measuredGrid.getBoundingClientRect();

            const staticChrome = Math.max(0, Math.ceil(widgetRect.height - bodyRect.height));
            const bodyBeforeGrid = Math.max(0, Math.ceil(gridRect.top - bodyRect.top));
            const bodyAfterGrid = Math.max(0, Math.ceil(bodyRect.bottom - gridRect.bottom));

            const rowBottoms = [];
            const rowMap = new Map();

            cards.forEach(function (card) {
                const rowTop = Math.round(card.offsetTop);
                const rowBottom = Math.ceil(card.offsetTop + card.offsetHeight);
                rowMap.set(rowTop, Math.max(rowMap.get(rowTop) || 0, rowBottom));
            });

            Array.from(rowMap.keys()).sort(function (a, b) {
                return a - b;
            }).forEach(function (rowTop) {
                rowBottoms.push(rowMap.get(rowTop) || 0);
            });

            const fullContentBottom = Math.max(0, ...Array.from(rowMap.values()));
            const gridTrailingSpace = Math.max(0, Math.ceil(gridRect.height - fullContentBottom));

            return {
                staticChrome: staticChrome,
                bodyBeforeGrid: bodyBeforeGrid,
                bodyAfterGrid: bodyAfterGrid,
                rowBottoms: rowBottoms,
                gridTrailingSpace: gridTrailingSpace,
            };
        } finally {
            clone.remove();
        }
    }

    function gridUnitsForPixels(pixels) {
        return Math.max(1, Math.ceil((pixels + gap) / (rowHeight + gap)));
    }

    function clamp(value, min, max) {
        return Math.min(max, Math.max(min, value));
    }

    function snapToStops(value, stops, min, max) {
        const clamped = clamp(value, min, max);
        if (!Array.isArray(stops) || stops.length === 0) {
            return clamped;
        }

        const validStops = stops
            .map(function (stop) {
                return Number.parseInt(stop, 10);
            })
            .filter(function (stop) {
                return Number.isFinite(stop) && stop >= min && stop <= max;
            });

        if (validStops.length === 0) {
            return clamped;
        }

        return validStops.reduce(function (closest, stop) {
            const distance = Math.abs(stop - clamped);
            const closestDistance = Math.abs(closest - clamped);
            if (distance < closestDistance) {
                return stop;
            }
            return closest;
        }, validStops[0]);
    }

    function snapToStopsDirectional(value, stops, min, max, direction) {
        const clamped = clamp(value, min, max);
        if (!Array.isArray(stops) || stops.length === 0) {
            return clamped;
        }

        const validStops = stops
            .map(function (stop) {
                return Number.parseInt(stop, 10);
            })
            .filter(function (stop) {
                return Number.isFinite(stop) && stop >= min && stop <= max;
            })
            .sort(function (a, b) {
                return a - b;
            });

        if (validStops.length === 0) {
            return clamped;
        }

        if (direction === 'up') {
            return validStops.find(function (stop) {
                return stop >= clamped;
            }) || validStops[validStops.length - 1];
        }

        if (direction === 'down') {
            const descending = validStops.slice().reverse();
            return descending.find(function (stop) {
                return stop <= clamped;
            }) || validStops[0];
        }

        return snapToStops(clamped, validStops, min, max);
    }

    function applyEditMode() {
        if (!shell) {
            return;
        }

        shell.classList.toggle('is-edit-mode', isEditMode);
        shell.classList.toggle('is-view-mode', !isEditMode);
        document.body.classList.toggle('is-dashboard-edit-mode', isEditMode);

        if (editToggleButton) {
            const viewLabel = editToggleButton.dataset.labelView || 'Edit Layout';
            const editLabel = editToggleButton.dataset.labelEdit || 'Apply';
            setButtonLabel(editToggleButton, isEditMode ? editLabel : viewLabel);
            editToggleButton.setAttribute('aria-pressed', isEditMode ? 'true' : 'false');
        }

        if (cancelButton) {
            cancelButton.hidden = !isEditMode;
        }

        if (!isEditMode) {
            grid.style.removeProperty('min-height');
            closeWorkspaceSaveAsDialog();
        }

        syncEditActionState();
        syncInteractionOverlay();
        refreshWorkspaceControls();
    }

    function handleCancelClick(event) {
        if (event) {
            event.preventDefault();
        }

        if (!isEditMode || saveInFlight) {
            return;
        }

        layout = cloneLayout(editStartLayout);
        isEditMode = false;
        applyEditMode();
        setToolbarStatus('');
        render();
    }

    function startLiveStatsPolling(container) {
        const url = container.dataset.liveStatsUrl;
        if (!url) {
            return function () {
                return Promise.resolve();
            };
        }

        const applyPayload = function (payload) {
            if (!payload || typeof payload !== 'object') {
                return;
            }

            Object.keys(payload).forEach(function (key) {
                const field = container.querySelector('[data-stats-field="' + key + '"]');
                if (!field) {
                    return;
                }
                field.textContent = String(payload[key]);
            });
        };

        const refresh = function () {
            return fetch(url, {
                headers: { Accept: 'application/json' },
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('Stats refresh failed');
                    }
                    return response.json();
                })
                .then(function (payload) {
                    applyPayload(payload);
                })
                .catch(function () {
                    // Ignore transient polling failures; next interval retries.
                });
        };

        refresh();
        window.setInterval(refresh, 60000);
        return refresh;
    }

    function bindQuickUploadWidgets() {
        const forms = document.querySelectorAll('[data-quick-upload-form]');
        forms.forEach(function (form) {
            if (form.dataset.quickUploadBound === 'true') {
                return;
            }

            form.dataset.quickUploadBound = 'true';

            const input = form.querySelector('[data-quick-upload-input]');
            const browseButton = form.querySelector('[data-quick-upload-browse]');
            const widget = form.closest('.quick-upload-widget');
            const list = widget?.querySelector('[data-quick-upload-list]');
            const targetSelect = form.querySelector('[data-quick-upload-gallery]');
            const statusField = form.querySelector('[data-quick-upload-status]');

            const setQuickUploadBusy = function (isBusy) {
                if (widget) {
                    widget.dataset.quickUploadBusy = isBusy ? 'true' : 'false';
                }
                syncQuickUploadControlsState();
            };

            if (targetSelect) {
                const savedTarget = loadQuickUploadTarget();
                if (savedTarget && quickUploadTargetExists(savedTarget, targetSelect)) {
                    targetSelect.value = savedTarget;
                }
                updateQuickUploadDestinationName(targetSelect.value || '');
                setQuickUploadFeedbackMode(widget, 'selector');

                targetSelect.addEventListener('change', function () {
                    saveQuickUploadTarget(targetSelect.value || '');
                    syncQuickUploadTargetSelections(targetSelect.value || '', targetSelect);
                    updateQuickUploadDestinationName(targetSelect.value || '');
                    widgetRuntimePatchContext({
                        upload: {
                            targetArchiveId: targetSelect.value ? Number.parseInt(targetSelect.value, 10) || null : null,
                        },
                    }, {
                        sourceWidgetId: dashboardWidgetIdForElement(form),
                    });
                });
            } else if (statusField) {
                setQuickUploadFeedbackMode(widget, 'status');
            }

            browseButton?.addEventListener('click', function () {
                if (browseButton.disabled) {
                    return;
                }
                input?.click();
            });

            input?.addEventListener('change', function () {
                if (!(input?.files && input.files[0])) {
                    return;
                }

                if (countQuickUploadItems() >= maxQuickUploadItems) {
                    if (input) {
                        input.value = '';
                    }
                    syncQuickUploadControlsState();
                    updateQuickUploadStatus(describeQuickUploadQueue(countQuickUploadItems(), true), { reveal: true });
                    return;
                }

                setQuickUploadBusy(true);
                setQuickUploadHeaderProgress(true, 0);
                updateQuickUploadStatus('Uploading image...', { reveal: true });
                widgetRuntimeEmit('upload.started', {
                    filename: input.files[0]?.name || '',
                }, {
                    sourceWidgetId: dashboardWidgetIdForElement(form),
                    userInitiated: true,
                });

                const preservedTarget = targetSelect?.value || '';

                uploadQuickUploadFile(form, function (percent) {
                    setQuickUploadHeaderProgress(true, percent);
                    widgetRuntimeEmit('upload.progress', {
                        percent: Math.round(percent),
                    }, {
                        sourceWidgetId: dashboardWidgetIdForElement(form),
                    });
                })
                    .then(function (payload) {
                        if (payload && payload.item) {
                            prependQuickUploadItem(payload.item);
                        }

                        if (input) {
                            input.value = '';
                        }
                        if (targetSelect) {
                            targetSelect.value = preservedTarget;
                            syncQuickUploadTargetSelections(preservedTarget, targetSelect);
                        }
                        updateQuickUploadStatus(describeQuickUploadQueue(payload && payload.draft_count ? payload.draft_count : 1), { reveal: true });
                        widgetRuntimeEmit('upload.completed', {
                            draftCount: payload && typeof payload.draft_count === 'number' ? payload.draft_count : countQuickUploadItems(),
                            targetArchiveId: preservedTarget ? Number.parseInt(preservedTarget, 10) || null : null,
                        }, {
                            sourceWidgetId: dashboardWidgetIdForElement(form),
                        });
                    })
                    .catch(function (error) {
                        updateQuickUploadStatus(error.message || 'Quick upload failed.', { reveal: true });
                        widgetRuntimeEmit('upload.failed', {
                            message: error.message || 'Quick upload failed.',
                        }, {
                            sourceWidgetId: dashboardWidgetIdForElement(form),
                        });
                    })
                    .finally(function () {
                        setQuickUploadHeaderProgress(false, 0);
                        setQuickUploadBusy(false);
                    });
            });

            widget?.querySelector('[data-quick-upload-apply]')?.addEventListener('click', function () {
                setQuickUploadBusy(true);
                updateQuickUploadStatus('Applying staged uploads...', { reveal: true });
                const selectedGalleryId = targetSelect?.value || '';
                const selectedGalleryUuid = targetSelect?.selectedOptions?.[0]?.dataset.galleryUuidV7 || '';
                const requestBody = new FormData();
                if (selectedGalleryId) {
                    requestBody.set('gallery_id', selectedGalleryId);
                }
                if (selectedGalleryUuid) {
                    requestBody.set('gallery_uuid_v7', selectedGalleryUuid);
                }

                fetch('/upload/quick/apply', {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: requestBody,
                })
                    .then(function (response) {
                        return response.json().then(function (payload) {
                            if (!response.ok) {
                                const message = payload && payload.message ? payload.message : 'Could not apply staged uploads.';
                                throw new Error(message);
                            }
                            return payload;
                        });
                    })
                    .then(function (payload) {
                        clearQuickUploadItems();
                        const appliedGalleryTitle = payload?.gallery?.title || 'Quick Upload';
                        updateQuickUploadStatus(payload && payload.saved_count
                            ? 'Applied ' + payload.saved_count + ' upload' + (payload.saved_count === 1 ? '' : 's') + ' to ' + appliedGalleryTitle + '.'
                            : 'Uploads applied.'
                        , { reveal: true });
                        widgetRuntimeEmit('batch.assignArchive.completed', {
                            archiveId: payload?.gallery?.id || (selectedGalleryId ? Number.parseInt(selectedGalleryId, 10) || null : null),
                            savedCount: payload?.saved_count || 0,
                        }, {
                            sourceWidgetId: dashboardWidgetIdForElement(widget),
                        });
                        refreshManagedImageWidgets('quick-upload-apply', {
                            archiveId: payload?.gallery?.id || (selectedGalleryId ? Number.parseInt(selectedGalleryId, 10) || null : null),
                            savedCount: payload?.saved_count || 0,
                        });
                        refreshLiveStats();
                    })
                    .catch(function (error) {
                        updateQuickUploadStatus(error.message || 'Could not apply staged uploads.', { reveal: true });
                    })
                    .finally(function () {
                        setQuickUploadBusy(false);
                    });
            });

            widget?.querySelector('[data-quick-upload-cancel]')?.addEventListener('click', function () {
                setQuickUploadBusy(true);
                updateQuickUploadStatus('Discarding staged uploads...', { reveal: true });

                fetch('/upload/quick/cancel', {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                })
                    .then(function (response) {
                        return response.json().then(function (payload) {
                            if (!response.ok) {
                                const message = payload && payload.message ? payload.message : 'Could not cancel staged uploads.';
                                throw new Error(message);
                            }
                            return payload;
                        });
                    })
                    .then(function (payload) {
                        clearQuickUploadItems();
                        const count = payload && payload.cancelled_count ? payload.cancelled_count : 0;
                        updateQuickUploadStatus(count > 0
                            ? 'Discarded ' + count + ' staged upload' + (count === 1 ? '' : 's') + '.'
                            : 'No staged uploads to discard.'
                        , { reveal: true });
                    })
                    .catch(function (error) {
                        updateQuickUploadStatus(error.message || 'Could not cancel staged uploads.', { reveal: true });
                    })
                    .finally(function () {
                        setQuickUploadBusy(false);
                    });
            });

            list?.addEventListener('click', function (event) {
                const removeButton = event.target.closest('[data-quick-upload-remove]');
                if (!removeButton) {
                    return;
                }

                event.preventDefault();

                const removeUrl = removeButton.dataset.removeUrl;
                const draftId = removeButton.dataset.draftId;
                if (!removeUrl || !draftId) {
                    return;
                }

                setQuickUploadBusy(true);
                updateQuickUploadStatus('Discarding staged image...', { reveal: true });

                fetch(removeUrl, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                })
                    .then(function (response) {
                        return response.json().then(function (payload) {
                            if (!response.ok) {
                                const message = payload && payload.message ? payload.message : 'Could not discard staged image.';
                                throw new Error(message);
                            }
                            return payload;
                        });
                    })
                    .then(function (payload) {
                        removeQuickUploadItem(payload && payload.draft_id ? payload.draft_id : draftId);
                        updateQuickUploadStatus(describeQuickUploadQueue(
                            payload && typeof payload.draft_count === 'number' ? payload.draft_count : countQuickUploadItems()
                        ), { reveal: true });
                    })
                    .catch(function (error) {
                        updateQuickUploadStatus(error.message || 'Could not discard staged image.', { reveal: true });
                    })
                    .finally(function () {
                        setQuickUploadBusy(false);
                    });
            });

            syncQuickUploadControlsState();
            syncQuickUploadTargetSelections(loadQuickUploadTarget());
            updateQuickUploadStatus(describeQuickUploadQueue(), { reveal: false });
        });
    }

    function loadQuickUploadTarget() {
        try {
            return window.localStorage.getItem(quickUploadTargetStorageKey) || '';
        } catch (_error) {
            return '';
        }
    }

    function saveQuickUploadTarget(value) {
        try {
            if (!value) {
                window.localStorage.removeItem(quickUploadTargetStorageKey);
                return;
            }
            window.localStorage.setItem(quickUploadTargetStorageKey, value);
        } catch (_error) {
            // Ignore storage errors and keep the UI responsive.
        }
    }

    function quickUploadTargetExists(value, selectElement) {
        return Array.from(selectElement?.options || []).some(function (option) {
            return option.value === value;
        });
    }

    function syncQuickUploadTargetSelections(value, changedSelect) {
        document.querySelectorAll('[data-quick-upload-gallery]').forEach(function (selectElement) {
            if (selectElement === changedSelect) {
                return;
            }

            if (!value || !quickUploadTargetExists(value, selectElement)) {
                selectElement.value = '';
                return;
            }

            selectElement.value = value;
        });

        updateQuickUploadDestinationName(value);
    }

    function setQuickUploadFeedbackMode(widget, mode) {
        if (!widget) {
            return;
        }

        widget.dataset.quickUploadFeedbackMode = mode === 'status' ? 'status' : 'selector';
        const showStatus = widget.dataset.quickUploadFeedbackMode === 'status';
        const statusField = widget.querySelector('[data-quick-upload-status]');
        const targetSelect = widget.querySelector('[data-quick-upload-gallery]');

        if (statusField) {
            statusField.hidden = !showStatus;
            statusField.style.display = showStatus ? '' : 'none';
        }

        if (targetSelect) {
            targetSelect.hidden = showStatus;
            targetSelect.style.display = showStatus ? 'none' : '';
        }
    }

    function updateQuickUploadDestinationName(selectedValue) {
        const currentValue = selectedValue || loadQuickUploadTarget();
        const hasItems = countQuickUploadItems() > 0;

        document.querySelectorAll('.quick-upload-widget').forEach(function (widget) {
            const targetSelect = widget.querySelector('[data-quick-upload-gallery]');
            const nameField = widget.querySelector('[data-quick-upload-destination-name]');
            if (!nameField) {
                return;
            }

            const matchedOption = Array.from(targetSelect?.options || []).find(function (option) {
                return option.value === currentValue;
            });
            const destinationName = matchedOption?.textContent?.trim() || 'Quick Upload archive';
            nameField.textContent = '[' + destinationName + ']';
            nameField.hidden = !hasItems;
            nameField.style.display = hasItems ? '' : 'none';
        });
    }

    let managedImageRenameModal = null;
    let managedImageRenameForm = null;
    let managedImageRenameInput = null;
    let managedImageRenameSaveButton = null;
    let managedImageRenameCancelButton = null;
    let managedImageRenameCloseButton = null;
    let managedImageRenameExtension = null;
    let managedImageRenameRows = null;
    let managedImageRenameAddButton = null;
    let managedImageRenameState = null;
    let managedImageConvertModal = null;
    let managedImageConvertForm = null;
    let managedImageConvertNameInput = null;
    let managedImageConvertCurrentFormatInput = null;
    let managedImageConvertSelect = null;
    let managedImageConvertSubmitButton = null;
    let managedImageConvertCancelButton = null;
    let managedImageConvertCloseButton = null;
    let managedImageConvertState = null;
    let managedImageDownloadModal = null;
    let managedImageDownloadForm = null;
    let managedImageDownloadInput = null;
    let managedImageDownloadSelect = null;
    let managedImageDownloadSaveButton = null;
    let managedImageDownloadCancelButton = null;
    let managedImageDownloadCloseButton = null;
    let managedImageDownloadState = null;

    function splitManagedImageFilename(filename) {
        const normalizedFilename = String(filename || '');
        const extensionIndex = normalizedFilename.lastIndexOf('.');

        if (extensionIndex <= 0 || extensionIndex === normalizedFilename.length - 1) {
            return {
                basename: normalizedFilename,
                extension: '',
            };
        }

        return {
            basename: normalizedFilename.slice(0, extensionIndex),
            extension: normalizedFilename.slice(extensionIndex),
        };
    }

    function managedImageDownloadFormatForFilename(filename) {
        const extension = String(splitManagedImageFilename(filename).extension || '')
            .replace(/^\./, '')
            .toLowerCase();

        if (extension === 'jpeg') {
            return 'jpg';
        }

        if (extension === 'tif') {
            return 'tiff';
        }

        if (['jpg', 'png', 'webp', 'gif', 'bmp', 'tiff'].includes(extension)) {
            return extension;
        }

        return 'jpg';
    }

    function managedImageDownloadUrlWithOptions(baseUrl, basename, format) {
        const url = new URL(baseUrl, window.location.origin);
        url.searchParams.set('name', String(basename || '').trim());
        url.searchParams.set('format', String(format || 'jpg').trim() || 'jpg');

        return url.toString();
    }

    function managedImageMetadataStateSignature(basename, entries) {
        const normalizedEntries = {};
        (Array.isArray(entries) ? entries : []).forEach(function (entry) {
            const key = String(entry?.key || '').trim();
            const value = String(entry?.value || '').trim();

            if (!key && !value) {
                return;
            }

            if (!key) {
                return;
            }

            normalizedEntries[key] = value;
        });

        return JSON.stringify({
            basename: String(basename || '').trim(),
            metadata: Object.keys(normalizedEntries).sort().reduce(function (carry, key) {
                carry[key] = normalizedEntries[key];
                return carry;
            }, {}),
        });
    }

    function createManagedImageMetadataRow(entry) {
        const row = document.createElement('div');
        row.className = 'managed-image-rename-modal-metadata-row';
        row.innerHTML = [
            '<label class="managed-image-rename-modal-metadata-label">',
            '    <span class="managed-image-rename-modal-metadata-text">Field</span>',
            '    <input class="managed-image-rename-modal-metadata-input" type="text" maxlength="120" data-managed-image-metadata-key>',
            '</label>',
            '<label class="managed-image-rename-modal-metadata-label managed-image-rename-modal-metadata-label--value">',
            '    <span class="managed-image-rename-modal-metadata-text">Value</span>',
            '    <input class="managed-image-rename-modal-metadata-input" type="text" maxlength="4000" data-managed-image-metadata-value>',
            '</label>',
            '<button type="button" class="managed-image-rename-modal-remove" data-managed-image-metadata-remove aria-label="Remove metadata field" title="Remove metadata field">&times;</button>',
        ].join('');

        row.querySelector('[data-managed-image-metadata-key]').value = String(entry?.key || '');
        row.querySelector('[data-managed-image-metadata-value]').value = String(entry?.value ?? '');

        return row;
    }

    function setManagedImageMetadataRows(entries) {
        if (!managedImageRenameRows) {
            return;
        }

        managedImageRenameRows.innerHTML = '';

        const normalizedEntries = Array.isArray(entries) && entries.length ? entries : [{ key: '', value: '' }];
        normalizedEntries.forEach(function (entry) {
            managedImageRenameRows.appendChild(createManagedImageMetadataRow(entry));
        });
    }

    function managedImageMetadataEntriesFromModal() {
        if (!managedImageRenameRows) {
            return [];
        }

        const entries = [];
        const rows = Array.from(managedImageRenameRows.querySelectorAll('.managed-image-rename-modal-metadata-row'));

        rows.forEach(function (row) {
            const keyInput = row.querySelector('[data-managed-image-metadata-key]');
            const valueInput = row.querySelector('[data-managed-image-metadata-value]');
            const key = String(keyInput?.value || '').trim();
            const value = String(valueInput?.value || '').trim();

            if (!key && !value) {
                return;
            }

            if (!key) {
                const invalidInput = keyInput;
                if (invalidInput) {
                    invalidInput.setCustomValidity('Metadata field name is required when a value is entered.');
                    invalidInput.reportValidity();
                    window.setTimeout(function () {
                        invalidInput.setCustomValidity('');
                    }, 0);
                    throw new Error('Metadata field name is required.');
                }
            }

            entries.push({
                key: key,
                value: value,
            });
        });

        return entries;
    }

    function ensureManagedImageRenameModal() {
        if (managedImageRenameModal && document.body.contains(managedImageRenameModal)) {
            return managedImageRenameModal;
        }

        const modal = document.createElement('div');
        modal.className = 'widget-modal managed-image-rename-modal';
        modal.hidden = true;
        modal.setAttribute('data-managed-image-rename-modal', '');
        modal.innerHTML = [
            '<form class="widget-modal-card managed-image-rename-modal-card" data-managed-image-rename-form role="dialog" aria-modal="true" aria-labelledby="managed-image-rename-title">',
            '  <div class="widget-modal-header managed-image-rename-modal-header">',
            '      <h2 class="widget-modal-title managed-image-rename-modal-title" id="managed-image-rename-title">Edit Image Metadata</h2>',
            '      <button type="button" class="widget-modal-close managed-image-rename-modal-close" data-managed-image-rename-close aria-label="Close image metadata dialog" title="Close image metadata dialog">&times;</button>',
            '  </div>',
            '  <div class="widget-modal-body managed-image-rename-modal-body">',
            '    <label class="widget-modal-field managed-image-rename-modal-field">',
            '      <span class="widget-modal-field-label managed-image-rename-modal-label">Image Name</span>',
            '      <span class="managed-image-rename-modal-input-row">',
            '          <input class="widget-modal-field-control managed-image-rename-modal-input" type="text" name="image_name" maxlength="255" required data-managed-image-rename-input>',
            '          <span class="managed-image-rename-modal-extension" data-managed-image-rename-extension></span>',
            '      </span>',
            '    </label>',
            '    <div class="managed-image-rename-modal-metadata-section">',
            '      <div class="managed-image-rename-modal-metadata-header">',
            '          <h3 class="managed-image-rename-modal-metadata-title">Metadata</h3>',
            '          <button type="button" class="managed-image-rename-modal-add" data-managed-image-metadata-add>Add field</button>',
            '      </div>',
            '      <div class="managed-image-rename-modal-metadata-rows" data-managed-image-metadata-rows></div>',
            '    </div>',
            '  </div>',
            '  <div class="widget-modal-actions managed-image-rename-modal-actions">',
            '      <button type="submit" class="widget-modal-action btn-link" data-managed-image-rename-save>Save</button>',
            '      <button type="button" class="widget-modal-cancel btn-link" data-managed-image-rename-cancel>Cancel</button>',
            '  </div>',
            '</form>',
        ].join('');

        document.body.appendChild(modal);

        managedImageRenameModal = modal;
        managedImageRenameForm = modal.querySelector('[data-managed-image-rename-form]');
        managedImageRenameInput = modal.querySelector('[data-managed-image-rename-input]');
        managedImageRenameSaveButton = modal.querySelector('[data-managed-image-rename-save]');
        managedImageRenameCancelButton = modal.querySelector('[data-managed-image-rename-cancel]');
        managedImageRenameCloseButton = modal.querySelector('[data-managed-image-rename-close]');
        managedImageRenameExtension = modal.querySelector('[data-managed-image-rename-extension]');
        managedImageRenameRows = modal.querySelector('[data-managed-image-metadata-rows]');
        managedImageRenameAddButton = modal.querySelector('[data-managed-image-metadata-add]');

        managedImageRenameCancelButton?.addEventListener('click', function () {
            closeManagedImageRenameModal(true);
        });

        managedImageRenameCloseButton?.addEventListener('click', function () {
            closeManagedImageRenameModal(true);
        });

        managedImageRenameForm?.addEventListener('submit', function (event) {
            event.preventDefault();
            submitManagedImageRename();
        });

        managedImageRenameAddButton?.addEventListener('click', function () {
            if (!managedImageRenameRows) {
                return;
            }

            managedImageRenameRows.appendChild(createManagedImageMetadataRow({ key: '', value: '' }));
            const nextRow = managedImageRenameRows.lastElementChild;
            nextRow?.querySelector('[data-managed-image-metadata-key]')?.focus();
        });

        managedImageRenameRows?.addEventListener('click', function (event) {
            const removeButton = event.target.closest('[data-managed-image-metadata-remove]');
            if (!removeButton || !managedImageRenameRows) {
                return;
            }

            event.preventDefault();
            removeButton.closest('.managed-image-rename-modal-metadata-row')?.remove();

            if (!managedImageRenameRows.children.length) {
                managedImageRenameRows.appendChild(createManagedImageMetadataRow({ key: '', value: '' }));
            }
        });

        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                closeManagedImageRenameModal(true);
            }
        });

        modal.addEventListener('keydown', function (event) {
            event.stopPropagation();
            if (event.key === 'Escape') {
                event.preventDefault();
                closeManagedImageRenameModal(true);
            }
        });

        return modal;
    }

    function setManagedImageRenameBusy(isBusy) {
        if (managedImageRenameInput) {
            managedImageRenameInput.disabled = isBusy;
        }
        if (managedImageRenameSaveButton) {
            managedImageRenameSaveButton.disabled = isBusy;
        }
        if (managedImageRenameCancelButton) {
            managedImageRenameCancelButton.disabled = isBusy;
        }
        if (managedImageRenameCloseButton) {
            managedImageRenameCloseButton.disabled = isBusy;
        }
        if (managedImageRenameAddButton) {
            managedImageRenameAddButton.disabled = isBusy;
        }
        managedImageRenameRows?.querySelectorAll('input, button').forEach(function (control) {
            control.disabled = isBusy;
        });
    }

    function openManagedImageRenameModal(card, button) {
        if (!(card instanceof HTMLElement) || !(button instanceof HTMLElement)) {
            return;
        }

        const renameUrl = button.dataset.metadataUpdateUrl
            || card.dataset.imageMetadataUpdateUrl
            || button.dataset.renameUrl
            || card.dataset.imageRenameUrl
            || '';
        const metadataUrl = button.dataset.metadataUrl || card.dataset.imageMetadataUrl || '';
        const originalName = card.dataset.imageTitle || button.dataset.filename || '';
        if (!renameUrl || !metadataUrl || !originalName) {
            return;
        }

        setToolbarStatus('');
        button.disabled = true;

        fetch(metadataUrl, {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        })
            .then(function (response) {
                return response.json().catch(function () {
                    return {};
                }).then(function (payload) {
                    if (!response.ok) {
                        const message = payload && payload.message ? payload.message : 'Could not load image metadata.';
                        throw new Error(message);
                    }

                    return payload;
                });
            })
            .then(function (payload) {
                ensureManagedImageRenameModal();
                const fallbackParts = splitManagedImageFilename(originalName);
                const basename = String(payload?.basename ?? fallbackParts.basename ?? '');
                const extension = String(payload?.extension ?? fallbackParts.extension ?? '');
                const metadataEntries = Array.isArray(payload?.metadata) ? payload.metadata : [];

                managedImageRenameState = {
                    card: card,
                    trigger: button,
                    renameUrl: renameUrl,
                    metadataUrl: metadataUrl,
                    originalName: String(payload?.filename || originalName),
                    originalBasename: basename,
                    extension: extension,
                    imageId: Number.parseInt(card.dataset.imageId || button.dataset.imageId || payload?.image_id || '', 10) || null,
                    originalSignature: managedImageMetadataStateSignature(basename, metadataEntries),
                };

                if (managedImageRenameInput) {
                    managedImageRenameInput.value = basename;
                }
                if (managedImageRenameExtension) {
                    managedImageRenameExtension.textContent = extension;
                    managedImageRenameExtension.hidden = extension === '';
                }

                setManagedImageMetadataRows(metadataEntries);
                setManagedImageRenameBusy(false);
                managedImageRenameModal.hidden = false;
                managedImageRenameModal.setAttribute('aria-hidden', 'false');

                window.requestAnimationFrame(function () {
                    managedImageRenameInput?.focus();
                    managedImageRenameInput?.select();
                });
            })
            .catch(function (error) {
                setToolbarStatus(error.message || 'Could not load image metadata.');
            })
            .finally(function () {
                button.disabled = false;
            });
    }

    function closeManagedImageRenameModal(restoreFocus) {
        if (!managedImageRenameModal) {
            return;
        }

        const focusTarget = managedImageRenameState?.trigger || null;

        managedImageRenameModal.hidden = true;
        managedImageRenameModal.setAttribute('aria-hidden', 'true');
        setManagedImageRenameBusy(false);
        if (managedImageRenameInput) {
            managedImageRenameInput.value = '';
        }
        if (managedImageRenameExtension) {
            managedImageRenameExtension.textContent = '';
            managedImageRenameExtension.hidden = true;
        }
        setManagedImageMetadataRows([{ key: '', value: '' }]);

        managedImageRenameState = null;

        if (restoreFocus && focusTarget && typeof focusTarget.focus === 'function') {
            focusTarget.focus();
        }
    }

    function syncManagedImageCardTitle(card, nextTitle) {
        if (!(card instanceof HTMLElement) || !nextTitle) {
            return;
        }

        card.dataset.imageTitle = nextTitle;

        const title = card.querySelector('.managed-image-card-title');
        if (title) {
            title.textContent = nextTitle;
            title.title = nextTitle;
        }

        const selectButton = card.querySelector('[data-image-select]');
        if (selectButton) {
            selectButton.title = nextTitle;
        }

        const thumb = card.querySelector('[data-image-select] img');
        if (thumb) {
            thumb.alt = nextTitle;
            thumb.title = nextTitle;
        }

        const copyButton = card.querySelector('.managed-image-card-glyph--copy');
        if (copyButton) {
            copyButton.setAttribute('aria-label', 'Copy ' + nextTitle + ' to other archives');
        }

        const downloadButton = card.querySelector('.managed-image-card-glyph--download');
        if (downloadButton) {
            downloadButton.dataset.filename = nextTitle;
            downloadButton.setAttribute('aria-label', 'Download ' + nextTitle);
        }

        card.querySelectorAll('[data-image-convert]').forEach(function (convertButton) {
            convertButton.dataset.filename = nextTitle;
            convertButton.setAttribute('aria-label', 'Convert ' + nextTitle);
        });

        card.querySelectorAll('[data-image-rename]').forEach(function (renameButton) {
            renameButton.dataset.filename = nextTitle;
            renameButton.setAttribute('aria-label', 'Edit metadata for ' + nextTitle);
        });

        card.querySelectorAll('[data-image-delete]').forEach(function (deleteButton) {
            deleteButton.dataset.filename = nextTitle;
            deleteButton.setAttribute('aria-label', 'Move ' + nextTitle + ' to the Recycle Bin');
            deleteButton.title = 'Move ' + nextTitle + ' to the Recycle Bin';
        });
    }

    function submitManagedImageRename() {
        if (!managedImageRenameState || !managedImageRenameInput) {
            return;
        }

        const trimmedBasename = managedImageRenameInput.value.trim();
        if (!trimmedBasename) {
            managedImageRenameInput.reportValidity();
            return;
        }

        const trimmedName = trimmedBasename + (managedImageRenameState.extension || '');
        let metadataEntries = [];
        try {
            metadataEntries = managedImageMetadataEntriesFromModal();
        } catch (error) {
            setToolbarStatus(error.message || 'Could not read image metadata.');
            return;
        }

        const nextSignature = managedImageMetadataStateSignature(trimmedBasename, metadataEntries);
        if (nextSignature === managedImageRenameState.originalSignature) {
            closeManagedImageRenameModal(true);
            return;
        }

        setManagedImageRenameBusy(true);

        fetch(managedImageRenameState.renameUrl, {
            method: 'PUT',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                name: trimmedBasename,
                metadata: metadataEntries,
            }),
        })
            .then(function (response) {
                return response.json().catch(function () {
                    return {};
                }).then(function (payload) {
                    if (!response.ok) {
                        const message = payload && payload.message ? payload.message : 'Could not rename the image.';
                        throw new Error(message);
                    }

                    return payload;
                });
            })
            .then(function (payload) {
                const renameState = managedImageRenameState;
                const nextTitle = String(payload?.filename || trimmedName).trim();

                syncManagedImageCardTitle(renameState?.card, nextTitle);
                setToolbarStatus('');
                widgetRuntimeEmit('image.renamed', {
                    imageId: renameState?.imageId || payload?.image_id || null,
                    filename: nextTitle,
                }, {
                    sourceWidgetId: dashboardWidgetIdForElement(renameState?.card),
                    userInitiated: true,
                });
                closeManagedImageRenameModal(true);
                refreshManagedImageWidgets('managed-image-rename', {
                    imageId: renameState?.imageId || payload?.image_id || null,
                    filename: nextTitle,
                });
            })
            .catch(function (error) {
                setManagedImageRenameBusy(false);
                setToolbarStatus(error.message || 'Could not rename the image.');
            });
    }

    function ensureManagedImageDownloadModal() {
        if (managedImageDownloadModal && document.body.contains(managedImageDownloadModal)) {
            return managedImageDownloadModal;
        }

        const modal = document.createElement('div');
        modal.className = 'widget-modal managed-image-download-modal';
        modal.hidden = true;
        modal.setAttribute('data-managed-image-download-modal', '');
        modal.innerHTML = [
            '<form class="widget-modal-card managed-image-download-modal-card" data-managed-image-download-form role="dialog" aria-modal="true" aria-labelledby="managed-image-download-title">',
            '  <div class="widget-modal-header managed-image-download-modal-header">',
            '      <h2 class="widget-modal-title managed-image-download-modal-title" id="managed-image-download-title">Download Image</h2>',
            '      <button type="button" class="widget-modal-close managed-image-download-modal-close" data-managed-image-download-close aria-label="Close download image dialog" title="Close download image dialog">&times;</button>',
            '  </div>',
            '  <div class="widget-modal-body managed-image-download-modal-body">',
            '      <label class="widget-modal-field managed-image-download-modal-field">',
            '          <span class="widget-modal-field-label managed-image-download-modal-label">File Name</span>',
            '          <input class="widget-modal-field-control managed-image-download-modal-input" type="text" name="download_name" maxlength="255" required data-managed-image-download-input>',
            '      </label>',
            '      <label class="widget-modal-field managed-image-download-modal-field">',
            '          <span class="widget-modal-field-label managed-image-download-modal-label">File Format</span>',
            '          <select class="widget-modal-field-control managed-image-download-modal-select" data-managed-image-download-select>',
            '              <option value="jpg">JPG</option>',
            '              <option value="png">PNG</option>',
            '              <option value="webp">WebP</option>',
            '              <option value="gif">GIF</option>',
            '              <option value="bmp">BMP</option>',
            '              <option value="tiff">TIFF</option>',
            '          </select>',
            '      </label>',
            '  </div>',
            '  <div class="widget-modal-actions managed-image-download-modal-actions">',
            '      <button type="submit" class="widget-modal-action btn-link" data-managed-image-download-save>Save</button>',
            '      <button type="button" class="widget-modal-cancel btn-link" data-managed-image-download-cancel>Cancel</button>',
            '  </div>',
            '</form>',
        ].join('');

        document.body.appendChild(modal);

        managedImageDownloadModal = modal;
        managedImageDownloadForm = modal.querySelector('[data-managed-image-download-form]');
        managedImageDownloadInput = modal.querySelector('[data-managed-image-download-input]');
        managedImageDownloadSelect = modal.querySelector('[data-managed-image-download-select]');
        managedImageDownloadSaveButton = modal.querySelector('[data-managed-image-download-save]');
        managedImageDownloadCancelButton = modal.querySelector('[data-managed-image-download-cancel]');
        managedImageDownloadCloseButton = modal.querySelector('[data-managed-image-download-close]');

        managedImageDownloadCancelButton?.addEventListener('click', function () {
            closeManagedImageDownloadModal(true);
        });

        managedImageDownloadCloseButton?.addEventListener('click', function () {
            closeManagedImageDownloadModal(true);
        });

        managedImageDownloadForm?.addEventListener('submit', function (event) {
            event.preventDefault();
            submitManagedImageDownload();
        });

        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                closeManagedImageDownloadModal(true);
            }
        });

        modal.addEventListener('keydown', function (event) {
            event.stopPropagation();
            if (event.key === 'Escape') {
                event.preventDefault();
                closeManagedImageDownloadModal(true);
            }
        });

        return modal;
    }

    function openManagedImageDownloadModal(card, button) {
        if (!(card instanceof HTMLElement) || !(button instanceof HTMLElement)) {
            return;
        }

        const downloadUrl = button.dataset.downloadUrl || card.dataset.imageDownloadUrl || '';
        const filename = card.dataset.imageTitle || button.dataset.filename || '';
        if (!downloadUrl || !filename) {
            return;
        }

        ensureManagedImageDownloadModal();
        const filenameParts = splitManagedImageFilename(filename);

        managedImageDownloadState = {
            trigger: button,
            downloadUrl: downloadUrl,
        };

        if (managedImageDownloadInput) {
            managedImageDownloadInput.value = filenameParts.basename;
        }
        if (managedImageDownloadSelect) {
            managedImageDownloadSelect.value = managedImageDownloadFormatForFilename(filename);
        }

        if (managedImageDownloadSaveButton) {
            managedImageDownloadSaveButton.disabled = false;
        }

        managedImageDownloadModal.hidden = false;
        managedImageDownloadModal.setAttribute('aria-hidden', 'false');

        window.requestAnimationFrame(function () {
            managedImageDownloadInput?.focus();
            managedImageDownloadInput?.select();
        });
    }

    function closeManagedImageDownloadModal(restoreFocus) {
        if (!managedImageDownloadModal) {
            return;
        }

        const focusTarget = managedImageDownloadState?.trigger || null;

        managedImageDownloadModal.hidden = true;
        managedImageDownloadModal.setAttribute('aria-hidden', 'true');
        if (managedImageDownloadInput) {
            managedImageDownloadInput.value = '';
        }
        if (managedImageDownloadSelect) {
            managedImageDownloadSelect.value = 'jpg';
        }
        if (managedImageDownloadSaveButton) {
            managedImageDownloadSaveButton.disabled = false;
        }
        managedImageDownloadState = null;

        if (restoreFocus && focusTarget && typeof focusTarget.focus === 'function') {
            focusTarget.focus();
        }
    }

    function submitManagedImageDownload() {
        if (!managedImageDownloadState || !managedImageDownloadInput || !managedImageDownloadSelect) {
            return;
        }

        const basename = managedImageDownloadInput.value.trim();
        if (!basename) {
            managedImageDownloadInput.reportValidity();
            return;
        }

        const downloadUrl = managedImageDownloadUrlWithOptions(
            managedImageDownloadState.downloadUrl,
            basename,
            managedImageDownloadSelect.value || 'jpg'
        );

        if (managedImageDownloadSaveButton) {
            managedImageDownloadSaveButton.disabled = true;
        }

        closeManagedImageDownloadModal(true);
        window.location.assign(downloadUrl);
    }

    function ensureManagedImageConvertModal() {
        if (managedImageConvertModal && document.body.contains(managedImageConvertModal)) {
            return managedImageConvertModal;
        }

        const modal = document.createElement('div');
        modal.className = 'widget-modal managed-image-convert-modal';
        modal.hidden = true;
        modal.setAttribute('data-managed-image-convert-modal', '');
        modal.innerHTML = [
            '<form class="widget-modal-card managed-image-convert-modal-card" data-managed-image-convert-form role="dialog" aria-modal="true" aria-labelledby="managed-image-convert-title">',
            '  <div class="widget-modal-header managed-image-convert-modal-header">',
            '      <h2 class="widget-modal-title managed-image-convert-modal-title" id="managed-image-convert-title">Convert Image</h2>',
            '      <button type="button" class="widget-modal-close managed-image-convert-modal-close" data-managed-image-convert-close aria-label="Close convert image dialog" title="Close convert image dialog">&times;</button>',
            '  </div>',
            '  <div class="widget-modal-body managed-image-convert-modal-body">',
            '      <label class="widget-modal-field managed-image-convert-modal-field">',
            '          <span class="widget-modal-field-label managed-image-convert-modal-label">Image Name</span>',
            '          <span class="widget-modal-field-value managed-image-convert-modal-value" data-managed-image-convert-name></span>',
            '      </label>',
            '      <label class="widget-modal-field managed-image-convert-modal-field">',
            '          <span class="widget-modal-field-label managed-image-convert-modal-label">Current Format</span>',
            '          <span class="widget-modal-field-value managed-image-convert-modal-value" data-managed-image-convert-current-format></span>',
            '      </label>',
            '      <label class="widget-modal-field managed-image-convert-modal-field">',
            '          <span class="widget-modal-field-label managed-image-convert-modal-label">New Image Format</span>',
            '          <select class="widget-modal-field-control managed-image-convert-modal-select" data-managed-image-convert-select>',
            '              <option value="jpg">JPG</option>',
            '              <option value="png">PNG</option>',
            '              <option value="webp">WebP</option>',
            '              <option value="gif">GIF</option>',
            '              <option value="bmp">BMP</option>',
            '              <option value="tiff">TIFF</option>',
            '          </select>',
            '      </label>',
            '  </div>',
            '  <div class="widget-modal-actions managed-image-convert-modal-actions">',
            '      <button type="submit" class="widget-modal-action btn-link" data-managed-image-convert-submit>Convert</button>',
            '      <button type="button" class="widget-modal-cancel btn-link" data-managed-image-convert-cancel>Cancel</button>',
            '  </div>',
            '</form>',
        ].join('');

        document.body.appendChild(modal);

        managedImageConvertModal = modal;
        managedImageConvertForm = modal.querySelector('[data-managed-image-convert-form]');
        managedImageConvertNameInput = modal.querySelector('[data-managed-image-convert-name]');
        managedImageConvertCurrentFormatInput = modal.querySelector('[data-managed-image-convert-current-format]');
        managedImageConvertSelect = modal.querySelector('[data-managed-image-convert-select]');
        managedImageConvertSubmitButton = modal.querySelector('[data-managed-image-convert-submit]');
        managedImageConvertCancelButton = modal.querySelector('[data-managed-image-convert-cancel]');
        managedImageConvertCloseButton = modal.querySelector('[data-managed-image-convert-close]');

        managedImageConvertCancelButton?.addEventListener('click', function () {
            closeManagedImageConvertModal(true);
        });

        managedImageConvertCloseButton?.addEventListener('click', function () {
            closeManagedImageConvertModal(true);
        });

        managedImageConvertForm?.addEventListener('submit', function (event) {
            event.preventDefault();
            submitManagedImageConvert();
        });

        managedImageConvertSelect?.addEventListener('change', function () {
            syncManagedImageConvertSubmitState();
        });

        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                closeManagedImageConvertModal(true);
            }
        });

        modal.addEventListener('keydown', function (event) {
            event.stopPropagation();
            if (event.key === 'Escape') {
                event.preventDefault();
                closeManagedImageConvertModal(true);
            }
        });

        return modal;
    }

    function syncManagedImageConvertSubmitState() {
        if (!managedImageConvertSubmitButton || !managedImageConvertSelect || !managedImageConvertState) {
            return;
        }

        managedImageConvertSubmitButton.disabled = managedImageConvertSelect.value === managedImageConvertState.originalFormat;
    }

    function openManagedImageConvertModal(card, button) {
        if (!(card instanceof HTMLElement) || !(button instanceof HTMLElement)) {
            return;
        }

        const convertUrl = button.dataset.convertUrl || card.dataset.imageConvertUrl || '';
        const filename = card.dataset.imageTitle || button.dataset.filename || '';
        if (!convertUrl || !filename) {
            return;
        }

        ensureManagedImageConvertModal();
        const filenameParts = splitManagedImageFilename(filename);
        const currentFormat = managedImageDownloadFormatForFilename(filename).toUpperCase();
        managedImageConvertState = {
            trigger: button,
            convertUrl: convertUrl,
            originalFormat: managedImageDownloadFormatForFilename(filename),
        };

        if (managedImageConvertNameInput) {
            managedImageConvertNameInput.textContent = filenameParts.basename;
            managedImageConvertNameInput.title = filenameParts.basename;
        }
        if (managedImageConvertCurrentFormatInput) {
            managedImageConvertCurrentFormatInput.textContent = currentFormat;
        }
        if (managedImageConvertSelect) {
            managedImageConvertSelect.value = managedImageConvertState.originalFormat;
        }
        syncManagedImageConvertSubmitState();

        managedImageConvertModal.hidden = false;
        managedImageConvertModal.setAttribute('aria-hidden', 'false');

        window.requestAnimationFrame(function () {
            managedImageConvertSelect?.focus();
        });
    }

    function closeManagedImageConvertModal(restoreFocus) {
        if (!managedImageConvertModal) {
            return;
        }

        const focusTarget = managedImageConvertState?.trigger || null;

        managedImageConvertModal.hidden = true;
        managedImageConvertModal.setAttribute('aria-hidden', 'true');
        if (managedImageConvertNameInput) {
            managedImageConvertNameInput.textContent = '';
            managedImageConvertNameInput.title = '';
        }
        if (managedImageConvertCurrentFormatInput) {
            managedImageConvertCurrentFormatInput.textContent = '';
        }
        if (managedImageConvertSelect) {
            managedImageConvertSelect.value = 'jpg';
        }
        if (managedImageConvertSubmitButton) {
            managedImageConvertSubmitButton.disabled = false;
        }
        managedImageConvertState = null;

        if (restoreFocus && focusTarget && typeof focusTarget.focus === 'function') {
            focusTarget.focus();
        }
    }

    function submitManagedImageConvert() {
        if (!managedImageConvertState || !managedImageConvertSelect) {
            return;
        }

        const selectedFormat = managedImageConvertSelect.value || 'jpg';
        if (selectedFormat === managedImageConvertState.originalFormat) {
            return;
        }

        const separator = managedImageConvertState.convertUrl.indexOf('?') === -1 ? '?' : '&';
        const downloadUrl = managedImageConvertState.convertUrl
            + separator
            + 'format='
            + encodeURIComponent(selectedFormat);

        closeManagedImageConvertModal(true);
        window.location.assign(downloadUrl);
    }

    function bindManagedImageDeleteWidgets() {
        document.querySelectorAll('[data-managed-image-grid]').forEach(function (gridElement) {
            if (gridElement.dataset.managedImageDeleteBound === 'true') {
                return;
            }

            gridElement.dataset.managedImageDeleteBound = 'true';

            gridElement.addEventListener('click', function (event) {
                const loadMoreButton = event.target.closest('[data-managed-image-grid-more]');
                if (loadMoreButton) {
                    event.preventDefault();
                    handleManagedImageGridLoadMore(gridElement, loadMoreButton);
                    return;
                }

                const renameButton = event.target.closest('[data-image-rename]');
                if (renameButton) {
                    event.preventDefault();
                    openManagedImageRenameModal(renameButton.closest('[data-managed-image-card]'), renameButton);
                    return;
                }

                const convertButton = event.target.closest('[data-image-convert]');
                if (convertButton) {
                    event.preventDefault();
                    openManagedImageConvertModal(convertButton.closest('[data-managed-image-card]'), convertButton);
                    return;
                }

                const downloadButton = event.target.closest('[data-image-download]');
                if (downloadButton) {
                    event.preventDefault();
                    openManagedImageDownloadModal(downloadButton.closest('[data-managed-image-card]'), downloadButton);
                    return;
                }

                const deleteButton = event.target.closest('[data-image-delete]');
                if (!deleteButton) {
                    return;
                }

                event.preventDefault();

                const deleteUrl = deleteButton.dataset.deleteUrl;
                if (!deleteUrl) {
                    return;
                }

                const filename = deleteButton.dataset.filename || 'this image';
                if (!window.confirm('Move ' + filename + ' to the Recycle Bin?')) {
                    return;
                }

                deleteButton.disabled = true;

                fetch(deleteUrl, {
                    method: 'DELETE',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                })
                    .then(function (response) {
                        return response.json().catch(function () {
                            return {};
                        }).then(function (payload) {
                            if (!response.ok) {
                                const message = payload && payload.message ? payload.message : 'Could not move image to the Recycle Bin.';
                                throw new Error(message);
                            }
                            return payload;
                        });
                })
                    .then(function () {
                        setToolbarStatus('');
                        widgetRuntimeEmit('batch.delete.completed', {
                            filename: filename,
                        }, {
                            sourceWidgetId: dashboardWidgetIdForElement(gridElement),
                            userInitiated: true,
                        });
                        refreshManagedImageWidgets('managed-image-delete', {
                            filename: filename,
                        });
                        refreshLiveStats();
                    })
                    .catch(function (error) {
                        deleteButton.disabled = false;
                        setToolbarStatus(error.message || 'Could not move image to the Recycle Bin.');
                    });
            });
        });
    }

    function handleManagedImageGridLoadMore(gridElement, button) {
        if (!(gridElement instanceof HTMLElement) || !(button instanceof HTMLElement)) {
            return;
        }

        if (!widgetInstanceBaseUrl || gridElement.dataset.loadingMore === 'true') {
            return;
        }

        const nextPage = Number.parseInt(gridElement.dataset.gridNextPage || '', 10) || null;
        const perPage = Number.parseInt(gridElement.dataset.gridPerPage || '', 10) || null;
        const widgetId = gridElement.closest('.dash-widget')?.dataset.widgetId || '';
        const statusField = gridElement.querySelector('[data-managed-image-grid-status]');

        if (!nextPage || !perPage || !widgetId) {
            return;
        }

        gridElement.dataset.loadingMore = 'true';
        button.disabled = true;
        if (statusField) {
            statusField.textContent = 'Loading more images...';
        }

        fetch(widgetInstanceUrl(widgetId, currentMyImagesGridQuery({
            page: nextPage,
            per_page: perPage,
        })), {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Could not load more images.');
                }
                return response.json();
            })
            .then(function (payload) {
                if (!payload || typeof payload.html !== 'string') {
                    throw new Error('Could not load more images.');
                }

                const parsed = document.createElement('div');
                parsed.innerHTML = payload.html;

                const incomingGrid = parsed.querySelector('[data-managed-image-grid]');
                const currentThumbGrid = gridElement.querySelector('.thumb-grid');
                const incomingThumbGrid = incomingGrid?.querySelector('.thumb-grid');

                if (!(incomingGrid instanceof HTMLElement) || !(currentThumbGrid instanceof HTMLElement) || !(incomingThumbGrid instanceof HTMLElement)) {
                    throw new Error('Could not load more images.');
                }

                Array.from(incomingThumbGrid.querySelectorAll('[data-managed-image-card]')).forEach(function (card) {
                    currentThumbGrid.appendChild(card);
                });

                gridElement.dataset.gridPage = incomingGrid.dataset.gridPage || String(nextPage);
                gridElement.dataset.gridPerPage = incomingGrid.dataset.gridPerPage || String(perPage);
                gridElement.dataset.gridHasMore = incomingGrid.dataset.gridHasMore || 'false';
                gridElement.dataset.gridNextPage = incomingGrid.dataset.gridNextPage || '';

                const footer = gridElement.querySelector('.managed-image-grid-footer');
                const incomingHasMore = incomingGrid.dataset.gridHasMore === 'true';
                if (footer instanceof HTMLElement) {
                    footer.hidden = !incomingHasMore;
                }
                button.hidden = !incomingHasMore;
                button.disabled = !incomingHasMore;

                if (statusField) {
                    statusField.textContent = incomingHasMore ? '' : 'All loaded.';
                }

                widgetRuntimePatchContext({
                    view: {
                        imageGridLoadedPages: Number.parseInt(incomingGrid.dataset.gridPage || '', 10) || nextPage,
                        imageGridPageSize: Number.parseInt(incomingGrid.dataset.gridPerPage || '', 10) || perPage,
                    },
                }, {
                    sourceWidgetId: widgetId,
                });

                pageWidgetRuntime?.sync();
            })
            .catch(function (error) {
                button.disabled = false;
                if (statusField) {
                    statusField.textContent = error.message || 'Could not load more images.';
                }
            })
            .finally(function () {
                gridElement.dataset.loadingMore = 'false';
            });
    }

    function prependQuickUploadItem(item) {
        if (!item || !item.thumb_url || !item.filename || !item.id) {
            return;
        }

        document.querySelectorAll('[data-quick-upload-list]').forEach(function (list) {
            const thumb = buildQuickUploadThumb(item);
            list.prepend(thumb);

            while (list.children.length > maxQuickUploadItems) {
                list.removeChild(list.lastElementChild);
            }
        });

        syncQuickUploadControlsState();
    }

    function removeQuickUploadItem(draftId) {
        document.querySelectorAll('[data-quick-upload-item][data-draft-id="' + String(draftId) + '"]').forEach(function (item) {
            item.remove();
        });

        syncQuickUploadControlsState();
    }

    function clearQuickUploadItems() {
        document.querySelectorAll('[data-quick-upload-list]').forEach(function (list) {
            list.innerHTML = '';
        });

        syncQuickUploadControlsState();
    }

    function countQuickUploadItems() {
        const firstList = document.querySelector('[data-quick-upload-list]');
        return firstList ? firstList.querySelectorAll('[data-quick-upload-item]').length : 0;
    }

    function setQuickUploadHeaderProgress(active, percent) {
        quickUploadProgressState.active = active === true;
        quickUploadProgressState.percent = clamp(
            typeof percent === 'number' && Number.isFinite(percent) ? percent : 0,
            0,
            100
        );
        syncQuickUploadHeaderProgress();
    }

    function syncQuickUploadHeaderProgress() {
        document.querySelectorAll('[data-quick-upload-progress]').forEach(function (track) {
            const bar = track.querySelector('[data-quick-upload-progress-bar]');
            const isActive = quickUploadProgressState.active;
            track.hidden = !isActive;
            track.setAttribute('aria-hidden', isActive ? 'false' : 'true');
            track.style.display = isActive ? '' : 'none';
            if (bar) {
                bar.style.width = String(quickUploadProgressState.percent) + '%';
            }
        });
    }

    function uploadQuickUploadFile(form, onProgress) {
        return new Promise(function (resolve, reject) {
            const request = new XMLHttpRequest();
            request.open('POST', form.action);
            request.responseType = 'json';
            request.setRequestHeader('Accept', 'application/json');

            request.upload.addEventListener('progress', function (event) {
                if (!event.lengthComputable) {
                    return;
                }

                const percent = event.total > 0 ? (event.loaded / event.total) * 100 : 0;
                if (typeof onProgress === 'function') {
                    onProgress(percent);
                }
            });

            request.addEventListener('load', function () {
                const payload = request.response && typeof request.response === 'object'
                    ? request.response
                    : parseQuickUploadResponse(request.responseText);

                if (request.status < 200 || request.status >= 300) {
                    const message = payload && payload.message ? payload.message : 'Quick upload failed.';
                    reject(new Error(message));
                    return;
                }

                resolve(payload || {});
            });

            request.addEventListener('error', function () {
                reject(new Error('Quick upload failed.'));
            });

            request.send(new FormData(form));
        });
    }

    function parseQuickUploadResponse(responseText) {
        if (!responseText || typeof responseText !== 'string') {
            return null;
        }

        try {
            return JSON.parse(responseText);
        } catch (_error) {
            return null;
        }
    }

    function buildQuickUploadThumb(item) {
        const thumb = document.createElement('span');
        thumb.className = 'quick-upload-thumb-link';
        thumb.title = item.filename;
        thumb.dataset.quickUploadItem = '';
        thumb.dataset.draftId = String(item.id);

        const discardButton = document.createElement('button');
        discardButton.type = 'button';
        discardButton.className = 'quick-upload-thumb-discard';
        discardButton.dataset.quickUploadRemove = '';
        discardButton.dataset.removeUrl = item.remove_url || ('/upload/quick/drafts/' + encodeURIComponent(item.id) + '/discard');
        discardButton.dataset.draftId = String(item.id);
        discardButton.setAttribute('aria-label', 'Discard ' + item.filename);
        discardButton.title = 'Discard ' + item.filename;
        discardButton.textContent = '×';

        const image = document.createElement('img');
        image.className = 'quick-upload-thumb';
        image.src = item.thumb_url;
        image.alt = item.filename;

        thumb.append(discardButton, image);

        return thumb;
    }

    function refreshDashboardWidgets(types) {
        if (!widgetRefreshBaseUrl || !Array.isArray(types) || types.length === 0) {
            return Promise.resolve();
        }

        const visibleTypes = types.filter(function (type) {
            return document.querySelector('.dash-widget[data-widget-type="' + type + '"] .dash-widget-body');
        });

        if (visibleTypes.length === 0) {
            return Promise.resolve();
        }

        return Promise.all(visibleTypes.map(function (type) {
            const refreshUrl = new URL(widgetRefreshBaseUrl + '/' + encodeURIComponent(type), window.location.origin);
            new URLSearchParams(window.location.search).forEach(function (value, key) {
                refreshUrl.searchParams.set(key, value);
            });
            if (type === 'my_images_grid') {
                Object.entries(currentMyImagesGridQuery()).forEach(function (entry) {
                    if (entry[1] === null || entry[1] === undefined || entry[1] === '') {
                        return;
                    }
                    refreshUrl.searchParams.set(entry[0], String(entry[1]));
                });
            }

            return fetch(refreshUrl.toString(), {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('Widget refresh failed.');
                    }
                    return response.json();
                })
                .then(function (payload) {
                    if (!payload || typeof payload.html !== 'string') {
                        return;
                    }

                    document.querySelectorAll('.dash-widget[data-widget-type="' + type + '"] .dash-widget-body').forEach(function (body) {
                        body.innerHTML = payload.html;
                    });
                    bindQuickUploadWidgets();
                    bindManagedImageDeleteWidgets();
                    pageWidgetRuntime?.sync();
                })
                .catch(function () {
                    // Keep the current widget contents if refresh fails.
                });
        }));
    }

    function refreshManagedImageWidgets(reason, payload) {
        widgetRuntimeEmit('images.refresh.requested', Object.assign({
            reason: reason || 'manual',
        }, payload || {}), {
            sourceWidgetId: 'runtime.system',
        });

        return Promise.all([
            refreshDashboardWidgets(['archive_updates', 'image_search', 'archive_selector', 'image_inspector']),
            refreshMyImagesGridForCurrentContext(),
            refreshWidgetInstancesByType(['recent_uploads', 'archive_viewer', 'image_of_day']),
        ]).finally(function () {
            pageWidgetRuntime?.sync();
            widgetRuntimeEmit('images.refreshed', Object.assign({
                reason: reason || 'manual',
            }, payload || {}), {
                sourceWidgetId: 'runtime.system',
            });
        });
    }

    function refreshVisibleWidgetBodies() {
        const visibleWidgetTypes = Array.from(document.querySelectorAll('.dash-widget[data-widget-type]'))
            .map(function (widgetElement) {
                return widgetElement.dataset.widgetType || '';
            })
            .filter(Boolean);

        if (visibleWidgetTypes.length === 0) {
            return Promise.resolve();
        }

        const instanceTypes = Array.from(new Set(visibleWidgetTypes.filter(function (type) {
            return instanceWidgetTypes.has(type);
        })));
        const markupTypes = Array.from(new Set(visibleWidgetTypes.filter(function (type) {
            return !instanceWidgetTypes.has(type);
        })));

        return Promise.all([
            refreshDashboardWidgets(markupTypes),
            refreshWidgetInstancesByType(instanceTypes),
        ]);
    }

    function refreshWidgetInstancesByType(types, options) {
        if (!widgetInstanceBaseUrl || !Array.isArray(types) || types.length === 0) {
            return Promise.resolve();
        }

        const onlyWidgetIds = Array.isArray(options?.onlyWidgetIds) ? options.onlyWidgetIds.filter(Boolean) : null;
        const widgetIds = Array.from(document.querySelectorAll('.dash-widget[data-widget-id]'))
            .filter(function (widgetElement) {
                const widgetId = widgetElement.dataset.widgetId || '';
                return types.includes(widgetElement.dataset.widgetType || '')
                    && (!onlyWidgetIds || onlyWidgetIds.includes(widgetId));
            })
            .map(function (widgetElement) {
                return widgetElement.dataset.widgetId || '';
            })
            .filter(Boolean);

        if (widgetIds.length === 0) {
            return Promise.resolve();
        }

        return Promise.all(widgetIds.map(function (widgetId) {
            return fetch(widgetInstanceUrl(widgetId, options?.query), {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('Widget refresh failed.');
                    }
                    return response.json();
                })
                .then(function (payload) {
                    if (!payload || typeof payload.html !== 'string') {
                        return;
                    }

                    if (payload.preference && payload.preference.widget_id) {
                        if (payload.preference.widget_type === 'archive_viewer') {
                            payload.preference.settings = normalizedArchiveViewerSettings(payload.preference.settings || {});
                        } else if (payload.preference.widget_type === 'recent_uploads' || payload.preference.widget_type === 'archive_updates') {
                            payload.preference.settings = normalizedRecentUploadsSettings(payload.preference.settings || {});
                        } else if (payload.preference.widget_type === 'image_of_day') {
                            payload.preference.settings = normalizedImageOfDaySettings(payload.preference.settings || {});
                        } else if (payload.preference.widget_type === 'my_archives') {
                            payload.preference.settings = normalizedMyArchivesSettings(payload.preference.settings || {});
                        }
                        widgetPreferences[payload.preference.widget_id] = payload.preference;
                    }

                    const body = document.querySelector('.dash-widget[data-widget-id="' + widgetId + '"] .dash-widget-body');
                    if (!body) {
                        return;
                    }

                    body.innerHTML = payload.html;
                    const widgetElement = body.closest('.dash-widget');
                    if (widgetElement) {
                        const title = widgetElement.querySelector('.dash-widget-title');
                        const layoutWidget = layout.find(function (item) {
                            return item.id === widgetId;
                        });
                        if (title && layoutWidget) {
                            const resolvedTitle = payload.title || widgetTitleForModel(layoutWidget);
                            title.textContent = resolvedTitle;
                            widgetElement.querySelectorAll('[data-widget-settings-button]').forEach(function (settingsButton) {
                                settingsButton.dataset.widgetSettingsTitle = resolvedTitle;
                                settingsButton.setAttribute('aria-label', 'Open ' + resolvedTitle + ' widget settings');
                                settingsButton.title = 'Adjust widget settings';
                            });
                        }
                        syncWidgetHeaderMetaFromBody(widgetElement);
                    }
                    bindQuickUploadWidgets();
                    bindManagedImageDeleteWidgets();
                    pageWidgetRuntime?.sync();
                })
                .catch(function () {
                    // Keep current widget contents if per-widget refresh fails.
                });
        }));
    }

    function widgetInstanceUrl(widgetId, query) {
        const url = new URL(widgetInstanceBaseUrl + '/' + encodeURIComponent(widgetId), window.location.origin);
        Object.entries(query || {}).forEach(function (entry) {
            if (entry[1] === null || entry[1] === undefined || entry[1] === '') {
                return;
            }
            url.searchParams.set(entry[0], String(entry[1]));
        });
        return url.toString();
    }

    function widgetLoadingMarkup() {
        return '<div class="dash-widget-loading" data-widget-loading><span class="dash-widget-loading-label">Loading widget...</span></div>';
    }

    function syncWidgetHeaderMetaFromBody(widgetElement) {
        if (!(widgetElement instanceof HTMLElement)) {
            return;
        }

        const headerMeta = widgetElement.querySelector('[data-widget-header-meta]');
        if (!(headerMeta instanceof HTMLElement)) {
            return;
        }

        const metaSource = widgetElement.querySelector('[data-widget-header-meta-text]');
        const value = ((metaSource instanceof HTMLElement ? metaSource.dataset.widgetHeaderMetaText : '') || '').trim();

        if (value === '') {
            headerMeta.textContent = '';
            headerMeta.hidden = true;
            headerMeta.removeAttribute('title');
            return;
        }

        headerMeta.textContent = value;
        headerMeta.title = value;
        headerMeta.hidden = false;
    }

    function syncQuickUploadControlsState() {
        const count = countQuickUploadItems();
        const hasItems = count > 0;
        const isFull = count >= maxQuickUploadItems;
        const anyWidgetBusy = Array.from(document.querySelectorAll('.quick-upload-widget')).some(function (widget) {
            return widget.dataset.quickUploadBusy === 'true';
        });

        document.querySelectorAll('[data-quick-upload-browse]').forEach(function (button) {
            button.disabled = anyWidgetBusy || isFull;
        });

        document.querySelectorAll('[data-quick-upload-apply], [data-quick-upload-cancel]').forEach(function (button) {
            button.disabled = anyWidgetBusy || !hasItems;
        });

        document.querySelectorAll('[data-quick-upload-gallery]').forEach(function (select) {
            select.disabled = anyWidgetBusy;
        });

        updateQuickUploadCapacity(count);
        updateQuickUploadDestinationName();
    }

    function describeQuickUploadQueue(count, forceLimitMessage) {
        const currentCount = typeof count === 'number' ? count : countQuickUploadItems();
        if (forceLimitMessage || currentCount >= maxQuickUploadItems) {
            return String(maxQuickUploadItems) + ' staged uploads ready to apply. Apply or Cancel before uploading more.';
        }
        if (currentCount <= 0) {
            return 'No staged quick uploads yet. Select a file to begin.';
        }
        return currentCount + ' staged upload' + (currentCount === 1 ? '' : 's') + ' ready to apply.';
    }

    function updateQuickUploadStatus(message, options) {
        const revealStatus = options?.reveal === true;
        document.querySelectorAll('[data-quick-upload-status]').forEach(function (field) {
            const widgetElement = field.closest('.dash-widget');
            const compact = widgetElement?.dataset.widgetCompact === 'true';
            const displayMessage = compact ? truncateWithEllipsis(message, 42) : message;

            field.textContent = displayMessage;
            field.title = compact && displayMessage !== message ? message : '';
            if (revealStatus) {
                setQuickUploadFeedbackMode(field.closest('.quick-upload-widget'), 'status');
            }
        });
    }

    function updateQuickUploadCapacity(count) {
        const currentCount = typeof count === 'number' ? count : countQuickUploadItems();

        document.querySelectorAll('[data-quick-upload-capacity]').forEach(function (field) {
            field.textContent = String(currentCount) + ' / ' + String(maxQuickUploadItems);
        });
    }

    function truncateWithEllipsis(text, maxLength) {
        if (typeof text !== 'string' || text.length <= maxLength) {
            return text;
        }

        return text.slice(0, Math.max(0, maxLength - 3)).trimEnd() + '...';
    }

    function isQuickUploadCompact(widget) {
        return widget?.type === 'quick_upload'
            && (Number.parseInt(widget.h, 10) <= 10 || Number.parseInt(widget.w, 10) <= 10);
    }

    function isWidgetNarrow(widget) {
        if (!widget) {
            return false;
        }

        const width = Number.parseInt(widget.w, 10);

        if (widget.type === 'quick_upload') {
            return width <= 8;
        }

        if (widget.type === 'archive_viewer') {
            return width <= 8;
        }

        if (widget.type === 'archive_updates') {
            return width <= 8;
        }

        if (widget.type === 'my_archives') {
            return width <= 8;
        }

        return false;
    }

    function getInteractionOverlay() {
        let overlay = shell.querySelector('[data-dashboard-grid-overlay]');
        if (overlay) {
            return overlay;
        }

        overlay = document.createElement('div');
        overlay.className = 'dashboard-grid-overlay';
        overlay.dataset.dashboardGridOverlay = '';
        shell.appendChild(overlay);
        return overlay;
    }

    function editableGridHeight(stepY) {
        const viewportTop = Math.max(0, grid.getBoundingClientRect().top);
        const minimumHeight = Math.max((stepY * minimumVisibleGridRows) - gap, 0);
        const availableViewportHeight = Math.max(0, window.innerHeight - viewportTop - minimumVisibleGridPadding);

        return Math.max(minimumHeight, availableViewportHeight);
    }

    function syncInteractionOverlay() {
        const overlay = getInteractionOverlay();
        const trackWidth = (grid.clientWidth - gap * (columns - 1)) / columns;
        const stepX = Math.max(8, trackWidth + gap);
        const stepY = Math.max(8, rowHeight + gap);

        if (isEditMode) {
            const targetGridHeight = Math.max(grid.scrollHeight, editableGridHeight(stepY));
            grid.style.minHeight = String(Math.ceil(targetGridHeight)) + 'px';
        } else {
            grid.style.removeProperty('min-height');
        }

        const shellRect = shell.getBoundingClientRect();
        const gridRect = grid.getBoundingClientRect();

        overlay.style.left = String(gridRect.left - shellRect.left) + 'px';
        overlay.style.top = String(gridRect.top - shellRect.top) + 'px';
        overlay.style.width = String(gridRect.width) + 'px';
        overlay.style.height = String(gridRect.height) + 'px';
        overlay.style.setProperty('--dashboard-grid-step-x', stepX + 'px');
        overlay.style.setProperty('--dashboard-grid-step-y', stepY + 'px');
    }

    function showInteractionOverlay() {
        const overlay = getInteractionOverlay();
        syncInteractionOverlay();
        overlay.classList.add('is-visible');
    }

    function hideInteractionOverlay() {
        const overlay = getInteractionOverlay();
        overlay.classList.remove('is-visible');
    }

    function widgetHasSettingsButton(type) {
        const config = widgetSettingsConfig(type);
        return Object.values(config.fields).some(Boolean);
    }

    function widgetHasRefreshButton(type) {
        return type === 'image_of_day';
    }

    function widgetHasCopyButton(type) {
        return debugCopyWidgetTypes.has(type);
    }

    function createWidgetSettingsButton(titleText) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'dash-widget-gear';
        button.dataset.widgetSettingsButton = '';
        button.dataset.widgetSettingsTitle = titleText;
        button.setAttribute('aria-label', 'Open ' + titleText + ' widget settings');
        button.title = 'Adjust widget settings';
        button.setAttribute('aria-haspopup', 'dialog');
        button.setAttribute('aria-expanded', 'false');
        button.appendChild(createWidgetSettingsIcon());
        return button;
    }

    function createWidgetSettingsIcon() {
        const svgNamespace = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(svgNamespace, 'svg');
        svg.setAttribute('class', 'dash-widget-settings-icon');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('focusable', 'false');

        const filledPath = document.createElementNS(svgNamespace, 'path');
        filledPath.setAttribute(
            'd',
            'M19.14 12.94c.04-.31.06-.63.06-.94s-.02-.63-.06-.94l2.03-1.58c.18-.14.23-.41.12-.61l-1.92-3.32c-.12-.22-.39-.3-.61-.22l-2.39.96c-.5-.38-1.05-.69-1.66-.94l-.37-2.54c-.03-.24-.24-.41-.49-.41h-3.94c-.25 0-.46.17-.49.41l-.37 2.54c-.61.25-1.17.56-1.66.94l-2.39-.96c-.23-.08-.49 0-.61.22L2.71 8.87c-.11.2-.06.47.12.61l2.03 1.58c-.04.31-.06.63-.06.94s.02.63.06.94l-2.03 1.58c-.18.14-.23.4-.12.61l1.92 3.32c.12.22.38.3.61.22l2.39-.96c.49.38 1.05.69 1.66.94l.37 2.54c.03.24.24.41.49.41h3.94c.25 0 .46-.17.49-.41l.37-2.54c.61-.25 1.16-.56 1.66-.94l2.39.96c.22.08.49 0 .61-.22l1.92-3.32c.11-.21.06-.47-.12-.61l-2.03-1.58ZM12 15.5A3.5 3.5 0 1 1 12 8.5a3.5 3.5 0 0 1 0 7Z'
        );
        svg.appendChild(filledPath);
        return svg;
    }

    function createArchiveSelectorSearchButton() {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'dash-widget-gear';
        button.dataset.archiveSelectorSearchOpen = '';
        button.setAttribute('aria-label', 'Filter listed archives');
        button.setAttribute('aria-haspopup', 'dialog');
        button.setAttribute('aria-expanded', 'false');
        button.title = 'Filter listed archives';
        button.appendChild(createArchiveSelectorSearchIcon());
        return button;
    }

    function createArchiveSelectorSearchIcon() {
        const svgNamespace = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(svgNamespace, 'svg');
        svg.setAttribute('class', 'dash-widget-search-icon');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('focusable', 'false');

        ['M4.5 6.5h15', 'M7.5 11.5h9', 'M10.5 16.5h3'].forEach(function (definition) {
            const path = document.createElementNS(svgNamespace, 'path');
            path.setAttribute('d', definition);
            svg.appendChild(path);
        });

        return svg;
    }

    function createArchiveSelectorClearSearchButton() {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'dash-widget-gear';
        button.dataset.archiveSelectorSearchClear = '';
        button.setAttribute('aria-label', 'Clear current search');
        button.title = 'Clear current search';
        button.hidden = true;
        button.appendChild(createArchiveSelectorClearSearchIcon());
        return button;
    }

    function createArchiveSelectorClearSearchIcon() {
        const svgNamespace = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(svgNamespace, 'svg');
        svg.setAttribute('class', 'dash-widget-clear-search-icon');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('focusable', 'false');

        const body = document.createElementNS(svgNamespace, 'path');
        body.setAttribute('d', 'M9 7.5h8.5a1.5 1.5 0 0 1 1.2 2.4l-3.6 4.8a1.5 1.5 0 0 1-1.2.6H5.5a1.5 1.5 0 0 1-1.2-2.4l3.5-4.8A1.5 1.5 0 0 1 9 7.5Z');

        const slashOne = document.createElementNS(svgNamespace, 'path');
        slashOne.setAttribute('d', 'M14.5 9.5l-3.5 3.5');

        const slashTwo = document.createElementNS(svgNamespace, 'path');
        slashTwo.setAttribute('d', 'M11 9.5l3.5 3.5');

        svg.append(body, slashOne, slashTwo);

        return svg;
    }

    function createArchiveSelectorMaximizeButton() {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'dash-widget-gear';
        button.dataset.archiveSelectorMaximizeToggle = '';
        button.setAttribute('aria-label', 'Maximize widget');
        button.setAttribute('aria-pressed', 'false');
        button.title = 'Maximize widget';
        button.appendChild(createArchiveSelectorMaximizeIcon(false));
        return button;
    }

    function createImageGridMaximizeButton() {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'dash-widget-gear';
        button.dataset.imageGridMaximizeToggle = '';
        button.setAttribute('aria-label', 'Maximize widget');
        button.setAttribute('aria-pressed', 'false');
        button.title = 'Maximize widget';
        button.appendChild(createArchiveSelectorMaximizeIcon(false));
        return button;
    }

    function createImageInspectorMaximizeButton() {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'dash-widget-gear';
        button.dataset.imageInspectorMaximizeToggle = '';
        button.setAttribute('aria-label', 'Maximize widget');
        button.setAttribute('aria-pressed', 'false');
        button.title = 'Maximize widget';
        button.appendChild(createArchiveSelectorMaximizeIcon(false));
        return button;
    }

    function createArchiveSelectorMaximizeIcon(isRestore) {
        const svgNamespace = 'http://www.w3.org/2000/svg';
        const svg = document.createElementNS(svgNamespace, 'svg');
        svg.setAttribute('class', isRestore ? 'dash-widget-restore-icon' : 'dash-widget-maximize-icon');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('focusable', 'false');

        if (isRestore) {
            [
                'M5 5 9.5 9.5',
                'M9.5 5v4.5H5',
                'M19 5 14.5 9.5',
                'M14.5 5v4.5H19',
                'M5 19 9.5 14.5',
                'M9.5 19v-4.5H5',
                'M19 19 14.5 14.5',
                'M14.5 19v-4.5H19',
            ].forEach(function (d) {
                const path = document.createElementNS(svgNamespace, 'path');
                path.setAttribute('d', d);
                svg.appendChild(path);
            });
            return svg;
        }

        [
            'M9.5 9.5 4.5 4.5',
            'M4.5 8.5v-4h4',
            'M14.5 9.5 19.5 4.5',
            'M15.5 4.5h4v4',
            'M9.5 14.5 4.5 19.5',
            'M4.5 15.5v4h4',
            'M14.5 14.5 19.5 19.5',
            'M15.5 19.5h4v-4',
        ].forEach(function (d) {
            const path = document.createElementNS(svgNamespace, 'path');
            path.setAttribute('d', d);
            svg.appendChild(path);
        });

        return svg;
    }

    function createWidgetCopyButton(titleText) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'dash-widget-gear';
        button.dataset.widgetCopyButton = '';
        button.setAttribute('aria-label', 'Copy ' + titleText + ' widget contents');
        button.title = 'Copy contents';
        button.appendChild(createWidgetCopyButtonIconStack());
        return button;
    }

    function createWidgetCopyButtonIconStack() {
        const stack = document.createElement('span');
        stack.className = 'dash-widget-copy-icon-stack';
        stack.setAttribute('aria-hidden', 'true');

        const copyIcon = document.createElement('span');
        copyIcon.className = 'dash-widget-copy-icon dash-widget-copy-icon--copy';
        copyIcon.dataset.widgetCopyIconCopy = '';
        copyIcon.textContent = '⧉';

        const checkIcon = document.createElement('span');
        checkIcon.className = 'dash-widget-copy-icon dash-widget-copy-icon--check';
        checkIcon.dataset.widgetCopyIconCheck = '';
        checkIcon.textContent = '✓';

        stack.append(copyIcon, checkIcon);

        return stack;
    }

    function ensureWidgetCopyButtonMarkup(button) {
        if (!(button instanceof HTMLElement)) {
            return;
        }

        if (button.querySelector('[data-widget-copy-icon-copy]')) {
            return;
        }

        button.textContent = '';
        button.appendChild(createWidgetCopyButtonIconStack());
    }

    function setWidgetCopyFeedbackState(button, state) {
        if (!(button instanceof HTMLElement)) {
            return;
        }

        if (state) {
            button.dataset.copyState = state;
            return;
        }

        delete button.dataset.copyState;
    }

    function showWidgetCopySuccess(button) {
        if (!(button instanceof HTMLElement)) {
            return;
        }

        if (button.copyFeedbackResetTimer) {
            window.clearTimeout(button.copyFeedbackResetTimer);
        }

        setWidgetCopyFeedbackState(button, 'confirmed');
        button.copyFeedbackResetTimer = window.setTimeout(function () {
            setWidgetCopyFeedbackState(button, '');
            button.copyFeedbackResetTimer = null;
        }, copyFeedbackDelayMs);
    }

    function createWidgetRefreshButton(titleText) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'dash-widget-gear';
        button.dataset.widgetRefreshButton = '';
        button.setAttribute('aria-label', 'Refresh ' + titleText);
        button.title = 'Refresh';
        button.textContent = '↻';
        return button;
    }

    function bindWidgetRefreshButtons() {
        document.querySelectorAll('[data-widget-refresh-button]').forEach(function (button) {
            if (button.dataset.widgetRefreshBound === 'true') {
                return;
            }

            button.dataset.widgetRefreshBound = 'true';
            button.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                if (isEditMode) {
                    return;
                }

                const widgetElement = button.closest('.dash-widget');
                if (!(widgetElement instanceof HTMLElement)) {
                    return;
                }

                const widgetId = widgetElement.dataset.widgetId || '';
                const widgetType = widgetElement.dataset.widgetType || '';
                if (!widgetId || !widgetType) {
                    return;
                }

                if (widgetType === 'image_of_day') {
                    const currentImage = widgetElement.querySelector('[data-random-imagery-image-id]');
                    const currentImageId = currentImage?.dataset.randomImageryImageId || '';
                    const currentImageUuid = currentImage?.dataset.randomImageryImageUuid || '';
                    refreshWidgetInstancesByType(['image_of_day'], {
                        onlyWidgetIds: [widgetId],
                        query: {
                            refresh: 1,
                            exclude_image_id: currentImageId,
                            exclude_image_uuid_v7: currentImageUuid,
                        },
                    });
                    return;
                }

                if (instanceWidgetTypes.has(widgetType)) {
                    refreshWidgetInstancesByType([widgetType], {
                        onlyWidgetIds: [widgetId],
                    });
                    return;
                }

                refreshDashboardWidgets([widgetType]);
            });
        });
    }

    function bindWidgetSettingsButtons() {
        document.querySelectorAll('[data-widget-settings-button]').forEach(function (button) {
            if (button.dataset.widgetSettingsBound === 'true') {
                return;
            }

            button.dataset.widgetSettingsBound = 'true';
            button.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                if (isEditMode) {
                    setToolbarStatus('Save or cancel homepage layout changes before editing widget settings.');
                    return;
                }
                toggleWidgetSettingsPopover(button, event.clientX, event.clientY, button.closest('.dash-widget'));
            });
        });
    }

    function copyTextToClipboard(text) {
        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            return navigator.clipboard.writeText(text);
        }

        return new Promise(function (resolve, reject) {
            const helper = document.createElement('textarea');
            helper.value = text;
            helper.setAttribute('readonly', 'readonly');
            helper.style.position = 'fixed';
            helper.style.opacity = '0';
            document.body.appendChild(helper);
            helper.select();

            try {
                document.execCommand('copy');
                document.body.removeChild(helper);
                resolve();
            } catch (error) {
                document.body.removeChild(helper);
                reject(error);
            }
        });
    }

    function bindWidgetCopyButtons() {
        document.querySelectorAll('[data-widget-copy-button]').forEach(function (button) {
            ensureWidgetCopyButtonMarkup(button);

            if (button.dataset.widgetCopyBound === 'true') {
                return;
            }

            button.dataset.widgetCopyBound = 'true';
            button.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();

                const widgetElement = button.closest('.dash-widget');
                const titleText = widgetElement?.querySelector('.dash-widget-title')?.textContent?.trim() || 'widget';
                const output = widgetElement?.querySelector('[data-runtime-debug-output]');
                const text = (output?.textContent || '').trim();

                if (text === '') {
                    setToolbarStatus('Nothing to copy from ' + titleText + '.');
                    return;
                }

                copyTextToClipboard(text)
                    .then(function () {
                        showWidgetCopySuccess(button);
                        setToolbarStatus(titleText + ' copied to clipboard.');
                    })
                    .catch(function () {
                        setToolbarStatus('Could not copy ' + titleText + ' to the clipboard.');
                    });
            });
        });
    }

    function syncScrollTopButton() {
        if (!scrollTopButton || !contentShell) {
            return;
        }

        const shouldShow = contentShell.scrollTop > 120;
        scrollTopButton.classList.toggle('is-visible', shouldShow);
        scrollTopButton.setAttribute('aria-hidden', shouldShow ? 'false' : 'true');
        scrollTopButton.tabIndex = shouldShow ? 0 : -1;
    }

    function bindScrollTopButton() {
        if (!scrollTopButton || !contentShell || scrollTopButton.dataset.bound === 'true') {
            return;
        }

        scrollTopButton.dataset.bound = 'true';
        scrollTopButton.addEventListener('click', function () {
            contentShell.scrollTo({
                top: 0,
                behavior: 'smooth',
            });
        });

        contentShell.addEventListener('scroll', syncScrollTopButton, { passive: true });
        syncScrollTopButton();
    }

    function syncWidgetSettingsFieldVisibility(popover, widgetType) {
        if (!popover) {
            return;
        }

        const config = widgetSettingsConfig(widgetType);
        const styleField = popover.querySelector('[data-widget-settings-style-field]');
        const cardSizeField = popover.querySelector('[data-widget-settings-card-size-field]');
        const archiveField = popover.querySelector('[data-widget-settings-gallery-field]');
        const titleField = popover.querySelector('[data-widget-settings-title-field]');
        const customTitleField = popover.querySelector('[data-widget-settings-custom-title-field]');
        const recentDaysField = popover.querySelector('[data-widget-settings-recent-days-field]');
        const imageScopeField = popover.querySelector('[data-widget-settings-image-scope-field]');
        const archiveSourceField = popover.querySelector('[data-widget-settings-archive-source-field]');
        const transparentBackgroundField = popover.querySelector('[data-widget-settings-transparent-background-field]');
        const shadowField = popover.querySelector('[data-widget-settings-shadow-field]');
        const actions = popover.querySelector('[data-widget-settings-actions]');

        if (styleField) {
            styleField.hidden = !config.fields.style;
            styleField.style.display = config.fields.style ? '' : 'none';
        }

        if (cardSizeField) {
            cardSizeField.hidden = !config.fields.cardSize;
            cardSizeField.style.display = config.fields.cardSize ? '' : 'none';
        }

        if (archiveField) {
            archiveField.hidden = !config.fields.gallery;
            archiveField.style.display = config.fields.gallery ? '' : 'none';
        }

        if (titleField) {
            titleField.hidden = !config.fields.titleMode;
            titleField.style.display = config.fields.titleMode ? '' : 'none';
        }

        if (customTitleField && !config.fields.customTitle) {
            customTitleField.hidden = true;
            customTitleField.style.display = 'none';
            customTitleField.setAttribute('aria-hidden', 'true');
        }

        if (recentDaysField) {
            recentDaysField.hidden = !config.fields.recentDays;
            recentDaysField.style.display = config.fields.recentDays ? '' : 'none';
        }

        if (imageScopeField) {
            imageScopeField.hidden = !config.fields.imageScope;
            imageScopeField.style.display = config.fields.imageScope ? '' : 'none';
        }

        if (archiveSourceField) {
            archiveSourceField.hidden = !config.fields.archiveSource;
            archiveSourceField.style.display = config.fields.archiveSource ? '' : 'none';
        }

        if (transparentBackgroundField) {
            transparentBackgroundField.hidden = !config.fields.transparentBackground;
            transparentBackgroundField.style.display = config.fields.transparentBackground ? '' : 'none';
        }

        if (shadowField) {
            shadowField.hidden = !config.fields.shadow;
            shadowField.style.display = config.fields.shadow ? '' : 'none';
        }

        if (actions) {
            actions.hidden = !config.hasDeferredApply;
            actions.style.display = config.hasDeferredApply ? '' : 'none';
        }
    }

    function toggleWidgetSettingsPopover(button, clientX, clientY, widgetElement) {
        const popover = getWidgetSettingsPopover();
        const widgetId = widgetElement?.dataset.widgetId || '';
        const widgetType = widgetElement?.dataset.widgetType || '';
        const styles = Array.isArray(widgetCardStyles[widgetType]) ? widgetCardStyles[widgetType] : [];
        const storedPreference = widgetPreferences[widgetId] || {
            widget_id: widgetId,
            widget_type: widgetType,
            style_slug: defaultStyleSlugForWidgetType(widgetType),
            settings: normalizedWidgetSettingsForType(widgetType, {}),
        };
        const preference = {
            widget_id: storedPreference.widget_id || widgetId,
            widget_type: storedPreference.widget_type || widgetType,
            style_slug: storedPreference.style_slug || defaultStyleSlugForWidgetType(widgetType),
            settings: normalizedWidgetSettingsForType(widgetType, storedPreference.settings || {}),
        };

        if (!button.dataset.settingsButtonId) {
            button.dataset.settingsButtonId = Math.random().toString(36).slice(2, 10);
        }

        if (popover.hidden === false && popover.dataset.anchorButtonId === button.dataset.settingsButtonId) {
            closeWidgetSettingsPopover();
            return;
        }

        const currentWidgetTitle = button.dataset.widgetSettingsTitle
            || widgetElement?.querySelector('.dash-widget-title')?.textContent?.trim()
            || widgetTitleForModel({ type: widgetType })
            || 'Widget';
        popover.querySelector('[data-widget-settings-popover-title]').textContent = currentWidgetTitle + ' Settings';
        popover.classList.toggle(
            'widget-settings-popover--compact-card-pair',
            widgetType === 'archive_selector' || widgetType === 'my_images_grid'
        );
        const styleSelect = popover.querySelector('[data-widget-settings-style]');
        const styleField = popover.querySelector('[data-widget-settings-style-field]');
        const cardSizeField = popover.querySelector('[data-widget-settings-card-size-field]');
        const cardSizeSelect = popover.querySelector('[data-widget-settings-card-size]');
        const archiveField = popover.querySelector('[data-widget-settings-gallery-field]');
        const archiveSelect = popover.querySelector('[data-widget-settings-gallery]');
        const titleField = popover.querySelector('[data-widget-settings-title-field]');
        const titleModeSelect = popover.querySelector('[data-widget-settings-title-mode]');
        const customTitleField = popover.querySelector('[data-widget-settings-custom-title-field]');
        const customTitleInput = popover.querySelector('[data-widget-settings-custom-title]');
        const recentDaysField = popover.querySelector('[data-widget-settings-recent-days-field]');
        const recentDaysLegend = recentDaysField?.querySelector('legend');
        const recentDaysInputs = popover.querySelectorAll('[data-widget-settings-recent-days]');
        const imageScopeField = popover.querySelector('[data-widget-settings-image-scope-field]');
        const imageScopeSelect = popover.querySelector('[data-widget-settings-image-scope]');
        const archiveSourceField = popover.querySelector('[data-widget-settings-archive-source-field]');
        const archiveSourceSelect = popover.querySelector('[data-widget-settings-archive-source]');
        const transparentBackgroundField = popover.querySelector('[data-widget-settings-transparent-background-field]');
        const transparentBackgroundInput = popover.querySelector('[data-widget-settings-transparent-background]');
        const shadowField = popover.querySelector('[data-widget-settings-shadow-field]');
        const shadowInput = popover.querySelector('[data-widget-settings-shadow]');
        const saveButton = popover.querySelector('[data-widget-settings-save]');
        const status = popover.querySelector('[data-widget-settings-status]');
        const config = widgetSettingsConfig(widgetType);
        const archiveViewerSettings = normalizedArchiveViewerSettings(preference.settings || {});
        const recentUploadsSettings = normalizedRecentUploadsSettings(preference.settings || {});
        const imageOfDaySettings = normalizedImageOfDaySettings(preference.settings || {});
        const myArchivesSettings = normalizedMyArchivesSettings(preference.settings || {});
        const currentGalleryId = archiveViewerSettings.gallery_id
            ? String(archiveViewerSettings.gallery_id)
            : '';

        if (styleField && cardSizeField && styleField.parentNode === popover && cardSizeField.parentNode === popover) {
            popover.insertBefore(styleField, cardSizeField);
        }
        if (
            transparentBackgroundField
            && shadowField
            && transparentBackgroundField.parentNode === popover
            && shadowField.parentNode === popover
        ) {
            popover.insertBefore(transparentBackgroundField, shadowField);
        }

        styleSelect.innerHTML = '';
        styles.forEach(function (style) {
            const option = document.createElement('option');
            option.value = style.slug;
            option.textContent = style.label;
            styleSelect.appendChild(option);
        });
        if (styleSelect) {
            styleSelect.value = preference.style_slug || defaultStyleSlugForWidgetType(widgetType) || '';
            styleSelect.disabled = styles.length === 0 || !config.fields.style;
        }

        if (cardSizeSelect) {
            cardSizeSelect.value = normalizedWidgetCardSize(preference.settings?.card_size);
            cardSizeSelect.disabled = !config.fields.cardSize;
        }

        if (transparentBackgroundInput) {
            transparentBackgroundInput.checked = Boolean(preference.settings?.transparent_background);
            transparentBackgroundInput.disabled = !config.fields.transparentBackground;
        }

        if (archiveSelect) {
            archiveSelect.innerHTML = '';
            const blankOption = document.createElement('option');
            blankOption.value = '';
            blankOption.textContent = 'No archive selected';
            archiveSelect.appendChild(blankOption);

            viewableGalleries.forEach(function (gallery) {
                const option = document.createElement('option');
                option.value = String(gallery.id);
                option.dataset.galleryUuidV7 = gallery.uuid_v7 || '';
                option.textContent = gallery.title;
                archiveSelect.appendChild(option);
            });

            archiveSelect.value = currentGalleryId;
            archiveSelect.disabled = widgetType !== 'archive_viewer' || !config.fields.gallery;
        }

        if (titleModeSelect) {
            titleModeSelect.value = archiveViewerSettings.title_mode;
            titleModeSelect.disabled = widgetType !== 'archive_viewer' || !config.fields.titleMode;
        }

        if (customTitleInput) {
            customTitleInput.value = archiveViewerSettings.custom_title;
        }

        if (customTitleField) {
            customTitleField.hidden = !config.fields.customTitle
                || widgetType !== 'archive_viewer'
                || archiveViewerSettings.title_mode !== 'custom';
        }

        if (customTitleInput) {
            customTitleInput.disabled = !config.fields.customTitle
                || widgetType !== 'archive_viewer'
                || archiveViewerSettings.title_mode !== 'custom';
        }

        if (recentDaysField) {
            recentDaysField.hidden = !config.fields.recentDays;
            recentDaysField.style.display = config.fields.recentDays ? '' : 'none';
        }
        if (recentDaysLegend) {
            recentDaysLegend.textContent = recentDaysLegendLabel(widgetType);
        }
        recentDaysInputs.forEach(function (input) {
            input.checked = Number.parseInt(input.value, 10) === recentUploadsSettings.recent_days;
            input.disabled = !config.fields.recentDays;
        });

        if (imageScopeSelect) {
            imageScopeSelect.value = imageOfDaySettings.image_scope;
            imageScopeSelect.disabled = !config.fields.imageScope;
        }

        if (imageScopeField) {
            imageScopeField.hidden = !config.fields.imageScope;
            imageScopeField.style.display = config.fields.imageScope ? '' : 'none';
        }

        if (archiveSourceSelect) {
            archiveSourceSelect.value = myArchivesSettings.archive_source;
            archiveSourceSelect.disabled = !config.fields.archiveSource;
        }

        if (archiveSourceField) {
            archiveSourceField.hidden = !config.fields.archiveSource;
            archiveSourceField.style.display = config.fields.archiveSource ? '' : 'none';
        }

        if (transparentBackgroundField) {
            transparentBackgroundField.hidden = !config.fields.transparentBackground;
            transparentBackgroundField.style.display = config.fields.transparentBackground ? '' : 'none';
        }

        if (shadowInput) {
            shadowInput.checked = Boolean(preference.settings?.show_shadow);
            shadowInput.disabled = !config.fields.shadow;
        }

        if (shadowField) {
            shadowField.hidden = !config.fields.shadow;
            shadowField.style.display = config.fields.shadow ? '' : 'none';
        }

        syncWidgetSettingsFieldVisibility(popover, widgetType);
        const canSaveSettings = config.hasDeferredApply;
        status.textContent = '';
        popover.dataset.widgetId = widgetId;
        popover.dataset.widgetType = widgetType;
        popover.dataset.initialState = JSON.stringify(currentWidgetSettingsDraft(popover));
        popover.dataset.lastSavedState = popover.dataset.initialState;

        popover.hidden = false;
        popover.dataset.anchorButtonId = button.dataset.settingsButtonId;
        syncArchiveViewerTitleFieldState(popover);
        syncWidgetSettingsSaveState(popover);

        requestAnimationFrame(function () {
            const margin = 12;
            const maxLeft = Math.max(margin, window.innerWidth - popover.offsetWidth - margin);
            const maxTop = Math.max(margin, window.innerHeight - popover.offsetHeight - margin);
            popover.style.left = Math.min(clientX, maxLeft) + 'px';
            popover.style.top = Math.min(clientY, maxTop) + 'px';
        });

        document.querySelectorAll('[data-widget-settings-button]').forEach(function (item) {
            item.setAttribute('aria-expanded', item === button ? 'true' : 'false');
        });
    }

    function getWidgetSettingsPopover() {
        let popover = document.querySelector('[data-widget-settings-popover]');
        if (popover) {
            return popover;
        }

        popover = document.createElement('div');
        popover.className = 'widget-settings-popover';
        popover.dataset.widgetSettingsPopover = '';
        popover.hidden = true;
        popover.setAttribute('role', 'dialog');
        popover.setAttribute('aria-modal', 'false');

        const header = document.createElement('div');
        header.className = 'widget-settings-popover-header';

        const title = document.createElement('p');
        title.className = 'widget-settings-popover-title';
        title.dataset.widgetSettingsPopoverTitle = '';

        const closeButton = document.createElement('button');
        closeButton.type = 'button';
        closeButton.className = 'widget-settings-popover-close';
        closeButton.dataset.widgetSettingsPopoverClose = '';
        closeButton.setAttribute('aria-label', 'Close settings');
        closeButton.title = 'Close settings';
        closeButton.textContent = '×';

        header.append(title, closeButton);

        const cardSizeLabel = document.createElement('label');
        cardSizeLabel.className = 'widget-settings-popover-field';
        cardSizeLabel.dataset.widgetSettingsCardSizeField = '';
        cardSizeLabel.hidden = true;
        cardSizeLabel.textContent = 'Card Size';

        const cardSizeSelect = document.createElement('select');
        cardSizeSelect.dataset.widgetSettingsCardSize = '';

        [
            ['s', 'Small'],
            ['m', 'Medium'],
            ['l', 'Large'],
        ].forEach(function (entry) {
            const option = document.createElement('option');
            option.value = entry[0];
            option.textContent = entry[1];
            cardSizeSelect.appendChild(option);
        });
        cardSizeLabel.appendChild(cardSizeSelect);

        const styleLabel = document.createElement('label');
        styleLabel.className = 'widget-settings-popover-field';
        styleLabel.dataset.widgetSettingsStyleField = '';
        styleLabel.textContent = 'Card Style';

        const styleSelect = document.createElement('select');
        styleSelect.dataset.widgetSettingsStyle = '';
        styleLabel.appendChild(styleSelect);

        const galleryLabel = document.createElement('label');
        galleryLabel.className = 'widget-settings-popover-field';
        galleryLabel.dataset.widgetSettingsGalleryField = '';
        galleryLabel.hidden = true;
        galleryLabel.textContent = 'Archive';

        const gallerySelect = document.createElement('select');
        gallerySelect.dataset.widgetSettingsGallery = '';
        galleryLabel.appendChild(gallerySelect);

        const titleLabel = document.createElement('label');
        titleLabel.className = 'widget-settings-popover-field';
        titleLabel.dataset.widgetSettingsTitleField = '';
        titleLabel.hidden = true;
        titleLabel.textContent = 'Widget Title';

        const titleModeSelect = document.createElement('select');
        titleModeSelect.dataset.widgetSettingsTitleMode = '';

        [
            ['default', 'Archive Viewer'],
            ['gallery', 'Gallery Name'],
            ['archive_gallery', 'Archive [Gallery Name]'],
            ['combined', 'Archive Viewer [Gallery Name]'],
            ['custom', 'Custom Title'],
        ].forEach(function (entry) {
            const option = document.createElement('option');
            option.value = entry[0];
            option.textContent = entry[1];
            titleModeSelect.appendChild(option);
        });
        titleLabel.appendChild(titleModeSelect);

        const customTitleLabel = document.createElement('label');
        customTitleLabel.className = 'widget-settings-popover-field';
        customTitleLabel.dataset.widgetSettingsCustomTitleField = '';
        customTitleLabel.hidden = true;
        customTitleLabel.textContent = 'Custom Title';

        const customTitleInput = document.createElement('input');
        customTitleInput.type = 'text';
        customTitleInput.maxLength = 120;
        customTitleInput.placeholder = 'Enter a custom widget title';
        customTitleInput.dataset.widgetSettingsCustomTitle = '';
        customTitleLabel.appendChild(customTitleInput);

        const recentDaysField = document.createElement('fieldset');
        recentDaysField.className = 'widget-settings-popover-field widget-settings-popover-radio-group';
        recentDaysField.dataset.widgetSettingsRecentDaysField = '';
        recentDaysField.hidden = true;

        const recentDaysLegend = document.createElement('legend');
        recentDaysLegend.textContent = recentDaysLegendLabel('recent_uploads');
        recentDaysField.appendChild(recentDaysLegend);

        const recentDaysChoices = document.createElement('div');
        recentDaysChoices.className = 'widget-settings-radio-options';

        [1, 3, 7, 14].forEach(function (days) {
            const optionLabel = document.createElement('label');
            optionLabel.className = 'widget-settings-radio-option';

            const optionInput = document.createElement('input');
            optionInput.type = 'radio';
            optionInput.name = 'widget-settings-recent-days';
            optionInput.value = String(days);
            optionInput.dataset.widgetSettingsRecentDays = '';

            const optionText = document.createElement('span');
            optionText.textContent = String(days);

            optionLabel.append(optionInput, optionText);
            recentDaysChoices.appendChild(optionLabel);
        });

        recentDaysField.appendChild(recentDaysChoices);

        const imageScopeLabel = document.createElement('label');
        imageScopeLabel.className = 'widget-settings-popover-field';
        imageScopeLabel.dataset.widgetSettingsImageScopeField = '';
        imageScopeLabel.hidden = true;
        imageScopeLabel.textContent = 'Image Source';

        const imageScopeSelect = document.createElement('select');
        imageScopeSelect.dataset.widgetSettingsImageScope = '';

        [
            ['owned', 'My archives'],
            ['shared', 'Accessible archives not owned by me'],
            ['all', 'All accessible archives'],
        ].forEach(function (entry) {
            const option = document.createElement('option');
            option.value = entry[0];
            option.textContent = entry[1];
            imageScopeSelect.appendChild(option);
        });
        imageScopeLabel.appendChild(imageScopeSelect);

        const archiveSourceLabel = document.createElement('label');
        archiveSourceLabel.className = 'widget-settings-popover-field';
        archiveSourceLabel.dataset.widgetSettingsArchiveSourceField = '';
        archiveSourceLabel.hidden = true;
        archiveSourceLabel.textContent = 'Archive Source';

        const archiveSourceSelect = document.createElement('select');
        archiveSourceSelect.dataset.widgetSettingsArchiveSource = '';

        [
            ['private', 'My private archives'],
            ['public', 'My public archives'],
        ].forEach(function (entry) {
            const option = document.createElement('option');
            option.value = entry[0];
            option.textContent = entry[1];
            archiveSourceSelect.appendChild(option);
        });
        archiveSourceLabel.appendChild(archiveSourceSelect);

        const transparentBackgroundLabel = document.createElement('label');
        transparentBackgroundLabel.className = 'widget-settings-popover-field widget-settings-popover-check';
        transparentBackgroundLabel.dataset.widgetSettingsTransparentBackgroundField = '';
        transparentBackgroundLabel.hidden = true;

        const transparentBackgroundInput = document.createElement('input');
        transparentBackgroundInput.type = 'checkbox';
        transparentBackgroundInput.dataset.widgetSettingsTransparentBackground = '';

        const transparentBackgroundText = document.createElement('span');
        transparentBackgroundText.textContent = 'Transparent background';

        transparentBackgroundLabel.append(transparentBackgroundInput, transparentBackgroundText);

        const shadowLabel = document.createElement('label');
        shadowLabel.className = 'widget-settings-popover-field widget-settings-popover-check';
        shadowLabel.dataset.widgetSettingsShadowField = '';
        shadowLabel.hidden = true;

        const shadowInput = document.createElement('input');
        shadowInput.type = 'checkbox';
        shadowInput.dataset.widgetSettingsShadow = '';

        const shadowText = document.createElement('span');
        shadowText.textContent = 'Show drop shadow';

        shadowLabel.append(shadowInput, shadowText);

        const status = document.createElement('p');
        status.className = 'meta';
        status.dataset.widgetSettingsStatus = '';

        const actions = document.createElement('div');
        actions.className = 'widget-settings-popover-actions';
        actions.dataset.widgetSettingsActions = '';

        const saveButton = document.createElement('button');
        saveButton.type = 'button';
        saveButton.dataset.widgetSettingsSave = '';
        saveButton.textContent = 'Apply';

        actions.appendChild(saveButton);

        popover.append(
            header,
            styleLabel,
            cardSizeLabel,
            galleryLabel,
            titleLabel,
            customTitleLabel,
            recentDaysField,
            imageScopeLabel,
            archiveSourceLabel,
            transparentBackgroundLabel,
            shadowLabel,
            status,
            actions
        );
        document.body.appendChild(popover);

        saveButton.addEventListener('click', function () {
            saveWidgetSettings(popover);
        });

        closeButton.addEventListener('click', function () {
            closeWidgetSettingsPopover();
        });

        styleSelect.addEventListener('change', function () {
            syncWidgetSettingsSaveState(popover);
            queueImmediateWidgetSettingsSave(popover, 'style');
        });

        cardSizeSelect.addEventListener('change', function () {
            syncWidgetSettingsSaveState(popover);
            queueImmediateWidgetSettingsSave(popover, 'card_size');
        });

        gallerySelect.addEventListener('change', function () {
            syncWidgetSettingsSaveState(popover);
            queueImmediateWidgetSettingsSave(popover, 'gallery');
        });

        titleModeSelect.addEventListener('change', function () {
            syncArchiveViewerTitleFieldState(popover);
            syncWidgetSettingsSaveState(popover);
            queueImmediateWidgetSettingsSave(popover, 'title_mode');
        });

        customTitleInput.addEventListener('input', function () {
            syncArchiveViewerTitleFieldState(popover);
            syncWidgetSettingsSaveState(popover);
        });

        recentDaysChoices.querySelectorAll('[data-widget-settings-recent-days]').forEach(function (input) {
            input.addEventListener('change', function () {
                syncWidgetSettingsSaveState(popover);
                queueImmediateWidgetSettingsSave(popover, 'recent_days');
            });
        });

        imageScopeSelect.addEventListener('change', function () {
            syncWidgetSettingsSaveState(popover);
            queueImmediateWidgetSettingsSave(popover, 'image_scope');
        });

        archiveSourceSelect.addEventListener('change', function () {
            syncWidgetSettingsSaveState(popover);
            queueImmediateWidgetSettingsSave(popover, 'archive_source');
        });

        transparentBackgroundInput.addEventListener('change', function () {
            syncWidgetSettingsSaveState(popover);
            applyWidgetDraftPresentation(popover.dataset.widgetId || '', currentWidgetSettingsDraft(popover));
            queueImmediateWidgetSettingsSave(popover, 'transparent_background');
        });

        shadowInput.addEventListener('change', function () {
            syncWidgetSettingsSaveState(popover);
            applyWidgetDraftPresentation(popover.dataset.widgetId || '', currentWidgetSettingsDraft(popover));
            queueImmediateWidgetSettingsSave(popover, 'show_shadow');
        });

        document.addEventListener('click', function (event) {
            if (popover.hidden) {
                return;
            }
            if (event.target.closest('[data-widget-settings-button], [data-widget-settings-popover]')) {
                return;
            }
            closeWidgetSettingsPopover();
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeWidgetSettingsPopover();
            }
        });

        window.addEventListener('resize', closeWidgetSettingsPopover);

        return popover;
    }

    function closeWidgetSettingsPopover() {
        const popover = document.querySelector('[data-widget-settings-popover]');
        if (!popover) {
            return;
        }

        popover.hidden = true;
        popover.dataset.anchorButtonId = '';

        document.querySelectorAll('[data-widget-settings-button]').forEach(function (button) {
            button.setAttribute('aria-expanded', 'false');
        });
    }

    function syncCustomTitleFieldVisibility(popover) {
        if (!popover) {
            return;
        }

        const customTitleField = popover.querySelector('[data-widget-settings-custom-title-field]');
        const customTitleInput = popover.querySelector('[data-widget-settings-custom-title]');
        const recentDaysField = popover.querySelector('[data-widget-settings-recent-days-field]');
        const imageScopeField = popover.querySelector('[data-widget-settings-image-scope-field]');
        const archiveSourceField = popover.querySelector('[data-widget-settings-archive-source-field]');
        const showCustomTitle = Boolean(customTitleInput) && customTitleInput.disabled === false;

        if (customTitleField) {
            customTitleField.hidden = !showCustomTitle;
            customTitleField.style.display = showCustomTitle ? '' : 'none';
            customTitleField.setAttribute('aria-hidden', showCustomTitle ? 'false' : 'true');
        }

        if (recentDaysField && recentDaysField.hidden) {
            recentDaysField.style.display = 'none';
        }

        if (imageScopeField && imageScopeField.hidden) {
            imageScopeField.style.display = 'none';
        }

        if (archiveSourceField && archiveSourceField.hidden) {
            archiveSourceField.style.display = 'none';
        }
    }

    function syncArchiveViewerTitleFieldState(popover) {
        if (!popover) {
            return;
        }

        const widgetType = popover.dataset.widgetType || '';
        const titleModeSelect = popover.querySelector('[data-widget-settings-title-mode]');
        const customTitleField = popover.querySelector('[data-widget-settings-custom-title-field]');
        const customTitleInput = popover.querySelector('[data-widget-settings-custom-title]');
        const isArchiveViewer = widgetType === 'archive_viewer';
        const titleMode = normalizedArchiveViewerTitleMode(titleModeSelect?.value);
        const showCustomTitle = isArchiveViewer && titleMode === 'custom';

        if (customTitleField) {
            customTitleField.hidden = !showCustomTitle;
        }

        if (customTitleInput) {
            customTitleInput.disabled = !showCustomTitle;
            if (!showCustomTitle) {
                customTitleInput.value = customTitleInput.value.trim();
            }
        }

        syncCustomTitleFieldVisibility(popover);
    }

    function currentWidgetSettingsDraft(popover) {
        const widgetType = popover.dataset.widgetType || '';
        const styleSelect = popover.querySelector('[data-widget-settings-style]');
        const cardSizeSelect = popover.querySelector('[data-widget-settings-card-size]');
        const archiveSelect = popover.querySelector('[data-widget-settings-gallery]');
        const titleModeSelect = popover.querySelector('[data-widget-settings-title-mode]');
        const customTitleInput = popover.querySelector('[data-widget-settings-custom-title]');
        const recentDaysInput = popover.querySelector('[data-widget-settings-recent-days]:checked');
        const imageScopeSelect = popover.querySelector('[data-widget-settings-image-scope]');
        const archiveSourceSelect = popover.querySelector('[data-widget-settings-archive-source]');
        const transparentBackgroundInput = popover.querySelector('[data-widget-settings-transparent-background]');
        const shadowInput = popover.querySelector('[data-widget-settings-shadow]');
        const draft = {
            style_slug: styleSelect?.value || defaultStyleSlugForWidgetType(widgetType) || '',
            settings: {
                card_size: normalizedWidgetCardSize(cardSizeSelect?.value),
                transparent_background: transparentBackgroundInput?.checked === true,
                show_shadow: shadowInput?.checked === true,
            },
        };

        if (widgetType === 'archive_viewer') {
            draft.settings.gallery_id = archiveSelect?.value ? String(archiveSelect.value) : '';
            draft.settings.gallery_uuid_v7 = archiveSelect?.selectedOptions?.[0]?.dataset.galleryUuidV7 || '';
            draft.settings.title_mode = normalizedArchiveViewerTitleMode(titleModeSelect?.value);
            draft.settings.custom_title = (customTitleInput?.value || '').trim().replace(/\s+/g, ' ').slice(0, 120);
        } else if (widgetType === 'recent_uploads' || widgetType === 'archive_updates') {
            draft.settings.recent_days = normalizedRecentUploadsSettings({
                recent_days: recentDaysInput?.value,
            }).recent_days;
        } else if (widgetType === 'image_of_day') {
            draft.settings.image_scope = normalizedImageOfDaySettings({
                image_scope: imageScopeSelect?.value,
            }).image_scope;
        } else if (widgetType === 'my_archives') {
            draft.settings.archive_source = normalizedMyArchivesSettings({
                archive_source: archiveSourceSelect?.value,
            }).archive_source;
        }

        return draft;
    }

    function widgetSettingsDraftsMatch(firstDraft, secondDraft) {
        return JSON.stringify(firstDraft) === JSON.stringify(secondDraft);
    }

    function savedWidgetSettingsDraft(popover) {
        if (!popover?.dataset.lastSavedState) {
            return currentWidgetSettingsDraft(popover);
        }

        try {
            return JSON.parse(popover.dataset.lastSavedState);
        } catch (_error) {
            return currentWidgetSettingsDraft(popover);
        }
    }

    function mergedWidgetSettingsPayload(popover) {
        const widgetType = popover?.dataset.widgetType || '';
        const currentDraft = currentWidgetSettingsDraft(popover);
        const savedDraft = savedWidgetSettingsDraft(popover);
        const payload = {
            style_slug: currentDraft.style_slug || null,
            settings: {
                card_size: normalizedWidgetCardSize(currentDraft.settings?.card_size),
                transparent_background: currentDraft.settings?.transparent_background === true,
                show_shadow: currentDraft.settings?.show_shadow === true,
            },
        };

        if (widgetType === 'archive_viewer') {
            payload.settings.gallery_id = currentDraft.settings?.gallery_id
                ? Number.parseInt(currentDraft.settings.gallery_id, 10)
                : null;
            payload.settings.gallery_uuid_v7 = currentDraft.settings?.gallery_uuid_v7 || '';
            payload.settings.title_mode = currentDraft.settings?.title_mode || 'default';
            payload.settings.custom_title = savedDraft.settings?.custom_title || '';
        } else if (widgetType === 'recent_uploads' || widgetType === 'archive_updates') {
            payload.settings.recent_days = currentDraft.settings?.recent_days || 7;
        } else if (widgetType === 'image_of_day') {
            payload.settings.image_scope = currentDraft.settings?.image_scope || 'owned';
        } else if (widgetType === 'my_archives') {
            payload.settings.archive_source = currentDraft.settings?.archive_source || 'private';
        }

        return payload;
    }

    function queueImmediateWidgetSettingsSave(popover, field) {
        if (!popover || popover.hidden) {
            return;
        }

        const widgetType = popover.dataset.widgetType || '';
        const shouldApplyImmediately = field === 'style'
            ? widgetSupportsImmediateStyleApply(widgetType)
            : (
                field === 'card_size'
                || (field === 'title_mode' && widgetSupportsImmediateTitleModeApply(widgetType))
                || (field === 'gallery' && widgetSupportsImmediateGalleryApply(widgetType))
                || (field === 'recent_days' && widgetSupportsImmediateRecentDaysApply(widgetType))
                || (field === 'image_scope' && widgetSupportsImmediateImageScopeApply(widgetType))
                || (field === 'archive_source' && widgetSupportsImmediateArchiveSourceApply(widgetType))
                || (field === 'transparent_background' && widgetSupportsImmediateTransparentApply(widgetType))
                || (field === 'show_shadow' && widgetSupportsImmediateShadowApply(widgetType))
            );

        if (!shouldApplyImmediately) {
            return;
        }

        saveWidgetSettings(popover, {
            mode: 'immediate',
            payload: mergedWidgetSettingsPayload(popover),
        });
    }

    function widgetSettingsHasPendingApplyChanges(popover) {
        if (!popover) {
            return false;
        }

        const widgetType = popover.dataset.widgetType || '';
        const currentState = currentWidgetSettingsDraft(popover);
        const savedState = savedWidgetSettingsDraft(popover);

        if (widgetType === 'archive_viewer') {
            return currentState.settings?.title_mode === 'custom'
                && currentState.settings?.custom_title !== (savedState.settings?.custom_title || '');
        }

        return false;
    }

    function syncWidgetSettingsSaveState(popover, isSaving) {
        if (!popover) {
            return;
        }

        const widgetType = popover.dataset.widgetType || '';
        const styles = Array.isArray(widgetCardStyles[widgetType]) ? widgetCardStyles[widgetType] : [];
        const config = widgetSettingsConfig(widgetType);
        const canSaveSettings = config.hasDeferredApply;
        const saveButton = popover.querySelector('[data-widget-settings-save]');
        const styleSelect = popover.querySelector('[data-widget-settings-style]');
        const cardSizeSelect = popover.querySelector('[data-widget-settings-card-size]');
        const archiveSelect = popover.querySelector('[data-widget-settings-gallery]');
        const titleModeSelect = popover.querySelector('[data-widget-settings-title-mode]');
        const customTitleInput = popover.querySelector('[data-widget-settings-custom-title]');
        const recentDaysInputs = popover.querySelectorAll('[data-widget-settings-recent-days]');
        const imageScopeSelect = popover.querySelector('[data-widget-settings-image-scope]');
        const archiveSourceSelect = popover.querySelector('[data-widget-settings-archive-source]');
        const transparentBackgroundInput = popover.querySelector('[data-widget-settings-transparent-background]');
        const shadowInput = popover.querySelector('[data-widget-settings-shadow]');
        const status = popover.querySelector('[data-widget-settings-status]');
        const isDirty = widgetSettingsHasPendingApplyChanges(popover);

        if (saveButton) {
            saveButton.disabled = Boolean(isSaving) || !canSaveSettings || !isDirty;
        }
        if (styleSelect) {
            styleSelect.disabled = Boolean(isSaving) || styles.length === 0 || !config.fields.style;
        }
        if (cardSizeSelect) {
            cardSizeSelect.disabled = Boolean(isSaving) || !config.fields.cardSize;
        }
        if (archiveSelect) {
            archiveSelect.disabled = Boolean(isSaving) || widgetType !== 'archive_viewer' || !config.fields.gallery;
        }
        if (titleModeSelect) {
            titleModeSelect.disabled = Boolean(isSaving) || widgetType !== 'archive_viewer' || !config.fields.titleMode;
        }
        if (customTitleInput) {
            const showCustomTitle = config.fields.customTitle
                && widgetType === 'archive_viewer'
                && normalizedArchiveViewerTitleMode(titleModeSelect?.value) === 'custom';
            customTitleInput.disabled = Boolean(isSaving) || !showCustomTitle;
        }
        recentDaysInputs.forEach(function (input) {
            input.disabled = Boolean(isSaving) || !config.fields.recentDays;
        });
        if (imageScopeSelect) {
            imageScopeSelect.disabled = Boolean(isSaving) || !config.fields.imageScope;
        }
        if (archiveSourceSelect) {
            archiveSourceSelect.disabled = Boolean(isSaving) || !config.fields.archiveSource;
        }
        if (transparentBackgroundInput) {
            transparentBackgroundInput.disabled = Boolean(isSaving) || !config.fields.transparentBackground;
        }
        if (shadowInput) {
            shadowInput.disabled = Boolean(isSaving) || !config.fields.shadow;
        }
        syncCustomTitleFieldVisibility(popover);
        if (status && canSaveSettings && !isSaving && !isDirty && status.textContent === 'Applying changes...') {
            status.textContent = '';
        }
    }

    function saveWidgetSettings(popover, options) {
        const widgetId = popover.dataset.widgetId || '';
        const widgetType = popover.dataset.widgetType || '';
        const styleSelect = popover.querySelector('[data-widget-settings-style]');
        const cardSizeSelect = popover.querySelector('[data-widget-settings-card-size]');
        const archiveSelect = popover.querySelector('[data-widget-settings-gallery]');
        const archiveField = popover.querySelector('[data-widget-settings-gallery-field]');
        const titleField = popover.querySelector('[data-widget-settings-title-field]');
        const titleModeSelect = popover.querySelector('[data-widget-settings-title-mode]');
        const customTitleInput = popover.querySelector('[data-widget-settings-custom-title]');
        const recentDaysField = popover.querySelector('[data-widget-settings-recent-days-field]');
        const recentDaysInput = popover.querySelector('[data-widget-settings-recent-days]:checked');
        const imageScopeField = popover.querySelector('[data-widget-settings-image-scope-field]');
        const imageScopeSelect = popover.querySelector('[data-widget-settings-image-scope]');
        const archiveSourceField = popover.querySelector('[data-widget-settings-archive-source-field]');
        const archiveSourceSelect = popover.querySelector('[data-widget-settings-archive-source]');
        const transparentBackgroundField = popover.querySelector('[data-widget-settings-transparent-background-field]');
        const transparentBackgroundInput = popover.querySelector('[data-widget-settings-transparent-background]');
        const shadowField = popover.querySelector('[data-widget-settings-shadow-field]');
        const shadowInput = popover.querySelector('[data-widget-settings-shadow]');
        const status = popover.querySelector('[data-widget-settings-status]');
        const requestMode = options?.mode === 'immediate' ? 'immediate' : 'apply';
        const requestPayload = options?.payload || {
            style_slug: styleSelect?.value || defaultStyleSlugForWidgetType(widgetType) || null,
            settings: {},
        };

        if (!options?.payload) {
            requestPayload.settings.card_size = normalizedWidgetCardSize(cardSizeSelect?.value);
            if (widgetType === 'archive_viewer' && archiveField && archiveField.hidden === false) {
                requestPayload.settings.gallery_id = archiveSelect?.value ? Number.parseInt(archiveSelect.value, 10) : null;
                requestPayload.settings.gallery_uuid_v7 = archiveSelect?.selectedOptions?.[0]?.dataset.galleryUuidV7 || '';
            }
            if (widgetType === 'archive_viewer' && titleField && titleField.hidden === false) {
                requestPayload.settings.title_mode = normalizedArchiveViewerTitleMode(titleModeSelect?.value);
                requestPayload.settings.custom_title = (customTitleInput?.value || '').trim().replace(/\s+/g, ' ').slice(0, 120);
            }
            if ((widgetType === 'recent_uploads' || widgetType === 'archive_updates') && recentDaysField && recentDaysField.hidden === false) {
                requestPayload.settings.recent_days = normalizedRecentUploadsSettings({
                    recent_days: recentDaysInput?.value,
                }).recent_days;
            }
            if (widgetType === 'image_of_day' && imageScopeField && imageScopeField.hidden === false) {
                requestPayload.settings.image_scope = normalizedImageOfDaySettings({
                    image_scope: imageScopeSelect?.value,
                }).image_scope;
            }
            if (widgetType === 'my_archives' && archiveSourceField && archiveSourceField.hidden === false) {
                requestPayload.settings.archive_source = normalizedMyArchivesSettings({
                    archive_source: archiveSourceSelect?.value,
                }).archive_source;
            }
            if (transparentBackgroundField && transparentBackgroundField.hidden === false) {
                requestPayload.settings.transparent_background = transparentBackgroundInput?.checked === true;
            }
            if (shadowField && shadowField.hidden === false) {
                requestPayload.settings.show_shadow = shadowInput?.checked === true;
            }
        }

        if (!widgetId || !widgetType || !widgetSettingsBaseUrl) {
            if (status) {
                status.textContent = 'Widget settings are unavailable right now.';
            }
            return;
        }

        if (activeWidgetSettingsRequest && activeWidgetSettingsRequest.widgetId === widgetId) {
            activeWidgetSettingsRequest.controller.abort();
        }

        const controller = new AbortController();
        activeWidgetSettingsRequest = {
            widgetId: widgetId,
            controller: controller,
        };

        syncWidgetSettingsSaveState(popover, true);
        if (status) {
            status.textContent = 'Applying changes...';
        }

        fetch(widgetSettingsBaseUrl + '/' + encodeURIComponent(widgetId) + '/settings', {
            method: 'PUT',
            signal: controller.signal,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(requestPayload),
        })
            .then(function (response) {
                return response.json().catch(function () {
                    return {};
                }).then(function (payload) {
                    if (!response.ok) {
                        throw new Error(payload && payload.message ? payload.message : 'Could not save widget settings.');
                    }
                    return payload;
                });
            })
            .then(function (payload) {
                if (activeWidgetSettingsRequest?.widgetId === widgetId) {
                    activeWidgetSettingsRequest = null;
                }
                const savedWidgetType = payload?.preference?.widget_type || widgetType;
                const shouldRefreshMyImagesGridForContext = savedWidgetType === 'my_images_grid';
                if (payload && payload.preference && payload.preference.widget_id) {
                    payload.preference.settings = normalizedWidgetSettingsForType(
                        payload.preference.widget_type,
                        payload.preference.settings || {}
                    );
                    widgetPreferences[payload.preference.widget_id] = payload.preference;
                    document.querySelectorAll('.dash-widget[data-widget-id="' + payload.preference.widget_id + '"]').forEach(function (widgetElement) {
                        const layoutWidget = layout.find(function (item) {
                            return item.id === payload.preference.widget_id;
                        });
                        applyWidgetPresentation(widgetElement, layoutWidget || {
                            id: payload.preference.widget_id,
                            type: widgetType,
                            w: 6,
                        });
                        const body = widgetElement.querySelector('.dash-widget-body');
                        if (
                            body
                            && !shouldRefreshMyImagesGridForContext
                            && typeof payload.html === 'string'
                            && body.innerHTML !== payload.html
                        ) {
                            body.innerHTML = payload.html;
                        }
                        const title = widgetElement.querySelector('.dash-widget-title');
                        if (title && layoutWidget) {
                            const resolvedTitle = payload.title || widgetTitleForModel(layoutWidget);
                            title.textContent = resolvedTitle;
                            widgetElement.querySelectorAll('[data-widget-settings-button]').forEach(function (settingsButton) {
                                settingsButton.dataset.widgetSettingsTitle = resolvedTitle;
                                settingsButton.setAttribute('aria-label', 'Open ' + resolvedTitle + ' widget settings');
                                settingsButton.title = 'Adjust widget settings';
                            });
                        }
                        syncWidgetHeaderMetaFromBody(widgetElement);
                    });
                    bindQuickUploadWidgets();
                    bindManagedImageDeleteWidgets();
                    refreshWorkspaceControls();
                }
                popover.dataset.lastSavedState = JSON.stringify({
                    style_slug: payload?.preference?.style_slug || defaultStyleSlugForWidgetType(widgetType) || '',
                    settings: normalizedWidgetSettingsForType(
                        payload?.preference?.widget_type || widgetType,
                        payload?.preference?.settings || {}
                    ),
                });
                if (requestMode === 'apply') {
                    popover.dataset.initialState = popover.dataset.lastSavedState;
                }
                if (status) {
                    status.textContent = '';
                }
                const refreshPromise = shouldRefreshMyImagesGridForContext
                    ? refreshWidgetInstancesByType(['my_images_grid'], {
                        onlyWidgetIds: [widgetId],
                        query: currentMyImagesGridQuery(),
                    })
                    : Promise.resolve();

                return refreshPromise.then(function () {
                    syncWidgetSettingsSaveState(popover, false);
                });
            })
            .catch(function (error) {
                if (error?.name === 'AbortError') {
                    return;
                }
                if (activeWidgetSettingsRequest?.widgetId === widgetId) {
                    activeWidgetSettingsRequest = null;
                }
                applyWidgetDraftPresentation(widgetId, savedWidgetSettingsDraft(popover));
                if (status) {
                    status.textContent = error.message || 'Could not save widget settings.';
                }
                syncWidgetSettingsSaveState(popover, false);
            })
            .finally(function () {
                if (!popover.hidden) {
                    syncWidgetSettingsSaveState(popover, false);
                }
            });
    }
})();
