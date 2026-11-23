<x-layouts.dashboard :title="__('site.account.likes')">
    <section class="card dash-card" aria-labelledby="dash-likes" data-likes>
        <h1 id="dash-likes" class="section__title">{{ __('site.account.likes') }}</h1>

        <p class="empty-note" data-likes-empty @if ($songs->isNotEmpty()) hidden @endif>{{ __('site.account.no_likes') }}</p>

        @if ($songs->isNotEmpty())
            <ul class="grid-list grid-list--songs" role="list" data-likes-list>
                @foreach ($songs as $song)
                    <li class="liked-item">
                        <x-song-card :song="$song" />
                        <form
                            method="POST"
                            action="{{ route('songs.unlike', $song) }}"
                            class="inline-form"
                            data-like-form
                            data-like-remove
                            data-confirm
                            data-confirm-variant="danger"
                            data-confirm-title="{{ __('site.like.confirm_title') }}"
                            data-confirm-message="{{ __('site.like.confirm_message', ['title' => $song->title]) }}"
                            data-confirm-button="{{ __('site.like.confirm_button') }}"
                            data-liked="1"
                            data-unlike-url="{{ route('songs.unlike', $song) }}"
                            data-msg-error="{{ __('site.like.error') }}"
                        >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-secondary btn-compact liked-item__remove" data-like-button>
                                <span data-like-label>{{ __('site.like.remove') }}</span>
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>
            {{ $songs->links('pagination.site') }}
        @endif

        <p class="like-status" role="status" aria-live="polite" data-like-status></p>
    </section>
</x-layouts.dashboard>
