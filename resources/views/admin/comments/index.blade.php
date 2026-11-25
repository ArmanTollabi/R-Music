<x-layouts.admin :title="__('admin.comments.title')">
    <div class="admin-page__head">
        <h1 class="admin-page__title">{{ __('admin.comments.title') }}</h1>
    </div>

    <nav class="tabs" aria-label="{{ __('admin.comments.filters_label') }}">
        @foreach ($filters as $name)
            <a
                href="{{ route('admin.comments.index', array_filter(['status' => $name, 'q' => $term])) }}"
                class="tabs__link"
                @if ($filter === $name) aria-current="page" @endif
            >
                {{ __('admin.comments.filter_'.$name) }}
                <span class="tabs__count">{{ \App\Support\Persian::digits($counts[$name]) }}</span>
            </a>
        @endforeach
    </nav>

    <form method="GET" action="{{ route('admin.comments.index') }}" class="admin-search" role="search">
        <input type="hidden" name="status" value="{{ $filter }}">
        <label for="q" class="sr-only">{{ __('admin.comments.search_label') }}</label>
        <input id="q" name="q" type="search" value="{{ $term }}" placeholder="{{ __('admin.comments.search_label') }}" class="field">
        <button type="submit" class="btn btn-secondary">{{ __('admin.comments.search') }}</button>
    </form>

    <div class="table-wrap card">
        <table class="table">
            <thead>
                <tr>
                    <th scope="col">{{ __('admin.comments.user') }}</th>
                    <th scope="col">{{ __('admin.comments.body') }}</th>
                    <th scope="col">{{ __('admin.comments.subject') }}</th>
                    <th scope="col">{{ __('admin.comments.status') }}</th>
                    <th scope="col">{{ __('admin.comments.date') }}</th>
                    <th scope="col"><span class="sr-only">{{ __('admin.actions') }}</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($comments as $comment)
                    <tr>
                        <td>{{ $comment->user->name }}</td>
                        <td class="cell-body">
                            {{ $comment->excerpt() }}
                            @if ($comment->isLong())
                                <button
                                    type="button"
                                    class="link-button"
                                    data-comment-open
                                    data-comment-user="{{ $comment->user->name }}"
                                    data-comment-song="{{ $comment->subject()->title }}"
                                    data-comment-date="{{ \App\Support\Persian::date($comment->created_at, 'Y/m/d H:i') }}"
                                    data-comment-body="{{ $comment->body }}"
                                    aria-haspopup="dialog"
                                >{{ __('admin.comments.continue') }}</button>
                            @endif
                            @if ($comment->parent)
                                <span class="cell-note">{{ __('admin.comments.replying_to', ['name' => $comment->parent->user->name]) }}</span>
                            @endif
                        </td>
                        <td>
                            @php($subject = $comment->subject())
                            @if ($subject->isPublished())
                                <a href="{{ $comment->song_id ? route('songs.show', $subject) : route('albums.show', $subject) }}" target="_blank" rel="noopener">{{ $subject->title }}<span class="sr-only"> ({{ __('admin.comments.new_tab') }})</span></a>
                            @else
                                {{ $subject->title }}
                            @endif
                            <span class="cell-note">{{ $comment->song_id ? __('admin.comments.type_song') : __('admin.comments.type_album') }}</span>
                        </td>
                        <td><span class="badge badge--{{ $comment->status->value }}">{{ $comment->status->label() }}</span></td>
                        <td>{{ \App\Support\Persian::date($comment->created_at, 'Y/m/d H:i') }}</td>
                        <td class="table__actions">
                            @can('moderate', $comment)
                                <form method="POST" action="{{ route('admin.comments.status', $comment) }}" class="inline-form">
                                    @csrf
                                    @method('PATCH')
                                    @if ($comment->isApproved())
                                        <input type="hidden" name="status" value="pending">
                                        <button type="submit" class="btn btn-secondary btn-compact">{{ __('admin.comments.unapprove') }}</button>
                                    @else
                                        <input type="hidden" name="status" value="approved">
                                        <button type="submit" class="btn btn-primary btn-compact">{{ __('admin.comments.approve') }}</button>
                                    @endif
                                </form>
                            @endcan

                            @can('update', $comment)
                                <a href="{{ route('admin.comments.edit', $comment) }}" class="btn btn-secondary btn-compact">{{ __('admin.edit') }}</a>
                            @endcan

                            @can('delete', $comment)
                                <form
                                    method="POST"
                                    action="{{ route('admin.comments.destroy', $comment) }}"
                                    class="inline-form"
                                    data-confirm
                                    data-confirm-variant="danger"
                                    data-confirm-title="{{ __('ui.delete.title') }}: {{ $comment->user->name }}"
                                    data-confirm-message="{{ __('admin.comments.delete_message') }}"
                                    data-confirm-button="{{ __('ui.delete.button') }}"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-compact">{{ __('admin.delete') }}</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="table__empty">{{ __('admin.comments.empty') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $comments->links('pagination.admin') }}

    {{-- نمایش کامل متن کامنت. منطق در resources/js/modules/comment-modal.js است. --}}
    <dialog id="comment-modal" class="modal modal--wide" aria-labelledby="comment-modal-title">
        <div class="modal__body">
            <h2 id="comment-modal-title" class="modal__title" data-comment-title></h2>
            <p class="modal__message" data-comment-meta></p>
            <div class="comment-full" data-comment-text tabindex="0"></div>
            <div class="modal__actions">
                <button type="button" class="btn btn-secondary" data-comment-close autofocus>{{ __('ui.close') }}</button>
            </div>
        </div>
    </dialog>
</x-layouts.admin>
