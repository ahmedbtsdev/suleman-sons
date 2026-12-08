<?php

declare(strict_types=1);

use App\Enums\ContentStatus;
use App\Models\TeamMember;
use App\Services\Content\ContentVersion;
use App\Settings\ContactSettings;

// Owner request 2026-12-08: contact points, 24/7 support hours and the leadership team in the JSON-LD.

beforeEach(function (): void {
    seedSite();
});

/** @return list<array<string, mixed>> the @graph of a rendered page */
function ldGraph(string $html): array
{
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
    expect($m[1])->toHaveCount(1);

    return json_decode($m[1][0], true, flags: JSON_THROW_ON_ERROR)['@graph'];
}

/** @return array<string, mixed> */
function ldOrg(array $graph): array
{
    return collect($graph)->first(fn (array $n): bool => str_ends_with((string) ($n['@id'] ?? ''), '#org'));
}

function setPhones(array $phones, ?string $whatsapp = null): void
{
    $contact = app(ContactSettings::class);
    $contact->phones = $phones;
    $contact->whatsapp_number_e164 = $whatsapp;
    $contact->save();
    ContentVersion::bump();
}

it('has no telephone or contactPoint while no phone is set', function (): void {
    $org = ldOrg(ldGraph($this->get('/')->assertOk()->getContent()));

    expect($org)->not->toHaveKeys(['telephone', 'contactPoint']);
});

it('emits telephone and one ContactPoint per public phone plus WhatsApp once set', function (): void {
    setPhones([
        ['label' => 'Office', 'number_e164' => '+923001112223', 'is_whatsapp' => true, 'show_on_site' => true],
        ['label' => 'Sales', 'number_e164' => '+923004445556', 'is_whatsapp' => false, 'show_on_site' => true],
        ['label' => 'Private', 'number_e164' => '+923219998887', 'is_whatsapp' => false, 'show_on_site' => false],
    ], '+923007778889');

    $html = $this->get('/')->assertOk()->getContent();
    $org = ldOrg(ldGraph($html));

    expect($org['telephone'])->toBe('+923001112223')
        ->and(array_column($org['contactPoint'], 'telephone'))->toBe(['+923001112223', '+923004445556', '+923007778889'])
        ->and(array_column($org['contactPoint'], 'contactType'))->toBe(['customer service', 'sales', 'customer service'])
        ->and(array_column($org['contactPoint'], 'name'))->toBe(['Office', 'Sales', 'WhatsApp'])
        ->and($org['contactPoint'][0])->toMatchArray(['@type' => 'ContactPoint', 'areaServed' => 'PK', 'availableLanguage' => ['English', 'Urdu']])
        ->and($org['contactPoint'][0]['hoursAvailable']['dayOfWeek'])->toHaveCount(7)
        ->and($html)->not->toContain('+923219998887');

    // The WhatsApp number is not listed twice when it is one of the public phones.
    setPhones([['label' => '', 'number_e164' => '+923001112223', 'is_whatsapp' => true, 'show_on_site' => true]], '+923001112223');
    $org = ldOrg(ldGraph($this->get('/')->getContent()));
    expect($org['contactPoint'])->toHaveCount(1)->and($org['contactPoint'][0])->not->toHaveKey('name');
});

it('compresses 24/7 hours into one OpeningHoursSpecification and keeps per-day entries otherwise', function (): void {
    $org = ldOrg(ldGraph($this->get('/')->getContent()));

    expect($org['openingHoursSpecification'])->toBe([[
        '@type' => 'OpeningHoursSpecification',
        'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
        'opens' => '00:00',
        'closes' => '23:59',
    ]]);

    $contact = app(ContactSettings::class);
    $contact->business_hours = [
        ['day' => 'mon', 'open' => '09:00', 'close' => '18:00', 'closed' => false],
        ['day' => 'sun', 'open' => null, 'close' => null, 'closed' => true],
    ];
    $contact->phones = [['label' => 'Office', 'number_e164' => '+923001112223', 'is_whatsapp' => false, 'show_on_site' => true]];
    $contact->save();
    ContentVersion::bump();

    $org = ldOrg(ldGraph($this->get('/')->getContent()));
    expect($org['openingHoursSpecification'])->toBe([['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => 'Monday', 'opens' => '09:00', 'closes' => '18:00']])
        ->and($org['contactPoint'][0])->not->toHaveKey('hoursAvailable');
});

it('lists the leadership team as Person nodes with the CEO as founder', function (): void {
    TeamMember::query()->where('name', 'Munir Suleman')->update(['phone_e164' => '+923001234567']);
    ContentVersion::bump();

    $graph = ldGraph($this->get('/')->getContent());
    $org = ldOrg($graph);
    $people = collect($graph)->where('@type', 'Person')->keyBy('name');

    expect($people->keys()->all())->toBe(['Munir Suleman', 'Mushtaq Suleman', 'Qadeer Suleman'])
        ->and($people['Munir Suleman']['jobTitle'])->toBe('Chief Executive Officer')
        ->and($people['Munir Suleman']['telephone'])->toBe('+923001234567')
        ->and($people['Munir Suleman']['worksFor'])->toBe(['@id' => $org['@id']])
        ->and($people['Munir Suleman']['@id'])->toEndWith('#person-munir-suleman')
        ->and($people['Mushtaq Suleman']['jobTitle'])->toBe('Managing Director')
        ->and($people['Mushtaq Suleman'])->not->toHaveKey('telephone')
        ->and($org['founder'])->toBe(['@id' => $people['Munir Suleman']['@id']])
        ->and(array_column($org['employee'], '@id'))->toBe($people->pluck('@id')->values()->all());

    if (isset($people['Munir Suleman']['image'])) {
        expect($people['Munir Suleman']['image'])->toStartWith('http');
    }
});

it('never includes hidden or unpublished team members', function (): void {
    TeamMember::query()->where('name', 'Qadeer Suleman')->update(['show_on_site' => false]);
    $draft = new TeamMember;
    $draft->fill(['name' => 'Draft Person', 'role_title' => ['en' => 'Engineer'], 'show_on_site' => true, 'sort' => 9]);
    $draft->forceFill(['status' => ContentStatus::Draft])->save();
    ContentVersion::bump();

    $json = json_encode(ldGraph($this->get('/')->getContent()));

    expect($json)->toContain('Munir Suleman')->not->toContain('Qadeer Suleman')->not->toContain('Draft Person');
});

it('points the ContactPage node at the organization with its contact details', function (): void {
    setPhones([['label' => 'Office', 'number_e164' => '+923001112223', 'is_whatsapp' => true, 'show_on_site' => true]]);

    $graph = ldGraph($this->get('/contact')->assertOk()->getContent());
    $org = ldOrg($graph);
    $page = collect($graph)->firstWhere('@type', 'ContactPage');

    expect($page['about'])->toBe(['@id' => $org['@id']])
        ->and($page['mainEntity'])->toBe(['@id' => $org['@id']])
        ->and($page['@id'])->toEndWith('/contact#webpage')
        ->and($page['description'])->toContain('Royal Palm City')
        ->and($org['contactPoint'][0]['telephone'])->toBe('+923001112223')
        ->and(collect($graph)->firstWhere('@type', 'BreadcrumbList')['itemListElement'][1]['name'])->toBe('Contact');
});
