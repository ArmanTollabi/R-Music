import { onPage } from './page.js';
// ارسال، ویرایش و حذف کامنت به‌صورت ایجکسی. فرم پاسخ و فرم ویرایش زیر/جای کامنتِ انتخاب‌شده باز می‌شود.
// دسترسی واقعی سمت سرور با CommentPolicy بررسی می‌شود؛ این فایل فقط تجربه‌ی کاربری است.
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';
const nf = new Intl.NumberFormat('fa-IR', { useGrouping: false });
const toEnglish = (text) => text.replace(/[۰-۹]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d));

export function initComments(section, { fetcher = (...a) => fetch(...a) } = {}) {
    const mainForm = section.querySelector('[data-comment-form]');
    if (!mainForm) return;

    const template = section.querySelector('template[data-reply-template]');
    const editTemplate = section.querySelector('template[data-edit-template]');
    const mainStatus = mainForm.querySelector('[data-comment-status]');
    const list = section.querySelector('[data-comment-list]');
    const empty = section.querySelector('[data-comments-empty]');
    const total = section.querySelector('[data-comments-count]');
    let openReply = null; // { form, button }

    const closeReply = ({ focus = true } = {}) => {
        if (!openReply) return;
        openReply.form.remove();
        openReply.button.setAttribute('aria-expanded', 'false');
        if (focus) openReply.button.focus();
        openReply = null;
    };

    const pieces = (li) => ({
        text: li.querySelector(':scope > .comment__main > .comment__body'),
        edited: li.querySelector(':scope > .comment__main > .comment__head [data-comment-edited]'),
    });

    const adjustTotal = (delta) => {
        if (!total) return;
        const now = parseInt(toEnglish(total.textContent), 10) || 0;
        total.textContent = nf.format(Math.max(0, now + delta));
    };

    const insertComment = (data) => {
        const holder = document.createElement('template');
        holder.innerHTML = (data.html ?? '').trim();
        const node = holder.content.firstElementChild;
        if (!node) return;

        if (data.parent_id) {
            const replies = section.querySelector(`[data-comment-replies="${data.parent_id}"]`);
            if (replies) {
                replies.hidden = false;
                replies.append(node);
            }
        } else {
            list.prepend(node);
        }

        empty?.setAttribute('hidden', '');
        node.classList.add('is-new');
        // فقط کامنتِ تأییدشده شمرده می‌شود؛ کامنت در انتظار تا تأیید مدیر در شمارنده نمی‌آید.
        if (data.approved) adjustTotal(1);
    };

    const bind = (form) => {
        const body = form.querySelector('[data-comment-body]');
        const parent = form.querySelector('[data-comment-parent]');
        const submit = form.querySelector('[data-comment-submit]');
        const status = form.querySelector('[data-comment-status]');
        const counter = form.querySelector('[data-comment-counter]');
        const inline = form.hasAttribute('data-comment-inline');

        const say = (text, isError = false) => {
            status.textContent = text;
            status.classList.toggle('like-status--error', isError);
        };

        const paintCounter = () => {
            if (!counter) return;
            const max = Number(body.getAttribute('maxlength')) || 1000;
            counter.textContent = `${nf.format(body.value.length)} / ${nf.format(max)}`;
            counter.classList.toggle('is-near', body.value.length >= max * 0.9);
        };

        const clearErrors = () => form.querySelectorAll('.field-error[data-js]').forEach((el) => el.remove());

        const showError = (text) => {
            clearErrors();
            const p = document.createElement('p');
            p.className = 'field-error';
            p.dataset.js = '1';
            p.setAttribute('role', 'alert');
            p.textContent = text;
            body.insertAdjacentElement('afterend', p);
            body.setAttribute('aria-invalid', 'true');
        };

        body.addEventListener('input', paintCounter);
        // Ctrl/⌘ + Enter برای ارسال سریع.
        body.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
                event.preventDefault();
                form.requestSubmit();
            }
            if (event.key === 'Escape' && inline) closeReply();
        });

        form.querySelector('[data-comment-cancel]')?.addEventListener('click', () => closeReply());

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (submit.disabled) return;

            clearErrors();
            body.removeAttribute('aria-invalid');
            say(submit.dataset.sending ?? '');
            submit.disabled = true;

            try {
                const response = await fetcher(form.action, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json', 'Content-Type': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify({ body: body.value, parent_id: parent?.value || null }),
                });

                if (response.status === 401 || response.status === 419) {
                    if (section.dataset.loginUrl) window.location.href = section.dataset.loginUrl;
                    else window.location.reload();
                    return;
                }

                const data = await response.json().catch(() => ({}));

                if (response.status === 422) {
                    say('');
                    showError(Object.values(data.errors ?? {})[0]?.[0] ?? data.message ?? section.dataset.msgError);
                    return;
                }

                if (!response.ok) throw new Error('failed');

                insertComment(data);

                if (inline) {
                    closeReply({ focus: false });
                    // پیام موفقیت روی کامنت تازه اعلام می‌شود تا با حذف فرم از بین نرود.
                    mainForm.querySelector('[data-comment-status]')?.replaceChildren(data.message ?? '');
                } else {
                    body.value = '';
                    paintCounter();
                    say(data.message ?? '');
                }
            } catch (error) {
                say(section.dataset.msgError ?? '', true);
            } finally {
                submit.disabled = false;
            }
        });

        return { body, parent };
    };

    bind(mainForm);

    // باز کردن فرم پاسخ زیر کامنت (دوباره زدن همان دکمه آن را می‌بندد).
    section.addEventListener('click', (event) => {
        const button = event.target.closest('[data-comment-reply]');
        if (!button || !template) return;

        const id = button.dataset.commentReply;
        const wasOpen = openReply?.button === button;
        closeReply({ focus: false });
        if (wasOpen) return;

        const slot = section.querySelector(`[data-comment-reply-slot="${id}"]`);
        if (!slot) return;

        const form = template.content.firstElementChild.cloneNode(true);
        slot.append(form);
        const { body, parent } = bind(form);
        parent.value = id;
        form.querySelector('[data-comment-replying-text]').textContent = (section.dataset.replyLabel ?? '').replace(':name', button.dataset.replyName ?? '');
        const label = form.querySelector('[data-reply-label]');
        const fieldId = `reply-body-${id}`;
        body.id = fieldId;
        label?.setAttribute('for', fieldId);
        button.setAttribute('aria-expanded', 'true');
        openReply = { form, button };

        form.scrollIntoView?.({ behavior: 'smooth', block: 'nearest' });
        body.focus();
    });

    // --- ویرایش: فرم جای متن کامنت می‌نشیند ---
    let openEdit = null; // { form, li, button }

    const closeEdit = ({ focus = true } = {}) => {
        if (!openEdit) return;
        const { text } = pieces(openEdit.li);
        if (text) text.hidden = false;
        openEdit.form.remove();
        openEdit.button.setAttribute('aria-expanded', 'false');
        if (focus) openEdit.button.focus();
        openEdit = null;
    };

    section.addEventListener('click', (event) => {
        const button = event.target.closest('[data-comment-edit]');
        if (!button || !editTemplate) return;

        const li = button.closest('[data-comment]');
        const wasOpen = openEdit?.button === button;
        closeEdit({ focus: false });
        if (wasOpen || !li) return;

        const { text, edited } = pieces(li);
        if (!text) return;

        const form = editTemplate.content.firstElementChild.cloneNode(true);
        const field = form.querySelector('[data-edit-body]');
        const save = form.querySelector('[data-edit-save]');
        const status = form.querySelector('[data-edit-status]');
        const fieldId = `edit-body-${button.dataset.commentEdit}`;

        field.id = fieldId;
        field.value = text.textContent;
        form.querySelector('[data-edit-label]')?.setAttribute('for', fieldId);
        text.hidden = true;
        text.insertAdjacentElement('afterend', form);
        button.setAttribute('aria-expanded', 'true');
        openEdit = { form, li, button };

        const fail = (message) => {
            status.textContent = message;
            status.classList.add('like-status--error');
        };

        field.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeEdit();
            if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) {
                e.preventDefault();
                form.requestSubmit();
            }
        });
        form.querySelector('[data-edit-cancel]').addEventListener('click', () => closeEdit());

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            if (save.disabled) return;

            status.classList.remove('like-status--error');
            status.textContent = save.dataset.sending ?? '';
            field.removeAttribute('aria-invalid');
            save.disabled = true;

            try {
                const response = await fetcher(button.dataset.editUrl, {
                    method: 'PUT',
                    headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json', 'Content-Type': 'application/json' },
                    credentials: 'same-origin',
                    body: JSON.stringify({ body: field.value }),
                });

                if (response.status === 401 || response.status === 419) {
                    window.location.href = section.dataset.loginUrl || window.location.href;
                    return;
                }

                const data = await response.json().catch(() => ({}));

                if (response.status === 422) {
                    field.setAttribute('aria-invalid', 'true');
                    fail(Object.values(data.errors ?? {})[0]?.[0] ?? data.message ?? section.dataset.msgError);
                    return;
                }

                if (!response.ok) throw new Error('failed');

                text.textContent = data.body ?? field.value;
                if (edited) edited.hidden = false;
                closeEdit();
                mainStatus?.replaceChildren(data.message ?? '');
            } catch (error) {
                fail(section.dataset.msgError ?? '');
            } finally {
                save.disabled = false;
            }
        });

        field.focus();
        field.setSelectionRange?.(field.value.length, field.value.length);
    });

    // --- حذف: فرم‌های data-confirm اول از مودال تأیید رد می‌شوند (confirm-modal.js) و بعد اینجا ایجکسی ارسال می‌شوند ---
    section.addEventListener('submit', async (event) => {
        const form = event.target.closest?.('[data-comment-delete-form]');
        if (!form) return;
        if (form.hasAttribute('data-confirm') && form.dataset.confirmed !== '1') return;

        event.preventDefault();

        try {
            const response = await fetcher(form.action, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
                credentials: 'same-origin',
            });

            if (response.status === 401 || response.status === 419) {
                window.location.href = section.dataset.loginUrl || window.location.href;
                return;
            }

            if (!response.ok) throw new Error('failed');

            const data = await response.json().catch(() => ({}));
            const li = form.closest('[data-comment]');
            const holder = li.parentElement;

            if (openEdit && li.contains(openEdit.li)) closeEdit({ focus: false });
            if (openReply && li.contains(openReply.form)) closeReply({ focus: false });

            li.remove();
            if (holder.hasAttribute('data-comment-replies') && holder.children.length === 0) holder.hidden = true;
            adjustTotal(-(Number(data.removed) || 0));
            if (list.children.length === 0) empty?.removeAttribute('hidden');
            mainStatus?.replaceChildren(data.message ?? section.dataset.msgDeleted ?? '');
        } catch (error) {
            mainStatus?.replaceChildren(section.dataset.msgError ?? '');
            mainStatus?.classList.add('like-status--error');
        }
    });
}

if (typeof document !== 'undefined') {
    onPage('[data-comment-section]', (section) => {
        initComments(section);
    });
}
