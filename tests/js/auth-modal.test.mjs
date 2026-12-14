// اجرا: node tests/js/auth-modal.test.mjs  (jsdom لازم است)
import assert from 'node:assert/strict';
import { JSDOM } from 'jsdom';

const dom = new JSDOM('<!doctype html><title>x</title><body></body>', { url: 'http://localhost/radio' });
Object.assign(globalThis, { window: dom.window, document: dom.window.document, Event: dom.window.Event, EventTarget: dom.window.EventTarget, CustomEvent: dom.window.CustomEvent, FormData: dom.window.FormData, KeyboardEvent: dom.window.KeyboardEvent });
// jsdom تگ dialog را کامل پیاده نکرده است.
const proto = dom.window.HTMLDialogElement.prototype;
proto.showModal = function showModal() { this.setAttribute('open', ''); };
proto.close = function close() { if (this.hasAttribute('open')) { this.removeAttribute('open'); this.dispatchEvent(new Event('close')); } };
const { initLoginModal } = await import('../../resources/js/modules/auth-modal.js');

const html = `<meta name="csrf-token" content="old">
<dialog id="login-modal" class="modal login-modal" data-login-action="/login" data-register-action="/register" data-title="ورود لازم است" data-message="پیام عمومی"
  data-login-title-text="ورود" data-register-title-text="ثبت‌نام"
  data-like-title="عاشق این آهنگ شدید؟" data-like-message="برای پسندیدن وارد شوید" data-msg-error="ایمیل یا رمز عبور درست نیست.">
  <h2 data-login-title></h2>
  <div data-login-step="prompt"><p data-login-message></p><button data-login-open>ورود</button><button data-login-close>فعلاً نه</button><button data-auth-goto="register" id="p-reg">ثبت‌نام</button></div>
  <form data-login-step="login" data-auth-form hidden>
    <input name="email" type="email" required><input name="password" type="password" required><input type="checkbox" name="remember" value="1">
    <p data-login-error hidden></p><button type="submit" data-login-submit>ورود</button><button type="button" data-login-back>بازگشت</button><button type="button" data-auth-goto="register">ثبت‌نام</button>
  </form>
  <form data-login-step="register" data-auth-form hidden>
    <input name="name" required><p data-field-error="name" hidden></p>
    <input name="email" type="email" required><p data-field-error="email" hidden></p>
    <input name="password" type="password" required><p data-field-error="password" hidden></p>
    <input name="password_confirmation" type="password" required>
    <p data-login-error hidden></p><button type="submit" data-login-submit>ساخت حساب</button><button type="button" data-login-back>بازگشت</button><button type="button" data-auth-goto="login" id="r-login">ورود</button>
  </form>
</dialog>`;

const tick = () => new Promise((r) => setTimeout(r, 0));
const settle = async () => { for (let i = 0; i < 4; i++) await tick(); };
let pass = 0;
const test = async (name, fn) => { try { await fn(); pass++; console.log('PASS', name); } catch (e) { console.log('FAIL', name, e.message); process.exitCode = 1; } };

function setup({ response } = {}) {
    document.body.innerHTML = html;
    const dialog = document.getElementById('login-modal');
    const requests = [];
    const refreshed = [];
    const fetcher = async (url, init) => { requests.push({ url, init }); return response ? response(url, init) : { ok: true, status: 200, headers: { get: () => 'application/json' }, json: async () => ({ ok: true, csrf: 'fresh' }) }; };
    const modal = initLoginModal(dialog, { fetcher, refresh: async () => { refreshed.push(1); } });
    const $ = (s) => dialog.querySelector(s);
    const fire = (detail) => { const ev = new CustomEvent('site:login-required', { cancelable: true, detail }); document.dispatchEvent(ev); return ev; };
    const fill = (email = 'a@b.c', password = 'secret') => { const f = $('[data-login-step="login"]'); f.elements.email.value = email; f.elements.password.value = password; };
    const submit = async (step = 'login') => { $(`[data-login-step="${step}"]`).dispatchEvent(new Event('submit', { cancelable: true, bubbles: true })); await settle(); };
    return { dialog, modal, requests, refreshed, $, fire, fill, submit };
}

await test('the event opens the prompt step with the intent copy and is marked as handled', () => {
    const t = setup();
    const ev = t.fire({ intent: 'like' });
    assert.equal(ev.defaultPrevented, true);
    assert.equal(t.dialog.open, true);
    assert.equal(t.$('[data-login-title]').textContent, 'عاشق این آهنگ شدید؟');
    assert.equal(t.$('[data-login-message]').textContent, 'برای پسندیدن وارد شوید');
    assert.equal(t.$('[data-login-step="prompt"]').hidden, false);
    assert.equal(t.$('[data-login-step="login"]').hidden, true);
    t.modal.destroy();
});

await test('without an intent the generic copy is used', () => {
    const t = setup();
    t.fire({});
    assert.equal(t.$('[data-login-title]').textContent, 'ورود لازم است');
    assert.equal(t.$('[data-login-message]').textContent, 'پیام عمومی');
    t.modal.destroy();
});

await test('"ورود" shows the form, back returns, cancel closes', () => {
    const t = setup();
    t.fire({ intent: 'like' });
    t.$('[data-login-open]').click();
    assert.equal(t.$('[data-login-title]').textContent, 'ورود');
    assert.equal(t.$('[data-login-step="login"]').hidden, false);
    assert.equal(t.$('[data-login-step="prompt"]').hidden, true);
    t.$('[data-login-back]').click();
    assert.equal(t.$('[data-login-title]').textContent, 'عاشق این آهنگ شدید؟');
    assert.equal(t.$('[data-login-step="login"]').hidden, true);
    t.$('[data-login-close]').click();
    assert.equal(t.dialog.open, false);
    t.modal.destroy();
});

await test('successful login: ajax POST with csrf, token refreshed, page refreshed, logged-in event with intent, dialog removed', async () => {
    const t = setup();
    const events = [];
    const on = (e) => events.push(e.detail);
    document.addEventListener('site:logged-in', on);
    t.fire({ intent: 'like' });
    t.$('[data-login-open]').click();
    t.fill();
    await t.submit();
    assert.equal(t.requests.length, 1);
    assert.equal(t.requests[0].url, '/login');
    assert.equal(t.requests[0].init.method, 'POST');
    assert.equal(t.requests[0].init.headers.Accept, 'application/json');
    assert.equal(t.requests[0].init.headers['X-CSRF-TOKEN'], 'old');
    assert.equal(t.requests[0].init.body.get('email'), 'a@b.c');
    assert.equal(document.querySelector('meta[name="csrf-token"]').content, 'fresh');
    assert.equal(t.refreshed.length, 1);
    assert.deepEqual(events, [{ intent: 'like' }]);
    assert.equal(document.getElementById('login-modal'), null);
    document.removeEventListener('site:logged-in', on);
    t.modal.destroy();
});

await test('422: shows the server message, clears the password, keeps the dialog open, no refresh', async () => {
    const t = setup({ response: async () => ({ ok: false, status: 422, headers: { get: () => 'application/json' }, json: async () => ({ errors: { email: ['ایمیل یا رمز عبور درست نیست.'] } }) }) });
    t.fire({ intent: 'like' });
    t.$('[data-login-open]').click();
    t.fill();
    await t.submit();
    assert.equal(t.$('[data-login-step="login"] [data-login-error]').hidden, false);
    assert.equal(t.$('[data-login-step="login"] [data-login-error]').textContent, 'ایمیل یا رمز عبور درست نیست.');
    assert.equal(t.$('[data-login-step="login"]').elements.password.value, '');
    assert.equal(t.dialog.open, true);
    assert.equal(t.refreshed.length, 0);
    assert.equal(t.$('[data-login-submit]').disabled, false);
    t.modal.destroy();
});

await test('network failure and empty fields show the generic error and send nothing extra', async () => {
    let t = setup({ response: async () => { throw new Error('offline'); } });
    t.fire({}); t.$('[data-login-open]').click(); t.fill();
    await t.submit();
    assert.equal(t.$('[data-login-step="login"] [data-login-error]').textContent, 'ایمیل یا رمز عبور درست نیست.');
    assert.equal(t.refreshed.length, 0);
    t.modal.destroy();

    t = setup();
    t.fire({}); t.$('[data-login-open]').click();
    await t.submit();
    assert.equal(t.requests.length, 0);
    assert.equal(t.$('[data-login-step="login"] [data-login-error]').hidden, false);
    t.modal.destroy();
});

await test('closing the dialog resets the form and a stale intent does not leak into the next open', async () => {
    const t = setup();
    t.fire({ intent: 'like' });
    t.$('[data-login-open]').click();
    t.fill();
    t.dialog.close();
    assert.equal(t.$('[data-login-step="login"]').elements.email.value, '');
    assert.equal(t.$('[data-login-step="login"]').hidden, true);
    t.fire({});
    assert.equal(t.$('[data-login-title]').textContent, 'ورود لازم است');
    t.modal.destroy();
});

await test('register step: reachable from prompt and from login, with its own title', () => {
    const t = setup();
    t.fire({ intent: 'like' });
    t.$('#p-reg').click();
    assert.equal(t.$('[data-login-step="register"]').hidden, false);
    assert.equal(t.$('[data-login-title]').textContent, 'ثبت‌نام');
    t.$('#r-login').click();
    assert.equal(t.$('[data-login-step="login"]').hidden, false);
    t.$('[data-login-step="login"] [data-auth-goto]').click();
    assert.equal(t.$('[data-login-step="register"]').hidden, false);
    t.modal.destroy();
});

await test('register success posts to /register and continues like login (event, refresh, token)', async () => {
    const t = setup();
    const events = [];
    const on = (e) => events.push(e.detail);
    document.addEventListener('site:logged-in', on);
    t.fire({ intent: 'like' });
    t.$('#p-reg').click();
    const f = t.$('[data-login-step="register"]');
    f.elements.name.value = 'نمونه'; f.elements.email.value = 'n@e.c'; f.elements.password.value = 'Secret1234'; f.elements.password_confirmation.value = 'Secret1234';
    await t.submit('register');
    assert.equal(t.requests[0].url, '/register');
    assert.equal(t.requests[0].init.body.get('name'), 'نمونه');
    assert.equal(t.refreshed.length, 1);
    assert.deepEqual(events, [{ intent: 'like' }]);
    document.removeEventListener('site:logged-in', on);
    t.modal.destroy();
});

await test('register 422 shows per-field errors, clears passwords, stays open', async () => {
    const t = setup({ response: async () => ({ ok: false, status: 422, headers: { get: () => 'application/json' }, json: async () => ({ errors: { email: ['ایمیل تکراری است.'], password: ['رمز ضعیف است.'] } }) }) });
    t.fire({}); t.$('#p-reg').click();
    const f = t.$('[data-login-step="register"]');
    f.elements.name.value = 'x'; f.elements.email.value = 'a@b.c'; f.elements.password.value = '1'; f.elements.password_confirmation.value = '1';
    await t.submit('register');
    assert.equal(f.querySelector('[data-field-error="email"]').textContent, 'ایمیل تکراری است.');
    assert.equal(f.querySelector('[data-field-error="email"]').hidden, false);
    assert.equal(f.querySelector('[data-field-error="password"]').textContent, 'رمز ضعیف است.');
    assert.equal(f.querySelector('[data-field-error="name"]').hidden, true);
    assert.equal(f.elements.password.value, '');
    assert.equal(t.dialog.open, true);
    assert.equal(t.refreshed.length, 0);
    t.modal.destroy();
});

await test('site links with data-auth-open open the modal at the right step; the link is not followed', () => {
    const t = setup();
    document.body.insertAdjacentHTML('beforeend', '<a id="l" href="/login" data-auth-open="login">ورود</a><a id="r" href="/register" data-auth-open="register">ثبت‌نام</a><a id="k" href="/login" data-auth-open="prompt" data-auth-intent="like">لایک</a><a id="o" href="/x">x</a>');
    const click = (id, opts = {}) => { const ev = new dom.window.MouseEvent('click', { bubbles: true, cancelable: true, button: 0, ...opts }); document.getElementById(id).dispatchEvent(ev); return ev; };

    assert.equal(click('l').defaultPrevented, true);
    assert.equal(t.dialog.open, true);
    assert.equal(t.$('[data-login-step="login"]').hidden, false);
    assert.equal(t.$('[data-login-title]').textContent, 'ورود');
    t.dialog.close();

    assert.equal(click('r').defaultPrevented, true);
    assert.equal(t.$('[data-login-step="register"]').hidden, false);
    t.dialog.close();

    click('k');
    assert.equal(t.$('[data-login-step="prompt"]').hidden, false);
    assert.equal(t.$('[data-login-title]').textContent, 'عاشق این آهنگ شدید؟');
    t.dialog.close();

    assert.equal(click('l', { ctrlKey: true }).defaultPrevented, false); // کلید Ctrl: تب جدید، کار مرورگر
    assert.equal(t.dialog.open, false);
    assert.equal(click('o').defaultPrevented, false);
    t.modal.destroy();
    assert.equal(click('l').defaultPrevented, false); // بعد از destroy دیگر مصرف نمی‌کند
});

console.log(`${pass} passed`);
