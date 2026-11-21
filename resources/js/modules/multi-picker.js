// انتخاب چندتایی با ترتیب (خواننده‌ها، دسته‌ها): از لیست کشویی انتخاب می‌شود و به‌صورت برچسب‌های قابل حذف زیر آن می‌آید.
// هر برچسب یک input مخفی name="x[]" دارد؛ ترتیب برچسب‌ها همان ترتیب ارسال به سرور است.
document.querySelectorAll('[data-picker]').forEach((picker) => {
    const select = picker.querySelector('[data-picker-select]');
    const list = picker.querySelector('[data-picker-list]');
    const template = picker.querySelector('[data-picker-template]');

    const optionFor = (value) => [...select.options].find((option) => option.value === value);

    select.addEventListener('change', () => {
        const option = select.selectedOptions[0];

        if (!option || option.value === '') {
            return;
        }

        const item = template.content.firstElementChild.cloneNode(true);
        const remove = item.querySelector('[data-picker-remove]');

        item.querySelector('input').value = option.value;
        item.querySelector('[data-picker-text]').textContent = option.textContent;
        remove.setAttribute('aria-label', remove.dataset.label.replace(':name', option.textContent));

        list.append(item);
        option.disabled = true;
        select.value = '';
    });

    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-picker-remove]');

        if (!button) {
            return;
        }

        const item = button.closest('[data-picker-item]');
        const option = optionFor(item.querySelector('input').value);

        if (option) {
            option.disabled = false;
        }

        item.remove();
        select.focus();
    });
});
