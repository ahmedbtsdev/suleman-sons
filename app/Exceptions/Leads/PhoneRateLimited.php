<?php

declare(strict_types=1);

namespace App\Exceptions\Leads;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** 12.4: more than 3 submissions per normalized phone in an hour → 429 with the friendly message. */
final class PhoneRateLimited extends RuntimeException
{
    public const MESSAGE = 'We already have your enquiry; our team will contact you. For anything urgent, WhatsApp us.';

    public function __construct(public readonly int $retryAfter)
    {
        parent::__construct(self::MESSAGE);
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => self::MESSAGE,
            'retry_after' => $this->retryAfter,
        ], 429, ['Retry-After' => (string) $this->retryAfter]);
    }
}
