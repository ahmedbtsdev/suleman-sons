<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\TrackingEventType;
use App\Http\Controllers\Controller;
use App\Models\TrackingEvent;
use App\Services\Spam\IpHasher;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/**
 * POST /api/v1/track (12.6): a beacon → 204. Beacons arrive as text/plain JSON from
 * navigator.sendBeacon, so the body is parsed by hand. Unknown events are dropped silently (still 204):
 * tracking never produces errors in the browser.
 */
class TrackController extends Controller
{
    public function store(Request $request): Response
    {
        $data = $request->all();
        if ($data === [] && $request->getContent() !== '') {
            $decoded = json_decode($request->getContent(), true);
            $data = is_array($decoded) ? $decoded : [];
        }

        $event = is_string($data['event'] ?? null) ? $data['event'] : '';
        if (! in_array($event, TrackingEventType::values(), true)) {
            return response()->noContent();
        }

        $utm = $data['utm'] ?? null;
        if (is_string($utm)) {
            $utm = json_decode($utm, true);
        }

        TrackingEvent::query()->create([
            'event' => $event,
            'target' => self::str($data['target'] ?? null, 120),
            'page_path' => self::str($data['page'] ?? ($data['page_path'] ?? null), 255),
            'session_id' => self::str($data['session_id'] ?? null, 64),
            'utm' => is_array($utm) ? array_slice(array_filter($utm, fn ($v) => is_scalar($v)), 0, 20, true) : null,
            'referrer' => self::str($data['referrer'] ?? null, 500),
            'ip_hash' => IpHasher::hash((string) $request->ip()),
            'user_agent' => self::str($request->userAgent(), 255),
        ]);

        return response()->noContent()->header('Cache-Control', 'no-store');
    }

    private static function str(mixed $value, int $max): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }
        $value = trim((string) $value);

        return $value === '' ? null : Str::limit($value, $max, '');
    }
}
