<?php

namespace App\Support;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

final class ArabicMoneyWords
{
    private const ONES = [
        0 => '',
        1 => 'واحد',
        2 => 'اثنان',
        3 => 'ثلاثة',
        4 => 'أربعة',
        5 => 'خمسة',
        6 => 'ستة',
        7 => 'سبعة',
        8 => 'ثمانية',
        9 => 'تسعة',
        10 => 'عشرة',
        11 => 'أحد عشر',
        12 => 'اثنا عشر',
        13 => 'ثلاثة عشر',
        14 => 'أربعة عشر',
        15 => 'خمسة عشر',
        16 => 'ستة عشر',
        17 => 'سبعة عشر',
        18 => 'ثمانية عشر',
        19 => 'تسعة عشر',
    ];

    private const TENS = [
        2 => 'عشرون',
        3 => 'ثلاثون',
        4 => 'أربعون',
        5 => 'خمسون',
        6 => 'ستون',
        7 => 'سبعون',
        8 => 'ثمانون',
        9 => 'تسعون',
    ];

    private const HUNDREDS = [
        1 => 'مائة',
        2 => 'مائتان',
        3 => 'ثلاثمائة',
        4 => 'أربعمائة',
        5 => 'خمسمائة',
        6 => 'ستمائة',
        7 => 'سبعمائة',
        8 => 'ثمانمائة',
        9 => 'تسعمائة',
    ];

    public static function toWords(string|int|float|null $amount, string $currencyCode = 'YER', int $decimalPlaces = 0): string
    {
        $dec = BigDecimal::of((string) ($amount ?? '0'))
            ->abs()
            ->toScale(max(0, $decimalPlaces), RoundingMode::HALF_UP);

        $parts = explode('.', $dec->__toString(), 2);
        $intVal = (int) ($parts[0] ?? 0);
        $fracVal = isset($parts[1]) ? (int) $parts[1] : 0;

        [$mainUnit, $subUnit] = match (strtoupper($currencyCode)) {
            'SAR' => ['ريال سعودي', 'هللة'],
            'USD' => ['دولار أمريكي', 'سنت'],
            default => ['ريال يمني', 'فلس'],
        };

        if ($intVal === 0 && $fracVal === 0) {
            return "صفر {$mainUnit}";
        }

        $segments = [];
        if ($intVal > 0) {
            $segments[] = self::convertInteger($intVal) . ' ' . $mainUnit;
        }
        if ($fracVal > 0 && $decimalPlaces > 0) {
            $segments[] = self::convertInteger($fracVal) . ' ' . $subUnit;
        }

        return 'فقط ' . implode(' و', $segments) . ' لا غير';
    }

    private static function convertInteger(int $number): string
    {
        if ($number === 0) {
            return 'صفر';
        }

        $parts = [];

        $billions = intdiv($number, 1_000_000_000);
        $number %= 1_000_000_000;
        if ($billions > 0) {
            $parts[] = self::formatScaleGroup($billions, 'مليار', 'ملياران', 'مليارات');
        }

        $millions = intdiv($number, 1_000_000);
        $number %= 1_000_000;
        if ($millions > 0) {
            $parts[] = self::formatScaleGroup($millions, 'مليون', 'مليونان', 'ملايين');
        }

        $thousands = intdiv($number, 1_000);
        $remainder = $number % 1_000;
        if ($thousands > 0) {
            $parts[] = self::formatScaleGroup($thousands, 'ألف', 'ألفان', 'آلاف');
        }

        if ($remainder > 0) {
            $parts[] = self::convertUnderThousand($remainder);
        }

        return implode(' و', $parts);
    }

    private static function formatScaleGroup(int $count, string $singular, string $dual, string $plural): string
    {
        if ($count === 1) {
            return $singular;
        }
        if ($count === 2) {
            return $dual;
        }
        if ($count >= 3 && $count <= 10) {
            return self::convertUnderThousand($count) . ' ' . $plural;
        }

        return self::convertUnderThousand($count) . ' ' . $singular;
    }

    private static function convertUnderThousand(int $num): string
    {
        $segments = [];

        $hundreds = intdiv($num, 100);
        $rest = $num % 100;

        if ($hundreds > 0) {
            $segments[] = self::HUNDREDS[$hundreds];
        }

        if ($rest > 0) {
            if ($rest < 20) {
                $segments[] = self::ONES[$rest];
            } else {
                $ones = $rest % 10;
                $tens = intdiv($rest, 10);
                if ($ones > 0) {
                    $segments[] = self::ONES[$ones] . ' و' . self::TENS[$tens];
                } else {
                    $segments[] = self::TENS[$tens];
                }
            }
        }

        return implode(' و', $segments);
    }
}
