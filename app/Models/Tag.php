<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/** Free lead tag (8.4), created on type. */
class Tag extends Model
{
    /** @var list<string> */
    protected $fillable = ['name', 'slug', 'color'];

    protected static function booted(): void
    {
        static::saving(function (Tag $tag): void {
            if (blank($tag->slug)) {
                $tag->slug = Str::slug((string) $tag->name) ?: Str::lower(Str::random(8));
            }
        });
    }

    public static function findOrCreateByName(string $name): self
    {
        $name = trim($name);
        $slug = Str::slug($name) ?: Str::lower(Str::random(8));

        return self::query()->firstOrCreate(['slug' => $slug], ['name' => $name]);
    }

    /** @return BelongsToMany<Lead, $this> */
    public function leads(): BelongsToMany
    {
        return $this->belongsToMany(Lead::class, 'lead_tag');
    }
}
