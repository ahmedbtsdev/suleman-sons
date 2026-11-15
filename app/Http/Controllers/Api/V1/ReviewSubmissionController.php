<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Actions\Reviews\SubmitReview;
use App\Http\Controllers\Controller;
use App\Models\ReviewRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /api/v1/reviews/{token} (6.12): JSON twin of the /review/{token} form. 201 on success (also for
 * a filled honeypot, with the same body, and nothing stored), 422 with the field messages, 404 for an
 * unknown link and 410 for an expired or used one.
 */
class ReviewSubmissionController extends Controller
{
    public function store(Request $request, string $token): JsonResponse
    {
        $review = ReviewRequest::findByToken($token);
        $state = SubmitReview::state($review);

        if ($state !== 'ok' || $review === null) {
            return response()->json(['message' => SubmitReview::message($state)], $state === 'invalid' ? 404 : 410);
        }

        if (! SubmitReview::isBot($request->all())) {
            app(SubmitReview::class)->handle($review, $request->only(['display_name', 'city', 'body', 'rating', 'consent']), $request->ip());
        }

        return response()->json(['message' => SubmitReview::THANK_YOU, 'status' => 'pending'], 201);
    }
}
