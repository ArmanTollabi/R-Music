<x-layouts.admin :title="__('admin.comments.edit_title')">
    <div class="admin-page__head">
        <h1 class="admin-page__title">{{ __('admin.comments.edit_title') }}</h1>
    </div>

    <p class="context-note">{{ __('admin.comments.context', ['user' => $comment->user->name, 'subject' => $comment->subject()->title]) }}</p>

    @if ($comment->parent)
        <blockquote class="quote">
            {{ __('admin.comments.replying_to', ['name' => $comment->parent->user->name]) }}: {{ $comment->parent->excerpt(200) }}
        </blockquote>
    @endif

    <form method="POST" action="{{ route('admin.comments.update', $comment) }}" class="admin-form card" novalidate>
        @csrf
        @method('PUT')

        <x-form.textarea name="body" :label="__('admin.fields.body')" :value="$comment->body" :rows="6" :required="true" :hint="__('admin.comments.edit_hint')" />

        <div class="admin-form__actions">
            <button type="submit" class="btn btn-primary">{{ __('admin.save') }}</button>
            <a href="{{ route('admin.comments.index', ['status' => 'approved']) }}" class="btn btn-secondary">{{ __('admin.cancel') }}</a>
        </div>
    </form>
</x-layouts.admin>
