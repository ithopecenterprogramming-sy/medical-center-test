<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_order_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('unit', 30)->nullable();
            $table->decimal('min_value', 12, 3)->nullable();
            $table->decimal('max_value', 12, 3)->nullable();
            $table->decimal('value', 12, 3);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_results');
    }
};
