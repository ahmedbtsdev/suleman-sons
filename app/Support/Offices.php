<?php

declare(strict_types=1);

namespace App\Support;

use App\Settings\GeneralSettings;

/**
 * Office locations shown in the top bar, on the contact page and in the JSON-LD (owner request 2026-12-08:
 * Master City and Royal Palm City, Gujranwala). From General settings → offices; falls back to the single
 * address_lines address while the list is empty.
 */
final class Offices
{
    /** @return list<array{name: string, address: string, embed: string, link: string}> */
    public static function all(?GeneralSettings $general = null): array
    {
        $general ??= app(GeneralSettings::class);
        $rows = array_values(array_filter((array) ($general->offices ?? []), fn ($o): bool => is_array($o) && filled($o['address'] ?? null)));

        if ($rows === []) {
            $lines = array_values(array_filter((array) $general->address_lines));
            if ($lines === []) {
                return [];
            }
            $rows = [['name' => (string) $lines[0], 'address' => implode(', ', $lines), 'embed' => $general->map_embed_url, 'link' => $general->google_maps_url]];
        }

        $country = $general->country === 'PK' ? ', Pakistan' : '';

        return array_map(function (array $o) use ($country): array {
            $address = trim((string) $o['address']);
            $query = rawurlencode($address.(str_contains($address, 'Pakistan') ? '' : $country));

            return [
                'name' => trim((string) ($o['name'] ?? '')) ?: $address,
                'address' => $address,
                'embed' => filled($o['embed'] ?? null) ? (string) $o['embed'] : 'https://www.google.com/maps?q='.$query.'&output=embed',
                'link' => filled($o['link'] ?? null) ? (string) $o['link'] : 'https://www.google.com/maps/search/?api=1&query='.$query,
            ];
        }, $rows);
    }

    /** "03001234567" style display of an E.164 Pakistani number ("0300 1234567"); others unchanged. */
    public static function prettyPhone(string $e164): string
    {
        $d = (string) preg_replace('/\D/', '', $e164);

        return str_starts_with($d, '92') && strlen($d) === 12 ? '0'.substr($d, 2, 3).' '.substr($d, 5) : $e164;
    }
}
