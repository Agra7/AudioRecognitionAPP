<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('video_processing_jobs', function (Blueprint $table) {
            $table->string('szfileid')->nullable()->after('results');
        });
    }

    public function down()
    {
        Schema::table('video_processing_jobs', function (Blueprint $table) {
            $table->dropColumn('szfileid');
        });
    }
};