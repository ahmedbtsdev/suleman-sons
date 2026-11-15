<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Leads\CreateLeadFromSubmission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreCallbackRequest;
use Illuminate\Http\JsonResponse;

/** POST /api/v1/callbacks (12.6): a lead with source=callback. */
class CallbackController extends Controller
{
    public function store(StoreCallbackRequest $request, CreateLeadFromSubmission $action): JsonResponse
    {
        $reference = $action->handle($request->leadData(), CreateLeadFromSubmission::FORM_CALLBACK, $request);

        return response()->json(['ok' => true, 'reference' => $reference], 201)->header('Cache-Control', 'no-store');
    }
}
