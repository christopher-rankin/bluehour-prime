<div class="image-inspector-widget" data-page-widget="image-inspector">
    <div class="image-inspector-empty" data-image-inspector-empty>
        <p>{{ $imageInspector['empty_message'] ?? 'Select an image to inspect it here.' }}</p>
    </div>

    <article class="image-inspector-card" data-image-inspector-card hidden>
        <div class="image-inspector-thumb-shell">
            <img src="" alt="" class="image-inspector-thumb" data-image-inspector-thumb>
        </div>
        <div class="image-inspector-copy">
            <h4 class="image-inspector-title" data-image-inspector-title></h4>
            <p class="meta" data-image-inspector-dimensions></p>
            <p class="meta" data-image-inspector-uploaded></p>
            <p class="meta" data-image-inspector-owner></p>
            <p class="meta" data-image-inspector-archives></p>
        </div>
        <div class="image-inspector-actions">
            <a class="btn-link" href="#" data-image-inspector-manage>Manage Archive Entries</a>
            <button type="button" class="image-inspector-clear" data-image-inspector-clear>Clear Selection</button>
        </div>
    </article>
</div>
