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
            <a class="btn-link" href="{{ route('galleries.edit', $gallery) }}">Edit Gallery</a>
        @endif
    </div>

    @if ($galleryImages->isEmpty())
        <p>No images in this gallery.</p>
    @else
        <div class="thumb-grid">
            @foreach ($galleryImages as $item)
                @php
                    $image = $item->image;
                    $metaText = collect($metadataMap[$image->id] ?? [])->map(fn ($m) => $m['label'].': '.$m['value'])->implode(' | ');
                @endphp
                <article class="thumb-card">
                    <a href="#"
                       class="lightbox-trigger"
                       data-full-url="{{ route('images.variant', [$gallery, $image, 'display']) }}"
                       data-download-url="{{ route('images.download', [$gallery, $image]) }}"
                       data-title="{{ $image->original_filename }}"
                       data-meta="{{ $metaText }}">
                        <img src="{{ route('images.variant', [$gallery, $image, 'thumb']) }}" alt="{{ $image->original_filename }}">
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
