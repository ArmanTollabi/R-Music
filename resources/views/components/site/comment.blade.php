@props(['comment', 'isReply' => false])

{{-- یک کامنت؛ پاسخ‌ها زیر کامنت اصلی می‌آیند (فقط یک سطح). --}}
<li class="comment @if ($isReply) comment--reply @endif" id="comment-{{ $comment->id }}" data-comment>
    <x-account.mini-avatar :user="$comment->user" :size="$isReply ? 'sm' : 'md'" />
    <div class="comment__main">
        <p class="comment__head">
            <strong class="comment__name">{{ $comment->user->name }}</strong>
            @if ($comment->user->isStaff())
                <span class="comment__tag">{{ __('site.comments.staff') }}</span>
            @endif
            <time class="comment__time" datetime="{{ $comment->created_at->toIso8601String() }}">{{ \App\Support\Persian::date($comment->created_at, 'j F Y، H:i') }}</time>
            @unless ($comment->isApproved())
                <span class="comment__badge">{{ __('site.comments.pending_badge') }}</span>
            @endunless
            <span class="comment__edited" data-comment-edited @unless ($comment->wasEdited()) hidden @endunless>{{ __('site.comments.edited') }}</span>
        </p>
        <p class="comment__body">{{ $comment->body }}</p>

        @auth
            <div class="comment__actions">
                @if (! $isReply && $comment->isApproved())
                    <button type="button" class="comment__action" data-comment-reply="{{ $comment->id }}" aria-expanded="false" data-reply-name="{{ $comment->user->name }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 14 4 9 9 4"/><path d="M20 20v-7a4 4 0 0 0-4-4H4"/></svg>
                        {{ __('site.comments.reply') }}
                    </button>
                @endif

                @can('edit', $comment)
                    <button type="button" class="comment__action" data-comment-edit="{{ $comment->id }}" data-edit-url="{{ route('comments.update', $comment) }}" aria-expanded="false">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                        {{ __('site.comments.edit') }}
                    </button>
                @endcan

                @can('delete', $comment)
                    <form
                        method="POST"
                        action="{{ route('comments.destroy', $comment) }}"
                        class="inline-form"
                        data-comment-delete-form
                        data-confirm
                        data-confirm-variant="danger"
                        data-confirm-title="{{ __('ui.delete.title') }}: {{ $comment->user->name }}"
                        data-confirm-message="{{ __('site.comments.delete_message') }}"
                        data-confirm-button="{{ __('ui.delete.button') }}"
                    >
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="comment__action comment__action--danger">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                            {{ __('site.comments.delete') }}
                        </button>
                    </form>
                @endcan
            </div>
        @endauth

        @unless ($isReply)
            <ul class="comment__replies" role="list" data-comment-replies="{{ $comment->id }}" @if (! $comment->relationLoaded('replies') || $comment->replies->isEmpty()) hidden @endif>
                @if ($comment->relationLoaded('replies'))
                    @foreach ($comment->replies as $reply)
                        <x-site.comment :comment="$reply" :is-reply="true" />
                    @endforeach
                @endif
            </ul>
            <div class="comment__reply-slot" data-comment-reply-slot="{{ $comment->id }}"></div>
        @endunless
    </div>
</li>
