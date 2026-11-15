<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Casts\LocalizedContent;
use App\Enums\ContentStatus;
use App\Models\ContentRevision;
use App\Models\User;
use App\Services\Content\ContentVersion;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Drafts, publishing, scheduling, revisions and preview overlay (BACKEND-PLAN 6.2).
 *
 * Table needs the draftable columns (App\Support\Database\DraftableColumns).
 *
 * pending_changes = ['attributes' => [column => complete new value], 'relations' => [relation => [ids]]]
 * Each stored attribute replaces the live column wholesale on publish (translatable/JSON columns
 * hold the whole {locale: value} map). Relations are synced wholesale.
 *
 * Public API (also for track B / ConstructionStage):
 *   scopePublished(), isLive(), hasPendingChanges(), saveDraft(array $data, ?User $by, array $relations = []),
 *   publish(?User $by = null, string $event = 'published', ?string $note = null): ContentRevision,
 *   schedule(CarbonInterface $at, ?User $by = null), discardDraft(), restoreRevision(ContentRevision $r, ?User $by = null),
 *   withPendingChanges(): static (preview overlay clone), pendingRelationIds(string $relation): ?array,
 *   snapshot(): array, revisions(): MorphMany, draftableRelations(): array<string form key, string relation>.
 *
 * @property ContentStatus $status
 * @property Carbon|null $published_at
 * @property CarbonInterface|null $publish_at
 * @property array<string, mixed>|null $pending_changes
 * @property int|null $pending_changes_by
 * @property Carbon|null $pending_changes_at
 *
 * @mixin Model
 */
trait HasDraftsAndRevisions
{
    /** @var list<string> Columns never covered by drafts. */
    public static array $draftMetaColumns = [
        'id', 'status', 'published_at', 'publish_at', 'pending_changes', 'pending_changes_by', 'pending_changes_at',
        'created_at', 'updated_at', 'deleted_at',
    ];

    /** @var array<string, list<int>>|null relation overlay for preview clones */
    public ?array $previewRelationIds = null;

    public static function bootHasDraftsAndRevisions(): void
    {
        static::creating(function (Model $model): void {
            if (blank($model->getAttribute('status'))) {
                $model->setAttribute('status', ContentStatus::Draft);
            }
        });
    }

    public function initializeHasDraftsAndRevisions(): void
    {
        $this->mergeCasts([
            'status' => ContentStatus::class,
            'published_at' => 'datetime',
            'publish_at' => 'datetime',
            'pending_changes' => 'array',
            'pending_changes_at' => 'datetime',
        ]);
    }

    /**
     * BelongsToMany relations covered by drafts: form data key => relation name.
     *
     * @return array<string, string>
     */
    public function draftableRelations(): array
    {
        return [];
    }

    /** @param Builder<static> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where($this->getTable().'.status', ContentStatus::Published->value);
    }

    /** @return MorphMany<ContentRevision, $this> */
    public function revisions(): MorphMany
    {
        return $this->morphMany(ContentRevision::class, 'revisionable')->orderByDesc('version');
    }

    public function isLive(): bool
    {
        return $this->status === ContentStatus::Published;
    }

    public function hasPendingChanges(): bool
    {
        $p = $this->pending_changes;

        return is_array($p) && (($p['attributes'] ?? []) !== [] || ($p['relations'] ?? []) !== []);
    }

    /**
     * "Save draft". On a live record the changed attributes go to pending_changes (the public site
     * does not change); on a draft/scheduled record the live columns hold the draft.
     *
     * @param  array<string, mixed>  $data  attribute values as a form would set them
     * @param  array<string, list<int>>  $relations  relation name => ids
     */
    public function saveDraft(array $data, ?User $by = null, array $relations = []): void
    {
        $data = array_diff_key($data, array_flip(static::$draftMetaColumns));

        if (! $this->isLive()) {
            DB::transaction(function () use ($data, $relations): void {
                $this->fill($data);
                $this->save();
                foreach ($relations as $relation => $ids) {
                    $this->{$relation}()->sync($ids);
                }
            });

            return;
        }

        $clone = clone $this;
        $clone->fill($data);

        $attributes = [];
        foreach ($clone->getDirty() as $key => $raw) {
            if (! in_array($key, static::$draftMetaColumns, true)) {
                $attributes[$key] = $this->decodeForPending($key, $raw);
            }
        }

        $changedRelations = [];
        foreach ($relations as $relation => $ids) {
            $ids = array_values(array_map('intval', $ids));
            sort($ids);
            if ($ids !== $this->liveRelationIds($relation)) {
                $changedRelations[$relation] = $ids;
            }
        }

        $this->pending_changes = ($attributes === [] && $changedRelations === [])
            ? null
            : ['attributes' => $attributes, 'relations' => $changedRelations];
        $this->pending_changes_by = $this->pending_changes === null ? null : $by?->getKey();
        $this->pending_changes_at = $this->pending_changes === null ? null : now();
        $this->save();
    }

    /** Publishes the record (merging pending changes), writes a revision and bumps the content version. */
    public function publish(?User $by = null, string $event = 'published', ?string $note = null): ContentRevision
    {
        $revision = DB::transaction(function () use ($by, $event, $note): ContentRevision {
            $pending = $this->pending_changes ?? [];

            if (($pending['attributes'] ?? []) !== []) {
                $raw = [];
                foreach ($pending['attributes'] as $key => $value) {
                    $raw[$key] = $this->encodeFromPending($key, $value);
                }
                $this->setRawAttributes(array_merge($this->getAttributes(), $raw));
            }

            foreach ($pending['relations'] ?? [] as $relation => $ids) {
                $this->{$relation}()->sync($ids);
            }

            $this->status = ContentStatus::Published;
            $this->published_at = now();
            $this->publish_at = null;
            $this->pending_changes = null;
            $this->pending_changes_by = null;
            $this->pending_changes_at = null;
            $this->save();

            $version = (int) $this->revisions()->max('version') + 1;
            $revision = $this->revisions()->create([
                'version' => $version,
                'event' => $event,
                'data' => $this->snapshot(),
                'note' => $note,
                'user_id' => $by?->getKey(),
            ]);

            $this->pruneRevisions();

            return $revision;
        });

        ContentVersion::bump();

        return $revision;
    }

    /** "Schedule": drafts become scheduled; live records keep their pending changes with publish_at. */
    public function schedule(CarbonInterface $at, ?User $by = null): void
    {
        $this->publish_at = $at;

        if (! $this->isLive()) {
            $this->status = ContentStatus::Scheduled;
        }

        $this->save();
    }

    public function discardDraft(): void
    {
        $this->pending_changes = null;
        $this->pending_changes_by = null;
        $this->pending_changes_at = null;
        $this->save();
    }

    /** "Restore to draft": copies a snapshot into pending_changes. Never publishes. */
    public function restoreRevision(ContentRevision $revision, ?User $by = null): void
    {
        $snapshot = $revision->data;
        $attributes = [];

        foreach ($snapshot['attributes'] ?? [] as $key => $value) {
            if (in_array($key, static::$draftMetaColumns, true) || ! array_key_exists($key, $this->getAttributes())) {
                continue;
            }

            $live = $this->decodeForPending($key, $this->getAttributes()[$key]);
            if ($live != $value) {
                $attributes[$key] = $value;
            }
        }

        $relations = [];
        foreach ($snapshot['relations'] ?? [] as $relation => $ids) {
            if ($ids !== $this->liveRelationIds($relation)) {
                $relations[$relation] = $ids;
            }
        }

        $this->pending_changes = ($attributes === [] && $relations === []) ? null : ['attributes' => $attributes, 'relations' => $relations];
        $this->pending_changes_by = $by?->getKey();
        $this->pending_changes_at = now();
        $this->save();

        activity('content')->performedOn($this)->causedBy($by)->event('restored')
            ->withProperties(['version' => $revision->version])->log('Revision restored to draft');
    }

    /** A non-persisted clone with the pending changes applied (preview, edit form). */
    public function withPendingChanges(): static
    {
        $clone = clone $this;
        $pending = $this->pending_changes ?? [];

        foreach ($pending['attributes'] ?? [] as $key => $value) {
            $clone->setRawAttributes(array_merge($clone->getAttributes(), [$key => $this->encodeFromPending($key, $value)]));
        }

        $clone->previewRelationIds = $pending['relations'] ?? [];

        return $clone;
    }

    /** @return list<int>|null ids from the preview overlay, null when the live relation applies */
    public function pendingRelationIds(string $relation): ?array
    {
        return $this->previewRelationIds[$relation] ?? null;
    }

    /** @return array{attributes: array<string, mixed>, relations: array<string, list<int>>} */
    public function snapshot(): array
    {
        $attributes = [];
        foreach ($this->getAttributes() as $key => $raw) {
            if (! in_array($key, static::$draftMetaColumns, true)) {
                $attributes[$key] = $this->decodeForPending($key, $raw);
            }
        }

        $relations = [];
        foreach (array_unique(array_values($this->draftableRelations())) as $relation) {
            $relations[$relation] = $this->liveRelationIds($relation);
        }

        return ['attributes' => $attributes, 'relations' => $relations];
    }

    /** @return list<int> */
    public function liveRelationIds(string $relation): array
    {
        if (! $this->exists) {
            return [];
        }

        $ids = $this->{$relation}()->pluck($this->{$relation}()->getRelated()->getQualifiedKeyName())->map(fn ($id) => (int) $id)->all();
        sort($ids);

        return $ids;
    }

    protected function pruneRevisions(): void
    {
        $keepFrom = $this->revisions()->skip(ContentRevision::KEEP)->take(1)->value('version');

        if ($keepFrom !== null) {
            ContentRevision::query()
                ->where('revisionable_type', $this->getMorphClass())
                ->where('revisionable_id', $this->getKey())
                ->where('version', '<=', $keepFrom)
                ->delete();
        }
    }

    protected function isJsonDraftAttribute(string $key): bool
    {
        if (method_exists($this, 'isTranslatableAttribute') && $this->isTranslatableAttribute($key)) {
            return true;
        }

        $cast = $this->getCasts()[$key] ?? null;

        return in_array($cast, ['array', 'json', 'object', 'collection', LocalizedContent::class], true);
    }

    protected function decodeForPending(string $key, mixed $raw): mixed
    {
        if (is_string($raw) && $this->isJsonDraftAttribute($key)) {
            $decoded = json_decode($raw, true);

            return json_last_error() === JSON_ERROR_NONE ? $decoded : $raw;
        }

        if ($raw instanceof \BackedEnum) {
            return $raw->value;
        }

        if ($raw instanceof \DateTimeInterface) {
            return $raw->format('Y-m-d H:i:s');
        }

        return $raw;
    }

    protected function encodeFromPending(string $key, mixed $value): mixed
    {
        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return $value;
    }
}
