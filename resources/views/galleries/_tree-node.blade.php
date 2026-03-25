<div class="archive-tree-node" style="--archive-depth: {{ $depth }}">
    <div class="archive-tree-card">
        @include('galleries._card', ['gallery' => $gallery])
    </div>

    @if ($gallery->relationLoaded('childGalleries') && $gallery->childGalleries->isNotEmpty())
        <div class="archive-tree-children">
            @foreach ($gallery->childGalleries as $childGallery)
                @include('galleries._tree-node', ['gallery' => $childGallery, 'depth' => $depth + 1])
            @endforeach
        </div>
    @endif
</div>
