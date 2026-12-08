<?php

declare(strict_types=1);

use App\Models\TeamMember;
use App\Services\Content\ContentVersion;
use App\Settings\ContactSettings;

// Owner request 2026-12-08: phone bar above the menu, two office locations, floating WhatsApp chat button.

beforeEach(function (): void {
    seedSite();
});

it('shows the two offices in the top bar and no phone or WhatsApp while none is set', function (): void {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('class="ss-topbar"')
        ->toContain('Master City')->toContain('Royal Palm City')
        ->not->toContain('href="tel:')
        ->not->toContain('class="ss-wa"');
});

it('shows the public phones, the WhatsApp link and the floating chat button once set', function (): void {
    $contact = app(ContactSettings::class);
    $contact->phones = [
        ['label' => 'Office', 'number_e164' => '+923001112223', 'is_whatsapp' => true, 'show_on_site' => true],
        ['label' => 'Private', 'number_e164' => '+923219998887', 'is_whatsapp' => false, 'show_on_site' => false],
    ];
    $contact->whatsapp_number_e164 = '+923001112223';
    $contact->save();
    ContentVersion::bump();

    foreach (['/', '/contact'] as $url) {
        $html = $this->get($url)->assertOk()->getContent();
        expect($html)->toContain('href="tel:+923001112223"')->toContain('0300 1112223')
            ->not->toContain('+923219998887')
            ->toContain('class="ss-wa"')->toContain('https://wa.me/923001112223?text=');
    }

    $contact->show_floating_whatsapp = false;
    $contact->save();
    ContentVersion::bump();
    expect($this->get('/')->getContent())->not->toContain('class="ss-wa"')->toContain('class="ss-topbar__wa"');
});

function contactBarHours(bool $always): void
{
    $contact = app(ContactSettings::class);
    $contact->business_hours = array_map(fn (string $day): array => $always
        ? ['day' => $day, 'open' => '00:00', 'close' => '23:59', 'closed' => false]
        : ['day' => $day, 'open' => '09:00', 'close' => '18:00', 'closed' => $day === 'sun'],
        ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun']);
    $contact->hours_note = null;
    $contact->save();
    ContentVersion::bump();
}

it('shows the 24/7 support badge in the top bar and on the contact page only while open around the clock', function (): void {
    contactBarHours(true);

    expect($this->get('/')->getContent())->toContain('class="ss-topbar__live"')->toContain('<b>24/7</b>')->toContain('Support · Mon–Sun');
    $contactHtml = $this->get('/contact')->getContent();
    expect($contactHtml)->toContain('class="ss-topbar__live"')
        ->toContain('<b>Available 24/7</b> · Monday to Sunday')
        ->toContain('<strong>Open 24/7</strong> — Monday to Sunday')
        ->not->toContain('<div class="ct-hours">');

    contactBarHours(false);

    expect($this->get('/')->getContent())->not->toContain('class="ss-topbar__live"');
    expect($this->get('/contact')->getContent())->not->toContain('Available 24/7')->not->toContain('Open 24/7')
        ->toContain('<div class="ct-hours">')->toContain('9:00 AM – 6:00 PM');
});

it('shows Call and WhatsApp buttons for team members only once they have a phone', function (): void {
    $home = $this->get('/')->getContent();
    expect($home)->toContain('Munir Suleman')->not->toContain('data-direct-contact')->not->toContain('Talk directly to our CEO');

    TeamMember::query()->where('name', 'Munir Suleman')->update(['phone_e164' => '+923004445556', 'phone_is_whatsapp' => true]);
    TeamMember::query()->where('name', 'Mushtaq Suleman')->update(['phone_e164' => '+923217778889', 'phone_is_whatsapp' => false]);
    ContentVersion::bump();

    $home = $this->get('/')->getContent();
    preg_match('#<section id="our-team".*?</section>#s', $home, $team);
    expect($team[0])->toContain('Talk directly to our CEO')
        ->toContain('href="tel:+923004445556"')->toContain('0300 4445556')
        ->toContain('href="https://wa.me/923004445556?text=Assalam%20o%20Alaikum%20Munir%20Suleman%2C%20I%20would%20like%20to%20discuss%20a%20construction%20project."')
        ->toContain('href="tel:+923217778889"')
        ->not->toContain('wa.me/923217778889')
        ->and(substr_count($team[0], 'data-direct-contact'))->toBe(2);
});

it('shows the sticky mobile bar with only the buttons that have data', function (): void {
    $html = $this->get('/')->getContent();
    preg_match('#<nav class="ss-mcta".*?</nav>#s', $html, $bar);
    expect($bar[0])->toContain('--mc-n:1')->toContain('class="ss-mcta__quote" href="'.url('/contact').'#quotation"')
        ->not->toContain('ss-mcta__call')->not->toContain('ss-mcta__wa');

    $contact = app(ContactSettings::class);
    $contact->phones = [['label' => 'Office', 'number_e164' => '+923001112223', 'is_whatsapp' => true, 'show_on_site' => true]];
    $contact->whatsapp_number_e164 = '+923001112223';
    $contact->save();
    ContentVersion::bump();

    preg_match('#<nav class="ss-mcta".*?</nav>#s', $this->get('/')->getContent(), $bar);
    expect($bar[0])->toContain('--mc-n:3')
        ->toContain('class="ss-mcta__call cta-ring" href="tel:+923001112223"')
        ->toContain('class="ss-mcta__wa" href="https://wa.me/923001112223?text=');

    // On the contact page the quote button jumps to the form on the same page.
    preg_match('#<nav class="ss-mcta".*?</nav>#s', $this->get('/contact')->getContent(), $bar);
    expect($bar[0])->toContain('class="ss-mcta__quote" href="#quotation"');
});

it('shows the Talk directly to our CEO block on the contact page once the CEO has a phone', function (): void {
    expect($this->get('/contact')->getContent())->not->toContain('id="talk-to-ceo"');

    TeamMember::query()->where('name', 'Munir Suleman')->update(['phone_e164' => '+923004445556', 'phone_is_whatsapp' => true]);
    ContentVersion::bump();

    $html = $this->get('/contact')->getContent();
    preg_match('#<section id="talk-to-ceo".*?</section>#s', $html, $ceo);
    expect($ceo[0] ?? '')->toContain('Talk directly to our CEO')->toContain('Munir Suleman')->toContain('Chief Executive Officer')
        ->toContain('18+ years')->toContain('<img ')
        ->toContain('href="tel:+923004445556"')
        ->toContain('href="https://wa.me/923004445556?text=Assalam%20o%20Alaikum%20Munir%20Suleman');

    TeamMember::query()->where('name', 'Munir Suleman')->update(['phone_is_whatsapp' => false]);
    ContentVersion::bump();
    preg_match('#<section id="talk-to-ceo".*?</section>#s', $this->get('/contact')->getContent(), $ceo);
    expect($ceo[0])->toContain('href="tel:+923004445556"')->not->toContain('wa.me/');
});

it('lists both offices as addresses in the JSON-LD', function (): void {
    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $this->get('/')->getContent(), $m);
    $org = collect(json_decode($m[1], true)['@graph'])->first(fn ($n) => isset($n['@id']) && str_ends_with($n['@id'], '#org'));

    expect(array_column($org['address'], 'streetAddress'))
        ->toBe(['Master City, Gujranwala, Punjab', 'Royal Palm City, Gujranwala, Punjab']);
});
