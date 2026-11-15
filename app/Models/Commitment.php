<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\ContentModel;
use Illuminate\Database\Eloquent\Model;

/** Company commitments signed "Suleman Sons" (6.11). Not customer reviews (rule 5). */
class Commitment extends Model
{
    use ContentModel;

    /** @var list<string> */
    public array $translatable = ['title', 'quote', 'signature'];

    /** @var list<string> */
    protected $fillable = ['title', 'quote', 'signature', 'sort', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort' => 'integer'];
    }
}
