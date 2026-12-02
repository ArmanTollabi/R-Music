<x-layouts.admin :title="__('admin.settings.title')">
    <div class="admin-page__head">
        <h1 class="admin-page__title">{{ __('admin.settings.title') }}</h1>
    </div>

    <form method="POST" action="{{ route('admin.settings.update') }}" class="admin-form card" novalidate>
        @csrf
        @method('PUT')

        <x-form.field
            name="daily_suggestions_count"
            type="number"
            :label="__('admin.settings.suggestions_count')"
            :value="$suggestionsCount"
            :hint="__('admin.settings.suggestions_hint', ['max' => \App\Support\Persian::digits(\App\Http\Requests\Admin\SettingRequest::MAX_SUGGESTIONS)])"
            inputmode="numeric"
        />

        <div class="admin-form__actions">
            <button type="submit" class="btn btn-primary">{{ __('admin.save') }}</button>
        </div>
    </form>
</x-layouts.admin>
