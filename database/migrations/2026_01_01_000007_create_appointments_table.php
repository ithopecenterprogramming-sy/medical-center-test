<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('clinic_id')->constrained()->restrictOnDelete();
            $table->date('date')->index();
            $table->time('time');
            // يمنع حجز نفس الموعد مرتين، ويصبح NULL عند الإلغاء
            $table->string('slot_key')->nullable()->unique();
            $table->string('status', 20)->index(); // pending, booked, waiting, with_doctor, completed, cancelled
            $table->string('source', 20)->default('reception'); // reception, online
            $table->text('notes')->nullable();
            $table->dateTime('arrived_at')->nullable();
            // العلامات الحيوية (التمريض)
            $table->string('blood_pressure', 20)->nullable();
            $table->decimal('temperature', 4, 1)->nullable();
            $table->unsignedSmallInteger('pulse')->nullable();
            $table->decimal('weight', 5, 1)->nullable();
            // الطبيب
            $table->text('diagnosis')->nullable();
            $table->text('doctor_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
