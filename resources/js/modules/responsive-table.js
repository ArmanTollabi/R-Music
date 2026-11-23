// جدول‌های پنل در موبایل به کارت تبدیل می‌شوند (CSS)، و برچسب هر سلول از سرستون همان ستون برداشته می‌شود.
// بدون جاوااسکریپت، جدول همان جدول افقی قابل اسکرول می‌ماند.
export function labelTables(root = document) {
    root.querySelectorAll('table.table').forEach((table) => {
        // سرستون فقط-برای-صفحه‌خوان (مثل «عملیات») برچسب نمی‌گیرد.
        const labels = [...table.querySelectorAll('thead th')].map((th) => (th.querySelector('.sr-only') ? '' : th.textContent.trim()));

        table.querySelectorAll('tbody tr').forEach((row) => {
            let column = 0;

            [...row.children].forEach((cell) => {
                // سلول ادغام‌شده (مثل «موردی نیست») برچسب نمی‌گیرد.
                cell.dataset.label = cell.colSpan > 1 ? '' : (labels[column] ?? '');
                column += cell.colSpan || 1;
            });
        });
    });
}

if (typeof document !== 'undefined') {
    labelTables();
}
