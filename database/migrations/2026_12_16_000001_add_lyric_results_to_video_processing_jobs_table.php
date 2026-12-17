<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('video_processing_jobs', function (Blueprint $table) {
            // Kept apart from "results" (fingerprint) so the cue sheet code is unaffected
            $table->json('lyric_results')->nullable();
        });
    }

    public function down()
    {
        Schema::table('video_processing_jobs', function (Blueprint $table) {
            $table->dropColumn('lyric_results');
        });
    }
};
