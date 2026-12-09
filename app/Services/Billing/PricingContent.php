<?php

namespace App\Services\Billing;

use App\Models\Setting;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * The editable text on the pricing page: its heading, intro and the
 * frequently asked questions under the plans. Stored as one setting.
 */
class PricingContent
{
    public const KEY = 'pricing.page';

    public const MAX_QUESTIONS = 20;

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @return array{heading: string, intro: string|null, faq_enabled: bool, faq_heading: string, faq: list<array{question: string, answer: string}>}
     */
    public static function defaults(): array
    {
        return [
            'heading' => 'Simple, transparent pricing',
            'intro' => 'Choose the perfect plan for your needs.',
            'faq_enabled' => true,
            'faq_heading' => 'Frequently asked questions',
            'faq' => [
                ['question' => 'Can I change plans?', 'answer' => 'Yes, you can upgrade or downgrade your plan at any time. Changes take effect immediately.'],
                ['question' => 'Is there a contract?', 'answer' => 'No, there is no long-term contract. You can cancel your subscription at any time.'],
                ['question' => 'What payment methods do you accept?', 'answer' => 'Cards everywhere, plus bank transfer, USSD and mobile money where Paystack is offered. Payments are handled by our payment providers; we never store card numbers.'],
            ],
        ];
    }

    /**
     * @return array{heading: string, intro: string|null, faq_enabled: bool, faq_heading: string, faq: list<array{question: string, answer: string}>}
     */
    public function get(): array
    {
        $stored = json_decode((string) Setting::getValue(self::KEY, ''), true);

        if (! is_array($stored)) {
            return self::defaults();
        }

        try {
            return $this->clean($stored);
        } catch (ValidationException) {
            return self::defaults();
        }
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function save(User $actor, array $input): void
    {
        $content = $this->clean($input);

        $setting = Setting::query()->updateOrCreate(
            ['key' => self::KEY],
            ['value' => json_encode($content, JSON_THROW_ON_ERROR), 'type' => 'json', 'group' => 'pricing'],
        );

        $this->audit->record('pricing.content_updated', $actor, $setting, ['questions' => count($content['faq'])]);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{heading: string, intro: string|null, faq_enabled: bool, faq_heading: string, faq: list<array{question: string, answer: string}>}
     */
    private function clean(array $input): array
    {
        $input['faq'] = array_values(array_filter(
            (array) ($input['faq'] ?? []),
            fn ($item) => is_array($item) && trim((string) ($item['question'] ?? '')) !== '',
        ));

        $data = Validator::make($input, [
            'heading' => ['required', 'string', 'max:120'],
            'intro' => ['nullable', 'string', 'max:300'],
            'faq_enabled' => ['boolean'],
            'faq_heading' => ['required', 'string', 'max:120'],
            'faq' => ['array', 'max:'.self::MAX_QUESTIONS],
            'faq.*.question' => ['required', 'string', 'max:200'],
            'faq.*.answer' => ['required', 'string', 'max:1500'],
        ], [
            'faq.*.answer.required' => 'Every question needs an answer.',
        ])->validate();

        return [
            'heading' => trim($data['heading']),
            'intro' => filled($data['intro'] ?? null) ? trim($data['intro']) : null,
            'faq_enabled' => (bool) ($data['faq_enabled'] ?? true),
            'faq_heading' => trim($data['faq_heading']),
            'faq' => array_map(fn (array $item) => ['question' => trim($item['question']), 'answer' => trim($item['answer'])], $data['faq'] ?? []),
        ];
    }
}
