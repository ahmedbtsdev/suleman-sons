<?php

declare(strict_types=1);

use Tests\Unit\Estimator\Support\DbFixture;

/*
 * Test 18 (BACKEND-PLAN 16.2): role x resource index URL -> 200/403, mirroring the 5.2 matrix.
 * Each milestone adds its resources' rows here.
 */

const PERMISSION_MATRIX = [
    // resource index path => [super_admin, admin, content_editor, sales, viewer]
    '/admin/users' => [200, 200, 403, 403, 403],
    '/admin/shield/roles' => [200, 403, 403, 403, 403],
    // M3: media and settings
    '/admin/media-assets' => [200, 200, 200, 200, 200],
    '/admin/settings/manage-general-settings' => [200, 200, 403, 403, 403],
    '/admin/settings/manage-contact-settings' => [200, 200, 403, 403, 403],
    '/admin/settings/manage-social-settings' => [200, 200, 200, 403, 403],
    '/admin/settings/manage-branding-settings' => [200, 200, 200, 403, 403],
    '/admin/settings/manage-mail-settings' => [200, 200, 403, 403, 403],
    '/admin/settings/manage-notification-settings' => [200, 200, 403, 403, 403],
    '/admin/settings/manage-analytics-settings' => [200, 200, 403, 403, 403],
    '/admin/settings/manage-estimator-settings' => [200, 200, 403, 403, 403],
    '/admin/settings/manage-lead-settings' => [200, 200, 403, 403, 403],
    '/admin/settings/manage-maintenance-settings' => [200, 200, 403, 403, 403],
    '/admin/settings/manage-quotation-settings' => [200, 200, 403, 403, 403],
    '/admin/settings/manage-seo-settings' => [200, 200, 200, 403, 403],
    // M4: content resources (F, F, D, R, R)
    '/admin/pages' => [200, 200, 200, 200, 200],
    '/admin/page-sections' => [200, 200, 200, 200, 200],
    '/admin/services' => [200, 200, 200, 200, 200],
    '/admin/construction-stages' => [200, 200, 200, 200, 200],
    '/admin/journey-chapters' => [200, 200, 200, 200, 200],
    '/admin/process-steps' => [200, 200, 200, 200, 200],
    '/admin/project-categories' => [200, 200, 200, 200, 200],
    '/admin/projects' => [200, 200, 200, 200, 200],
    '/admin/material-guides' => [200, 200, 200, 200, 200],
    '/admin/faqs' => [200, 200, 200, 200, 200],
    '/admin/commitments' => [200, 200, 200, 200, 200],
    '/admin/service-areas' => [200, 200, 200, 200, 200],
    '/admin/team-members' => [200, 200, 200, 200, 200],
    '/admin/assistant-questions' => [200, 200, 200, 200, 200],
    '/admin/navigation-items' => [200, 200, 200, 200, 200],
    '/admin/services/create' => [200, 200, 200, 403, 403],
    // M6–M8 (track C): leads and estimator
    '/admin/leads' => [200, 200, 403, 200, 200],
    '/admin/leads/create' => [200, 200, 403, 200, 403],
    '/admin/follow-ups' => [200, 200, 403, 200, 200],
    '/admin/estimates' => [200, 200, 403, 200, 200],
    '/admin/tracking-events' => [200, 200, 403, 200, 200],
    '/admin/estimator/project-packages' => [200, 200, 403, 200, 403],
    '/admin/estimator/quality-tiers' => [200, 200, 403, 200, 403],
    '/admin/estimator/addons' => [200, 200, 403, 200, 403],
    '/admin/estimator/plot-presets' => [200, 200, 403, 200, 403],
    '/admin/estimator/marla-standards' => [200, 200, 403, 200, 403],
    '/admin/estimator/estimate-locations' => [200, 200, 403, 200, 403],
    '/admin/estimator/materials' => [200, 200, 403, 200, 403],
    '/admin/estimator/rate-versions' => [200, 200, 403, 200, 403],
    '/admin/estimator/rate-versions/create' => [200, 200, 403, 403, 403],
    '/admin/estimator/test-calculator' => [200, 200, 403, 200, 403],
    // Phase 2, track G: quotations (F, F, –, F, R), email templates (F, F, copy only, –, –), notification rules (F, F, –, –, –)
    '/admin/quotations' => [200, 200, 403, 200, 200],
    '/admin/quotations/create' => [200, 200, 403, 200, 403],
    '/admin/settings/email-templates' => [200, 200, 200, 403, 403],
    '/admin/settings/notification-rules' => [200, 200, 403, 403, 403],
    // Phase 2, track H: SEO (F, F, F, –, R) and reviews (F, F, R, create pending, R)
    '/admin/redirects' => [200, 200, 200, 403, 200],
    '/admin/not-found-logs' => [200, 200, 200, 403, 200],
    '/admin/seo-overview' => [200, 200, 200, 403, 200],
    '/admin/reviews' => [200, 200, 200, 200, 200],
    '/admin/reviews/create' => [200, 200, 403, 200, 403],
    // Phase 2, track I: Kanban lead board (same access as LeadResource: F, F, –, F scoped, R masked/read-only)
    '/admin/lead-board' => [200, 200, 403, 200, 200],
    // Phase 2, track J: static export (export_static_site: super_admin, admin) and the optional blog (content row F, F, D, R, R)
    '/admin/static-export' => [200, 200, 403, 403, 403],
    '/admin/posts' => [200, 200, 200, 200, 200],
    '/admin/posts/create' => [200, 200, 200, 403, 403],
    '/admin/post-categories' => [200, 200, 200, 200, 200],
    '/admin/post-categories/create' => [200, 200, 200, 403, 403],
];

const MATRIX_ROLES = ['super_admin', 'admin', 'content_editor', 'sales', 'viewer'];

dataset('permission_matrix', function (): array {
    $cases = [];

    foreach (PERMISSION_MATRIX as $path => $statuses) {
        foreach (MATRIX_ROLES as $i => $role) {
            $cases["{$role} {$path}"] = [$path, $role, $statuses[$i]];
        }
    }

    return $cases;
});

it('enforces the 5.2 permission matrix on resource index pages', function (string $path, string $role, int $status): void {
    if (str_starts_with($path, '/admin/estimator/')) {
        DbFixture::seedConfig();
    }

    $this->actingAs(staff($role))->get($path)->assertStatus($status);
})->with('permission_matrix');
