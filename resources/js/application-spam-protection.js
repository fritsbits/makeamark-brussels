let loading;
const states = new WeakMap();
const posting = new WeakSet();
const message = 'Verification is temporarily unavailable. Please try again or contact us.';

function loadTurnstile() {
    if (window.turnstile?.render) return Promise.resolve(window.turnstile);
    if (loading) return loading;
    loading = new Promise((resolve, reject) => {
        const script = document.createElement('script');
        const timer = setTimeout(fail, 15000);
        function fail() {
            clearTimeout(timer);
            script.remove();
            loading = undefined;
            reject(new Error(message));
        }
        window.applicationTurnstileReady = () => {
            if (!window.turnstile?.render) return;
            clearTimeout(timer);
            resolve(window.turnstile);
        };
        script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=applicationTurnstileReady';
        script.async = true;
        script.defer = true;
        script.onerror = fail;
        document.head.append(script);
    });
    return loading;
}

function showError(form) {
    const region = form.querySelector('[data-verification-error]');
    form.querySelector('[data-verification-message]').textContent = message;
    region.hidden = false;
    region.focus();
}

// How long a send waits for a verdict. An interactive challenge stops this clock; Turnstile then times out itself.
export const VERIFY_TIMEOUT = 30000;

function enabled(form) {
    return form.querySelector('[data-application-verification]').dataset.enabled === 'true';
}

function stateFor(form) {
    let state = states.get(form);
    if (!state) {
        state = {};
        states.set(form, state);
    }
    return state;
}

// One Turnstile execution. The token lands in the form; a late answer after a timeout still counts.
function run(form) {
    const state = stateFor(form);
    if (state.pending) return state.pending;
    const host = form.querySelector('[data-application-verification]');
    const token = form.querySelector('[name="cf-turnstile-response"]');
    token.value = '';
    state.pending = (async () => {
        const api = await loadTurnstile();
        if (!host.dataset.sitekey) throw new Error(message);
        await new Promise((resolve, reject) => {
            const finish = (value) => {
                if (!state.finish) return;
                clearTimeout(state.timer);
                state.finish = null;
                token.value ? resolve() : reject(new Error(message));
            };
            state.finish = finish;
            state.timer = setTimeout(() => finish(), VERIFY_TIMEOUT);
            const fail = () => { token.value = ''; state.finish?.(); return true; };
            if (state.widget === undefined) {
                state.widget = api.render(host, {
                    sitekey: host.dataset.sitekey,
                    action: `application_${host.dataset.audience}`,
                    execution: 'execute', appearance: 'interaction-only',
                    size: host.getBoundingClientRect().width < 300 ? 'compact' : 'flexible',
                    'response-field': false, 'refresh-expired': 'manual', 'refresh-timeout': 'manual', retry: 'never',
                    callback: value => {
                        token.value = typeof value === 'string' ? value : '';
                        state.finish?.();
                    },
                    'before-interactive-callback': () => clearTimeout(state.timer),
                    'error-callback': fail, 'timeout-callback': fail,
                    // An expired token is cleared, so the next send asks for a fresh one.
                    'expired-callback': () => { token.value = ''; state.prepared = false; state.finish?.(); },
                });
            } else {
                api.reset(state.widget);
            }
            api.execute(state.widget);
        });
    })().finally(() => { state.pending = null; });
    return state.pending;
}

// Verifies before the visitor presses send, once they reach the end of the form. Failures stay quiet; sending retries.
export function prepareApplicationVerification(form) {
    if (!enabled(form) || posting.has(form)) return;
    const state = stateFor(form);
    if (state.prepared) return;
    state.prepared = true;
    run(form).catch(() => {});
}

export async function verifyApplicationForm(form) {
    if (!enabled(form)) return;
    const token = form.querySelector('[name="cf-turnstile-response"]');
    form.querySelector('[data-verification-error]').hidden = true;
    const pending = stateFor(form).pending;
    try {
        if (pending) await pending;
        if (!token.value) await run(form);
    } catch (error) {
        token.value = '';
        showError(form);
        throw error;
    }
}

export async function submitVerifiedApplication(form, submitter) {
    if (posting.has(form)) return;
    posting.add(form);
    try {
        await verifyApplicationForm(form);
        // Native submit avoids recursively dispatching Alpine's validation handler.
        if (submitter?.name) {
            const input = form.ownerDocument.createElement('input');
            input.type = 'hidden'; input.name = submitter.name; input.value = submitter.value;
            form.append(input);
        }
        form.ownerDocument.defaultView.HTMLFormElement.prototype.submit.call(form);
    } catch (error) {
        posting.delete(form);
        throw error;
    }
}

export function resetApplicationVerification(form) {
    posting.delete(form);
    const token = form.querySelector('[name="cf-turnstile-response"]');
    if (token) token.value = '';
    const state = states.get(form);
    if (state) state.prepared = false;
    state?.finish?.();
}

if (typeof window !== 'undefined') {
    window.submitVerifiedApplication = submitVerifiedApplication;
    window.resetApplicationVerification = resetApplicationVerification;
    window.prepareApplicationVerification = prepareApplicationVerification;
}
