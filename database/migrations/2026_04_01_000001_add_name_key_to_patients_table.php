<?php

use App\Support\Text;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->string('name_key')->nullable()->index();
        });

        DB::table('patients')->orderBy('id')->each(function ($patient) {
            DB::table('patients')->where('id', $patient->id)->update([
                'name_key' => Text::key($patient->name),
                'phone' => Text::phone($patient->phone),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('patients', fn (Blueprint $table) => $table->dropIndex(['name_key']));
        Schema::table('patients', fn (Blueprint $table) => $table->dropColumn(['name_key']));
    }
};
