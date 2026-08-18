<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Land and floor area units used in Nepal.
 *
 * Hill/valley districts (Kathmandu, Pokhara) trade in ropani-aana-paisa-daam;
 * the Terai (Chitwan, Butwal, Biratnagar, Birgunj) trades in bigha-kattha-dhur.
 * Apartments are quoted in sq. ft. All of them are stored normalised to sq. ft.
 */
enum AreaUnit: string
{
    case Sqft = 'sqft';
    case Sqm = 'sqm';

    // Hill system
    case Ropani = 'ropani';
    case Aana = 'aana';
    case Paisa = 'paisa';
    case Daam = 'daam';

    // Terai system
    case Bigha = 'bigha';
    case Kattha = 'kattha';
    case Dhur = 'dhur';

    /** Exact square feet in one unit. */
    public function inSqft(): float
    {
        return match ($this) {
            self::Sqft => 1.0,
            self::Sqm => 10.763910416709722,
            self::Ropani => 5476.0,
            self::Aana => 342.25,       // ropani / 16
            self::Paisa => 85.5625,     // aana / 4
            self::Daam => 21.390625,    // paisa / 4
            self::Bigha => 72900.0,
            self::Kattha => 3645.0,     // bigha / 20
            self::Dhur => 182.25,       // kattha / 20
        };
    }

    public function system(): string
    {
        return match ($this) {
            self::Sqft, self::Sqm => 'metric',
            self::Ropani, self::Aana, self::Paisa, self::Daam => 'hill',
            self::Bigha, self::Kattha, self::Dhur => 'terai',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Sqft => 'sq. ft.',
            self::Sqm => 'sq. m.',
            self::Ropani => 'ropani',
            self::Aana => 'aana',
            self::Paisa => 'paisa',
            self::Daam => 'daam',
            self::Bigha => 'bigha',
            self::Kattha => 'kattha',
            self::Dhur => 'dhur',
        };
    }

    public function labelNp(): string
    {
        return match ($this) {
            self::Sqft => 'वर्ग फिट',
            self::Sqm => 'वर्ग मिटर',
            self::Ropani => 'रोपनी',
            self::Aana => 'आना',
            self::Paisa => 'पैसा',
            self::Daam => 'दाम',
            self::Bigha => 'बिघा',
            self::Kattha => 'कट्ठा',
            self::Dhur => 'धुर',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
