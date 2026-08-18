<?php

declare(strict_types=1);

use App\Core\Tenancy\TenantContext;
use App\Enums\AreaUnit;
use App\Models\Booking;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Organization;
use App\Models\Project;
use App\Models\Unit;
use App\Models\User;
use App\Modules\Leads\Application\Services\LeadService;
use App\Modules\Leads\Domain\DTOs\CreateLeadData;
use App\Modules\Payments\Application\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->organization = Organization::create([
        'name' => 'Tilottama Homes',
        'slug' => 'tilottama-homes',
        'status' => 'active',
        'currency' => 'NPR',
        'pan_no' => '301234567',
        'vat_no' => '301234567',
        'address' => 'Tilottama, Rupandehi',
        'city' => 'Butwal',
    ]);

    app(PermissionRegistrar::class)->setPermissionsTeamId($this->organization->id);
    app(TenantContext::class)->setOrganizationId($this->organization->id);

    $this->user = User::create([
        'name' => 'Accountant',
        'email' => 'accounts@tilottama.test',
        'password' => Hash::make('password'),
        'organization_id' => $this->organization->id,
        'is_active' => true,
    ]);

    $this->project = Project::create([
        'organization_id' => $this->organization->id,
        'name' => 'Tilottama Greens',
        'code' => 'TG',
        'status' => 'active',
    ]);

    $this->customer = Customer::create([
        'organization_id' => $this->organization->id,
        'name' => 'Sita Gurung',
        'phone' => '9841234567',
        'assigned_to' => $this->user->id,
    ]);
});

function nepalAuthHeaders(User $user): array
{
    return [
        'Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken,
        'Accept' => 'application/json',
    ];
}

it('stores land area in the seller unit and normalises it to square feet', function (): void {
    $unit = Unit::create([
        'organization_id' => $this->organization->id,
        'project_id' => $this->project->id,
        'code' => 'PLOT-12',
        'type' => 'plot',
        'area_value' => 4,
        'area_unit' => AreaUnit::Aana->value,
        'kitta_no' => '1287',
        'lalpurja_no' => 'LP-4421',
        'ward' => '6',
        'mouja' => 'Manigram',
        'price' => 12000000,
    ]);

    expect((float) $unit->fresh()->area_sqft)->toBe(1369.0);
    expect($unit->areaSummary()['formatted'])->toBe('0-4-0-0 ropani-aana-paisa-daam');
    expect($unit->fresh()->kitta_no)->toBe('1287');
});

it('backfills the quoted area when only square feet are supplied', function (): void {
    $unit = Unit::create([
        'organization_id' => $this->organization->id,
        'project_id' => $this->project->id,
        'code' => 'A-101',
        'type' => '2BHK',
        'area_sqft' => 1250,
        'price' => 15000000,
    ]);

    expect($unit->fresh()->area_unit)->toBe(AreaUnit::Sqft);
    expect((float) $unit->fresh()->area_value)->toBe(1250.0);
});

it('allocates receipt numbers per organisation and Nepali fiscal year', function (): void {
    $unit = Unit::create([
        'organization_id' => $this->organization->id,
        'project_id' => $this->project->id,
        'code' => 'A-102',
        'price' => 15000000,
    ]);

    $booking = Booking::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'unit_id' => $unit->id,
        'project_id' => $this->project->id,
        'code' => 'BK-1',
        'total_amount' => 15000000,
    ]);

    $service = app(PaymentService::class);

    // Shrawan 2081 -> FY 2081/82
    $first = $service->record([
        'organization_id' => $this->organization->id,
        'booking_id' => $booking->id,
        'customer_id' => $this->customer->id,
        'amount' => 500000,
        'paid_at' => '2024-08-01',
        'recorded_by' => $this->user->id,
    ]);

    $second = $service->record([
        'organization_id' => $this->organization->id,
        'booking_id' => $booking->id,
        'customer_id' => $this->customer->id,
        'amount' => 250000,
        'paid_at' => '2024-09-01',
        'recorded_by' => $this->user->id,
    ]);

    // Ashadh 2082 is still FY 2081/82; Shrawan 2082 starts a new sequence.
    $newYear = $service->record([
        'organization_id' => $this->organization->id,
        'booking_id' => $booking->id,
        'customer_id' => $this->customer->id,
        'amount' => 100000,
        'paid_at' => '2025-08-01',
        'recorded_by' => $this->user->id,
    ]);

    expect($first->receipt_no)->toBe('TH/2081-82/000001');
    expect($first->fiscal_year)->toBe('2081/82');
    expect($second->receipt_no)->toBe('TH/2081-82/000002');
    expect($newYear->receipt_no)->toBe('TH/2082-83/000001');
    expect($newYear->fiscal_year)->toBe('2082/83');
});

it('renders a printable receipt with PAN, BS date and amount in words', function (): void {
    $unit = Unit::create([
        'organization_id' => $this->organization->id,
        'project_id' => $this->project->id,
        'code' => 'A-103',
        'price' => 15000000,
    ]);

    $booking = Booking::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'unit_id' => $unit->id,
        'project_id' => $this->project->id,
        'code' => 'BK-2',
        'total_amount' => 15000000,
    ]);

    $payment = app(PaymentService::class)->record([
        'organization_id' => $this->organization->id,
        'booking_id' => $booking->id,
        'customer_id' => $this->customer->id,
        'amount' => 1500000,
        'paid_at' => '2024-08-01',
        'recorded_by' => $this->user->id,
    ]);

    $response = $this->get("/api/v1/payments/{$payment->id}/receipt", nepalAuthHeaders($this->user));

    $response->assertOk();
    $html = $response->getContent();

    expect($html)->toContain('PAN: 301234567');
    expect($html)->toContain('TH/2081-82/000001');
    expect($html)->toContain('2081/82');
    expect($html)->toContain('17 Shrawan 2081');
    expect($html)->toContain('Rs. 15,00,000.00');
    expect($html)->toContain('Rupees Fifteen Lakh Only');
});

it('exposes BS dates alongside Gregorian dates in the payments API', function (): void {
    $unit = Unit::create([
        'organization_id' => $this->organization->id,
        'project_id' => $this->project->id,
        'code' => 'A-104',
        'price' => 15000000,
    ]);

    $booking = Booking::create([
        'organization_id' => $this->organization->id,
        'customer_id' => $this->customer->id,
        'unit_id' => $unit->id,
        'project_id' => $this->project->id,
        'code' => 'BK-3',
        'total_amount' => 15000000,
    ]);

    $payment = app(PaymentService::class)->record([
        'organization_id' => $this->organization->id,
        'booking_id' => $booking->id,
        'customer_id' => $this->customer->id,
        'amount' => 500000,
        'paid_at' => '2024-08-01',
        'recorded_by' => $this->user->id,
    ]);

    $response = $this->getJson("/api/v1/payments/{$payment->id}", nepalAuthHeaders($this->user));

    $response->assertOk()
        ->assertJsonPath('data.paid_at', '2024-08-01')
        ->assertJsonPath('data.paid_at_bs', '2081-04-17')
        ->assertJsonPath('data.amount_formatted', 'Rs. 5,00,000.00');
});

it('normalises phone numbers on write', function (): void {
    $lead = Lead::create([
        'organization_id' => $this->organization->id,
        'name' => 'Ram Thapa',
        'phone' => '  977-9812345678 ',
        'source' => 'manual',
        'status' => 'new',
        'priority' => 'medium',
    ]);

    expect($lead->fresh()->phone)->toBe('+9779812345678');
});

it('merges a repeat enquiry that arrives on the same number in another format', function (): void {
    $service = app(LeadService::class);

    $first = $service->create(CreateLeadData::fromArray([
        'name' => 'Bishnu Shrestha',
        'phone' => '9812345678',
        'source' => 'facebook',
        'created_by' => $this->user->id,
    ]));

    $second = $service->create(CreateLeadData::fromArray([
        'name' => 'Bishnu Shrestha',
        'phone' => '+977-981-234 5678',
        'email' => 'bishnu@example.com',
        'location' => 'Butwal',
        'budget' => 8000000,
        'source' => 'walk_in',
        'created_by' => $this->user->id,
    ]));

    expect($second->id)->toBe($first->id);
    expect(Lead::where('phone', '+9779812345678')->count())->toBe(1);
    expect($second->email)->toBe('bishnu@example.com');
    expect($second->location)->toBe('Butwal');
    expect($first->activities()->where('title', 'Duplicate enquiry merged')->exists())->toBeTrue();
});

it('rejects phone numbers that cannot be dialled', function (): void {
    $response = $this->postJson('/api/v1/leads', [
        'name' => 'Bad Number',
        'phone' => '12345',
        'source' => 'walk_in',
    ], nepalAuthHeaders($this->user));

    $response->assertStatus(422)->assertJsonValidationErrors('phone');
});
