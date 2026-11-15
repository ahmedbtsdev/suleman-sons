<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Permission naming used across the app (BACKEND-PLAN 5.2).
 *
 * Resource/page permissions follow Filament Shield's configured format
 * (config/filament-shield.php: case "pascal", separator ":"), e.g. "ViewAny:User",
 * "Update:Service", "View:ManageMailSettings". Custom permissions keep the plan's
 * snake_case names (format_custom_permission_keys = false).
 */
final class Permissions
{
    /** Full resource abilities ("F" in the 5.2 matrix). */
    public const FULL = [
        'viewAny', 'view', 'create', 'update', 'delete', 'deleteAny', 'restore', 'restoreAny',
        'forceDelete', 'forceDeleteAny', 'replicate', 'reorder',
    ];

    /** Read abilities ("R"). */
    public const READ = ['viewAny', 'view'];

    /** Draft-only edit ("D"): create/update/reorder, never delete; publishing needs publish_content. */
    public const DRAFT = ['viewAny', 'view', 'create', 'update', 'reorder', 'replicate'];

    /** Custom permissions (5.2 implementation step 2). */
    public const CUSTOM = [
        'assign_lead', 'export_leads', 'merge_leads', 'view_lead_pii_unmasked', 'publish_content',
        'verify_review', 'approve_review', 'publish_rate_version', 'verify_rate_version', 'send_quotation',
        'invite_user', 'run_backup', 'download_backup', 'manage_mail_settings', 'export_static_site',
    ];

    public static function key(string $affix, string $subject): string
    {
        return Str::studly($affix).':'.$subject;
    }

    /**
     * @param  list<string>  $affixes
     * @return list<string>
     */
    public static function resource(string $subject, array $affixes): array
    {
        return array_map(fn (string $a): string => self::key($a, $subject), $affixes);
    }

    /** Permission for a Filament page (Shield pages prefix "view", subject = class basename). */
    public static function page(string $pageBasename): string
    {
        return self::key('view', $pageBasename);
    }
}
