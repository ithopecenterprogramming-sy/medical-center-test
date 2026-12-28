<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->unsignedBigInteger('medicine_id')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->dateTime('dispensed_at')->nullable();
            $table->unsignedBigInteger('dispensed_by')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('prescriptions', fn (Blueprint $table) => $table->dropColumn(['medicine_id', 'quantity', 'dispensed_at', 'dispensed_by']));
    }
};
