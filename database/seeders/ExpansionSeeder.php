<?php

namespace Database\Seeders;

use App\Models\InsuranceCompany;
use App\Models\Medicine;
use App\Models\Service;
use App\Models\Test;
use App\Models\User;
use Illuminate\Database\Seeder;

/** بيانات تجريبية للوحدات الإضافية. آمن لإعادة التشغيل ولا يغير البيانات الموجودة. */
class ExpansionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['pharmacist' => 'الصيدلي', 'accountant' => 'المحاسب'] as $role => $name) {
            User::firstOrCreate(['email' => "$role@clinic.test"], ['name' => $name, 'password' => 'password', 'role' => $role]);
        }

        // أسعار تجريبية للسجلات التي لا سعر لها
        User::where('role', 'doctor')->where('consultation_fee', 0)->update(['consultation_fee' => 50000]);
        Test::where('price', 0)->update(['price' => 30000]);

        foreach (['ضماد' => 10000, 'حقنة عضلية' => 8000, 'تخطيط قلب' => 25000] as $name => $price) {
            Service::firstOrCreate(['name' => $name], ['price' => $price]);
        }

        InsuranceCompany::firstOrCreate(['name' => 'شركة تأمين تجريبية'], ['coverage_percent' => 70]);

        $cbc = Test::where('type', 'lab')->where('name', 'like', '%CBC%')->first();
        if ($cbc && ! $cbc->parameters()->exists()) {
            $cbc->parameters()->createMany([
                ['name' => 'Hemoglobin', 'unit' => 'g/dL', 'min_value' => 12, 'max_value' => 17],
                ['name' => 'WBC', 'unit' => '10^3/uL', 'min_value' => 4, 'max_value' => 11],
                ['name' => 'Platelets', 'unit' => '10^3/uL', 'min_value' => 150, 'max_value' => 450],
            ]);
        }

        foreach (['Paracetamol 500mg' => 5000, 'Amoxicillin 500mg' => 15000, 'Omeprazole 20mg' => 12000] as $name => $price) {
            $medicine = Medicine::firstOrCreate(['name' => $name], ['price' => $price]);
            if ($medicine->wasRecentlyCreated) {
                $medicine->batches()->create(['quantity' => 100, 'batch_number' => 'DEMO', 'expiry_date' => today()->addYear()->format('Y-m-d')]);
                $medicine->movements()->create(['quantity' => 100, 'reason' => 'رصيد تجريبي']);
            }
        }
    }
}
