<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('cala_trx_file', function (Blueprint $table) {
            $table->string('szfileid')->primary();
            $table->string('szfilename');
            $table->string('szurl')->nullable();  // Changed from text to string
            $table->string('szformat');
            $table->date('dtmduration');  // Changed from timestamp to date
            $table->float('decsizemb');   // Changed from decimal to float (real in DB)
            $table->text('szdescription')->nullable();
            $table->decimal('dectotalsongs')->nullable();  // ADDED
            $table->date('dtmtotalduration')->nullable();  // ADDED
            $table->string('szstatus')->default('Uploading');
            $table->boolean('bactive')->default(true);
            $table->string('szcreatedby')->default('Admin');
            $table->string('szupdateby')->nullable()->default('Admin');
            $table->date('dtmcreated')->default(DB::raw('CURRENT_DATE'));  // Changed from timestamp
            $table->date('dtmupdated')->default(DB::raw('CURRENT_DATE'));  // Changed from timestamp
        });
        
        // Add index
        Schema::table('cala_trx_file', function (Blueprint $table) {
            $table->index('szstatus', 'idx_cala_trx_file_status');
        });
    }

    public function down()
    {
        Schema::dropIfExists('cala_trx_file');
    }
};