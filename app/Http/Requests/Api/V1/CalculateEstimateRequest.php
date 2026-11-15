<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1;

use App\Estimator\Contracts\EstimatorConfig;
use App\Estimator\EstimateInput;
use Illuminate\Foundation\Http\FormRequest;

/** 7.4 contract (shared with the admin test calculator) plus estimate_token and utm (12.6). */
class CalculateEstimateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $package = $this->input('package');

        return array_merge(EstimateInput::rules(app(EstimatorConfig::class), is_string($package) ? $package : null), [
            'estimate_token' => ['nullable', 'string', 'uuid'],
            'utm' => ['nullable', 'array'],
            'utm.*' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
