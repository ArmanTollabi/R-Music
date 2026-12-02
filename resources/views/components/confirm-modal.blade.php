{{--
    مودال تأیید عمومی. هر فرمی که صفحه‌اش را با data-confirm علامت بزنی قبل از ارسال تأیید می‌گیرد.
    اختیاری: data-confirm-title ، data-confirm-message ، data-confirm-button ، data-confirm-variant="danger"
--}}
<dialog
    id="confirm-modal"
    class="modal"
    aria-labelledby="confirm-modal-title"
    aria-describedby="confirm-modal-message"
    data-default-title="{{ __('ui.confirm.title') }}"
    data-default-message="{{ __('ui.confirm.message') }}"
    data-default-button="{{ __('ui.confirm.button') }}"
>
    <div class="modal__body">
        <h2 id="confirm-modal-title" class="modal__title" data-confirm-title></h2>
        <p id="confirm-modal-message" class="modal__message" data-confirm-message></p>
        <div class="modal__actions">
            <button type="button" class="btn btn-primary" data-confirm-accept></button>
            <button type="button" class="btn btn-secondary" data-confirm-cancel autofocus>{{ __('ui.cancel') }}</button>
        </div>
    </div>
</dialog>
