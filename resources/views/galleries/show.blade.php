@extends('layouts.app')

@section('title', $gallery->title)

@section('content')
<section>
    <div class="section-head">
        <div>
            <h1 class="archive-detail-title">
                @if ($gallery->hasPreviewImage())
                    <img class="archive-detail-title-thumb" src="{{ route('galleries.preview', $gallery) }}" alt="{{ $gallery->title }} preview image">
                @else
                    <span class="archive-detail-title-thumb archive-detail-title-thumb--ghost" aria-hidden="true"></span>
                @endif
                <span>{{ $gallery->title }}</span>
            </h1>
            @if ($ancestorChain->isNotEmpty())
                <p class="meta archive-ancestry">
                    @foreach ($ancestorChain as $ancestor)
                        <a href="{{ route('galleries.show', $ancestor) }}">{{ $ancestor->title }}</a>@if (! $loop->last) <span aria-hidden="true"> / </span> @endif
                    @endforeach
                </p>
            @elseif ($parentGallery)
                <p class="meta archive-ancestry"><a href="{{ route('galleries.show', $parentGallery) }}">{{ $parentGallery->title }}</a></p>
            @endif
            <p>{{ $gallery->description }}</p>
        </div>
        <div class="card-actions">
            @auth
                <form method="post" action="{{ $isFavorited ? route('galleries.unfavorite', $gallery) : route('galleries.favorite', $gallery) }}" class="inline-form">
                    @csrf
                    @if ($isFavorited)
                        @method('DELETE')
                    @endif
                    <button type="submit">{{ $isFavorited ? 'Unfavorite Archive' : 'Favorite Archive' }}</button>
                </form>
            @endauth
            @if ($canManage)
                <a class="btn-link" href="{{ route('galleries.create', ['parent_gallery_uuid_v7' => $gallery->uuid_v7_text]) }}">New Nested Archive</a>
                <a class="btn-link" href="{{ route('galleries.edit', $gallery) }}">Edit Archive Entry</a>
                @if (auth()->id() === (int) $gallery->owner_user_id)
                    <form method="post" action="{{ route('galleries.destroy', $gallery) }}" class="inline-form" onsubmit="return confirm('Move this archive and any nested archives to the Recycle Bin? Images that only live in this archive tree will move there too.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit">Move Archive to Recycle Bin</button>
                    </form>
                @endif
            @endif
        </div>
    </div>

    @if ($nestedArchiveRoots->isNotEmpty())
        <div class="archive-section">
            <h2>Nested Archives</h2>
            <div class="archive-tree archive-tree--nested">
                @foreach ($nestedArchiveRoots as $nestedArchive)
                    @include('galleries._tree-node', ['gallery' => $nestedArchive, 'depth' => 0])
                @endforeach
            </div>
        </div>
    @endif

    @if ($galleryImages->isEmpty())
        <p>No images in this archive entry.</p>
    @else
        <div class="thumb-grid">
            @foreach ($galleryImages as $item)
                @php
                    $image = $item->image;
                    $metaText = collect($metadataMap[$image->id] ?? [])->map(fn ($m) => $m['label'].': '.$m['value'])->implode(' | ');
                    $uploadedText = $image->created_at?->diffForHumans() ?? 'recently';
                    $dimensionsText = $image->width && $image->height
                        ? ($image->width.'px wide x '.$image->height.'px high')
                        : 'Unknown';
                    $imageTooltip = implode("\n", [
                        'Filename: '.$image->original_filename,
                        'Added '.$uploadedText,
                        'Dimensions: '.$dimensionsText,
                    ]);
                @endphp
                <article class="thumb-card">
                    <a href="#"
                       class="lightbox-trigger"
                       data-full-url="{{ route('images.variant', [$gallery, $image, 'display']) }}"
                       data-download-url="{{ route('images.download', [$gallery, $image]) }}"
                       data-title="{{ $image->original_filename }}"
                       data-meta="{{ $metaText }}"
                       title="{{ $imageTooltip }}">
                        <img
                            src="{{ route('images.variant', [$gallery, $image, 'thumb']) }}"
                            alt="{{ $image->original_filename }}"
                            title="{{ $imageTooltip }}"
                        >
                    </a>
                    <div class="thumb-foot">
                        <a href="{{ route('images.show', [$gallery, $image]) }}">Open details</a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>

<div id="lightbox" class="lightbox hidden" aria-hidden="true">
    <button id="lightbox-close" class="lightbox-close" type="button">Close</button>
    <img id="lightbox-image" src="" alt="">
    <div class="lightbox-meta">
        <h3 id="lightbox-title"></h3>
        <p id="lightbox-caption"></p>
        <a id="lightbox-download" class="btn-link" href="#">Download Full Resolution</a>
    </div>
</div>
@endsection
