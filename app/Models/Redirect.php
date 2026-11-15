<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/** Redirect manager (10.4). from_path is normalized; from_path_hash carries the unique index. */
class Redirect extends Model
{
    use LogsActivity;

    public const STATUS_CODES = [301, 302, 307, 308, 410];

    public const MAX_ROWS = 5000;

    public const CACHE_KEY = 'redirects:map';

    /** @var list<string> */
    protected $fillable = ['from_path', 'to_url', 'status_code', 'match_type', 'preserve_query', 'is_active', 'source', 'notes', 'created_by'];

    /** @var array<string, mixed> */
    protected $attributes = ['status_code' => 301, 'match_type' => 'exact', 'preserve_query' => true, 'is_active' => true, 'source' => 'manual', 'hits' => 0];

    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'preserve_query' => 'boolean',
            'is_active' => 'boolean',
            'hits' => 'integer',
            'last_hit_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Redirect $redirect): void {
            $redirect->from_path = self::normalize((string) $redirect->from_path);
            $redirect->from_path_hash = hash('sha256', $redirect->from_path);
            if (str_starts_with((string) $redirect->to_url, '/')) {
                $redirect->to_url = '/'.ltrim((string) $redirect->to_url, '/');
            }
        });
        static::saved(fn () => self::flushMap());
        static::deleted(fn () => self::flushMap());
    }

    /** Leading slash, no trailing slash, lowercase, no query or fragment. */
    public static function normalize(string $path): string
    {
        $path = (string) (parse_url($path, PHP_URL_PATH) ?? '');

        return '/'.trim(strtolower(rawurldecode($path)), '/');
    }

    /** Normalized path when to_url points at this site, else null (an external URL). */
    public static function localPath(string $toUrl): ?string
    {
        if (str_starts_with($toUrl, '/')) {
            return self::normalize($toUrl);
        }

        $host = parse_url($toUrl, PHP_URL_HOST);
        $own = array_filter([parse_url((string) config('app.url'), PHP_URL_HOST), parse_url((string) config('ss.public_site_url'), PHP_URL_HOST)]);

        return is_string($host) && in_array($host, $own, true) ? self::normalize($toUrl) : null;
    }

    /**
     * Validation of 10.4: no self-loop and no chain (the target must not itself redirect).
     * Returns an error message, or null when the redirect is fine.
     */
    public static function problem(string $from, string $to, ?int $ignoreId = null): ?string
    {
        $from = self::normalize($from);
        $target = self::localPath($to);

        if ($target !== null && $target === $from) {
            return 'A redirect cannot point to itself.';
        }

        if ($target !== null && self::query()->where('from_path_hash', hash('sha256', $target))->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            return 'The target itself redirects (a chain). Point this redirect at the final URL instead.';
        }

        if ($ignoreId === null && self::query()->count() >= self::MAX_ROWS) {
            return 'The redirect list is full ('.self::MAX_ROWS.' rows).';
        }

        return null;
    }

    public static function flushMap(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Active redirects keyed by from_path and split by match type (cached; flushed on every change).
     *
     * @return array{exact: array<string, array{id: int, to: string, code: int, query: bool}>, prefix: array<string, array{id: int, to: string, code: int, query: bool}>}
     */
    public static function map(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            $map = ['exact' => [], 'prefix' => []];
            foreach (self::query()->active()->get() as $r) {
                $map[$r->match_type === 'prefix' ? 'prefix' : 'exact'][$r->from_path] = [
                    'id' => (int) $r->id, 'to' => (string) $r->to_url, 'code' => (int) $r->status_code, 'query' => (bool) $r->preserve_query,
                ];
            }
            uksort($map['prefix'], fn (string $a, string $b): int => strlen($b) <=> strlen($a));

            return $map;
        });
    }

    /** @param Builder<self> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('seo')->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
