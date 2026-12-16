<?php

namespace App\Services;

use Anthropic\Client;
use Composer\CaBundle\CaBundle;
use GuzzleHttp\Client as Guzzle;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Reads an SSM document (company or business registration certificate, or an e-Info company profile) with the
 * Claude API, to fill the company details on the Profile page. It only fills the form: the customer checks the
 * values and saves them.
 *
 * Haiku reads first. Sonnet reads again when Haiku is unsure or a value fails a check in code (SsmValues).
 */
class SsmReader
{
    private const PROMPT = <<<'TEXT'
This is a document from SSM (Suruhanjaya Syarikat Malaysia) that a company uploaded: a certificate of incorporation or
registration, a business registration certificate, or an e-Info company or business profile. It may be in English or Malay.
Copy what is printed. Do not correct, fill in or translate anything. Where a character can't be read, write [?] in its
place; never guess. Leave a field empty if the document doesn't show it.

- company_name: the registered name of the company or business, as printed, such as "ANYSIO TECHNOLOGIES SDN. BHD.".
  Not a former name.
- registration_number_new: the 12-digit registration number, such as "202301012345". It may be printed with the old number
  in brackets, such as "202301012345 (1501234-A)": copy only the 12 digits here.
- registration_number_old: the old company or business number, such as "1501234-A" or "SA0123456-X". Empty if none is printed.
- registered_address: the registered office address (Alamat Pejabat Berdaftar), as printed, lines joined with ", ".
- business_address: the business address (Alamat Perniagaan / Alamat Utama Perniagaan), as printed, lines joined with ", ".
- registered_postcode, business_postcode: only when the postcode is printed on its own row (Postcode / Poskod) apart from
  that address: copy it here and leave it out of the address. Empty when the postcode is already inside the address.
- is_ssm_document: false if this is not an SSM document at all.
- confidence: "low" if a character in the name or either number could be read another way. Otherwise "high".
TEXT;

    private const SCHEMA = [
        'type' => 'object',
        'properties' => [
            'company_name' => ['type' => 'string'],
            'registration_number_new' => ['type' => 'string'],
            'registration_number_old' => ['type' => 'string'],
            'registered_address' => ['type' => 'string'],
            'business_address' => ['type' => 'string'],
            'registered_postcode' => ['type' => 'string'],
            'business_postcode' => ['type' => 'string'],
            'is_ssm_document' => ['type' => 'boolean'],
            'confidence' => ['type' => 'string', 'enum' => ['high', 'low']],
        ],
        'required' => ['company_name', 'registration_number_new', 'registration_number_old', 'registered_address', 'business_address', 'registered_postcode', 'business_postcode', 'is_ssm_document', 'confidence'],
        'additionalProperties' => false,
    ];

    public const TYPES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf'];

    /** Whether reading is set up at all. Without a key the certificate is still uploaded, just not read. */
    public function enabled(): bool
    {
        return filled(config('services.anthropic.key'));
    }

    /**
     * The values to fill in (SsmValues::fill), or null when the document could not be read. Never throws.
     */
    public function read(string $contents, string $extension): ?array
    {
        $type = self::TYPES[strtolower($extension)] ?? null;
        if (! $this->enabled() || $type === null) {
            return null;
        }

        $first = $this->ask(config('services.anthropic.ssm_model'), $contents, $type);
        $result = $first ? SsmValues::fill($first['printed']) : null;
        $models = $first ? [$first] : [];

        if ($result === null || ($result['is_ssm_document'] && ($first['printed']['confidence'] === 'low' || $result['unsure'] !== []))) {
            $second = $this->ask(config('services.anthropic.ssm_recheck_model'), $contents, $type);
            if ($second) {
                $models[] = $second;
                $result = SsmValues::fill($second['printed']);
            }
        }
        if ($result === null) {
            return null;
        }

        $result['model'] = end($models)['model'];
        $result['input_tokens'] = array_sum(array_column($models, 'input_tokens'));
        $result['output_tokens'] = array_sum(array_column($models, 'output_tokens'));

        return $result;
    }

    /** One reading by one model: what is printed, or null. */
    protected function ask(string $model, string $contents, string $type): ?array
    {
        try {
            $message = $this->client()->messages->create(
                model: $model,
                maxTokens: 16000, // thinking is on by default and counts here; only used tokens are billed
                messages: [['role' => 'user', 'content' => [
                    ['type' => $type === 'application/pdf' ? 'document' : 'image', 'source' => [
                        'type' => 'base64', 'media_type' => $type, 'data' => base64_encode($contents),
                    ]],
                    ['type' => 'text', 'text' => self::PROMPT],
                ]]],
                outputConfig: ['effort' => 'medium', 'format' => ['type' => 'json_schema', 'schema' => self::SCHEMA]],
            );
        } catch (Throwable $e) {
            Log::warning('SSM document could not be read', ['model' => $model, 'error' => $e->getMessage()]);

            return null;
        }

        // Only a normal end gives a whole answer: max_tokens cuts it off and refusal gives none.
        if ($message->stopReason !== 'end_turn') {
            Log::warning('SSM reading ended early', ['model' => $model, 'stop_reason' => $message->stopReason]);

            return null;
        }
        $text = '';
        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $text .= $block->text;
            }
        }
        $printed = json_decode($text, true);
        if (! is_array($printed)) {
            return null;
        }

        return [
            'printed' => $printed,
            'model' => $model,
            'input_tokens' => $message->usage->inputTokens,
            'output_tokens' => $message->usage->outputTokens,
        ];
    }

    private function client(): Client
    {
        return new Client(apiKey: config('services.anthropic.key'), requestOptions: [
            'transporter' => new Guzzle(['timeout' => 60.0, 'verify' => CaBundle::getSystemCaRootBundlePath()]),
            'maxRetries' => 2,
        ]);
    }
}
