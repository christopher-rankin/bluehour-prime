@extends('layouts.app')

@section('title', $image->original_filename)

@section('content')
<section>
    <p class="image-back-link-row"><a href="{{ route('galleries.show', $gallery) }}">Back to {{ $gallery->title }}</a></p>
    <h1>{{ $image->original_filename }}</h1>

    <img class="detail-image" src="{{ route('images.variant', [$gallery, $image, 'display']) }}" alt="{{ $image->original_filename }}">
    <div class="card-actions">
        <a class="btn-link" href="{{ route('images.download', [$gallery, $image]) }}">Download Full Resolution</a>
        @auth
            <form method="post" action="{{ $isFavorited ? route('images.unfavorite', [$gallery, $image]) : route('images.favorite', [$gallery, $image]) }}" class="inline-form">
                @csrf
                @if ($isFavorited)
                    @method('DELETE')
                @endif
                <button type="submit">{{ $isFavorited ? 'Unfavorite Image' : 'Favorite Image' }}</button>
            </form>
        @endauth
        @if (auth()->id() === (int) $image->owner_user_id)
            <form method="post" action="{{ route('library.images.destroy', $image) }}" class="inline-form" onsubmit="return confirm('Move this image to the Recycle Bin?');">
                @csrf
                @method('DELETE')
                <button type="submit">Move to Recycle Bin</button>
            </form>
        @endif
    </div>

    <section class="panel">
        <h2>Metadata</h2>
        @if (count($metadataItems) > 0)
            <dl class="meta-list">
                @foreach ($metadataItems as $item)
                    <dt>{{ $item['label'] }}</dt>
                    <dd>{{ $item['value'] }}</dd>
                @endforeach
            </dl>
        @else
            <p>No metadata fields are configured for this gallery.</p>
        @endif
    </section>

    <section class="panel">
        <h2>Tags</h2>

        @if ($image->tags->isEmpty())
            <p>No tags have been added yet.</p>
        @else
            <div class="image-tag-list">
                @foreach ($image->tags as $tag)
                    <span class="image-tag-chip">
                        <span>{{ $tag->name }}</span>
                        @if (auth()->check() && $tag->user_uuid_v7 === auth()->user()->uuid_v7 && $image->isManageableBy(auth()->user()))
                            <form method="post" action="{{ route('images.tags.destroy', [$gallery, $image, $tag]) }}" class="inline-form">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="image-tag-remove" aria-label="Remove tag {{ $tag->name }}">×</button>
                            </form>
                        @endif
                    </span>
                @endforeach
            </div>
        @endif

        @if (auth()->check() && $image->isManageableBy(auth()->user()))
            <form method="post" action="{{ route('images.tags.store', [$gallery, $image]) }}" class="stack-form image-tag-form">
                @csrf
                <label>Add Tag
                    <input type="text" name="tag_name" list="image-tag-suggestions" maxlength="80" placeholder="Portrait, Family, Winter, Favorite Shot">
                </label>
                <button type="submit">Add Tag</button>
            </form>

            @if ($userTags->isNotEmpty())
                <datalist id="image-tag-suggestions">
                    @foreach ($userTags as $tag)
                        <option value="{{ $tag->name }}"></option>
                    @endforeach
                </datalist>
            @endif
        @endif
    </section>

    <section class="panel">
        <h2>Ratings</h2>
        @auth
            <form method="post" action="{{ route('images.star', [$gallery, $image]) }}" class="inline-form">
                @csrf
                <label>1-5 Stars
                    <select name="rating">
                        @foreach ([1, 2, 3, 4, 5] as $n)
                            <option value="{{ $n }}" @selected((int) $userRating === $n)>{{ $n }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit">Save Rating</button>
            </form>
            <p>Average: {{ $avgRating !== null ? $avgRating : 'n/a' }} ({{ $starCount }} votes)</p>
        @else
            <form method="post" action="{{ route('images.vote', [$gallery, $image]) }}" class="inline-form">
                @csrf
                <input type="hidden" name="vote" value="up">
                <button type="submit">Thumbs Up</button>
            </form>
            <form method="post" action="{{ route('images.vote', [$gallery, $image]) }}" class="inline-form">
                @csrf
                <input type="hidden" name="vote" value="down">
                <button type="submit">Thumbs Down</button>
            </form>
            <p>Anonymous votes: 👍 {{ $upCount }} / 👎 {{ $downCount }}</p>
            <p><a href="{{ route('login') }}">Login</a> for 1-5 star ratings.</p>
        @endauth
    </section>

    <section class="panel">
        <h2>Comments</h2>

        @auth
            <form method="post" action="{{ route('images.comment', [$gallery, $image]) }}" class="stack-form">
                @csrf
                <textarea name="body" rows="3" required></textarea>
                <button type="submit">Add Comment</button>
            </form>
        @else
            <p><a href="{{ route('login') }}">Login</a> to comment.</p>
        @endauth

        @if ($comments->isEmpty())
            <p>No comments yet.</p>
        @else
            <ul class="comment-list">
                @foreach ($comments as $comment)
                    <li>
                        <div class="avatar-row">
                            <img class="avatar avatar-sm" src="{{ $comment->user->avatarUrl(64) }}" alt="{{ $comment->user->display_name }} avatar">
                            <p><strong>{{ $comment->user->display_name }}</strong> <span class="meta">{{ $comment->created_at->format('Y-m-d H:i') }}</span></p>
                        </div>
                        <p>{{ $comment->body }}</p>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</section>
@endsection
