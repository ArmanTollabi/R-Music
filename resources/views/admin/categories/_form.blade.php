<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="admin-form card" novalidate>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <x-form.field name="name" :label="__('admin.fields.name')" :value="$category->name" />

    <x-form.field name="slug" :label="__('admin.fields.slug')" :value="$category->slug" :required="false" :hint="__('admin.hints.slug')" dir="ltr" />

    <x-form.select
        name="parent_id"
        :label="__('admin.labels.parent')"
        :options="$parents"
        :value="$category->parent_id"
        :placeholder="__('admin.labels.no_parent')"
        :disabled="$hasChildren"
        :hint="$hasChildren ? __('admin.hints.parent_locked') : null"
    />

    <x-form.file name="cover" :label="__('admin.fields.cover')" :current-url="$category->coverUrl()" remove-name="remove_cover" />

    <x-form.textarea name="meta_description" :label="__('admin.fields.meta_description')" :value="$category->meta_description" :rows="3" :hint="__('admin.hints.meta_description')" />

    <div class="admin-form__actions">
        <button type="submit" class="btn btn-primary">{{ __('admin.save') }}</button>
        <a href="{{ route('admin.categories.index') }}" class="btn btn-secondary">{{ __('admin.cancel') }}</a>
    </div>
</form>
