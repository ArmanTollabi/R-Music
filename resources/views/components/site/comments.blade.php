@props(['song', 'comments'])

<section class="card comments" id="comments" aria-labelledby="sec-comments"
    data-comment-section
    data-msg-error="{{ __('site.comments.error') }}"
    data-login-url="{{ route('login') }}"
    data-reply-label="{{ __('site.comments.replying_to') }}"
>
    <h2 id="sec-comments" class="section__title">{{ __('site.comments.title') }} <span class="comments__count">({{ \App\Support\Persian::digits($comments->total()) }})</span></h2>

    @auth
        <form method="POST" action="{{ route('songs.comments.store', $song) }}" class="comment-form" data-comment-form novalidate>
            @csrf
            <input type="hidden" name="parent_id" value="" data-comment-parent>

            <p class="comment-form__replying" data-comment-replying hidden>
                <span data-comment-replying-text></span>
                <button type="button" class="btn btn-secondary btn-compact" data-comment-cancel>{{ __('site.comments.cancel_reply') }}</button>
            </p>

            <label for="comment-body" class="field-label">{{ __('site.comments.your_comment') }}</label>
            <textarea id="comment-body" name="body" class="field comment-form__body" rows="4" maxlength="1000" required aria-describedby="comment-hint comment-status" data-comment-body>{{ old('body') }}</textarea>
            @error('body')<p class="field-error" role="alert">{{ $message }}</p>@enderror
            <p id="comment-hint" class="field-hint">{{ __('site.comments.hint') }}</p>

            <div class="comment-form__actions">
                <button type="submit" class="btn btn-primary" data-comment-submit data-sending="{{ __('site.comments.sending') }}">{{ __('site.comments.submit') }}</button>
                <p id="comment-status" class="like-status" role="status" aria-live="polite" data-comment-status></p>
            </div>
        </form>
    @else
        <p class="comments__login"><a href="{{ route('login') }}" class="btn btn-secondary">{{ __('site.comments.login') }}</a></p>
    @endauth

    <p class="comments__empty" data-comments-empty @if ($comments->isNotEmpty()) hidden @endif>{{ __('site.comments.empty') }}</p>

    <ul class="comment-list" role="list" data-comment-list>
        @foreach ($comments as $comment)
            <x-site.comment :comment="$comment" :song="$song" />
        @endforeach
    </ul>

    @if ($comments->hasPages())
        <div class="comments__pages">{{ $comments->fragment('comments')->links() }}</div>
    @endif
</section>
