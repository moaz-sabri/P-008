<?php
declare(strict_types=1);

namespace App\Support;

use App\Services\ValidationException;

/**
 * The interaction button of a target. The owner picks a template and fills its values:
 * WhatsApp message, call, website, Google review, map, e-mail, contact card (vCard), Instagram.
 * Values are validated here, and turned into what the visitor's browser opens only by the server (/s/{slug}/go),
 * so a phone number or address never sits in the page itself.
 */
final class Action
{
    public const NONE = 'none';

    /** type => its fields, in form order. The first listed field(s) marked in REQUIRED must be filled. */
    public const TYPES = [
        'whatsapp' => ['phone', 'text'],
        'call' => ['phone'],
        'link' => ['url'],
        'review' => ['place'],
        'map' => ['place'],
        'email' => ['email', 'subject', 'body'],
        'contact' => ['name', 'phone', 'email', 'org', 'url'],
        'instagram' => ['username'],
    ];

    private const REQUIRED = [
        'whatsapp' => ['phone'], 'call' => ['phone'], 'link' => ['url'], 'review' => ['place'], 'map' => ['place'],
        'email' => ['email'], 'contact' => ['name'], 'instagram' => ['username'],
    ];

    private const MAX = ['text' => 200, 'url' => 500, 'place' => 300, 'subject' => 150, 'body' => 500, 'email' => 190, 'name' => 100, 'org' => 100, 'username' => 30, 'phone' => 40];

    /** @return list<string> */
    public static function types(): array
    {
        return array_keys(self::TYPES);
    }

    /**
     * @param array<string,mixed> $input form values, keyed by field name
     * @return array<string,string> the cleaned values of the type's fields
     * @throws ValidationException errors keyed `action_<field>`
     */
    public static function clean(string $type, array $input): array
    {
        if (!isset(self::TYPES[$type])) {
            throw new ValidationException(['action_type' => 'action.type_invalid']);
        }
        $out = [];
        $errors = [];
        foreach (self::TYPES[$type] as $field) {
            $value = trim((string) ($input[$field] ?? ''));
            $value = $field === 'body' ? $value : preg_replace('/\s+/u', ' ', $value) ?? '';
            if ($value === '' && in_array($field, self::REQUIRED[$type], true)) {
                $errors["action_$field"] = 'action.required';
            } elseif ($value !== '' && ($key = self::invalid($type, $field, $value)) !== null) {
                $errors["action_$field"] = $key;
            }
            $out[$field] = $field === 'phone' && $value !== '' ? (string) WhatsApp::normalize($value) : self::normalized($field, $value);
        }
        if ($type === 'contact' && $out['phone'] === '' && $out['email'] === '' && !isset($errors['action_phone'], $errors['action_email'])) {
            $errors['action_phone'] = 'action.contact_needs_way';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }
        return $out;
    }

    /** What the visitor gets: a redirect target, or a contact card to download. @return array{kind:string,value:string} */
    public static function resolve(string $type, array $d): array
    {
        $redirect = static fn (string $to): array => ['kind' => 'redirect', 'value' => $to];
        return match ($type) {
            'whatsapp' => $redirect(WhatsApp::url($d['phone'], $d['text'] !== '' ? $d['text'] : t('scan.orderText'))),
            'call' => $redirect('tel:+' . $d['phone']),
            'link' => $redirect($d['url']),
            'review' => $redirect(preg_match('~^https://~', $d['place']) ? $d['place'] : 'https://search.google.com/local/writereview?placeid=' . rawurlencode($d['place'])),
            'map' => $redirect(preg_match('~^https://~', $d['place']) ? $d['place'] : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($d['place'])),
            'email' => $redirect('mailto:' . $d['email'] . self::query(['subject' => $d['subject'], 'body' => $d['body']])),
            'instagram' => $redirect('https://www.instagram.com/' . rawurlencode($d['username']) . '/'),
            'contact' => ['kind' => 'vcard', 'value' => self::vcard($d)],
            default => throw new \InvalidArgumentException("Unknown action: $type"),
        };
    }

    private static function invalid(string $type, string $field, string $value): ?string
    {
        if (mb_strlen($value) > self::MAX[$field]) {
            return 'action.too_long';
        }
        return match ($field) {
            'phone' => WhatsApp::normalize($value) === null ? 'target.phone_invalid' : null,
            'email' => filter_var($value, FILTER_VALIDATE_EMAIL) === false ? 'auth.email_invalid' : null,
            'username' => preg_match('/^@?[A-Za-z0-9._]{1,30}$/', $value) ? null : 'action.username_invalid',
            'url' => self::url($value) === null ? 'action.url_invalid' : null,
            'place' => preg_match('~^https?://~i', $value)
                ? (self::url($value) === null ? 'action.url_invalid' : null)
                : ($type === 'review' && !preg_match('/^[A-Za-z0-9_-]{10,}$/', $value) ? 'action.place_invalid' : null),
            default => null,
        };
    }

    private static function normalized(string $field, string $value): string
    {
        return match (true) {
            $value === '' => '',
            $field === 'url' => (string) self::url($value),
            $field === 'place' && preg_match('~^https?://~i', $value) === 1 => (string) self::url($value),
            $field === 'username' => ltrim($value, '@'),
            default => $value,
        };
    }

    /** http(s) only (a missing scheme becomes https): never javascript:, data:, file: ... */
    private static function url(string $value): ?string
    {
        if (!preg_match('~^[a-z][a-z0-9+.-]*:~i', $value)) {
            $value = 'https://' . $value;
        }
        $parts = parse_url($value);
        $ok = $parts !== false && in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
            && !empty($parts['host']) && str_contains((string) $parts['host'], '.') && filter_var($value, FILTER_VALIDATE_URL) !== false;
        return $ok ? $value : null;
    }

    /** @param array<string,string> $pairs */
    private static function query(array $pairs): string
    {
        $parts = [];
        foreach ($pairs as $k => $v) {
            if ($v !== '') {
                $parts[] = $k . '=' . rawurlencode($v);
            }
        }
        return $parts ? '?' . implode('&', $parts) : '';
    }

    /** @param array<string,string> $d */
    private static function vcard(array $d): string
    {
        $esc = static fn (string $v): string => str_replace(["\\", "\n", ';', ','], ['\\\\', '\\n', '\;', '\\,'], $v);
        $lines = ['BEGIN:VCARD', 'VERSION:3.0', 'FN:' . $esc($d['name']), 'N:' . $esc($d['name']) . ';;;;'];
        foreach (['org' => 'ORG:', 'phone' => 'TEL;TYPE=CELL:', 'email' => 'EMAIL:', 'url' => 'URL:'] as $field => $prefix) {
            if (($d[$field] ?? '') !== '') {
                $lines[] = $prefix . ($field === 'phone' ? '+' . $d[$field] : $esc($d[$field]));
            }
        }
        $lines[] = 'END:VCARD';
        return implode("\r\n", $lines) . "\r\n";
    }
}
