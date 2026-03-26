<div class="image-inspector-widget" data-page-widget="image-inspector">
    <article class="image-inspector-card" data-image-inspector-card>
        <div class="image-inspector-thumb-shell" data-image-inspector-thumb-shell hidden>
            <img src="" alt="" class="image-inspector-thumb" data-image-inspector-thumb hidden>
        </div>
        <div class="image-inspector-empty-panel" data-image-inspector-empty>
            <p>{{ $imageInspector['empty_message'] ?? 'Select an image to inspect it here.' }}</p>
        </div>
        <div class="image-inspector-copy" data-image-inspector-copy hidden>
            <h4 class="image-inspector-title" data-image-inspector-title></h4>
            <p class="meta" data-image-inspector-dimensions></p>
            <p class="meta" data-image-inspector-uploaded></p>
            <p class="meta" data-image-inspector-owner></p>
            <p class="meta" data-image-inspector-archives></p>
        </div>
        <div class="image-inspector-actions" data-image-inspector-actions hidden>
            <a class="btn-link" href="#" data-image-inspector-manage>Manage Archive Entries</a>
            <button type="button" class="image-inspector-clear" data-image-inspector-clear>Clear Selection</button>
        </div>
    </article>
</div>
