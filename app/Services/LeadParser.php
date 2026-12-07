<?php

namespace App\Services;

/** Pulls name / email / phone / service out of whatever fields a form has. */
class LeadParser
{
    /** @return array{name:?string,email:?string,phone:?string,service:?string} */
    public static function extract(array $data): array
    {
        $flat = [];
        foreach ($data as $k => $v) {
            $flat[strtolower((string) $k)] = is_array($v) ? implode(', ', array_map('strval', $v)) : trim((string) $v);
        }

        $email = null;
        foreach ($flat as $k => $v) {
            if ($v !== '' && filter_var($v, FILTER_VALIDATE_EMAIL) && ($email === null || str_contains($k, 'mail'))) {
                $email = strtolower($v);
            }
        }

        $phone = null;
        foreach ($flat as $k => $v) {
            if ($v === '' || filter_var($v, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            $digits = preg_replace('/\D/', '', $v);
            $byKey = (bool) preg_match('/phone|mobile|whatsapp|tel|number|contact/', $k);
            if (strlen($digits) >= 7 && strlen($digits) <= 15 && preg_match('/^[+\d][\d\s\-().]{5,}$/', $v) && ($byKey || $phone === null)) {
                $phone = trim($v);
                if ($byKey) {
                    break;
                }
            }
        }

        $name = null;
        foreach ($flat as $k => $v) {
            if ($v !== '' && ($k === 'name' || $k === 'full_name' || $k === 'your_name') ) {
                $name = $v;
                break;
            }
        }
        if (! $name) {
            foreach ($flat as $k => $v) {
                if ($v !== '' && str_contains($k, 'name') && ! preg_match('/company|business|user|first|last/', $k)) {
                    $name = $v;
                    break;
                }
            }
        }
        if (! $name) {
            $name = trim(($flat['first_name'] ?? '').' '.($flat['last_name'] ?? '')) ?: null;
        }

        $service = null;
        foreach ($flat as $k => $v) {
            if ($v !== '' && preg_match('/service|interest|subject|course|package|topic|looking|plan/', $k)) {
                $service = $v;
                break;
            }
        }

        return [
            'name' => $name ? mb_substr($name, 0, 190) : null,
            'email' => $email ? mb_substr($email, 0, 190) : null,
            'phone' => $phone ? mb_substr($phone, 0, 58) : null,
            'service' => $service ? mb_substr($service, 0, 190) : null,
        ];
    }

    /** Digits-only number for wa.me; turns Bangladeshi 01XXXXXXXXX into 8801XXXXXXXXX. */
    public static function waNumber(?string $phone): ?string
    {
        $d = preg_replace('/\D/', '', (string) $phone);
        if ($d === '') {
            return null;
        }
        if (str_starts_with($d, '00')) {
            $d = substr($d, 2);
        } elseif (strlen($d) === 11 && str_starts_with($d, '01')) {
            $d = '88'.$d;
        }

        return strlen($d) >= 8 ? $d : null;
    }
}
