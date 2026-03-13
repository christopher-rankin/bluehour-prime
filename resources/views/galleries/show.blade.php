@extends('layouts.app')

@section('title', $gallery->title)

@section('content')
<section>
    <div class="section-head">
        <div>
            <h1>{{ $gallery->title }}</h1>
            <p>{{ $gallery->description }}</p>
        </div>
        @if ($canManage)
            <div class="card-actions">
                <a class="btn-link" href="{{ route('galleries.edit', $gallery) }}">Edit Archive Entry</a>
                @if (auth()->id() === (int) $gallery->owner_user_id)
                    <form method="post" action="{{ route('galleries.destroy', $gallery) }}" class="inline-form" onsubmit="return confirm('Move this archive to the Recycle Bin? Images that only live in this archive will move there too.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit">Move Archive to Recycle Bin</button>
                    </form>
                @endif
            </div>
        @endif
    </div>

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
