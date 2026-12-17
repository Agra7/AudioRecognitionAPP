<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Song times in a cue sheet are stored in seconds, but the table was created with date columns.
 * Older databases were corrected by hand, so only columns that are still dates are changed.
 */
return new class extends Migration
{
    public function up()
    {
        foreach (['dtmstarttime', 'dtmendtime', 'dtmduration'] as $column) {
            if (Schema::getColumnType('cala_trx_cuesheetitem', $column) === 'date') {
                // A date cannot be converted to seconds; rows written before the correction become 0
                DB::statement("ALTER TABLE cala_trx_cuesheetitem ALTER COLUMN {$column} TYPE numeric USING 0");
            }
        }
    }

    public function down()
    {
        // Left empty on purpose: the original date columns could not hold song times
    }
};
