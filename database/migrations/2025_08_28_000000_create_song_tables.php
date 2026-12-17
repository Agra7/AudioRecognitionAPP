<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * These tables were first created by hand, so older databases already have them:
 * nothing is changed there.
 */
return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('cala_mdm_songs')) {
            Schema::create('cala_mdm_songs', function (Blueprint $table) {
                $table->string('szsongid', 255)->primary();
                $table->string('szsongtitle', 1000);
                $table->string('szcomposerid')->nullable();
                $table->string('szperformerid')->nullable();
                $table->boolean('bactive');
                $table->string('szcreatedby');
                $table->date('dtmcreated');
                $table->date('dtmupdated');

                $table->index('szsongtitle', 'idx_songs_title');
            });

            DB::statement('CREATE INDEX idx_songs_active ON cala_mdm_songs (bactive) WHERE bactive = true');
        }

        if (!Schema::hasTable('CALA_MDM_FINGERPRINTS')) {
            Schema::create('CALA_MDM_FINGERPRINTS', function (Blueprint $table) {
                $table->string('szSongID');
                $table->float('offSetTime', 24)->nullable();
                $table->bigInteger('intHash')->nullable();
                $table->integer('No')->generatedAs()->always()->primary();

                $table->foreign('szSongID', 'cala_mdm_fingerprints_szsongid_fkey')
                    ->references('szsongid')->on('cala_mdm_songs');

                $table->index('intHash', 'idx_fingerprints_hash');
                $table->index(['intHash', 'szSongID'], 'idx_fingerprints_hash_songid');
                $table->index(['szSongID', 'intHash', 'offSetTime'], 'idx_fingerprints_song_hash_time');
                $table->index('szSongID', 'idx_fingerprints_songid');
            });
        }
    }

    public function down()
    {
        // Left empty on purpose: rolling back must never delete the song library
    }
};
