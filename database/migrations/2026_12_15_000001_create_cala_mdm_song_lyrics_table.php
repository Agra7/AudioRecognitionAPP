<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('cala_mdm_song_lyrics', function (Blueprint $table) {
            $table->string('szsongid')->primary();
            $table->text('szlyrics')->nullable();
            $table->text('szsyncedlyrics')->nullable(); // LRC format, with timestamps
            $table->string('szlanguage', 10)->nullable(); // id, en, ja, ...
            $table->boolean('binstrumental')->default(false);
            $table->string('szsource')->default('manual'); // file:<name>, lrclib:<id> or manual
            $table->timestamps();

            $table->foreign('szsongid')
                  ->references('szsongid')
                  ->on('cala_mdm_songs')
                  ->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('cala_mdm_song_lyrics');
    }
};
