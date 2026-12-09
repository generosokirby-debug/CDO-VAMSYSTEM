<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('cdo_records', 'employee_id')) {
            Schema::table('cdo_records', function (Blueprint $table): void {
                $table->string('employee_id', 40)->nullable()->unique()->after('id');
            });
        }

        DB::table('cdo_records')
            ->whereNull('employee_id')
            ->orderBy('id')
            ->chunkById(100, function (Collection $records): void {
                foreach ($records as $record) {
                    DB::table('cdo_records')
                        ->where('id', $record->id)
                        ->update(['employee_id' => 'CDO-'.str_pad((string) $record->id, 6, '0', STR_PAD_LEFT)]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The column belongs to the original domain migration and may predate this repair.
    }
};
