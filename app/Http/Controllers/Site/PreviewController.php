<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Cms\ContentOverlay;
use App\Cms\DraftableRegistry;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * GET /preview/{model}/{id} (signed, 30 min, carries the user). Renders the real page with the
 * record's pending changes (or all drafts) applied, a fixed "Preview: not published" banner and
 * X-Robots-Tag: noindex (6.2).
 */
class PreviewController extends Controller
{
    public function show(Request $request, string $model, int $id): Response
    {
        $class = DraftableRegistry::classFor($model);
        abort_if($class === null, 404);

        $user = User::query()->find((int) $request->query('user'));
        abort_if($user === null || ! $user->is_active, 403);

        $record = $class::query()->findOrFail($id);
        abort_unless($user->can('view', $record), 403);

        $overlay = $request->boolean('all') ? ContentOverlay::allDrafts() : ContentOverlay::forRecord($record);

        return response(HomeController::render($overlay, preview: true))
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store');
    }
}
