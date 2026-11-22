@props(['songs', 'label'])

<x-carousel :label="$label">
    @foreach ($songs as $song)
        <li class="carousel__item"><x-song-card :song="$song" /></li>
    @endforeach
</x-carousel>
