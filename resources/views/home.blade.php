<x-layouts.app>
    <div class="container-page">
        <section class="card style-check" aria-labelledby="style-check-title">
            <h1 id="style-check-title">{{ __('site.style_check.heading') }}</h1>
            <p>{{ __('site.style_check.intro') }}</p>

            <p>
                {{ __('site.style_check.today') }}:
                {{ \App\Support\Persian::date($today, 'l j F Y') }}
            </p>
            <p>
                {{ __('site.style_check.digits') }}:
                {{ \App\Support\Persian::digits(1234567890) }}
            </p>

            <div class="style-check__row">
                <button type="button" class="btn btn-primary">{{ __('site.style_check.primary') }}</button>
                <button type="button" class="btn btn-secondary">{{ __('site.style_check.secondary') }}</button>
                <button type="button" class="btn btn-danger">{{ __('site.style_check.danger') }}</button>
            </div>

            <div>
                <label for="sample" class="field-label">{{ __('site.style_check.field_label') }}</label>
                <input id="sample" type="text" class="field" placeholder="{{ __('site.style_check.field_placeholder') }}">
            </div>

            <p><a href="{{ route('home') }}">{{ __('site.style_check.link') }}</a></p>
        </section>
    </div>
</x-layouts.app>
