// ارسال کامنت و پاسخ به‌صورت ایجکسی. بدون جاوااسکریپت، فرم با ارسال عادی کار می‌کند.
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export function initComments(section, { fetcher = (...a) => fetch(...a) } = {}) {
    const form = section.querySelector('[data-comment-form]');
    if (!form) return;

    const body = form.querySelector('[data-comment-body]');
    const parent = form.querySelector('[data-comment-parent]');
    const submit = form.querySelector('[data-comment-submit]');
    const status = form.querySelector('[data-comment-status]');
    const replying = form.querySelector('[data-comment-replying]');
    const replyingText = form.querySelector('[data-comment-replying-text]');
    const list = section.querySelector('[data-comment-list]');
    const empty = section.querySelector('[data-comments-empty]');
    const counter = form.querySelector('[data-comment-counter]');
    const total = section.querySelector('[data-comments-count]');
    const nf = new Intl.NumberFormat('fa-IR', { useGrouping: false });

    const paintCounter = () => {
        if (!counter) return;
        const max = Number(body.getAttribute('maxlength')) || 1000;
        counter.textContent = `${nf.format(body.value.length)} / ${nf.format(max)}`;
        counter.classList.toggle('is-near', body.value.length >= max * 0.9);
    };

    body.addEventListener('input', paintCounter);
    // Ctrl/⌘ + Enter برای ارسال سریع.
    body.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
            event.preventDefault();
            form.requestSubmit();
        }
    });

    const say = (text, isError = false) => {
        status.textContent = text;
        status.classList.toggle('like-status--error', isError);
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

    const setReply = (id, name) => {
        parent.value = id ?? '';
        replying.hidden = !id;
        replyingText.textContent = id ? (section.dataset.replyLabel ?? '').replace(':name', name) : '';
        if (id) {
            form.scrollIntoView({ behavior: 'smooth', block: 'center' });
            body.focus();
        }
    };

    section.addEventListener('click', (event) => {
        const button = event.target.closest('[data-comment-reply]');
        if (button) setReply(button.dataset.commentReply, button.dataset.replyName ?? '');
    });

    form.querySelector('[data-comment-cancel]')?.addEventListener('click', () => setReply(null));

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
                body: JSON.stringify({ body: body.value, parent_id: parent.value || null }),
            });

            if (response.status === 401 || response.status === 419) {
                if (section.dataset.loginUrl) window.location.href = section.dataset.loginUrl;
                else window.location.reload();
                return;
            }

            const data = await response.json().catch(() => ({}));

            if (response.status === 422) {
                say('');
                const first = Object.values(data.errors ?? {})[0]?.[0] ?? data.message ?? section.dataset.msgError;
                showError(first);
                return;
            }

            if (!response.ok) throw new Error('failed');

            const holder = document.createElement('template');
            holder.innerHTML = (data.html ?? '').trim();
            const node = holder.content.firstElementChild;

            if (node) {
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
                if (total) total.textContent = nf.format((parseInt(total.textContent.replace(/[۰-۹]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)), 10) || 0) + 1);
            }

            body.value = '';
            paintCounter();
            setReply(null);
            say(data.message ?? '');
        } catch (error) {
            say(section.dataset.msgError ?? '', true);
        } finally {
            submit.disabled = false;
        }
    });
}

if (typeof document !== 'undefined') {
    document.querySelectorAll('[data-comment-section]').forEach((section) => initComments(section));
}
