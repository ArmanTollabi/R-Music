<form method="POST" action="{{ $action }}" class="admin-form card" novalidate>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <x-form.field name="title" :label="__('admin.fields.title')" :value="$album->title" />

    <x-form.field name="slug" :label="__('admin.fields.slug')" :value="$album->slug" :required="false" :hint="__('admin.hints.slug')" dir="ltr" />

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
        :hint="__('admin.hints.album_categories')"
    />

    <x-form.image-upload name="cover" :label="__('admin.fields.cover')" :current-url="$album->coverUrl()" :aspect="1" :size="800" />

    <fieldset class="form-group audio-group">
        <legend class="field-label">{{ __('admin.albums.archives') }}</legend>
        <p class="field-hint">{{ __('admin.hints.archives') }}</p>

        @foreach ($audioQualities as $quality)
            <x-form.archive-upload
                :name="'archive_'.$quality->value"
                :label="__('admin.archive.quality', ['quality' => $quality->label()])"
                :current="$album->exists ? $album->archiveFor($quality) : null"
            />
        @endforeach

        @error('archive')
            <p class="field-error">{{ $message }}</p>
        @enderror
    </fieldset>

    <fieldset
        class="form-group album-tracks"
        data-album-tracks
        data-next-index="{{ $nextTrackIndex }}"
        data-msg-added="{{ __('admin.albums.track_added') }}"
        data-msg-removed="{{ __('admin.albums.track_removed') }}"
    >
        <legend class="field-label">{{ __('admin.albums.tracks') }}</legend>
        <p class="field-hint">{{ __('admin.hints.tracks') }}</p>

        <p class="empty-note" data-track-empty hidden>{{ __('admin.albums.no_tracks') }}</p>

        <ol class="track-rows" data-track-list>
            @foreach ($trackRows as $index => $row)
                @include('admin.albums._track', ['index' => $index, 'id' => $row['id'], 'title' => $row['title'], 'files' => $row['files']])
            @endforeach
        </ol>

        <template data-track-template>
            @include('admin.albums._track', ['index' => '__INDEX__', 'id' => null, 'title' => '', 'files' => []])
        </template>

        <button type="button" class="btn btn-secondary" data-track-add>{{ __('admin.albums.track_add') }}</button>
        <p class="like-status" role="status" aria-live="polite" data-track-status></p>
    </fieldset>

    <x-form.select
        name="status"
        :label="__('admin.fields.status')"
        :options="$statusOptions"
        :value="$status"
        :hint="__('admin.hints.album_status')"
    />

    <x-form.schedule-date
        name="published_at"
        status-field="status"
        :status="$status"
        :label="__('admin.fields.published_at')"
        :value="$album->published_at"
        :hint="__('admin.hints.published_at')"
    />

    <div class="admin-form__actions">
        <button type="submit" class="btn btn-primary">{{ __('admin.save') }}</button>
        <a href="{{ route('admin.albums.index') }}" class="btn btn-secondary">{{ __('admin.cancel') }}</a>
    </div>
</form>
