@props(['model', 'name', 'editUrl', 'destroyUrl', 'deleteMessage'])

{{-- دکمه‌های مدیریتی صفحه‌های عمومی: ویرایش برای نویسنده و سازنده، حذف فقط برای سازنده (بررسی واقعی در Policy سمت سرور). --}}
@canany(['update', 'delete'], $model)
    <div {{ $attributes->class(['admin-actions']) }}>
        @can('update', $model)
            <a href="{{ $editUrl }}" class="btn btn-secondary btn-compact">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                {{ __('site.admin_actions.edit') }}
            </a>
        @endcan

        @can('delete', $model)
            <form
                method="POST"
                action="{{ $destroyUrl }}"
                class="inline-form"
                data-confirm
                data-confirm-variant="danger"
                data-confirm-title="{{ __('ui.delete.title') }}: {{ $name }}"
                data-confirm-message="{{ $deleteMessage }}"
                data-confirm-button="{{ __('ui.delete.button') }}"
            >
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger btn-compact">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                    {{ __('site.admin_actions.delete') }}
                </button>
            </form>
        @endcan
    </div>
@endcanany
