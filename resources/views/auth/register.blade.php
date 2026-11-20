<x-layouts.app :title="__('auth.register.title')" robots="noindex,follow" :chrome="false">
    <x-auth.shell :title="__('auth.register.title')">
        <form method="POST" action="{{ route('register') }}" class="auth-form" novalidate>
            @csrf

            <x-form.field name="name" :label="__('auth.fields.name')" autocomplete="name" />
            <x-form.field name="email" type="email" :label="__('auth.fields.email')" autocomplete="username" dir="ltr" />
            <x-form.field name="password" type="password" :label="__('auth.fields.password')" autocomplete="new-password" dir="ltr" />
            <x-form.field name="password_confirmation" type="password" :label="__('auth.fields.password_confirmation')" autocomplete="new-password" dir="ltr" />

            <button type="submit" class="btn btn-primary">{{ __('auth.register.submit') }}</button>
        </form>

        <p class="auth-card__footer">
            {{ __('auth.register.have_account') }}
            <a href="{{ route('login') }}">{{ __('auth.register.login_link') }}</a>
        </p>
    </x-auth.shell>
</x-layouts.app>
