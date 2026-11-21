<form method="POST" action="{{ $action }}" class="admin-form card" novalidate>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <x-form.field name="name" :label="__('admin.fields.name')" :value="$account->name" autocomplete="off" />

    <x-form.field name="email" type="email" :label="__('admin.fields.email')" :value="$account->email" autocomplete="off" dir="ltr" />

    <x-form.select
        name="role"
        :label="__('admin.fields.role')"
        :options="$roleOptions"
        :value="$account->exists ? $account->role->value : 'user'"
        :disabled="! $canChangeRole"
        :hint="$canChangeRole ? null : __('admin.users.role_locked')"
    />

    <x-form.image-upload name="avatar" :label="__('admin.fields.avatar')" :current-url="$account->avatarUrl()" :aspect="1" :size="400" />

    <x-form.field
        name="password"
        type="password"
        :label="__('admin.fields.password')"
        autocomplete="new-password"
        :required="! $account->exists"
        :hint="$account->exists ? __('admin.users.password_hint_edit') : __('admin.users.password_hint_create')"
    />

    <x-form.field
        name="password_confirmation"
        type="password"
        :label="__('admin.fields.password_confirmation')"
        autocomplete="new-password"
        :required="! $account->exists"
    />

    <div class="admin-form__actions">
        <button type="submit" class="btn btn-primary">{{ __('admin.save') }}</button>
        <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">{{ __('admin.cancel') }}</a>
    </div>
</form>
