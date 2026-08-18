<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Audit\Auditable;
use App\Core\Support\AreaConverter;
use App\Core\Tenancy\BelongsToOrganization;
use App\Enums\AreaUnit;
use App\Enums\UnitStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Unit extends Model
{
    use Auditable;
    use BelongsToOrganization;
    use SoftDeletes;

    protected $fillable = [
        'organization_id',
        'project_id',
        'building_id',
        'floor_id',
        'code',
        'type',
        'area_sqft',
        'area_value',
        'area_unit',
        'kitta_no',
        'lalpurja_no',
        'ward',
        'mouja',
        'price',
        'status',
        'attributes',
    ];

    protected function casts(): array
    {
        return [
            'area_sqft' => 'decimal:2',
            'area_value' => 'decimal:4',
            'area_unit' => AreaUnit::class,
            'price' => 'decimal:2',
            'status' => UnitStatus::class,
            'attributes' => 'array',
        ];
    }

    /**
     * Units are quoted in aana, ropani, dhur or kattha depending on the region,
     * but every query, filter and report runs on the normalised sq. ft. value.
     */
    protected static function booted(): void
    {
        static::saving(function (self $unit): void {
            if ($unit->area_value !== null) {
                $unit->area_sqft = AreaConverter::toSqft(
                    (float) $unit->area_value,
                    $unit->area_unit ?? AreaUnit::Sqft,
                );

                return;
            }

            // Legacy/API callers that only send sq. ft. still get a quoted value.
            if ($unit->area_sqft !== null) {
                $unit->area_value = (float) $unit->area_sqft;
                $unit->area_unit = AreaUnit::Sqft;
            }
        });
    }

    /**
     * @return array{value:float|null, unit:string, sqft:float|null, formatted:string|null, hill:string|null, terai:string|null}
     */
    public function areaSummary(): array
    {
        $sqft = $this->area_sqft === null ? null : (float) $this->area_sqft;
        $unit = $this->area_unit ?? AreaUnit::Sqft;

        return [
            'value' => $this->area_value === null ? null : (float) $this->area_value,
            'unit' => $unit->value,
            'unit_label' => $unit->label(),
            'sqft' => $sqft,
            'formatted' => $sqft === null ? null : AreaConverter::format($sqft, $unit->system()),
            'hill' => $sqft === null ? null : AreaConverter::format($sqft, 'hill'),
            'terai' => $sqft === null ? null : AreaConverter::format($sqft, 'terai'),
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    public function floor(): BelongsTo
    {
        return $this->belongsTo(Floor::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function mediaAssets(): MorphMany
    {
        return $this->morphMany(MediaAsset::class, 'mediable');
    }
}
