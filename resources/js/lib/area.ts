/**
 * Land and floor area units used in Nepal.
 *
 * Mirrors app/Enums/AreaUnit.php. Hill/valley land is quoted in
 * ropani-aana-paisa-daam, Terai land in bigha-kattha-dhur, apartments in sq. ft.
 */

export type AreaUnit = 'sqft' | 'sqm' | 'ropani' | 'aana' | 'paisa' | 'daam' | 'bigha' | 'kattha' | 'dhur';
export type AreaSystem = 'metric' | 'hill' | 'terai';

export const AREA_UNIT_SQFT: Record<AreaUnit, number> = {
    sqft: 1,
    sqm: 10.763910416709722,
    ropani: 5476,
    aana: 342.25,
    paisa: 85.5625,
    daam: 21.390625,
    bigha: 72900,
    kattha: 3645,
    dhur: 182.25,
};

export const AREA_UNIT_LABELS: Record<AreaUnit, string> = {
    sqft: 'sq. ft.',
    sqm: 'sq. m.',
    ropani: 'ropani',
    aana: 'aana',
    paisa: 'paisa',
    daam: 'daam',
    bigha: 'bigha',
    kattha: 'kattha',
    dhur: 'dhur',
};

export const AREA_UNITS_BY_SYSTEM: Record<AreaSystem, AreaUnit[]> = {
    metric: ['sqft', 'sqm'],
    hill: ['ropani', 'aana', 'paisa', 'daam'],
    terai: ['bigha', 'kattha', 'dhur'],
};

export const AREA_UNIT_OPTIONS: { value: AreaUnit; label: string; system: AreaSystem }[] = (
    Object.keys(AREA_UNIT_SQFT) as AreaUnit[]
).map((unit) => ({
    value: unit,
    label: AREA_UNIT_LABELS[unit],
    system: (Object.keys(AREA_UNITS_BY_SYSTEM) as AreaSystem[]).find((system) =>
        AREA_UNITS_BY_SYSTEM[system].includes(unit),
    ) as AreaSystem,
}));

export function toSqft(value: number, unit: AreaUnit): number {
    return Math.round(value * AREA_UNIT_SQFT[unit] * 100) / 100;
}

export function fromSqft(sqft: number, unit: AreaUnit): number {
    return Math.round((sqft / AREA_UNIT_SQFT[unit]) * 10000) / 10000;
}

function trim(value: number): string {
    return String(Math.round(value * 100) / 100);
}

/** "1-4-2-0 ropani-aana-paisa-daam" */
export function formatHillArea(sqft: number): string {
    let remaining = sqft;
    const ropani = Math.floor(remaining / AREA_UNIT_SQFT.ropani);
    remaining -= ropani * AREA_UNIT_SQFT.ropani;
    const aana = Math.floor(remaining / AREA_UNIT_SQFT.aana);
    remaining -= aana * AREA_UNIT_SQFT.aana;
    const paisa = Math.floor(remaining / AREA_UNIT_SQFT.paisa);
    remaining -= paisa * AREA_UNIT_SQFT.paisa;

    return `${ropani}-${aana}-${paisa}-${trim(remaining / AREA_UNIT_SQFT.daam)} ropani-aana-paisa-daam`;
}

/** "1-5-10 bigha-kattha-dhur" */
export function formatTeraiArea(sqft: number): string {
    let remaining = sqft;
    const bigha = Math.floor(remaining / AREA_UNIT_SQFT.bigha);
    remaining -= bigha * AREA_UNIT_SQFT.bigha;
    const kattha = Math.floor(remaining / AREA_UNIT_SQFT.kattha);
    remaining -= kattha * AREA_UNIT_SQFT.kattha;

    return `${bigha}-${kattha}-${trim(remaining / AREA_UNIT_SQFT.dhur)} bigha-kattha-dhur`;
}

export function formatArea(sqft: number | null | undefined, system: AreaSystem = 'metric'): string {
    if (sqft == null) return '—';
    const value = Number(sqft);

    if (system === 'hill') return formatHillArea(value);
    if (system === 'terai') return formatTeraiArea(value);

    return `${value.toLocaleString('en-GB', { maximumFractionDigits: 2 })} sq. ft.`;
}
