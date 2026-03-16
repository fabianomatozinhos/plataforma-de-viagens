<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('travel_orders', function (Blueprint $table) {
            $table->string('reference_code', 11)->nullable()->after('id');
        });

        $travelOrderIds = DB::table('travel_orders')->pluck('id');

        foreach ($travelOrderIds as $travelOrderId) {
            DB::table('travel_orders')
                ->where('id', $travelOrderId)
                ->update(['reference_code' => $this->generateReferenceCode()]);
        }

        Schema::table('travel_orders', function (Blueprint $table) {
            $table->unique('reference_code');
        });
    }

    public function down(): void
    {
        Schema::table('travel_orders', function (Blueprint $table) {
            $table->dropUnique(['reference_code']);
            $table->dropColumn('reference_code');
        });
    }

    private function generateReferenceCode(): string
    {
        do {
            $referenceCode = 'PV-'.Str::upper(Str::random(8));
        } while (DB::table('travel_orders')->where('reference_code', $referenceCode)->exists());

        return $referenceCode;
    }
};