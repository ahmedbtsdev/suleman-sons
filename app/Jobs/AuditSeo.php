<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Seo\SeoAuditor;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** 10.8 "Re-audit all" (SEO overview): audits every public page on the queue; one run at a time. */
class AuditSeo implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $uniqueFor = 600;

    public int $timeout = 600;

    public function handle(SeoAuditor $auditor): void
    {
        $auditor->auditAll();
    }
}
