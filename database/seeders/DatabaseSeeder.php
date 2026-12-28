<?php

namespace Database\Seeders;

use App\Models\Clinic;
use App\Models\Department;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use App\Models\Specialty;
use App\Models\Test;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** بيانات تجريبية: كلمة مرور جميع الحسابات password */
    public function run(): void
    {
        $users = [];
        foreach ([
            'admin' => 'المدير',
            'receptionist' => 'موظف الاستقبال',
            'nurse' => 'الممرضة',
            'doctor' => 'د. أحمد',
            'lab_tech' => 'فني المخبر',
            'radiology_tech' => 'فني الأشعة',
        ] as $role => $name) {
            $users[$role] = User::create([
                'name' => $name,
                'email' => str_replace('_tech', '', $role).'@clinic.test',
                'password' => 'password',
                'role' => $role,
            ]);
        }

        $internal = Department::create(['name' => 'الداخلية']);
        Department::create(['name' => 'المخبر']);
        Department::create(['name' => 'الأشعة']);

        $clinic = Clinic::create(['name' => 'العيادة الداخلية 1', 'department_id' => $internal->id, 'location' => 'الطابق الأول']);

        $specialty = Specialty::create(['name' => 'أمراض داخلية']);
        Specialty::create(['name' => 'أمراض قلبية']);
        $users['doctor']->specialties()->attach($specialty);

        foreach (array_keys(DoctorSchedule::DAYS) as $day) {
            if ($day !== 5) {
                DoctorSchedule::create([
                    'doctor_id' => $users['doctor']->id, 'clinic_id' => $clinic->id, 'day_of_week' => $day,
                    'start_time' => '09:00:00', 'end_time' => '17:00:00', 'slot_minutes' => 20,
                ]);
            }
        }

        foreach (['lab' => ['تعداد دم كامل CBC', 'سكر صيامي', 'وظائف كلية'], 'radiology' => ['صورة صدر بسيطة', 'إيكو بطن', 'طبقي محوري']] as $type => $names) {
            foreach ($names as $name) {
                Test::create(compact('type', 'name'));
            }
        }

        Patient::create(['name' => 'مريض تجريبي', 'phone' => '0999999999', 'gender' => 'male', 'birth_date' => '1990-01-01']);

        $this->call(ExpansionSeeder::class);
    }
}
