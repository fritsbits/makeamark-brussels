// One validator for the Maker, organisation and volunteer forms.
// Messages come from the server (data-msg-* attributes) so the browser and Laravel say the same thing.

export const MIN_PHONE_DIGITS = 8;
export const COUNTER_THRESHOLD = 0.8;
export const COUNTER_MIN_LIMIT = 2000;
/** After this long, the sending note says the application is still on its way. */
export const SLOW_SEND_MS = 8000;
const EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
const BARE_DOMAIN = /^[\p{L}\p{N}-]+(?:\.[\p{L}\p{N}-]+)+(?::\d+)?(?:[/?#]\S*)?$/u;
const DRAFT_SKIP = /^(_|cf-turnstile-response$|website_confirmation$)/;

/** Trim, and complete a bare domain with https://. Handles such as @sam stay as typed. */
export function normaliseUrl(value) {
    const trimmed = String(value ?? '').trim();
    if (trimmed === '' || /^[a-z][a-z0-9+.-]*:\/\//i.test(trimmed)) return trimmed;
    return BARE_DOMAIN.test(trimmed) ? `https://${trimmed}` : trimmed;
}

export function isValidUrl(value) {
    try {
        const url = new URL(value);
        return ['http:', 'https:'].includes(url.protocol) && url.hostname.includes('.');
    } catch {
        return false;
    }
}

export function phoneDigits(value) {
    return (String(value).match(/\d/g) ?? []).length;
}

/** Returns the message to show, or '' when the answer is fine. */
export function checkValue(value, { required = false, kind = null }, messages = {}) {
    const text = String(value ?? '').trim();
    if (text === '') return required ? (messages.required ?? 'This answer is needed before you can send.') : '';
    const bad = messages.type ?? 'Check this answer and try again.';
    if (kind === 'email' && !EMAIL.test(text)) return bad;
    if (kind === 'url' && !isValidUrl(normaliseUrl(text))) return bad;
    if (kind === 'phone' && phoneDigits(text) < MIN_PHONE_DIGITS) return bad;
    return '';
}

export function summaryHeading(count) {
    if (count === 0) return 'Some details need your attention.';
    return count === 1 ? 'One answer needs a look before you send.' : `${count} answers need a look before you send.`;
}

/** Counter text appears only once the answer is close to its limit. */
export function counterText(length, limit) {
    if (limit < COUNTER_MIN_LIMIT || length < limit * COUNTER_THRESHOLD) return '';
    const format = number => number.toLocaleString('en');
    return `${format(length)} of ${format(limit)} characters`;
}

export function draftFields(entries) {
    return entries.filter(({ name }) => name && !DRAFT_SKIP.test(name));
}

function isChecked(control) {
    return control.matches('ui-checkbox') ? Boolean(control.checked) : control.checked;
}

export function applicationForm() {
    return {
        submitting: false,
        slow: false,
        slowTimer: null,
        flagged: new Set(),
        timer: null,

        init() {
            const form = this.$el;
            form.noValidate = true;
            this.syncConditions();
            this.adoptServerErrors();
            this.restoreDraft();
            this.counters().forEach(counter => this.updateCounter(counter));
            form.addEventListener('focusout', event => this.onBlur(event));
            form.addEventListener('input', event => this.onInput(event));
            form.addEventListener('change', event => this.onChange(event));
            form.addEventListener('click', event => this.onSummaryClick(event));
            form.addEventListener('submit', event => this.onSubmit(event));
            this.prepareNearSend();
        },

        pageshow() {
            this.stopSending();
            window.resetApplicationVerification?.(this.$el);
            this.prepareNearSend();
        },

        // Spam verification starts once the send area comes near, so pressing send rarely waits for it.
        prepareNearSend() {
            const area = this.$el.querySelector('[data-send-area]');
            const prepare = () => window.prepareApplicationVerification?.(this.$el);
            if (!area || !('IntersectionObserver' in window)) return prepare();
            const observer = new IntersectionObserver(entries => {
                if (!entries.some(entry => entry.isIntersecting)) return;
                observer.disconnect();
                prepare();
            }, { rootMargin: '0px 0px 50% 0px' });
            observer.observe(area);
        },

        startSending() {
            this.submitting = true;
            this.slow = false;
            clearTimeout(this.slowTimer);
            this.slowTimer = setTimeout(() => { this.slow = true; }, SLOW_SEND_MS);
            // The note sits below the button, often below the fold: bring the whole send area into view.
            this.$nextTick(() => this.$el.querySelector('[data-send-area]')?.scrollIntoView({ block: 'nearest', behavior: 'smooth' }));
        },
        stopSending() {
            clearTimeout(this.slowTimer);
            this.submitting = false;
            this.slow = false;
        },

        // Everything validated in one pass, in page order.
        items() {
            return [...this.$el.querySelectorAll('[data-application-control], [data-application-group], [data-application-check]')];
        },
        counters() { return [...this.$el.querySelectorAll('[data-counter-for]')]; },
        itemFor(target) { return target.closest('[data-application-control], [data-application-group], [data-application-check]'); },

        checkedValues(name) {
            const radio = this.$el.querySelector(`ui-radio-group[name="${CSS.escape(name)}"]`);
            if (radio) return radio.value ? [String(radio.value)] : [];
            return [...this.$el.querySelectorAll('ui-checkbox')]
                .filter(control => control.getAttribute('name') === `${name}[]` && isChecked(control))
                .map(control => control.getAttribute('value'));
        },
        // A condition sits on the item itself or on a wrapper around it, such as a field with its label.
        isActive(item) {
            const when = item.closest('[data-when]')?.dataset.when;
            if (!when) return true;
            const [name, value] = when.split('=');
            return this.checkedValues(name).includes(value);
        },
        syncConditions() {
            // A conditional text field hides with its label; a conditional group hides as itself.
            this.$el.querySelectorAll('[data-when]').forEach(item => {
                (item.closest('.application-form__field') ?? item).hidden = !this.isActive(item);
            });
        },

        message(item) {
            if (!this.isActive(item)) return '';
            if ('applicationControl' in item.dataset) {
                return checkValue(item.value, { required: item.required || item.hasAttribute('data-required'), kind: item.dataset.kind || null },
                    { required: item.dataset.msgRequired, type: item.dataset.msgType });
            }
            const required = 'applicationCheck' in item.dataset
                ? !isChecked(item.querySelector('ui-checkbox'))
                : item.hasAttribute('data-required') && this.checkedValues(item.id).length === 0;
            return required ? (item.dataset.msgRequired ?? 'This answer is needed before you can send.') : '';
        },

        show(item, message) {
            const line = this.$el.querySelector(`#${CSS.escape(item.id)}-error`);
            if (line) {
                line.querySelector('[data-error-message]').textContent = message;
                line.hidden = message === '';
            }
            if ('applicationControl' in item.dataset) {
                item.setAttribute('aria-invalid', message ? 'true' : 'false');
            } else {
                item.toggleAttribute('data-invalid', message !== '');
                if ('applicationCheck' in item.dataset) {
                    item.querySelector('ui-checkbox')?.setAttribute('aria-invalid', message ? 'true' : 'false');
                } else {
                    item.querySelectorAll('ui-checkbox').forEach(control => control.setAttribute('aria-invalid', message ? 'true' : 'false'));
                }
            }
            message ? this.flagged.add(item) : this.flagged.delete(item);
            item.dataset.errorText = message;
        },

        // Errors the server rendered are flagged too, so they clear as soon as the answer is fixed.
        adoptServerErrors() {
            this.items().forEach(item => {
                const text = this.$el.querySelector(`#${CSS.escape(item.id)}-error [data-error-message]`)?.textContent.trim();
                if (text) { this.flagged.add(item); item.dataset.errorText = text; }
            });
        },

        normalise(item) {
            if (item.dataset.kind === 'url') {
                const next = normaliseUrl(item.value);
                if (next !== item.value) item.value = next;
            }
        },

        onBlur(event) {
            const item = this.itemFor(event.target);
            if (!item || !('applicationControl' in item.dataset)) return;
            this.normalise(item);
            if (item.value.trim() !== '' || this.flagged.has(item)) {
                this.show(item, this.message(item));
                this.refreshSummary();
            }
        },

        onInput(event) {
            const item = this.itemFor(event.target);
            if (item && this.flagged.has(item) && this.message(item) === '') {
                this.show(item, '');
                this.refreshSummary();
            }
            const counter = event.target.id && this.$el.querySelector(`[data-counter-for="${CSS.escape(event.target.id)}"]`);
            if (counter) this.updateCounter(counter);
            this.queueDraft();
        },

        onChange(event) {
            this.syncConditions();
            const item = this.itemFor(event.target);
            if (item && this.flagged.has(item) && this.message(item) === '') {
                this.show(item, '');
            }
            this.items().filter(other => this.flagged.has(other) && !this.isActive(other))
                .forEach(other => this.show(other, ''));
            this.refreshSummary();
            this.queueDraft();
        },

        updateCounter(counter) {
            const field = this.$el.querySelector(`#${CSS.escape(counter.dataset.counterFor)}`);
            const text = counterText(field.value.length, Number(counter.dataset.limit));
            counter.textContent = text;
            counter.hidden = text === '';
        },

        // The summary mirrors every flagged item, in page order, and offers a link to each.
        refreshSummary(focus = false) {
            const summary = this.$el.querySelector('[data-error-summary]');
            const list = summary.querySelector('[data-summary-list]');
            const notes = [...list.querySelectorAll('[data-summary-note]')];
            const items = this.items().filter(item => this.flagged.has(item));
            list.replaceChildren(...items.map(item => {
                const entry = document.createElement('li');
                const link = document.createElement('a');
                link.href = `#${item.id}`;
                link.textContent = item.dataset.errorText;
                entry.append(link);
                return entry;
            }), ...notes);
            summary.querySelector('[data-summary-title]').textContent = summaryHeading(items.length);
            summary.hidden = items.length === 0 && notes.length === 0;
            if (focus && !summary.hidden) summary.focus();
            return items.length;
        },

        onSummaryClick(event) {
            const link = event.target.closest('[data-summary-list] a');
            if (!link) return;
            event.preventDefault();
            const target = this.$el.querySelector(link.getAttribute('href'));
            const control = target?.matches('input, select, textarea') ? target : target?.querySelector('ui-checkbox, input, select, textarea');
            target?.scrollIntoView({ block: 'center' });
            (control ?? target)?.focus({ preventScroll: true });
        },

        async onSubmit(event) {
            event.preventDefault();
            if (this.submitting) return;
            this.items().forEach(item => { this.normalise(item); this.show(item, this.message(item)); });
            this.$el.querySelector('[data-verification-error]')?.setAttribute('hidden', '');
            if (this.refreshSummary(true) > 0) return;
            this.startSending();
            try { await window.submitVerifiedApplication(this.$el, event.submitter); }
            catch { this.stopSending(); }
        },

        // Draft saving: this tab only, never the hidden, token or spam fields.
        queueDraft() {
            if (!this.$el.dataset.draft) return;
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.saveDraft(), 400);
        },
        collectDraft() {
            const text = {};
            const checks = {};
            draftFields([...this.$el.querySelectorAll('input:not([type=hidden]):not([type=checkbox]), select, textarea')]
                .map(control => ({ name: control.name, control }))).forEach(({ name, control }) => { text[name] = control.value; });
            [...this.$el.querySelectorAll('ui-checkbox')].filter(control => control.getAttribute('name') && control.checked)
                .forEach(control => { (checks[control.getAttribute('name')] ??= []).push(control.getAttribute('value')); });
            const radios = {};
            [...this.$el.querySelectorAll('ui-radio-group[name]')].filter(group => group.value)
                .forEach(group => { radios[group.getAttribute('name')] = String(group.value); });
            return { text, checks, radios };
        },
        saveDraft() {
            try { sessionStorage.setItem(this.$el.dataset.draft, JSON.stringify(this.collectDraft())); } catch { /* storage unavailable */ }
        },
        async restoreDraft() {
            const key = this.$el.dataset.draft;
            if (!key || 'hasOld' in this.$el.dataset) return;
            let draft;
            try { draft = JSON.parse(sessionStorage.getItem(key) ?? 'null'); } catch { return; }
            if (!draft) return;
            await customElements.whenDefined('ui-checkbox');
            const boxes = [...this.$el.querySelectorAll('ui-checkbox')];
            Object.entries(draft.text ?? {}).forEach(([name, value]) => {
                const control = this.$el.querySelector(`[name="${CSS.escape(name)}"]:not(ui-checkbox)`);
                if (control && typeof value === 'string') control.value = value;
            });
            Object.entries(draft.checks ?? {}).forEach(([name, values]) => {
                boxes.filter(box => box.getAttribute('name') === name && values.includes(box.getAttribute('value')))
                    .forEach(box => { box.checked = true; });
            });
            await customElements.whenDefined('ui-radio-group');
            Object.entries(draft.radios ?? {}).forEach(([name, value]) => {
                const group = this.$el.querySelector(`ui-radio-group[name="${CSS.escape(name)}"]`);
                if (group && typeof value === 'string') group.value = value;
            });
            this.syncConditions();
            this.counters().forEach(counter => this.updateCounter(counter));
            this.$el.querySelector('[data-draft-note]')?.removeAttribute('hidden');
        },
    };
}

if (typeof document !== 'undefined') {
    const register = () => window.Alpine.data('applicationForm', applicationForm);
    window.Alpine ? register() : document.addEventListener('alpine:init', register);
    // A receipt means the draft has done its job.
    const clearDrafts = () => document.querySelectorAll('[data-draft-clear]').forEach(element => {
        try { sessionStorage.removeItem(element.dataset.draftClear); } catch { /* storage unavailable */ }
    });
    document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', clearDrafts) : clearDrafts();
}
