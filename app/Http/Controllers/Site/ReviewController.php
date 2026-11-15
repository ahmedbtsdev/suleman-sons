<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Actions\Reviews\SubmitReview;
use App\Cms\ContentOverlay;
use App\Cms\HomeViewModel;
use App\Http\Controllers\Controller;
use App\Models\ReviewRequest;
use App\Services\Seo\SeoResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * GET/POST /review/{token} (6.12, 10.3): the customer review form, in the site layout, always noindex.
 * The form posts here (CSRF-protected, works without JavaScript); POST /api/v1/reviews/{token} is the
 * same action for the API. Unknown, expired or used links show a friendly message.
 */
class ReviewController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        $review = ReviewRequest::findByToken($token);
        $state = $request->session()->get('review_submitted') === true ? 'thanks' : SubmitReview::state($review);

        return $this->page($state, $token, match ($state) {
            'ok', 'thanks' => 200,
            'invalid' => 404,
            default => 410,
        });
    }

    public function store(Request $request, string $token): RedirectResponse|Response
    {
        $review = ReviewRequest::findByToken($token);
        $state = SubmitReview::state($review);

        if ($state !== 'ok' || $review === null) {
            return $this->page($state, $token, $state === 'invalid' ? 404 : 410);
        }

        if (! SubmitReview::isBot($request->all())) {
            app(SubmitReview::class)->handle($review, $request->only(['display_name', 'city', 'body', 'rating', 'consent']), $request->ip());
        }

        return redirect()->route('site.review.show', ['token' => $token])->with('review_submitted', true);
    }

    private function page(string $state, string $token, int $status): Response
    {
        $locale = app()->getLocale();
        $meta = SeoResolver::for(null, $locale, ['title' => 'Write a review', 'description' => 'Share your experience of building with Suleman Sons.', 'path' => '/review', 'noindex' => true]);

        return response()->view('site.review', [
            'vm' => new HomeViewModel(ContentOverlay::none(), $locale),
            'meta' => $meta,
            'jsonLd' => null,
            'state' => $state,
            'token' => $token,
            'stateMessage' => SubmitReview::message($state),
        ], $status)->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
