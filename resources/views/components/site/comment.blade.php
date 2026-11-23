@props(['comment', 'song', 'isReply' => false])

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
        </p>
        <p class="comment__body">{{ $comment->body }}</p>

        @auth
            @if (! $isReply && $comment->isApproved())
                <button type="button" class="comment__action" data-comment-reply="{{ $comment->id }}" aria-expanded="false" data-reply-name="{{ $comment->user->name }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 14 4 9 9 4"/><path d="M20 20v-7a4 4 0 0 0-4-4H4"/></svg>
                    {{ __('site.comments.reply') }}
                </button>
            @endif
        @endauth

        @unless ($isReply)
            <ul class="comment__replies" role="list" data-comment-replies="{{ $comment->id }}" @if (! $comment->relationLoaded('replies') || $comment->replies->isEmpty()) hidden @endif>
                @if ($comment->relationLoaded('replies'))
                    @foreach ($comment->replies as $reply)
                        <x-site.comment :comment="$reply" :song="$song" :is-reply="true" />
                    @endforeach
                @endif
            </ul>
            <div class="comment__reply-slot" data-comment-reply-slot="{{ $comment->id }}"></div>
        @endunless
    </div>
</li>
