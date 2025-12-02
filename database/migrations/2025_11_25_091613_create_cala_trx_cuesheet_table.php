<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('cala_trx_cuesheet', function (Blueprint $table) {
            $table->string('szcuesheetid')->primary();
            $table->string('szfileid');
            $table->decimal('dectotalsongs', 10, 0);
            $table->date('dtmtotalduration');  // Changed from timestamp to date
            $table->boolean('bactive')->default(false);  // Note: DB has NOT NULL but no default in schema
            $table->string('szcreatedby');
            $table->string('szupdateby')->nullable();
            $table->date('dtmcreated');  // Changed from timestamp to date
            $table->date('dtmupdated');  // Changed from timestamp to date
            
            $table->foreign('szfileid')
                  ->references('szfileid')
                  ->on('cala_trx_file')
                  ->onDelete('no action')  // Changed from cascade
                  ->onUpdate('no action');
        });
        
        // Add indexes
        Schema::table('cala_trx_cuesheet', function (Blueprint $table) {
            $table->index('szfileid', 'idx_cuesheet_fileid');
            $table->index('szcuesheetid', 'idx_cuesheet_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('cala_trx_cuesheet');
    }
};