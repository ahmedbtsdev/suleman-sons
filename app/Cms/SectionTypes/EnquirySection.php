<?php

declare(strict_types=1);

namespace App\Cms\SectionTypes;

/** SS-13 Project enquiry (A.14): every label, placeholder and option of the form. */
class EnquirySection extends BaseSectionType
{
    public static function key(): string
    {
        return 'enquiry';
    }

    protected static function fields(): array
    {
        return [
            'heading' => 'text',
            'lede' => 'textarea',
            'prefill_notice' => 'text',
            'prefill_clear' => 'text',
            'next_steps' => ['_list' => ['title' => 'text', 'text' => 'textarea']],
            'form_labels' => [
                'name' => 'text', 'phone' => 'text', 'phone_placeholder' => 'text', 'email' => 'text', 'location' => 'text',
                'project_type' => 'text', 'project_type_placeholder' => 'text', 'plot_size' => 'text', 'plot_size_placeholder' => 'text',
                'floors' => 'text', 'construction_type' => 'text', 'budget' => 'text', 'start' => 'text', 'details' => 'text',
                'choose' => 'text', 'file' => 'text', 'file_drop' => 'text', 'file_remove' => 'text',
            ],
            'form_options' => ['project_types' => 'list', 'floors' => 'list', 'construction_types' => 'list', 'start' => 'list'],
            'submit_label' => 'text',
            'thank_you_title' => 'text',
            'thank_you_text' => 'textarea',
            'handoff_title' => 'text',
            'handoff_text' => 'textarea',
            'handoff_whatsapp_label' => 'text',
            'handoff_email_label' => 'text',
            'handoff_back_label' => 'text',
            'error_send_failed' => 'text',
        ];
    }

    public static function defaults(): array
    {
        return [
            'heading' => 'Request a detailed quotation',
            'lede' => 'Tell us about your plot and what you want to build. The more you share, the more useful our first conversation will be.',
            'prefill_notice' => 'We have added the details you already gave us. Please check them before sending.',
            'prefill_clear' => 'Clear',
            'next_steps' => [
                ['title' => 'We review your details', 'text' => 'Our team reads through your project, plot and requirements.'],
                ['title' => 'We contact you', 'text' => 'We get in touch to arrange a consultation at a time that suits you.'],
                ['title' => 'We plan the next step', 'text' => 'Together we agree on a site visit, drawings or an estimate.'],
            ],
            'form_labels' => [
                'name' => 'Full name*',
                'phone' => 'Phone / WhatsApp*',
                'phone_placeholder' => '03XX XXXXXXX',
                'email' => 'Email (optional)',
                'location' => 'City and project location*',
                'project_type' => 'Project type*',
                'project_type_placeholder' => 'Choose a project type',
                'plot_size' => 'Plot size*',
                'plot_size_placeholder' => 'e.g. 5 Marla or 30 × 60 ft',
                'floors' => 'Number of floors',
                'construction_type' => 'Construction type',
                'budget' => 'Budget range',
                'start' => 'Expected starting time',
                'details' => 'Additional details',
                'choose' => 'Choose',
                'file' => 'Plot plan or drawing (optional)',
                'file_drop' => 'Drop a PDF, JPG or PNG here, or tap to choose a file',
                'file_remove' => 'Remove',
            ],
            'form_options' => [
                'project_types' => ['New House', 'Residential Construction', 'Commercial Construction', 'Red Structure', 'Grey Structure', 'Complete Construction', 'Renovation & Remodeling', 'Additional Floor', 'Planning & Estimation'],
                'floors' => ['Ground only', 'Ground + First', 'Ground + First + Mumty', 'Three or more'],
                'construction_types' => ['Red structure', 'Grey structure', 'Complete construction', 'Not sure yet'],
                'start' => ['As soon as possible', 'Within a few months', 'Later this year', 'Just planning'],
            ],
            'submit_label' => 'Discuss Your Project',
            'thank_you_title' => 'Thank you.',
            'thank_you_text' => 'Thank you. Your enquiry has reached Suleman Sons. Our team will review your project details and contact you to arrange a consultation.',
            'handoff_title' => 'Your details are ready to send',
            'handoff_text' => 'Send them to Suleman Sons with one tap. The message opens already filled in; if you have a plot plan or drawing, attach it there.',
            'handoff_whatsapp_label' => 'Send this on WhatsApp',
            'handoff_email_label' => 'Send by email',
            'handoff_back_label' => 'Edit my details',
            'error_send_failed' => 'We couldn’t send this right now. Your details are still here — please try again shortly.',
        ];
    }
}
