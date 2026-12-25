<?php

namespace App\Support;

class WhatsappPhoneNormalizer
{
    public static function normalize(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone);

        if ($digits === '') {
            return '';
        }

        if (strlen($digits) === 10 && preg_match('/^[6-9]/', $digits)) {
            return '91' . $digits;
        }

        return $digits;
    }

    /**
     * @return list<string>
     */
    public static function variants(string $phone): array
    {
        $normalized = self::normalize($phone);
        $digits = preg_replace('/[^0-9]/', '', $phone);

        $variants = array_unique(array_filter([$normalized, $digits]));

        if (strlen($normalized) === 12 && str_starts_with($normalized, '91')) {
            $variants[] = substr($normalized, 2);
        }

        return array_values(array_unique(array_filter($variants)));
    }
}
