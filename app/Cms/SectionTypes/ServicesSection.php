<?php

declare(strict_types=1);

namespace App\Cms\SectionTypes;

/** SS-03 Construction services (A.4). Items come from the services table. */
class ServicesSection extends BaseSectionType
{
    public static function key(): string
    {
        return 'services';
    }

    protected static function fields(): array
    {
        return ['heading' => 'text', 'lede' => 'textarea'];
    }

    public static function defaults(): array
    {
        return [
            'heading' => 'Seven services, one team, from plot to handover',
            'lede' => 'Choose the work you need. Each service below lists exactly what it covers, so you can see where red structure ends, where grey structure takes over and where complete construction begins.',
        ];
    }
}
