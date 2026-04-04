<div class="image-inspector-widget" data-page-widget="image-inspector">
    <article class="image-inspector-card" data-image-inspector-card>
        <div class="image-inspector-thumb-shell" data-image-inspector-thumb-shell hidden>
            <img src="" alt="" class="image-inspector-thumb" data-image-inspector-thumb hidden>
        </div>
        <div class="image-inspector-empty-panel" data-image-inspector-empty>
            <p>{{ $imageInspector['empty_message'] ?? 'Select an image to inspect it here.' }}</p>
        </div>
        <div class="image-inspector-copy" data-image-inspector-copy hidden>
            <dl class="image-inspector-details">
                <div class="image-inspector-detail-row">
                    <dt class="image-inspector-detail-label">Filename</dt>
                    <dd class="image-inspector-detail-value" data-image-inspector-title></dd>
                </div>
                <div class="image-inspector-detail-row">
                    <dt class="image-inspector-detail-label">Archives</dt>
                    <dd class="image-inspector-detail-value" data-image-inspector-archives></dd>
                </div>
                <div class="image-inspector-detail-row">
                    <dt class="image-inspector-detail-label">Image Owner</dt>
                    <dd class="image-inspector-detail-value" data-image-inspector-owner></dd>
                </div>
                <div class="image-inspector-detail-row">
                    <dt class="image-inspector-detail-label">Image Dimensions</dt>
                    <dd class="image-inspector-detail-value" data-image-inspector-dimensions></dd>
                </div>
                <div class="image-inspector-detail-row image-inspector-detail-row--uploaded">
                    <dt class="image-inspector-detail-label">Uploaded</dt>
                    <dd class="image-inspector-detail-value" data-image-inspector-uploaded></dd>
                </div>
            </dl>
        </div>
        <div class="image-inspector-actions" data-image-inspector-actions hidden>
            <a class="btn-link" href="#" data-image-inspector-manage>Manage Archive Entries</a>
            <button type="button" class="image-inspector-clear" data-image-inspector-clear>Clear Selection</button>
        </div>
    </article>
</div>
