@props(['subject', 'action', 'comments', 'count', 'placeholder'])

<section class="card comments" id="comments" aria-labelledby="sec-comments"
    data-comment-section
    data-msg-error="{{ __('site.comments.error') }}"
    data-login-url="{{ route('login') }}"
    data-reply-label="{{ __('site.comments.replying_to') }}"
    data-msg-deleted="{{ __('site.comments.deleted') }}"
>
    <header class="comments__head">
        <h2 id="sec-comments" class="section__title">{{ __('site.comments.title') }}</h2>
        <span class="comments__count" data-comments-count>{{ \App\Support\Persian::digits($count) }}</span>
    </header>

    @auth
        <div class="composer">
            <x-account.mini-avatar :user="auth()->user()" size="md" />

            <form method="POST" action="{{ $action }}" class="composer__form" data-comment-form novalidate>
                @csrf

                <label for="comment-body" class="sr-only">{{ __('site.comments.your_comment') }}</label>
                <textarea
                    id="comment-body"
                    name="body"
                    class="field composer__body"
                    rows="3"
                    maxlength="1000"
                    required
                    placeholder="{{ $placeholder }}"
                    aria-describedby="comment-hint"
                    data-comment-body
                >{{ old('body') }}</textarea>
                @error('body')<p class="field-error" role="alert">{{ $message }}</p>@enderror

                <div class="composer__bar">
                    <p id="comment-hint" class="composer__hint">{{ __('site.comments.hint') }}</p>
                    <span class="composer__counter" data-comment-counter aria-hidden="true">{{ \App\Support\Persian::digits(mb_strlen((string) old('body'))) }} / {{ \App\Support\Persian::digits(1000) }}</span>
                    <button type="submit" class="btn btn-primary composer__submit" data-comment-submit data-sending="{{ __('site.comments.sending') }}">{{ __('site.comments.submit') }}</button>
                </div>
                <p class="composer__status" role="status" aria-live="polite" data-comment-status></p>
            </form>
        </div>
    @else
        <div class="comments__login">
            <p>{{ __('site.comments.login_text') }}</p>
            <div class="comments__login-actions">
                <a href="{{ route('login') }}" class="btn btn-primary" data-auth-open="login">{{ __('site.comments.login') }}</a>
                <a href="{{ route('register') }}" class="btn btn-secondary" data-auth-open="register">{{ __('site.comments.register') }}</a>
            </div>
        </div>
    @endauth

    {{-- فرم پاسخ؛ جاوااسکریپت آن را زیر کامنتِ انتخاب‌شده کپی می‌کند (resources/js/modules/comments.js). --}}
    @auth
        <template data-reply-template>
            <form method="POST" action="{{ $action }}" class="reply-form" data-comment-form data-comment-inline novalidate>
                @csrf
                <input type="hidden" name="parent_id" value="" data-comment-parent>
                <p class="reply-form__to" data-comment-replying-text></p>
                <label class="sr-only" data-reply-label>{{ __('site.comments.your_reply') }}</label>
                <textarea name="body" class="field composer__body reply-form__body" rows="3" maxlength="1000" required placeholder="{{ __('site.comments.reply_placeholder') }}" data-comment-body></textarea>
                <div class="reply-form__bar">
                    <span class="composer__counter" data-comment-counter aria-hidden="true">۰ / {{ \App\Support\Persian::digits(1000) }}</span>
                    <button type="button" class="btn btn-secondary btn-compact" data-comment-cancel>{{ __('site.comments.cancel_reply') }}</button>
                    <button type="submit" class="btn btn-primary btn-compact" data-comment-submit data-sending="{{ __('site.comments.sending') }}">{{ __('site.comments.submit_reply') }}</button>
                </div>
                <p class="composer__status" role="status" aria-live="polite" data-comment-status></p>
            </form>
        </template>

        {{-- فرم ویرایش؛ جاوااسکریپت آن را جای متن کامنت می‌گذارد. --}}
        <template data-edit-template>
            <form class="edit-form" data-comment-edit-form novalidate>
                <label class="sr-only" data-edit-label>{{ __('site.comments.edit_label') }}</label>
                <textarea class="field composer__body edit-form__body" rows="3" maxlength="1000" required data-edit-body></textarea>
                <div class="reply-form__bar">
                    <button type="button" class="btn btn-secondary btn-compact" data-edit-cancel>{{ __('site.comments.cancel_edit') }}</button>
                    <button type="submit" class="btn btn-primary btn-compact" data-edit-save data-sending="{{ __('site.comments.sending') }}">{{ __('site.comments.save_edit') }}</button>
                </div>
                <p class="composer__status" role="status" aria-live="polite" data-edit-status></p>
            </form>
        </template>
    @endauth

    <div class="comments__empty" data-comments-empty @if ($comments->isNotEmpty()) hidden @endif>
        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H8l-5 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
        <p>{{ __('site.comments.empty') }}</p>
    </div>

    <ul class="comment-list" role="list" data-comment-list>
        @foreach ($comments as $comment)
            <x-site.comment :comment="$comment" />
        @endforeach
    </ul>

    @if ($comments->hasPages())
        <div class="comments__pages">{{ $comments->fragment('comments')->links('pagination.site') }}</div>
    @endif
</section>
