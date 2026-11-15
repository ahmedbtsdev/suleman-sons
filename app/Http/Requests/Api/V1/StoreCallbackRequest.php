<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Http\Requests\Api\V1\Concerns\LeadFormRules;
use Illuminate\Foundation\Http\FormRequest;

/** POST /api/v1/callbacks (12.6): name, phone, preferred_time, note + hidden fields. */
class StoreCallbackRequest extends FormRequest
{
    use LeadFormRules;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return array_merge([
            'name' => ['required', 'string', 'max:120'],
            'phone' => $this->phoneRules(),
            'preferred_time' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:2000'],
        ], $this->hiddenFieldRules());
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return $this->requiredMessages();
    }

    /** @return array<string, mixed> */
    public function leadData(): array
    {
        $v = $this->validated();

        return [
            'name' => $v['name'],
            'phone' => $v['phone'],
            'preferred_time' => $v['preferred_time'] ?? null,
            'note' => $v['note'] ?? null,
            'utm' => $this->decodedUtm(),
            'landing_page' => $v['landing_page'] ?? null,
            'referrer' => $v['referrer'] ?? null,
            'form_elapsed_ms' => $v['form_elapsed_ms'] ?? null,
            'company_website' => $v['company_website'] ?? null,
            'locale' => $v['locale'] ?? 'en',
        ];
    }
}
