<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\ContentModel;
use Illuminate\Database\Eloquent\Model;

/** Service areas (6.11). Only Gujranwala (base) is seeded. */
class ServiceArea extends Model
{
    use ContentModel;

    public const STATUSES = ['base' => 'Base', 'served' => 'Served', 'on_request' => 'On request'];

    /** @var list<string> */
    public array $translatable = ['note'];

    /** @var list<string> */
    protected $fillable = ['city', 'region', 'area_status', 'note', 'sort'];

    protected function casts(): array
    {
        return ['sort' => 'integer'];
    }
}
