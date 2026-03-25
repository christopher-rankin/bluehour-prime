@switch($widgetType)
    @case('archive_updates')
        @include('home.widgets.archive-updates', ['galleryUpdates' => $galleryUpdates])
        @break

    @case('quick_upload')
        @include('home.widgets.quick-upload', [
            'quickUploadDrafts' => $quickUploadDrafts,
            'manageableGalleries' => $manageableGalleries,
        ])
        @break

    @case('recent_uploads')
        @include('home.widgets.recent-uploads', [
            'recentUploads' => $recentUploads,
            'isPersonalUploads' => true,
        ])
        @break

    @case('archive_selector')
        @include('library.widgets.archive-selector', [
            'archives' => $archiveSelector,
        ])
        @break

    @case('archive_viewer')
        @include('home.widgets.archive-viewer', [
            'archiveViewer' => [
                'gallery' => null,
                'images' => collect(),
            ],
        ])
        @break

    @case('image_of_day')
        @include('home.widgets.image-of-day', [
            'imageOfDay' => [
                'gallery' => null,
                'image' => null,
                'thumb_url' => null,
                'display_url' => null,
                'show_url' => null,
                'image_scope' => 'owned',
            ],
        ])
        @break

    @case('my_archives')
        @include('home.widgets.my-archives', [
            'myArchives' => $myArchives,
            'archiveSource' => 'private',
        ])
        @break

    @case('archive_browser')
        @include('galleries.widgets.archive-browser', [
            'archiveSections' => $archiveBrowserSections,
        ])
        @break

    @case('my_images_grid')
        @include('library.widgets.my-images-grid', ['images' => $myImagesGrid])
        @break

    @case('image_inspector')
        @include('library.widgets.image-inspector', ['imageInspector' => $imageInspector])
        @break

    @case('image_search')
        @include('library.widgets.image-search', ['imageSearch' => $imageSearch])
        @break

    @case('debug_shared_context')
        @include('library.widgets.runtime-debug-shared-context')
        @break

    @case('debug_recent_events')
        @include('library.widgets.runtime-debug-recent-events')
        @break

    @case('debug_registered_widgets')
        @include('library.widgets.runtime-debug-registered-widgets')
        @break
@endswitch
