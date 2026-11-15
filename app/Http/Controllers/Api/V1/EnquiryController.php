<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Leads\CreateLeadFromSubmission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreEnquiryRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;

/**
 * POST /api/v1/enquiries (12.6). A new lead, a repeat submission, a honeypot hit and a too-fast
 * submission all answer the same 201 with a fresh SS-L-YYYY-NNNNN reference (8.5, 8.8).
 */
class EnquiryController extends Controller
{
    public const MESSAGE = 'Thank you. Your enquiry has reached Suleman Sons. Our team will review your project details and contact you to arrange a consultation.';

    public function store(StoreEnquiryRequest $request, CreateLeadFromSubmission $action): JsonResponse
    {
        $drawing = $request->file('drawing');

        $reference = $action->handle(
            $request->leadData(),
            CreateLeadFromSubmission::FORM_ENQUIRY,
            $request,
            $drawing instanceof UploadedFile ? $drawing : null,
        );

        return response()->json([
            'ok' => true,
            'reference' => $reference,
            'message' => self::MESSAGE,
        ], 201)->header('Cache-Control', 'no-store');
    }
}
