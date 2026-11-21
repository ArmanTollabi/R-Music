// تاریخ و ساعت زمان‌بندی: فقط وقتی وضعیت «زمان‌بندی‌شده» است دیده می‌شود، و گزینه‌های گذشته غیرفعال می‌شوند.
// کمترین زمان مجاز را سرور می‌دهد (data-min). این فقط راهنمای کاربری است؛ سرور همیشه دوباره بررسی می‌کند.
document.querySelectorAll('[data-schedule]').forEach((root) => {
    const min = JSON.parse(root.dataset.min);
    const lengths = JSON.parse(root.dataset.monthLengths);
    const statusSelect = document.getElementById(root.dataset.statusField);

    const part = (name) => root.querySelector(`[data-part="${name}"]`);
    const selects = {
        year: part('year'), month: part('month'), day: part('day'), hour: part('hour'), minute: part('minute'),
    };

    const value = (name) => (selects[name].value === '' ? null : Number(selects[name].value));

    // فقط گزینه‌های مجاز قابل انتخاب می‌مانند؛ اگر انتخاب فعلی دیگر مجاز نیست پاک می‌شود.
    const restrict = (name, allowed) => {
        const select = selects[name];

        [...select.options].forEach((option) => {
            if (option.value === '') {
                return;
            }

            const ok = allowed(Number(option.value));

            option.disabled = !ok;
            option.hidden = !ok;
        });

        if (select.value !== '' && select.selectedOptions[0]?.disabled) {
            select.value = '';
        }
    };

    const refresh = () => {
        restrict('year', (y) => y >= min.year);

        const year = value('year');

        restrict('month', (m) => year !== min.year || m >= min.month);

        const month = value('month');
        const length = year && month ? (lengths[year]?.[month - 1] ?? 31) : 31;
        const monthIsMin = year === min.year && month === min.month;

        restrict('day', (d) => d <= length && (!monthIsMin || d >= min.day));

        const day = value('day');
        const dayIsMin = monthIsMin && day === min.day;

        restrict('hour', (h) => !dayIsMin || h >= min.hour);

        const hour = value('hour');

        restrict('minute', (m) => !(dayIsMin && hour === min.hour) || m >= min.minute);
    };

    Object.values(selects).forEach((select) => select.addEventListener('change', refresh));

    if (statusSelect) {
        const toggle = () => {
            root.hidden = statusSelect.value !== 'scheduled';
        };

        statusSelect.addEventListener('change', toggle);
        toggle();
    }

    refresh();
});
