@props(['comment', 'song', 'isReply' => false])

{{-- یک کامنت؛ پاسخ‌ها زیر کامنت اصلی می‌آیند (فقط یک سطح). --}}
<li class="comment @if ($isReply) comment--reply @endif" id="comment-{{ $comment->id }}" data-comment>
    <x-account.mini-avatar :user="$comment->user" />
    <div class="comment__main">
        <p class="comment__head">
            <strong class="comment__name">{{ $comment->user->name }}</strong>
            <time class="comment__time" datetime="{{ $comment->created_at->toIso8601String() }}">{{ \App\Support\Persian::date($comment->created_at, 'j F Y، H:i') }}</time>
            @unless ($comment->isApproved())
                <span class="comment__badge">{{ __('site.comments.pending_badge') }}</span>
            @endunless
        </p>
        <p class="comment__body">{{ $comment->body }}</p>

        @auth
            @if (! $isReply && $comment->isApproved())
                <button type="button" class="btn btn-secondary btn-compact comment__reply-btn" data-comment-reply="{{ $comment->id }}" data-reply-name="{{ $comment->user->name }}">
                    {{ __('site.comments.reply') }}
                </button>
            @endif
        @endauth

        @unless ($isReply)
            <ul class="comment__replies" role="list" data-comment-replies="{{ $comment->id }}" @if ($comment->relationLoaded('replies') ? $comment->replies->isEmpty() : true) hidden @endif>
                @if ($comment->relationLoaded('replies'))
                    @foreach ($comment->replies as $reply)
                        <x-site.comment :comment="$reply" :song="$song" :is-reply="true" />
                    @endforeach
                @endif
            </ul>
        @endunless
    </div>
</li>
