<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="admin-form card" novalidate>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <x-form.field name="name" :label="__('admin.fields.name')" :value="$artist->name" />

    <x-form.field name="slug" :label="__('admin.fields.slug')" :value="$artist->slug" :required="false" :hint="__('admin.hints.slug')" dir="ltr" />

    <x-form.jalali-date name="birth_date" :label="__('admin.fields.birth_date')" :value="$artist->birth_date" />

    <x-form.jalali-date name="death_date" :label="__('admin.fields.death_date')" :value="$artist->death_date" :hint="__('admin.hints.death_date')" />

    <x-form.file name="photo" :label="__('admin.fields.photo')" :current-url="$artist->photoUrl()" remove-name="remove_photo" />

    <x-form.textarea name="bio" :label="__('admin.fields.bio')" :value="$artist->bio" :rows="8" />

    <x-form.textarea name="meta_description" :label="__('admin.fields.meta_description')" :value="$artist->meta_description" :rows="3" :hint="__('admin.hints.meta_description')" />

    <div class="admin-form__actions">
        <button type="submit" class="btn btn-primary">{{ __('admin.save') }}</button>
        <a href="{{ route('admin.artists.index') }}" class="btn btn-secondary">{{ __('admin.cancel') }}</a>
    </div>
</form>
