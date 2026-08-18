<?php

use App\Core\Support\NepaliPhone;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table) {
            $table->string('pan_no', 20)->nullable()->after('phone');
            $table->string('vat_no', 20)->nullable()->after('pan_no');
            $table->string('registration_no', 50)->nullable()->after('vat_no');
            // Receipt numbers are per-org and per-fiscal-year: TH/2081-82/000123
            $table->string('receipt_prefix', 20)->nullable()->after('registration_no');
            // Which land measurement system this tenant quotes in.
            $table->string('area_system', 10)->default('metric')->after('receipt_prefix');
            $table->string('date_system', 10)->default('bs')->after('area_system');
        });

        Schema::table('units', function (Blueprint $table) {
            // Quoted area in the seller's own unit; area_sqft stays the normalised value.
            $table->decimal('area_value', 14, 4)->nullable()->after('area_sqft');
            $table->string('area_unit', 10)->default('sqft')->after('area_value');
            // Land parcel identity from the Malpot (land revenue) office.
            $table->string('kitta_no', 50)->nullable()->after('area_unit');
            $table->string('lalpurja_no', 50)->nullable()->after('kitta_no');
            $table->string('ward', 10)->nullable()->after('lalpurja_no');
            $table->string('mouja', 100)->nullable()->after('ward');
            $table->index(['organization_id', 'kitta_no']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->string('fiscal_year', 10)->nullable()->after('receipt_no');
            $table->unique(['organization_id', 'receipt_no'], 'payments_org_receipt_unique');
        });

        $this->normalizePhones();
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique('payments_org_receipt_unique');
            $table->dropColumn('fiscal_year');
        });

        Schema::table('units', function (Blueprint $table) {
            $table->dropIndex(['organization_id', 'kitta_no']);
            $table->dropColumn(['area_value', 'area_unit', 'kitta_no', 'lalpurja_no', 'ward', 'mouja']);
        });

        Schema::table('organizations', function (Blueprint $table) {
            $table->dropColumn([
                'pan_no', 'vat_no', 'registration_no', 'receipt_prefix', 'area_system', 'date_system',
            ]);
        });
    }

    /**
     * Bring existing phone numbers to E.164 so duplicate detection and
     * SMS/WhatsApp delivery work on historical records too.
     */
    private function normalizePhones(): void
    {
        foreach (['leads', 'customers', 'customer_family_members'] as $table) {
            DB::table($table)->select('id', 'phone')->orderBy('id')->chunk(500, function ($rows) use ($table) {
                foreach ($rows as $row) {
                    $normalized = NepaliPhone::normalize($row->phone);

                    if ($normalized !== null && $normalized !== $row->phone) {
                        DB::table($table)->where('id', $row->id)->update(['phone' => $normalized]);
                    }
                }
            });
        }
    }
};
