<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\EstimateSource;
use App\Estimator\Contracts\EstimatorConfig;
use App\Estimator\EstimateInput;
use App\Estimator\EstimatorEngine;
use App\Estimator\Exceptions\InvalidEstimateInput;
use App\Http\Controllers\Api\V1\Concerns\ResolvesLocale;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CalculateEstimateRequest;
use App\Models\Estimate;
use App\Services\Estimator\EstimateRecorder;
use App\Services\Estimator\PublicEstimatorConfig;
use App\Services\Spam\IpHasher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** 12.2: GET /estimator/config and POST /estimator/calculate (server-side truth, 0.1 rule 6). */
class EstimatorController extends Controller
{
    use ResolvesLocale;

    public function config(Request $request, PublicEstimatorConfig $config): JsonResponse
    {
        return response()->json($config->build($this->locale($request)));
    }

    public function calculate(CalculateEstimateRequest $request, EstimatorEngine $engine, EstimateRecorder $recorder, EstimatorConfig $config): JsonResponse
    {
        $validated = $request->validated();
        $input = EstimateInput::fromArray($validated);

        try {
            $result = $engine->calculate($input);
        } catch (InvalidEstimateInput $e) {
            throw ValidationException::withMessages([$e->field => [$e->getMessage()]]);
        }

        $visible = $result->pricesVisible($config->showPrices());

        // The token only continues a public, not-yet-linked estimate; anything else starts a new row.
        $token = $validated['estimate_token'] ?? null;
        if ($token !== null && ! Estimate::query()->where('token', $token)
            ->where('source', EstimateSource::Public->value)->whereNull('lead_id')->exists()) {
            $token = null;
        }

        $estimate = $recorder->save($input, $result, EstimateSource::Public, $visible, $token, [
            'ip_hash' => IpHasher::hash((string) $request->ip()),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            'utm' => $validated['utm'] ?? null,
        ]);

        Log::channel('estimator')->info('calculate', [
            'reference' => $estimate->reference,
            'input_hash' => hash('sha256', (string) json_encode($input->toArray())),
            'rate_version' => $result->rateVersionCode,
            'priced' => $result->priced,
            'partial' => $result->partial,
            'unpriced_reason' => $result->unpricedReason,
            'total' => [$result->totalMin, $result->totalMax],
            'prices_visible' => $visible,
        ]);

        return response()->json(array_merge([
            'estimate_token' => $estimate->token,
            'reference' => $estimate->reference,
        ], $result->toPublicArray($config, $visible)))->header('Cache-Control', 'no-store');
    }
}
