<x-layouts.app :title="__('auth.login.title')" robots="noindex,follow">
    <div class="container-page auth-page">
        <section class="card auth-card" aria-labelledby="auth-title">
            <h1 id="auth-title" class="auth-card__title">{{ __('auth.login.title') }}</h1>

            <form method="POST" action="{{ route('login') }}" class="auth-form" novalidate>
                @csrf

                <x-form.field name="email" type="email" :label="__('auth.fields.email')" autocomplete="username" dir="ltr" />
                <x-form.field name="password" type="password" :label="__('auth.fields.password')" autocomplete="current-password" dir="ltr" />

                <label class="check">
                    <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                    <span>{{ __('auth.remember') }}</span>
                </label>

                <button type="submit" class="btn btn-primary">{{ __('auth.login.submit') }}</button>
            </form>

            <p class="auth-card__footer">
                {{ __('auth.login.no_account') }}
                <a href="{{ route('register') }}">{{ __('auth.login.register_link') }}</a>
            </p>
        </section>
    </div>
</x-layouts.app>
