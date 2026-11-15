<?php

declare(strict_types=1);

namespace App\Http\Controllers\Ops;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** 13.6: ZIP of the last static export (export_static_site), logged to activity('export'). */
class StaticExportDownloadController
{
    public function __invoke(Request $request): BinaryFileResponse
    {
        abort_unless($request->user()?->can('export_static_site'), 403);

        $zip = (string) config('ss.static_export.zip_path');
        abort_unless(is_file($zip), 404);

        activity('export')
            ->causedBy($request->user())
            ->withProperties(['file' => basename($zip), 'bytes' => (int) filesize($zip)])
            ->log('Static export downloaded');

        return response()->download($zip, 'static-site-'.date('Ymd-Hi', (int) filemtime($zip)).'.zip', ['Content-Type' => 'application/zip']);
    }
}
