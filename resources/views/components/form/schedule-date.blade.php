{{-- فقط وقتی وضعیت «زمان‌بندی‌شده» انتخاب شده نمایش داده می‌شود. منطق در resources/js/modules/schedule.js است. --}}
<fieldset
    class="form-group jalali"
    data-schedule
    data-status-field="{{ $statusField }}"
    data-min='@json($min)'
    data-month-lengths='@json($monthLengths)'
    @if (! $visible) hidden @endif
>
    <legend class="field-label">{{ $label }}</legend>

    <div class="jalali__row jalali__row--time">
        <select name="{{ $name }}_year" data-part="year" aria-label="{{ __('calendar.year') }}" @class(['field', 'field--invalid' => $errors->has($name)])>
            <option value="">{{ __('calendar.year') }}</option>
            @foreach ($years as $year)
                <option value="{{ $year }}" @selected($selected['year'] === (string) $year)>{{ \App\Support\Persian::digits($year) }}</option>
            @endforeach
        </select>

        <select name="{{ $name }}_month" data-part="month" aria-label="{{ __('calendar.month') }}" @class(['field', 'field--invalid' => $errors->has($name)])>
            <option value="">{{ __('calendar.month') }}</option>
            @foreach ($months as $index => $monthName)
                <option value="{{ $index + 1 }}" @selected($selected['month'] === (string) ($index + 1))>{{ $monthName }}</option>
            @endforeach
        </select>

        <select name="{{ $name }}_day" data-part="day" aria-label="{{ __('calendar.day') }}" @class(['field', 'field--invalid' => $errors->has($name)])>
            <option value="">{{ __('calendar.day') }}</option>
            @foreach (range(1, 31) as $day)
                <option value="{{ $day }}" @selected($selected['day'] === (string) $day)>{{ \App\Support\Persian::digits($day) }}</option>
            @endforeach
        </select>

        <select name="{{ $name }}_hour" data-part="hour" aria-label="{{ __('calendar.hour') }}" @class(['field', 'field--invalid' => $errors->has($name)])>
            <option value="">{{ __('calendar.hour') }}</option>
            @foreach (range(0, 23) as $hour)
                <option value="{{ $hour }}" @selected($selected['hour'] === (string) $hour)>{{ \App\Support\Persian::digits(sprintf('%02d', $hour)) }}</option>
            @endforeach
        </select>

        <select name="{{ $name }}_minute" data-part="minute" aria-label="{{ __('calendar.minute') }}" @class(['field', 'field--invalid' => $errors->has($name)])>
            <option value="">{{ __('calendar.minute') }}</option>
            @foreach (range(0, 59) as $minute)
                <option value="{{ $minute }}" @selected($selected['minute'] === (string) $minute)>{{ \App\Support\Persian::digits(sprintf('%02d', $minute)) }}</option>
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
