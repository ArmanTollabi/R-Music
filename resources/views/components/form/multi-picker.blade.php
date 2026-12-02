@props([
    'name',
    'label',
    'options' => [],
    'selected' => [],
    'placeholder' => null,
    'required' => false,
    'hint' => null,
])

@php
    $chosen = array_values(array_filter(
        (array) old($name, $selected),
        fn ($id) => array_key_exists($id, $options),
    ));

    $message = $errors->first($name) ?: $errors->first($name.'.*');
    $describedBy = collect([
        $hint ? $name.'-hint' : null,
        $message ? $name.'-error' : null,
    ])->filter()->implode(' ');
@endphp

{{-- منطق افزودن و حذف در resources/js/modules/multi-picker.js است. ترتیب انتخاب = ترتیب ذخیره. --}}
<div class="form-group picker" data-picker>
    <label for="{{ $name }}-select" class="field-label">{{ $label }}</label>

    <select
        id="{{ $name }}-select"
        class="field"
        data-picker-select
        @if ($message) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
    >
        <option value="">{{ $placeholder ?? __('admin.picker.placeholder') }}</option>
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @disabled(in_array($optionValue, $chosen))>{{ $optionLabel }}</option>
        @endforeach
    </select>

    <ul class="picker__list" data-picker-list>
        @foreach ($chosen as $id)
            <li class="picker__item" data-picker-item>
                <input type="hidden" name="{{ $name }}[]" value="{{ $id }}">
                <span class="picker__text" data-picker-text>{{ $options[$id] }}</span>
                <button type="button" class="picker__remove" data-picker-remove aria-label="{{ __('admin.picker.remove', ['name' => $options[$id]]) }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </li>
        @endforeach
    </ul>

    <template data-picker-template>
        <li class="picker__item" data-picker-item>
            <input type="hidden" name="{{ $name }}[]" value="">
            <span class="picker__text" data-picker-text></span>
            <button type="button" class="picker__remove" data-picker-remove data-label="{{ __('admin.picker.remove', ['name' => ':name']) }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </li>
    </template>

    @if ($hint)
        <p id="{{ $name }}-hint" class="field-hint">{{ $hint }}</p>
    @endif

    @if ($message)
        <p id="{{ $name }}-error" class="field-error">{{ $message }}</p>
    @endif
</div>
