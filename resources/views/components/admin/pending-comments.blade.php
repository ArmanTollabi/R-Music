@if ($count > 0)
    <span class="admin__count" aria-hidden="true">{{ $label() }}</span>
    <span class="sr-only">{{ __('admin.nav.pending_comments', ['count' => \App\Support\Persian::digits($count)]) }}</span>
@endif
