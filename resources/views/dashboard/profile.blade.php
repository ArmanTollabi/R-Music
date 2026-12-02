<x-layouts.dashboard :title="__('site.account.profile')">
    <section class="card dash-card" aria-labelledby="dash-profile">
        <h1 id="dash-profile" class="section__title">{{ __('site.account.profile') }}</h1>

        <x-account.avatar :user="$user" />

        <form method="POST" action="{{ route('dashboard.profile.update') }}" class="dash-form" novalidate data-profile-form data-msg-error="{{ __('site.account.save_error') }}" data-msg-saving="{{ __('site.account.saving') }}" data-msg-saved-title="{{ __('site.account.saved_title') }}">
            @csrf
            @method('PUT')

            <x-form.field name="name" :label="__('site.account.name')" :value="old('name', $user->name)" autocomplete="name" />

            <div class="form-group">
                <label for="account-email" class="field-label">{{ __('site.account.email') }}</label>
                <input id="account-email" type="email" class="field" value="{{ $user->email }}" dir="ltr" readonly disabled aria-describedby="account-email-hint">
                <p id="account-email-hint" class="field-hint">{{ __('site.account.email_hint') }}</p>
            </div>

            <div class="dash-form__actions">
                <button type="submit" class="btn btn-primary" data-profile-save>{{ __('site.account.save') }}</button>
                <p class="field-hint" role="status" data-profile-status></p>
            </div>
        </form>
    </section>
</x-layouts.dashboard>
