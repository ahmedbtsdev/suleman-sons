<?php

declare(strict_types=1);

namespace App\Cms;

use App\Models;
use App\Models\Concerns\HasDraftsAndRevisions;
use Illuminate\Database\Eloquent\Model;

/** Every draftable model, by URL alias (preview route, scheduled publishing, revision pruning). */
final class DraftableRegistry
{
    /** @var array<string, class-string<Model>> */
    private const MODELS = [
        'page' => Models\Page::class,
        'page-section' => Models\PageSection::class,
        'service' => Models\Service::class,
        'construction-stage' => Models\ConstructionStage::class,
        'journey-chapter' => Models\JourneyChapter::class,
        'process-step' => Models\ProcessStep::class,
        'project' => Models\Project::class,
        'material-guide' => Models\MaterialGuide::class,
        'faq' => Models\Faq::class,
        'commitment' => Models\Commitment::class,
        'service-area' => Models\ServiceArea::class,
        'team-member' => Models\TeamMember::class,
        'assistant-question' => Models\AssistantQuestion::class,
        'navigation-item' => Models\NavigationItem::class,
        'post' => Models\Post::class, // Track J (optional blog): scheduling, revision pruning
    ];

    /** @return array<string, class-string<Model>> only classes that really use the trait */
    public static function all(): array
    {
        return array_filter(self::MODELS, fn (string $class): bool => class_exists($class)
            && in_array(HasDraftsAndRevisions::class, class_uses_recursive($class), true));
    }

    /** @return class-string<Model>|null */
    public static function classFor(string $alias): ?string
    {
        return self::all()[$alias] ?? null;
    }

    public static function aliasFor(Model|string $model): ?string
    {
        $class = is_string($model) ? $model : $model::class;
        $alias = array_search($class, self::all(), true);

        return $alias === false ? null : $alias;
    }
}
