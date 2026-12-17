<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Older databases got this column by hand
        if (!Schema::hasColumn('video_processing_jobs', 'original_filename')) {
            Schema::table('video_processing_jobs', function (Blueprint $table) {
                $table->string('original_filename')->nullable();
            });
        }
    }

    public function down()
    {
        Schema::table('video_processing_jobs', function (Blueprint $table) {
            $table->dropColumn('original_filename');
        });
    }
};
