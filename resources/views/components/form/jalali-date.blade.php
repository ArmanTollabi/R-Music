<fieldset class="form-group jalali">
    <legend class="field-label">{{ $label }}</legend>

    <div class="jalali__row">
        <select name="{{ $name }}_year" aria-label="{{ __('calendar.year') }}" @required($required) @class(['field', 'field--invalid' => $errors->has($name)])>
            <option value="">{{ __('calendar.year') }}</option>
            @foreach ($years as $year)
                <option value="{{ $year }}" @selected($selected['year'] === (string) $year)>{{ \App\Support\Persian::digits($year) }}</option>
            @endforeach
        </select>

        <select name="{{ $name }}_month" aria-label="{{ __('calendar.month') }}" @required($required) @class(['field', 'field--invalid' => $errors->has($name)])>
            <option value="">{{ __('calendar.month') }}</option>
            @foreach ($months as $index => $monthName)
                <option value="{{ $index + 1 }}" @selected($selected['month'] === (string) ($index + 1))>{{ $monthName }}</option>
            @endforeach
        </select>

        <select name="{{ $name }}_day" aria-label="{{ __('calendar.day') }}" @required($required) @class(['field', 'field--invalid' => $errors->has($name)])>
            <option value="">{{ __('calendar.day') }}</option>
            @foreach ($days as $day)
                <option value="{{ $day }}" @selected($selected['day'] === (string) $day)>{{ \App\Support\Persian::digits($day) }}</option>
            @endforeach
        </select>
    </div>

    @if ($hint)
        <p class="field-hint">{{ $hint }}</p>
    @endif

    @error($name)
        <p class="field-error">{{ $message }}</p>
    @enderror
</fieldset>
