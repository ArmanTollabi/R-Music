<form method="POST" action="{{ $action }}" class="admin-form card" novalidate>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <x-form.field name="title" :label="__('admin.fields.title')" :value="$song->title" />

    <x-form.field name="slug" :label="__('admin.fields.slug')" :value="$song->slug" :required="false" :hint="__('admin.hints.slug')" dir="ltr" />

    <x-form.multi-picker
        name="artists"
        :label="__('admin.fields.artists')"
        :options="$artistOptions"
        :selected="$selectedArtists"
        :hint="__('admin.hints.artists')"
    />

    <x-form.multi-picker
        name="categories"
        :label="__('admin.fields.categories')"
        :options="$categoryOptions"
        :selected="$selectedCategories"
        :hint="__('admin.hints.categories')"
        :required="true"
    />

    <x-form.image-upload name="cover" :label="__('admin.fields.cover')" :current-url="$song->coverUrl()" :aspect="1" :size="800" />

    <fieldset class="form-group audio-group">
        <legend class="field-label">{{ __('admin.fields.audio') }}</legend>
        <p class="field-hint">{{ __('admin.hints.audio', ['max' => \App\Support\Persian::digits(\App\Http\Requests\Admin\AudioUploadRequest::MAX_KB / 1024)]) }}</p>

        @foreach ($audioQualities as $quality)
            <x-form.audio-upload
                :name="'file_'.$quality->value"
                :label="__('admin.audio.quality', ['quality' => $quality->label()])"
                :current="$song->exists ? $song->fileFor($quality) : null"
            />
        @endforeach

        @error('audio')
            <p class="field-error">{{ $message }}</p>
        @enderror
    </fieldset>

    <x-form.textarea name="lyrics" :label="__('admin.fields.lyrics')" :value="$song->lyrics" :rows="12" :required="false" />

    <x-form.select
        name="status"
        :label="__('admin.fields.status')"
        :options="$statusOptions"
        :value="$status"
        :hint="__('admin.hints.status')"
    />

    <x-form.schedule-date
        name="published_at"
        status-field="status"
        :status="$status"
        :label="__('admin.fields.published_at')"
        :value="$song->published_at"
        :hint="__('admin.hints.published_at')"
    />

    <x-form.textarea name="meta_description" :label="__('admin.fields.meta_description')" :value="$song->meta_description" :rows="3" :hint="__('admin.hints.meta_description')" />

    <div class="admin-form__actions">
        <button type="submit" class="btn btn-primary">{{ __('admin.save') }}</button>
        <a href="{{ route('admin.songs.index') }}" class="btn btn-secondary">{{ __('admin.cancel') }}</a>
    </div>
</form>
