{{--
    مودال اطلاعیه‌ی عمومی (مثلاً «اطلاعات شما ذخیره شد»). با رویداد site:notice از هر ماژول جاوااسکریپت باز می‌شود:
    document.dispatchEvent(new CustomEvent('site:notice', { detail: { title, message } }))
    بیرون از <main> است تا با ناوبری PJAX عوض نشود. منطق: resources/js/modules/notice-modal.js
--}}
<dialog id="notice-modal" class="modal notice-modal" aria-labelledby="notice-modal-title" aria-describedby="notice-modal-message">
    <div class="modal__body notice-modal__body">
        <span class="notice-modal__icon" aria-hidden="true">
            <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
        </span>
        <h2 id="notice-modal-title" class="modal__title" data-notice-title></h2>
        <p id="notice-modal-message" class="modal__message" data-notice-message></p>
        <div class="modal__actions">
            <button type="button" class="btn btn-primary" data-notice-close autofocus>{{ __('site.notice.ok') }}</button>
        </div>
    </div>
</dialog>
