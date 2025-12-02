<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('cala_trx_cuesheetitem', function (Blueprint $table) {
            $table->string('szcuesheetid');
            $table->string('szfileid');
            $table->decimal('shitem'); // Changed from smallInteger to decimal (numeric in DB)
            $table->string('sziswc')->default('');
            $table->string('szisrc')->default('');
            $table->string('szsongid'); // ADDED - missing in your migration
            $table->string('szsongtitle')->nullable();
            $table->string('szcomposerid');
            $table->string('szcomposername')->nullable();
            $table->string('szartistid')->nullable();
            $table->string('szartistname')->nullable();
            $table->date('dtmstarttime'); // Changed from timestamp to date
            $table->date('dtmendtime'); // Changed from timestamp to date
            $table->date('dtmduration'); // Changed from timestamp to date
            $table->decimal('decconfidence')->nullable(); // ADDED - missing in your migration
            $table->decimal('rn_songsong_id');
            
            // REMOVED: bactive, szcreatedby, szupdateby, dtmcreated, dtmupdated
            // These don't exist in the actual database
            
            // No primary key defined in the actual DB schema
            
            $table->foreign('szcuesheetid')
                  ->references('szcuesheetid')
                  ->on('cala_trx_cuesheet')
                  ->onDelete('no action')
                  ->onUpdate('no action');
                  
            $table->foreign('szfileid')
                  ->references('szfileid')
                  ->on('cala_trx_file')
                  ->onDelete('no action')
                  ->onUpdate('no action');
        });
        
        // Add indexes
        Schema::table('cala_trx_cuesheetitem', function (Blueprint $table) {
            $table->index('szcuesheetid', 'idx_cuesheetitem_cuesheetid');
            $table->index('szfileid', 'idx_cuesheetitem_fileid');
            $table->index(['szcuesheetid', 'shitem'], 'idx_cuesheetitem_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('cala_trx_cuesheetitem');
    }
};