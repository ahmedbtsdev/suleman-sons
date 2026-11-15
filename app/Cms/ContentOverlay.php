<?php

declare(strict_types=1);

namespace App\Cms;

use App\Enums\ContentStatus;
use App\Models\Concerns\HasDraftsAndRevisions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Preview overlay (6.2): renders the real page with one record's pending changes (and that record
 * even when it is a draft), or with every pending change and every draft ("Preview all my drafts").
 * Without an overlay only published content is ever loaded.
 */
final class ContentOverlay
{
    private function __construct(
        private readonly ?string $class = null,
        private readonly ?int $id = null,
        private readonly bool $all = false,
    ) {}

    public static function none(): self
    {
        return new self;
    }

    public static function forRecord(Model $model): self
    {
        return new self($model::class, (int) $model->getKey());
    }

    public static function allDrafts(): self
    {
        return new self(all: true);
    }

    public function active(): bool
    {
        return $this->all || $this->class !== null;
    }

    public function applies(Model $model): bool
    {
        return $this->all || ($model::class === $this->class && (int) $model->getKey() === $this->id);
    }

    /**
     * Loads items of a content model: published only, or with the overlay applied.
     *
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $class
     * @param  (callable(Builder<TModel>): mixed)|null  $scope
     * @return Collection<int, TModel>
     */
    public function items(string $class, ?callable $scope = null): Collection
    {
        $query = $class::query();
        if ($scope !== null) {
            $scope($query);
        }

        $draftable = in_array(HasDraftsAndRevisions::class, class_uses_recursive($class), true);

        if (! $draftable) {
            return $query->get();
        }

        if (! $this->active()) {
            return $query->published()->get();
        }

        $table = (new $class)->getTable();
        $query->where(function (Builder $q) use ($class, $table): void {
            $q->where($table.'.status', ContentStatus::Published->value);

            if ($this->all) {
                $q->orWhereIn($table.'.status', [ContentStatus::Draft->value, ContentStatus::Scheduled->value]);
            } elseif ($this->class === $class) {
                $q->orWhere($table.'.id', $this->id);
            }
        });

        return $query->get()
            ->map(fn (Model $m): Model => ($this->applies($m) && method_exists($m, 'withPendingChanges')) ? $m->withPendingChanges() : $m)
            ->sortBy(fn (Model $m): array => [(int) ($m->getAttribute('sort') ?? 0), (int) $m->getKey()])
            ->values();
    }
}
