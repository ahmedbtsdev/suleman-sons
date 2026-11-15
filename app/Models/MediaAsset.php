<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

/**
 * One file per asset (6.4). Every image on the site is referenced by media_asset_id, so the
 * alt text and credit live in one place; placements may carry an alt override.
 *
 * @property int $id
 * @property string $title
 * @property bool $is_decorative
 * @property int $focal_x
 * @property int $focal_y
 * @property ?int $width
 * @property ?int $height
 */
class MediaAsset extends Model implements HasMedia
{
    use HasFactory;
    use HasTranslations;
    use InteractsWithMedia;
    use LogsActivity;
    use SoftDeletes;

    public const COLLECTION = 'file';

    /** Responsive WebP widths (6.4). */
    public const WIDTHS = ['thumb' => 400, 'sm' => 640, 'md' => 960, 'lg' => 1280, 'xl' => 1600];

    public const LICENSES = ['own' => 'Own', 'unsplash' => 'Unsplash', 'licensed' => 'Licensed', 'other' => 'Other'];

    public const FOLDERS = ['site' => 'Site', 'projects' => 'Projects', 'brand' => 'Brand', 'blog' => 'Blog'];

    /** @var list<string> */
    public array $translatable = ['alt', 'caption'];

    /** @var list<string> */
    protected $fillable = [
        'title', 'alt', 'caption', 'is_decorative', 'credit_name', 'credit_url', 'license', 'source_url',
        'focal_x', 'focal_y', 'width', 'height', 'folder', 'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'is_decorative' => 'boolean',
            'focal_x' => 'integer',
            'focal_y' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::COLLECTION)
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/avif']); // Responsive images are covered by the WebP width conversions (thumb..xl); spatie's responsive generator fails on Windows file locks (BUILD-NOTES-A).
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (self::WIDTHS as $name => $width) {
            $this->addMediaConversion($name)
                ->fit(Fit::Max, $width, $width * 4)
                ->format('webp')
                ->quality(80)
                ->performOnCollections(self::COLLECTION);
        }

        $this->addMediaConversion('og')
            ->fit(Fit::Crop, 1200, 630)
            ->quality(85)
            ->performOnCollections(self::COLLECTION);
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function file(): ?Media
    {
        return $this->getFirstMedia(self::COLLECTION);
    }

    /** Original file URL (relative to the site, so it works on any host). */
    public function url(string $conversion = ''): string
    {
        $media = $this->file();

        if ($media === null) {
            return '';
        }

        if ($conversion !== '' && $media->hasGeneratedConversion($conversion)) {
            return $media->getUrl($conversion);
        }

        return $media->getUrl();
    }

    /** WebP srcset from the generated width conversions ("" when none are generated yet). */
    public function webpSrcset(): string
    {
        $media = $this->file();

        if ($media === null) {
            return '';
        }

        $parts = [];
        foreach (self::WIDTHS as $name => $width) {
            if ($media->hasGeneratedConversion($name)) {
                $w = $this->width !== null ? min($width, $this->width) : $width;
                $parts[$w] = $media->getUrl($name).' '.$w.'w';
            }
        }

        return implode(', ', array_values($parts));
    }

    public function altText(?string $override = null, ?string $locale = null): string
    {
        if ($this->is_decorative) {
            return '';
        }

        if ($override !== null && $override !== '') {
            return $override;
        }

        return (string) $this->getTranslation('alt', $locale ?? app()->getLocale());
    }

    public function isMissingAlt(): bool
    {
        return ! $this->is_decorative && blank($this->getTranslation('alt', 'en', false));
    }

    /** @param Builder<self> $query */
    public function scopeMissingAlt(Builder $query): void
    {
        $query->where('is_decorative', false)
            ->where(fn (Builder $q) => $q->whereNull('alt')->orWhere('alt', '{}')->orWhere('alt', 'like', '%"en":""%')->orWhere('alt', 'not like', '%"en"%'));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('media')->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
