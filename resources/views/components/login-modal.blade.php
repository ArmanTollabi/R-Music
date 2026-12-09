{{--
    مودال «ورود لازم است» برای مهمان‌ها (مثلاً هنگام پسندیدن). با رویداد site:login-required باز می‌شود:
    document.dispatchEvent(new CustomEvent('site:login-required', { cancelable: true, detail: { intent: 'like' } }))
    مرحله‌ی اول پیام و دکمه‌ی «ورود»؛ مرحله‌ی دوم فرم ورود همین‌جا، بدون رفتن به صفحه‌ی دیگر (موسیقی قطع نمی‌شود).
    بیرون از <main> است تا با PJAX عوض نشود. فقط برای مهمان‌ها رندر می‌شود. منطق: resources/js/modules/auth-modal.js
--}}
<dialog
    id="login-modal"
    class="modal login-modal"
    aria-labelledby="login-modal-title"
    data-login-action="{{ route('login') }}"
    data-register-action="{{ route('register') }}"
    data-title="{{ __('auth.modal.title') }}"
    data-message="{{ __('auth.modal.message') }}"
    data-login-title-text="{{ __('auth.login.title') }}"
    data-register-title-text="{{ __('auth.register.title') }}"
    data-like-title="{{ __('auth.modal.like_title') }}"
    data-like-message="{{ __('auth.modal.like_message') }}"
    data-msg-error="{{ __('auth.modal.error') }}"
>
    <div class="modal__body login-modal__body">
        {{-- لوگوی سایت (همان نشان هدر)، نه لینک. --}}
        <span class="brand login-modal__brand" aria-hidden="true">
            <span class="brand__mark">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>
            </span>
            <span dir="ltr">R Music</span>
        </span>

        <h2 id="login-modal-title" class="modal__title" data-login-title></h2>

        <div class="login-modal__step" data-login-step="prompt">
            <p class="modal__message" data-login-message></p>
            <div class="modal__actions">
                <button type="button" class="btn btn-primary" data-login-open autofocus>{{ __('auth.login.title') }}</button>
                <button type="button" class="btn btn-secondary" data-login-close>{{ __('auth.modal.cancel') }}</button>
            </div>
            <p class="login-modal__footer">
                {{ __('auth.login.no_account') }}
                <button type="button" class="login-modal__link" data-auth-goto="register">{{ __('auth.login.register_link') }}</button>
            </p>
        </div>

        <form method="POST" action="{{ route('login') }}" class="auth-form login-modal__step" data-login-step="login" data-auth-form novalidate hidden>
            @csrf

            <div class="form-group">
                <label for="login-modal-email" class="field-label">{{ __('auth.fields.email') }}</label>
                <input id="login-modal-email" name="email" type="email" class="field" dir="ltr" autocomplete="username" required>
            </div>

            <div class="form-group">
                <label for="login-modal-password" class="field-label">{{ __('auth.fields.password') }}</label>
                <div class="field-wrap">
                    <input id="login-modal-password" name="password" type="password" class="field field--password" dir="ltr" autocomplete="current-password" required>
                    <button type="button" class="field-toggle" data-password-toggle aria-controls="login-modal-password" aria-pressed="false" aria-label="{{ __('auth.show_password') }}" data-label-show="{{ __('auth.show_password') }}" data-label-hide="{{ __('auth.hide_password') }}">
                        <span data-icon-show aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        </span>
                        <span data-icon-hide aria-hidden="true" hidden>
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.5 10.5 0 0 1 12 19c-6.5 0-10-7-10-7a18.5 18.5 0 0 1 5.06-5.94M9.9 4.24A9.7 9.7 0 0 1 12 4c6.5 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19M1 1l22 22"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/></svg>
                        </span>
                    </button>
                </div>
            </div>

            <label class="check">
                <input type="checkbox" name="remember" value="1">
                <span>{{ __('auth.remember') }}</span>
            </label>

            <p class="field-error" role="alert" data-login-error hidden></p>

            <div class="modal__actions">
                <button type="submit" class="btn btn-primary" data-login-submit>{{ __('auth.login.submit') }}</button>
                <button type="button" class="btn btn-secondary" data-login-back>{{ __('auth.modal.back') }}</button>
            </div>

            <p class="login-modal__footer">
                {{ __('auth.login.no_account') }}
                <button type="button" class="login-modal__link" data-auth-goto="register">{{ __('auth.login.register_link') }}</button>
            </p>
        </form>

        <form method="POST" action="{{ route('register') }}" class="auth-form login-modal__step" data-login-step="register" data-auth-form novalidate hidden>
            @csrf

            <div class="form-group">
                <label for="login-modal-name" class="field-label">{{ __('auth.fields.name') }}</label>
                <input id="login-modal-name" name="name" type="text" class="field" autocomplete="name" required>
                <p class="field-error" data-field-error="name" hidden></p>
            </div>

            <div class="form-group">
                <label for="login-modal-reg-email" class="field-label">{{ __('auth.fields.email') }}</label>
                <input id="login-modal-reg-email" name="email" type="email" class="field" dir="ltr" autocomplete="username" required>
                <p class="field-error" data-field-error="email" hidden></p>
            </div>

            <div class="form-group">
                <label for="login-modal-reg-password" class="field-label">{{ __('auth.fields.password') }}</label>
                <input id="login-modal-reg-password" name="password" type="password" class="field" dir="ltr" autocomplete="new-password" required>
                <p class="field-error" data-field-error="password" hidden></p>
            </div>

            <div class="form-group">
                <label for="login-modal-reg-confirm" class="field-label">{{ __('auth.fields.password_confirmation') }}</label>
                <input id="login-modal-reg-confirm" name="password_confirmation" type="password" class="field" dir="ltr" autocomplete="new-password" required>
            </div>

            <p class="field-error" role="alert" data-login-error hidden></p>

            <div class="modal__actions">
                <button type="submit" class="btn btn-primary" data-login-submit>{{ __('auth.register.submit') }}</button>
                <button type="button" class="btn btn-secondary" data-login-back>{{ __('auth.modal.back') }}</button>
            </div>

            <p class="login-modal__footer">
                {{ __('auth.register.have_account') }}
                <button type="button" class="login-modal__link" data-auth-goto="login">{{ __('auth.register.login_link') }}</button>
            </p>
        </form>
    </div>
</dialog>
