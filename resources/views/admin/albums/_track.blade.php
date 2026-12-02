{{-- یک ردیف آهنگ تکی. متغیرها: $index (یا __INDEX__ در قالب)، $id، $title، $files (۱۲۸ و ۳۲۰). --}}
<li class="track-row card" data-track-row>
    <div class="track-row__head">
        <h3 class="track-row__title">{{ __('admin.albums.track_n') }} <span data-track-number></span></h3>
        <button type="button" class="btn btn-danger btn-compact" data-track-remove>{{ __('admin.albums.track_remove') }}</button>
    </div>

    @if ($id)
        <input type="hidden" name="tracks[{{ $index }}][id]" value="{{ $id }}">
    @endif

    <div class="form-group">
        <label for="track-{{ $index }}-title" class="field-label">{{ __('admin.fields.track_title') }}</label>
        <input
            id="track-{{ $index }}-title"
            type="text"
            name="tracks[{{ $index }}][title]"
            value="{{ $index === '__INDEX__' ? '' : old('tracks.'.$index.'.title', $title) }}"
            class="field @error('tracks.'.$index.'.title') field--invalid @enderror"
            maxlength="150"
            data-track-title
        >
        @error('tracks.'.$index.'.title')
            <p class="field-error">{{ $message }}</p>
        @enderror
    </div>

    <div class="track-row__files">
        @foreach ($audioQualities as $quality)
            <x-form.audio-upload
                :name="'tracks['.$index.'][file_'.$quality->value.']'"
                :token-field="'tracks['.$index.'][file_'.$quality->value.'_token]'"
                :remove-field="'tracks['.$index.'][remove_file_'.$quality->value.']'"
                :label="__('admin.audio.quality', ['quality' => $quality->label()])"
                :current="$files[$quality->value] ?? null"
            />
        @endforeach
    </div>

    @error('tracks.'.$index.'.files')
        <p class="field-error">{{ $message }}</p>
    @enderror
</li>
