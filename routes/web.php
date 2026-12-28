<?php

use App\Http\Controllers as C;
use Illuminate\Support\Facades\Route;

// معرفات السجلات أرقام فقط، وغير ذلك يعطي 404
Route::patterns(array_fill_keys([
    'user', 'department', 'clinic', 'specialty', 'test', 'schedule', 'insurance', 'service', 'medicine', 'expense',
    'patient', 'appointment', 'invoice', 'item', 'order', 'prescription', 'report', 'notice', 'batch', 'file',
    'leave', 'parameter', 'entry',
], '[0-9]{1,18}'));

// الصفحات العامة
Route::get('booking', [C\BookingController::class, 'create'])->name('booking.create');
Route::post('booking', [C\BookingController::class, 'store'])->middleware('throttle:5,1,booking')->name('booking.store');
Route::get('booking/track', [C\BookingController::class, 'track'])->name('booking.track');
Route::post('booking/track', [C\BookingController::class, 'track'])->middleware('throttle:10,1,track');
Route::post('booking/cancel', [C\BookingController::class, 'cancel'])->middleware('throttle:5,1,cancel')->name('booking.cancel');
Route::post('booking/confirm', [C\BookingController::class, 'confirmAttendance'])->middleware('throttle:5,1,attend')->name('booking.confirm');
Route::get('display', [C\HomeController::class, 'display'])->name('display');

Route::middleware('guest')->group(function () {
    Route::get('login', [C\AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [C\AuthController::class, 'login'])->middleware('throttle:10,1,login');
});

Route::middleware(['auth', 'auth.session', 'active'])->group(function () {
    Route::post('logout', [C\AuthController::class, 'logout'])->name('logout');
    Route::get('/', C\HomeController::class)->name('home');

    // الحساب والإشعارات
    Route::get('profile', [C\AccountController::class, 'profile'])->name('profile');
    Route::put('profile', [C\AccountController::class, 'update'])->name('profile.update');
    Route::get('notices', [C\AccountController::class, 'notices'])->name('notices.index');
    Route::post('notices/read-all', [C\AccountController::class, 'readAll'])->name('notices.readAll');
    Route::post('notices/{notice}', [C\AccountController::class, 'open'])->name('notices.open');

    // الإدارة
    Route::middleware('role:admin')->group(function () {
        Route::resource('users', C\UserController::class)->except('show');
        Route::resource('departments', C\DepartmentController::class)->except('show');
        Route::resource('clinics', C\ClinicController::class)->except('show');
        Route::resource('specialties', C\SpecialtyController::class)->except('show');
        Route::resource('tests', C\TestController::class)->except('show');
        Route::resource('schedules', C\ScheduleController::class)->except('show', 'index');
        Route::resource('insurances', C\InsuranceController::class)->except('show');
        Route::resource('services', C\ServiceController::class)->except('show');
        Route::get('tests/{test}/parameters', [C\ParameterController::class, 'index'])->name('parameters.index');
        Route::post('tests/{test}/parameters', [C\ParameterController::class, 'store'])->name('parameters.store');
        Route::delete('parameters/{parameter}', [C\ParameterController::class, 'destroy'])->name('parameters.destroy');
        Route::get('leaves', [C\LeaveController::class, 'index'])->name('leaves.index');
        Route::post('leaves', [C\LeaveController::class, 'store'])->name('leaves.store');
        Route::delete('leaves/{leave}', [C\LeaveController::class, 'destroy'])->name('leaves.destroy');
        Route::get('settings', [C\AdminController::class, 'settings'])->name('settings');
        Route::put('settings', [C\AdminController::class, 'saveSettings'])->name('settings.save');
        Route::get('activity', [C\AdminController::class, 'activity'])->name('activity');
        Route::delete('patient-files/{file}', [C\PatientProfileController::class, 'deleteFile'])->name('files.destroy');
    });

    Route::get('schedules', [C\ScheduleController::class, 'index'])
        ->middleware('role:admin,receptionist,doctor')->name('schedules.index');

    // الاستقبال
    Route::middleware('role:admin,receptionist')->group(function () {
        Route::resource('patients', C\PatientController::class)->except('show');
        Route::get('appointments/calendar', [C\AppointmentController::class, 'calendar'])->name('appointments.calendar');
        Route::resource('appointments', C\AppointmentController::class)->except('show');
        Route::post('appointments/{appointment}/confirm', [C\AppointmentController::class, 'confirm'])->name('appointments.confirm');
        Route::post('appointments/{appointment}/arrive', [C\AppointmentController::class, 'arrive'])->name('appointments.arrive');
        Route::post('appointments/{appointment}/cancel', [C\AppointmentController::class, 'cancel'])->name('appointments.cancel');
    });

    // التنبؤ بالغياب والجدولة التكيفية
    Route::middleware('role:admin,receptionist')->group(function () {
        Route::get('risk', [C\RiskController::class, 'index'])->name('risk.index');
        Route::post('risk/absent', [C\RiskController::class, 'markPast'])->name('risk.absent');
        Route::get('risk/{appointment}', [C\RiskController::class, 'show'])->name('risk.show');
        Route::post('risk/{appointment}/remind', [C\RiskController::class, 'remind'])->name('risk.remind');
        Route::post('risk/{appointment}/confirmed', [C\RiskController::class, 'confirmed'])->name('risk.confirmed');
        Route::post('risk/{appointment}/call', [C\RiskController::class, 'call'])->name('risk.call');
        Route::post('risk/{appointment}/no-show', [C\RiskController::class, 'noShow'])->name('risk.noShow');
        Route::post('risk/{appointment}/overbook', [C\RiskController::class, 'overbook'])->name('risk.overbook');
        Route::get('waitlist', [C\WaitlistController::class, 'index'])->name('waitlist.index');
        Route::post('waitlist', [C\WaitlistController::class, 'store'])->name('waitlist.store');
        Route::delete('waitlist/{entry}', [C\WaitlistController::class, 'destroy'])->name('waitlist.destroy');
    });
    Route::middleware('role:admin')->group(function () {
        Route::get('ai/model', [C\AiController::class, 'model'])->name('ai.model');
        Route::post('ai/model', [C\AiController::class, 'retrain'])->name('ai.retrain');
        Route::get('ai/simulation', [C\AiController::class, 'simulation'])->name('ai.simulation');
    });

    // ملف المريض
    Route::middleware('role:admin,receptionist,nurse,doctor,accountant')->group(function () {
        Route::get('search', [C\PatientProfileController::class, 'search'])->name('search');
        Route::get('patients/{patient}', [C\PatientProfileController::class, 'show'])->whereNumber('patient')->name('patients.show');
    });
    Route::middleware('role:admin,receptionist,nurse,doctor')->group(function () {
        Route::post('patients/{patient}/files', [C\PatientProfileController::class, 'upload'])->name('files.store');
        Route::get('patient-files/{file}', [C\PatientProfileController::class, 'download'])->name('files.show');
    });

    // الفواتير
    Route::middleware('role:admin,receptionist,accountant')->group(function () {
        Route::get('invoices', [C\InvoiceController::class, 'index'])->name('invoices.index');
        Route::post('invoices', [C\InvoiceController::class, 'store'])->name('invoices.store');
        Route::post('appointments/{appointment}/invoice', [C\InvoiceController::class, 'fromVisit'])->name('invoices.fromVisit');
        Route::get('invoices/{invoice}', [C\InvoiceController::class, 'show'])->name('invoices.show');
        Route::get('invoices/{invoice}/print', [C\InvoiceController::class, 'print'])->name('invoices.print');
        Route::post('invoices/{invoice}/items', [C\InvoiceController::class, 'addItem'])->name('invoices.items.store');
        Route::delete('invoice-items/{item}', [C\InvoiceController::class, 'removeItem'])->name('invoices.items.destroy');
        Route::post('invoices/{invoice}/payments', [C\InvoiceController::class, 'pay'])->name('invoices.pay');
    });
    Route::middleware('role:admin,accountant')->group(function () {
        Route::put('invoices/{invoice}/discount', [C\InvoiceController::class, 'discount'])->name('invoices.discount');
        Route::post('invoices/{invoice}/cancel', [C\InvoiceController::class, 'cancel'])->name('invoices.cancel');
        Route::resource('expenses', C\ExpenseController::class)->except('show');
        Route::get('reports', [C\ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export/{type}', [C\ReportController::class, 'export'])->whereIn('type', ['payments', 'appointments'])->name('reports.export');
    });

    // الصيدلية
    Route::middleware('role:admin,pharmacist')->group(function () {
        Route::resource('medicines', C\MedicineController::class)->except('show');
        Route::get('medicines/{medicine}/stock', [C\PharmacyController::class, 'stock'])->name('medicines.stock');
        Route::post('medicines/{medicine}/stock', [C\PharmacyController::class, 'addBatch'])->name('medicines.batches.store');
        Route::post('batches/{batch}/discard', [C\PharmacyController::class, 'discard'])->name('batches.discard');
        Route::get('pharmacy', [C\PharmacyController::class, 'index'])->name('pharmacy.index');
        Route::post('pharmacy/{prescription}/dispense', [C\PharmacyController::class, 'dispense'])->name('pharmacy.dispense');
    });

    Route::get('queue', [C\VisitController::class, 'queue'])
        ->middleware('role:admin,receptionist,nurse,doctor')->name('queue');

    // التمريض
    Route::middleware('role:admin,nurse')->group(function () {
        Route::get('visits/{appointment}/vitals', [C\VisitController::class, 'vitals'])->name('visits.vitals');
        Route::put('visits/{appointment}/vitals', [C\VisitController::class, 'saveVitals'])->name('visits.vitals.save');
    });
    Route::post('visits/{appointment}/enter', [C\VisitController::class, 'enter'])
        ->middleware('role:nurse,doctor,admin')->name('visits.enter');

    // الزيارة والمطبوعات الطبية
    Route::middleware('role:doctor,admin')->group(function () {
        Route::get('visits/{appointment}', [C\VisitController::class, 'show'])->name('visits.show');
        Route::get('visits/{appointment}/prescription', [C\MedicalReportController::class, 'prescription'])->name('visits.prescription');
        Route::get('medical-reports/{report}', [C\MedicalReportController::class, 'show'])->name('reports.medical');
    });

    // الطبيب
    Route::middleware('role:doctor')->group(function () {
        Route::put('visits/{appointment}/diagnosis', [C\VisitController::class, 'diagnose'])->name('visits.diagnose');
        Route::post('visits/{appointment}/complete', [C\VisitController::class, 'complete'])->name('visits.complete');
        Route::post('visits/{appointment}/prescriptions', [C\VisitController::class, 'addPrescription'])->name('prescriptions.store');
        Route::put('prescriptions/{prescription}', [C\VisitController::class, 'updatePrescription'])->name('prescriptions.update');
        Route::delete('prescriptions/{prescription}', [C\VisitController::class, 'deletePrescription'])->name('prescriptions.destroy');
        Route::post('visits/{appointment}/orders', [C\VisitController::class, 'addOrder'])->name('orders.store');
        Route::delete('orders/{order}', [C\VisitController::class, 'deleteOrder'])->name('orders.destroy');
        Route::post('visits/{appointment}/reports', [C\MedicalReportController::class, 'store'])->name('reports.store');
        Route::delete('medical-reports/{report}', [C\MedicalReportController::class, 'destroy'])->name('reports.destroy');
    });

    // المخبر والأشعة
    Route::middleware('role:admin,lab_tech,radiology_tech')->group(function () {
        Route::get('orders', [C\OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [C\OrderController::class, 'show'])->name('orders.show');
    });
    Route::middleware('role:lab_tech,radiology_tech')->group(function () {
        Route::post('orders/{order}/start', [C\OrderController::class, 'start'])->name('orders.start');
        Route::put('orders/{order}/result', [C\OrderController::class, 'result'])->name('orders.result');
    });
    Route::middleware('role:admin,doctor,lab_tech,radiology_tech')->group(function () {
        Route::get('orders/{order}/file', [C\OrderController::class, 'file'])->name('orders.file');
        Route::get('orders/{order}/print', [C\OrderController::class, 'print'])->name('orders.print');
    });
});
