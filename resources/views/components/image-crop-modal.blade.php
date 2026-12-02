{{-- مودال برش تصویر. فقط یک بار در layout پنل قرار می‌گیرد و همه‌ی فیلدهای x-form.image-upload از آن استفاده می‌کنند. --}}
@once
<dialog
    id="image-crop-modal"
    class="modal modal--wide"
    aria-labelledby="image-crop-title"
    data-msg-type="{{ __('admin.image.error_type') }}"
    data-msg-size="{{ __('admin.image.error_size') }}"
    data-msg-failed="{{ __('admin.image.error_failed') }}"
    data-msg-uploading="{{ __('admin.image.uploading') }}"
    data-msg-ready="{{ __('admin.image.ready') }}"
    data-msg-removed="{{ __('admin.image.will_remove') }}"
>
    <div class="modal__body">
        <h2 id="image-crop-title" class="modal__title">{{ __('admin.image.crop_title') }}</h2>
        <p class="modal__message">{{ __('admin.image.crop_hint') }}</p>

        <div class="crop__stage">
            <img src="" alt="" data-crop-image>
        </div>

        <div class="modal__actions">
            <button type="button" class="btn btn-primary" data-crop-accept>{{ __('admin.image.crop_confirm') }}</button>
            <button type="button" class="btn btn-secondary" data-crop-cancel>{{ __('admin.cancel') }}</button>
        </div>
    </div>
</dialog>
@endonce
