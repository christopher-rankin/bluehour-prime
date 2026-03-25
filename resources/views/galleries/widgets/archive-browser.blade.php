@foreach ($archiveSections as $section)
    <div class="archive-section">
        <h3>{{ $section['title'] }}</h3>

        @if ($section['galleries']->isEmpty())
            <p>{{ $section['empty_message'] }}</p>
        @else
            <div class="archive-tree">
                @foreach ($section['galleries'] as $gallery)
                    @include('galleries._tree-node', ['gallery' => $gallery, 'depth' => 0])
                @endforeach
            </div>
        @endif
    </div>
@endforeach
