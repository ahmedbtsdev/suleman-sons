<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Enums\LeadSource;
use App\Http\Requests\Api\V1\Concerns\LeadFormRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * POST /api/v1/enquiries (multipart, 12.6). Field names are the current form's name attributes, so the
 * existing FormData works unchanged; 422 errors are keyed by those names.
 */
class StoreEnquiryRequest extends FormRequest
{
    use LeadFormRules;

    /** The form's project type options (A.14), exactly as in the source HTML. */
    public const PROJECT_TYPES = [
        'New House', 'Residential Construction', 'Commercial Construction', 'Red Structure', 'Grey Structure',
        'Complete Construction', 'Renovation & Remodeling', 'Additional Floor', 'Planning & Estimation',
    ];

    public const MSG_FILE_TYPE = 'Please choose a PDF, JPG or PNG file.';

    public const MSG_FILE_SIZE = 'Please choose a file of 10 MB or less.';

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $maxKb = (int) config('ss.uploads.enquiry_max_kb', 10240);
        $mimes = (string) config('ss.uploads.enquiry_mimes', 'pdf,jpg,jpeg,png');

        return array_merge([
            'name' => ['required', 'string', 'max:120'],
            'phone' => $this->phoneRules(),
            'email' => ['nullable', 'string', 'email', 'max:191'],
            'location' => ['required', 'string', 'max:255'],
            'projectType' => ['required', 'string', Rule::in(self::PROJECT_TYPES)],
            // The contact page's short quotation form has no plot size.
            'plotSize' => ['required_unless:source,'.LeadSource::ContactPage->value, 'nullable', 'string', 'max:120'],
            'floors' => ['nullable', 'string', 'max:60'],
            'constructionType' => ['nullable', 'string', 'max:60'],
            'budget' => ['nullable', 'string', 'max:120'],
            'start' => ['nullable', 'string', 'max:60'],
            'details' => ['nullable', 'string', 'max:5000'],
            'drawing' => ['nullable', 'file', 'extensions:'.$mimes, 'mimes:'.$mimes, 'max:'.$maxKb],
            'source' => ['nullable', 'string', Rule::in(LeadSource::API_ENQUIRY)],
            'estimate_token' => ['nullable', 'string', 'max:64'],
            'assistant_answers' => ['nullable'],
            'email_estimate_copy' => ['nullable', 'in:0,1,true,false'],
        ], $this->hiddenFieldRules());
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return array_merge($this->requiredMessages(), [
            'plotSize.required_unless' => self::MSG_REQUIRED,
            'projectType.in' => self::MSG_REQUIRED,
            'drawing.file' => self::MSG_FILE_TYPE,
            'drawing.uploaded' => self::MSG_FILE_SIZE,
            'drawing.extensions' => self::MSG_FILE_TYPE,
            'drawing.mimes' => self::MSG_FILE_TYPE,
            'drawing.max' => self::MSG_FILE_SIZE,
        ]);
    }

    /**
     * Validated data under the internal names used by CreateLeadFromSubmission.
     *
     * @return array<string, mixed>
     */
    public function leadData(): array
    {
        $v = $this->validated();
        $answers = $v['assistant_answers'] ?? null;
        if (is_string($answers)) {
            $answers = json_decode($answers, true);
        }

        return [
            'name' => $v['name'],
            'phone' => $v['phone'],
            'email' => $v['email'] ?? null,
            'location' => $v['location'],
            'project_type' => $v['projectType'],
            'plot_size' => $v['plotSize'] ?? null,
            'floors' => $v['floors'] ?? null,
            'construction_type' => $v['constructionType'] ?? null,
            'budget' => $v['budget'] ?? null,
            'start' => $v['start'] ?? null,
            'details' => $v['details'] ?? null,
            'source' => $v['source'] ?? LeadSource::EnquiryForm->value,
            'estimate_token' => $v['estimate_token'] ?? null,
            'assistant_answers' => is_array($answers) ? $answers : null,
            'email_estimate_copy' => in_array($v['email_estimate_copy'] ?? null, ['1', 'true', 1, true], true),
            'utm' => $this->decodedUtm(),
            'landing_page' => $v['landing_page'] ?? null,
            'referrer' => $v['referrer'] ?? null,
            'form_elapsed_ms' => $v['form_elapsed_ms'] ?? null,
            'company_website' => $v['company_website'] ?? null,
            'locale' => $v['locale'] ?? 'en',
        ];
    }
}
