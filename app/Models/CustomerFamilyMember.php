<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Support\NormalizesPhone;
use App\Core\Tenancy\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerFamilyMember extends Model
{
    use BelongsToOrganization;
    use NormalizesPhone;

    protected $fillable = [
        'organization_id',
        'customer_id',
        'name',
        'relation',
        'phone',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
