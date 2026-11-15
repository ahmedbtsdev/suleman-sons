<?php

declare(strict_types=1);

namespace App\Console\Commands\Quotations;

use App\Actions\Quotations\QuotationWorkflow;
use Illuminate\Console\Command;

/** 7.10 / 15.5: daily at 00:15, sent quotations past their valid_until date become expired. */
class ExpireQuotations extends Command
{
    protected $signature = 'quotations:expire';

    protected $description = 'Mark sent quotations whose validity date has passed as expired.';

    public function handle(QuotationWorkflow $workflow): int
    {
        $count = $workflow->expireDue();
        $this->info("Expired {$count} quotation(s).");

        return self::SUCCESS;
    }
}
