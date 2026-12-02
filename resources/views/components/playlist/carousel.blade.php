@props(['playlists', 'label'])

<x-carousel :label="$label">
    @foreach ($playlists as $playlist)
        <li class="carousel__item"><x-playlist.card :playlist="$playlist" /></li>
    @endforeach
</x-carousel>
