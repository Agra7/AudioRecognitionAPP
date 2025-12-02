<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        // Fix cala_trx_file.dtmtotalduration from date to decimal
        DB::statement('ALTER TABLE cala_trx_file ALTER COLUMN dtmtotalduration TYPE NUMERIC(10,2) USING 0');
        
        // Fix cala_trx_cuesheet.dtmtotalduration from date to decimal  
        DB::statement('ALTER TABLE cala_trx_cuesheet ALTER COLUMN dtmtotalduration TYPE NUMERIC(10,2) USING 0');
    }

    public function down()
    {
        // Revert back to date (not recommended, but for rollback purposes)
        DB::statement('ALTER TABLE cala_trx_file ALTER COLUMN dtmtotalduration TYPE DATE USING NULL');
        DB::statement('ALTER TABLE cala_trx_cuesheet ALTER COLUMN dtmtotalduration TYPE DATE USING NULL');
    }
};
