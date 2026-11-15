<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\ContentModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** FAQs (6.11). `answer` is sanitized HTML (links allowed). */
class Faq extends Model
{
    use ContentModel;
    use SoftDeletes;

    /** @var list<string> */
    public array $translatable = ['question', 'answer'];

    /** @var list<string> */
    protected $fillable = ['number_label', 'question', 'answer', 'group', 'column', 'show_on_home', 'sort'];

    protected function casts(): array
    {
        return ['show_on_home' => 'boolean', 'column' => 'integer', 'sort' => 'integer'];
    }
}
