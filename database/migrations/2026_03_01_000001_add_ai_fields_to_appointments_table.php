<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->string('visit_type', 10)->default('short');
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->dateTime('rescheduled_at')->nullable();
            $table->dateTime('reminded_at')->nullable();
            $table->dateTime('confirmed_at')->nullable();
            $table->dateTime('called_at')->nullable();
            $table->string('call_note')->nullable();
            $table->boolean('is_overbook')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('appointments', fn (Blueprint $table) => $table->dropColumn(['visit_type', 'duration_minutes', 'rescheduled_at', 'reminded_at', 'confirmed_at', 'called_at', 'call_note', 'is_overbook']));
    }
};
