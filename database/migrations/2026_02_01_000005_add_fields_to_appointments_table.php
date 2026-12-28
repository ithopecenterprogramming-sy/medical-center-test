<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->unsignedSmallInteger('queue_number')->nullable();
            $table->string('tracking_code', 12)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('appointments', fn (Blueprint $table) => $table->dropIndex(['tracking_code']));
        Schema::table('appointments', fn (Blueprint $table) => $table->dropColumn(['queue_number', 'tracking_code']));
    }
};
