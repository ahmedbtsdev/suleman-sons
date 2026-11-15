<?php

declare(strict_types=1);

namespace App\Http\Controllers\Leads;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * 8.4: lead attachments live on the private disk. The only way to read one is this route: staff auth,
 * LeadPolicy::view, streamed, and logged (activity "export").
 */
class LeadAttachmentController extends Controller
{
    public function download(Request $request, Lead $lead, Media $media): StreamedResponse
    {
        Gate::authorize('view', $lead);

        abort_unless(
            $media->model_type === $lead->getMorphClass()
                && (int) $media->model_id === (int) $lead->getKey()
                && $media->collection_name === Lead::DRAWINGS,
            404,
        );

        activity('export')->performedOn($lead)->causedBy($request->user())->event('attachment_downloaded')
            ->withProperties(['media_id' => $media->getKey(), 'file' => $media->file_name])
            ->log("Downloaded attachment of {$lead->reference}");

        return $media->toResponse($request);
    }
}
