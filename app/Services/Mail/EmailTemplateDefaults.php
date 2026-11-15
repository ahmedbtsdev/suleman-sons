<?php

declare(strict_types=1);

namespace App\Services\Mail;

/**
 * BACKEND-PLAN 9.3 + Appendix C: the default copy of every seeded template, its documented variables
 * and the sample values the editor preview uses. EmailTemplateSeeder writes these rows (create-only);
 * TemplateRenderer falls back to them when a row is missing, so a mail is never lost.
 *
 * Where Appendix C only describes a body ("greeting, then …"), the body is built from the sentences it
 * quotes plus the greeting and company name used by lead_ack_customer. No business facts.
 */
final class EmailTemplateDefaults
{
    /** Templates sent to customers: is_active=false stops them (staff/system mails always go out). */
    public const CUSTOMER_KEYS = ['lead_ack_customer', 'estimate_customer', 'quotation_customer', 'review_request_customer'];

    private const LEAD_VARS = [
        'lead.reference' => 'Reference (SS-L-…)',
        'lead.name' => 'Customer name',
        'lead.phone' => 'Phone as entered',
        'lead.email' => 'Email',
        'lead.city' => 'City / location',
        'lead.project_type' => 'Project type',
        'lead.plot_size' => 'Plot size',
        'lead.floors' => 'Floors',
        'lead.construction_type' => 'Construction type',
        'lead.budget' => 'Budget',
        'lead.start' => 'Planned start',
        'lead.source' => 'Source',
        'lead.utm_summary' => 'UTM summary',
        'lead.details' => 'Project details',
        'lead.url' => 'Link to the lead in the admin',
    ];

    /**
     * @return array<string, array{name: string, description: string, subject: string, body: string, variables: array<string, string>}>
     */
    public static function all(): array
    {
        $company = [
            'company.name' => 'Company name (General settings)',
            'company.phone' => 'First public phone (Contact settings)',
            'company.whatsapp' => 'WhatsApp number (Contact settings)',
            'company.whatsapp_line' => '" or message us on WhatsApp at …" when a WhatsApp number is set, otherwise empty',
        ];

        return [
            'lead_ack_customer' => [
                'name' => 'Enquiry acknowledgement (customer)',
                'description' => 'Sent to the customer after a new enquiry, when an email was given and the template is active.',
                'subject' => 'We have received your enquiry ({{ lead.reference }})',
                'body' => "Assalam-o-Alaikum {{ customer.name }},\n\n"
                    ."Thank you. Your enquiry has reached Suleman Sons. Our team will review your project details and contact you to arrange a consultation.\n\n"
                    ."**Your reference:** {{ lead.reference }}\n"
                    ."**Project type:** {{ lead.project_type }}\n\n"
                    ."If you need to add anything, simply reply to this email{{ company.whatsapp_line }}.\n\n"
                    .'{{ company.name }}',
                'variables' => ['customer.name' => 'Customer name', 'lead.reference' => 'Submission reference', 'lead.project_type' => 'Project type'] + $company,
            ],
            'lead_alert_staff' => [
                'name' => 'New lead alert (staff)',
                'description' => 'Sent to the staff chosen by the notification rules on a new lead.',
                'subject' => 'New lead {{ lead.reference }}: {{ lead.project_type }}, {{ lead.city }} ({{ lead.source }})',
                'body' => "**{{ lead.name }}** · {{ lead.phone }} · {{ lead.email }}\n"
                    ."Location: {{ lead.city }}\n"
                    ."Project: {{ lead.project_type }} · Plot: {{ lead.plot_size }} · Floors: {{ lead.floors }} · Type: {{ lead.construction_type }}\n"
                    ."Budget: {{ lead.budget }} · Start: {{ lead.start }}\n"
                    ."Source: {{ lead.source }} {{ lead.utm_summary }}\n\n"
                    ."{{ lead.details }}\n\n"
                    ."{{ estimate.summary }}\n\n"
                    .'[Open lead]({{ lead.url }})',
                'variables' => self::LEAD_VARS + ['estimate.summary' => 'Latest estimate summary (internal range for staff)'],
            ],
            'lead_assigned_staff' => [
                'name' => 'Lead assigned (staff)',
                'description' => 'Sent to the new assignee.',
                'subject' => 'Lead {{ lead.reference }} assigned to you',
                'body' => '{{ assigned_by.name }} assigned you {{ lead.name }} ({{ lead.project_type }}, {{ lead.city }}). [Open lead]({{ lead.url }})',
                'variables' => self::LEAD_VARS + ['assigned_by.name' => 'Who assigned it ("Round robin" or the rule name for automatic assignment)'],
            ],
            'followup_reminder_staff' => [
                'name' => 'Follow-up reminder (staff)',
                'description' => 'Sent to the assignee 15 minutes before a follow-up is due.',
                'subject' => 'Follow-up due: {{ lead.name }} at {{ followup.due_at }}',
                'body' => '{{ followup.type }}: {{ followup.note }}. [Open lead]({{ lead.url }})',
                'variables' => ['followup.due_at' => 'Due date and time', 'followup.type' => 'Follow-up type', 'followup.note' => 'Note'] + self::LEAD_VARS,
            ],
            'estimate_customer' => [
                'name' => 'Estimate copy (customer)',
                'description' => 'Sent with the estimate PDF when the customer ticks "Email me a copy of this estimate", or when staff email it.',
                'subject' => 'Your Suleman Sons estimate summary ({{ estimate.reference }})',
                'body' => "Assalam-o-Alaikum {{ customer.name }},\n\n"
                    ."Attached is a summary of the details you entered in our estimator.\n\n"
                    ."{{ estimate.summary }}\n\n"
                    ."{{ estimate.range }}\n\n"
                    ."{{ disclaimer }}\n\n"
                    .'{{ company.name }}',
                'variables' => [
                    'customer.name' => 'Customer name',
                    'estimate.reference' => 'Estimate reference (SS-E-…)',
                    'estimate.summary' => 'Package, areas and floors (never money)',
                    'estimate.range' => 'Price range, empty unless rates are client-verified and "Show prices" is on',
                    'disclaimer' => 'Estimator disclaimer (Estimator settings)',
                ] + $company,
            ],
            'quotation_customer' => [
                'name' => 'Quotation (customer)',
                'description' => 'Sent with the quotation PDF by "Send to customer".',
                'subject' => 'Quotation {{ quotation.reference }} from Suleman Sons',
                'body' => "Assalam-o-Alaikum {{ customer.name }},\n\n"
                    ."Please find your quotation attached. It is valid until {{ quotation.valid_until }}.\n\n"
                    ."**Quotation:** {{ quotation.reference }}\n"
                    ."**Total:** {{ quotation.total }}\n\n"
                    ."If you have any questions, simply reply to this email{{ company.whatsapp_line }}.\n\n"
                    .'{{ company.name }}',
                'variables' => [
                    'quotation.reference' => 'Quotation reference (SS-Q-…)',
                    'quotation.total' => 'Total (PKR)',
                    'quotation.valid_until' => 'Valid until',
                    'customer.name' => 'Customer name',
                ] + $company,
            ],
            'review_request_customer' => [
                'name' => 'Review request (customer)',
                'description' => 'Sent when staff request a review from a won lead (reviews module).',
                'subject' => 'Would you share your experience with Suleman Sons?',
                'body' => "Assalam-o-Alaikum {{ customer.name }},\n\n"
                    ."If you are happy to, you can write a few lines about building with us. We only publish reviews with your permission.\n\n"
                    ."[Write a review]({{ review.url }})\n\n"
                    .'{{ company.name }}',
                'variables' => ['customer.name' => 'Customer name', 'review.url' => 'Personal review link'] + $company,
            ],
            'user_invitation' => [
                'name' => 'Staff invitation',
                'description' => 'Sent to a new staff member.',
                'subject' => 'You have been invited to the Suleman Sons admin',
                'body' => "{{ invited_by.name }} invited you. [Accept invitation]({{ invite.url }}) (expires {{ invite.expires_at }}).\n\n"
                    .'After setting your password you will be asked to set up two-factor authentication.',
                'variables' => [
                    'user.name' => 'Invited person',
                    'invite.url' => 'Acceptance link',
                    'invite.expires_at' => 'Expiry date and time',
                    'invited_by.name' => 'Who sent the invitation',
                ],
            ],
            'daily_digest_staff' => [
                'name' => 'Daily summary (staff)',
                'description' => 'Sent daily at the digest time to the digest roles.',
                'subject' => 'Daily summary: {{ digest.new_leads }} new leads, {{ digest.followups_due }} follow-ups due',
                'body' => "New leads (last 24 hours): {{ digest.new_leads }}\n"
                    ."Follow-ups due today: {{ digest.followups_due }}\n"
                    ."Overdue follow-ups: {{ digest.overdue }}\n"
                    ."Won (last 24 hours): {{ digest.won }}\n\n"
                    ."{{ digest.overdue_list }}\n\n"
                    .'[Open the admin]({{ admin.url }})',
                'variables' => [
                    'digest.new_leads' => 'New leads (24 h)',
                    'digest.followups_due' => 'Follow-ups due today',
                    'digest.overdue' => 'Overdue follow-ups',
                    'digest.won' => 'Won (24 h)',
                    'digest.overdue_list' => 'One line per overdue follow-up',
                    'admin.url' => 'Admin link',
                ],
            ],
            'backup_failed_admin' => [
                'name' => 'Backup failed (owner)',
                'description' => 'Reference copy. spatie/laravel-backup sends its own failure mail to BACKUP_NOTIFY_EMAIL.',
                'subject' => 'Backup failed',
                'body' => "The scheduled backup failed.\n\n{{ error }}",
                'variables' => ['error' => 'Error message'],
            ],
        ];
    }

    /** @return array{name: string, description: string, subject: string, body: string, variables: array<string, string>}|null */
    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    /** @return list<array{name: string, description: string}> the email_templates.variables JSON */
    public static function variablesList(string $key): array
    {
        $list = [];
        foreach (self::get($key)['variables'] ?? [] as $name => $description) {
            $list[] = ['name' => $name, 'description' => $description];
        }

        return $list;
    }

    /**
     * Sample values for the editor preview and "Send test to me" (clearly sample data, never sent to customers).
     *
     * @return array<string, mixed>
     */
    public static function sampleVariables(): array
    {
        $admin = url((string) config('ss.admin_path', 'admin'));

        return [
            'customer' => ['name' => 'Sample Customer'],
            'lead' => [
                'reference' => 'SS-L-2026-00001', 'name' => 'Sample Customer', 'phone' => '0300 0000000',
                'email' => 'customer@example.com', 'city' => 'Gujranwala', 'project_type' => 'New House',
                'plot_size' => '5 Marla', 'floors' => 'Ground + First', 'construction_type' => 'Grey structure',
                'budget' => '', 'start' => 'Within a few months', 'source' => 'Enquiry form', 'utm_summary' => '',
                'details' => 'Sample project details.', 'url' => $admin.'/leads/1',
            ],
            'estimate' => [
                'reference' => 'SS-E-2026-000001',
                'summary' => 'Grey Structure, 5 marla plot (1,125 sq ft), 2 floor(s), 2,150 sq ft covered.',
                'range' => '',
            ],
            'quotation' => ['reference' => 'SS-Q-2026-00001', 'total' => 'PKR 0', 'valid_until' => now()->addDays(15)->format('j M Y')],
            'review' => ['url' => url('/review/sample')],
            'assigned_by' => ['name' => 'Sample Staff'],
            'followup' => ['due_at' => now()->format('d M Y, H:i'), 'type' => 'Call', 'note' => 'Sample note'],
            'user' => ['name' => 'Sample Staff'],
            'invite' => ['url' => $admin.'/invitation/sample', 'expires_at' => now()->addDays(7)->format('j M Y, H:i')],
            'invited_by' => ['name' => 'Sample Admin'],
            'digest' => ['new_leads' => 3, 'followups_due' => 2, 'overdue' => 1, 'won' => 0, 'overdue_list' => 'Sample Customer: Call (due '.now()->format('d M H:i').')'],
            'admin' => ['url' => $admin],
            'disclaimer' => 'This is a preliminary estimate, subject to site inspection, drawings, material specifications and final project scope.',
            'error' => 'Sample error message',
            'company' => TemplateVariables::company(),
        ];
    }
}
