<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Every outgoing email attempt (14.6). */
class EmailLog extends Model
{
    /** @var list<string> */
    protected $fillable = ['template_key', 'to_address', 'subject', 'status', 'error', 'related_type', 'related_id', 'sent_at'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }

    /** @return MorphTo<Model, $this> */
    public function related(): MorphTo
    {
        return $this->morphTo();
    }
}
