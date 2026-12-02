// نمایش کامل متن کامنت در مودال وسط صفحه. متن با textContent گذاشته می‌شود (بدون HTML)، پس امن است.
const dialog = document.getElementById('comment-modal');

if (dialog) {
    const title = dialog.querySelector('[data-comment-title]');
    const meta = dialog.querySelector('[data-comment-meta]');
    const text = dialog.querySelector('[data-comment-text]');

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-comment-open]');

        if (!button) {
            return;
        }

        title.textContent = button.dataset.commentUser;
        meta.textContent = `${button.dataset.commentSong} — ${button.dataset.commentDate}`;
        text.textContent = button.dataset.commentBody;
        text.scrollTop = 0;

        dialog.showModal();
    });

    dialog.querySelector('[data-comment-close]').addEventListener('click', () => dialog.close());

    // کلیک روی پس‌زمینه‌ی تیره مودال را می‌بندد.
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });
}
