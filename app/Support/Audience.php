<?php

namespace App\Support;

use App\Content\ApplicationWindow;
use Closure;

/** One applicant audience: its form, validation, tokens and page wording. Defined in Audiences. */
final readonly class Audience
{
    /**
     * @param  array<string, int>  $fields  Free-text fields and their length limits.
     * @param  list<string>  $checkboxes
     * @param  array<string, int>  $lists  List fields and their item limits.
     * @param  Closure(array): array  $rules  Validation rules for the submitted input.
     * @param  array<string, string>  $messages  Every message the applicant can meet, keyed field.rule; the browser renders the same text.
     * @param  array<string, string>  $attributes  Human field names for any wording that still mentions one.
     * @param  list<string>  $urlFields  Fields that accept a bare domain and get https:// added.
     */
    public function __construct(
        public string $slug,
        public string $noun,
        public string $nameField,
        public string $pageTitle,
        public string $pageDescription,
        public string $receiptThanks,
        public string $reviewFocus,
        public array $fields,
        public array $checkboxes,
        public array $lists,
        private Closure $rules,
        public array $messages,
        public string $secretKey,
        public bool $followsEditionStatus = true,
        public bool $legacyTokens = false,
        public array $attributes = [],
        public array $urlFields = [],
    ) {}

    /** The wording for one rule on one field, or null when the field has no such rule. */
    public function message(string $field, string $rule): ?string
    {
        return $this->messages[$field.'.'.$rule] ?? null;
    }

    /** Trim and complete lenient answers before validation, so the stored value is the one that was checked. */
    public function prepare(array $input): array
    {
        foreach ($this->urlFields as $field) {
            if (is_string($input[$field] ?? null)) {
                $input[$field] = ApplicationForm::normaliseUrl($input[$field]);
            }
        }

        return $input;
    }

    public function rules(array $input): array
    {
        return ($this->rules)($input);
    }

    public function formView(): string
    {
        return 'applications.'.strtolower($this->noun);
    }

    /** Makers and organisations open with the edition; volunteers can apply until the event is over. */
    public function isOpen(array $edition): bool
    {
        if ($this->followsEditionStatus) {
            return $edition['status'] === 'open';
        }

        return $edition['status'] !== 'done'
            && now('Europe/Brussels')->toDateString() <= ($edition['endDate'] ?? $edition['startDate']);
    }

    /** Shown when a form is posted while this audience is closed. */
    public function closedMessage(array $edition): string
    {
        if (! $this->followsEditionStatus) {
            return 'Volunteer applications for '.$edition['year'].' are closed. Your application has not been sent. Contact the organising team if you need help.';
        }

        if ($edition['status'] === 'preparing') {
            return 'Applications aren’t open yet, so your application has not been sent. Contact the organising team if you need help.';
        }

        // A closing status is the emergency brake and says nothing about dates, so only the date can announce a passed deadline.
        if (ApplicationWindow::deadlinePassed($edition)) {
            return 'The deadline of '.ApplicationWindow::deadlineDay($edition)->format('j F Y').' has passed, so your application has not been sent. Contact the organising team if you need help.';
        }

        return 'Applications are now closed. Your application has not been sent. Contact the organising team if you need help.';
    }

    /** Maker tokens predate the shared helper; their scope and signature stay unprefixed so open forms keep working. */
    public function tokenScope(string $value): string
    {
        return $this->legacyTokens ? $value : $this->slug.':'.$value;
    }
}
