<?php

use App\Http\Controllers\BillingController;
use App\Http\Controllers\BranchAccessController;
use App\Http\Controllers\ChargeController;
use App\Http\Controllers\ClinicalEntryController;
use App\Http\Controllers\ConsultationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DiagnosisController;
use App\Http\Controllers\HandOverController;
use App\Http\Controllers\InvoicePrintController;
use App\Http\Controllers\LaboratoryController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PharmacyController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\TriageController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VisitController;
use App\Http\Controllers\VisitSummaryController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::bind('user', fn (string $value): User => User::query()
    ->where('facility_id', auth()->user()?->facility_id)
    ->whereKey($value)
    ->firstOrFail());

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::redirect('reception', '/patients')->name('reception.index');

    Route::get('patients', [PatientController::class, 'index'])->name('patients.index');
    Route::post('patients', [PatientController::class, 'store'])->name('patients.store');
    Route::post('patients/{patient}/visits', [VisitController::class, 'store'])
        ->name('patients.visits.store');
    Route::get('queue', [QueueController::class, 'index'])->name('queue.index');
    Route::post('queue/visits/{visit}/triage-room', [QueueController::class, 'assign'])
        ->name('queue.triage-room.store');
    Route::get('triage', [TriageController::class, 'index'])->name('triage.index');
    Route::post('visits/{visit}/vitals', [TriageController::class, 'store'])
        ->name('visits.vitals.store');
    Route::post('visits/{visit}/procedures', [TriageController::class, 'storeProcedure'])
        ->name('visits.procedures.store');
    Route::post('visits/{visit}/queue/move', [TriageController::class, 'move'])
        ->middleware('can:triage.record')
        ->name('visits.queue.move');
    Route::get('consultations', [ConsultationController::class, 'index'])
        ->name('consultations.index');
    Route::get('laboratory', [LaboratoryController::class, 'index'])
        ->name('laboratory.index');
    Route::get('pharmacy', [PharmacyController::class, 'index'])
        ->name('pharmacy.index');
    Route::post('laboratory/orders/{order}/sample', [LaboratoryController::class, 'collectSample'])
        ->name('laboratory.orders.collect-sample');
    Route::post('laboratory/orders/{order}/results', [LaboratoryController::class, 'storeResult'])
        ->name('laboratory.orders.results.store');
    Route::post('laboratory/orders/{order}/approve', [LaboratoryController::class, 'approveResults'])
        ->name('laboratory.orders.results.approve');
    Route::get('visits/{visit}/consultation', [ConsultationController::class, 'show'])
        ->name('visits.consultations.show');
    Route::post('visits/{visit}/consultations', [ConsultationController::class, 'store'])
        ->name('visits.consultations.store');
    Route::post('visits/{visit}/clinical-entries', [ClinicalEntryController::class, 'store'])
        ->name('visits.clinical-entries.store');
    Route::delete('visits/{visit}/clinical-entries/{entry}', [ClinicalEntryController::class, 'destroy'])
        ->name('visits.clinical-entries.destroy');
    Route::get('visits/{visit}/summary', [VisitSummaryController::class, 'show'])
        ->name('visits.summary');
    Route::post('visits/{visit}/orders', [OrderController::class, 'store'])
        ->name('visits.orders.store');
    Route::get('icd11', [DiagnosisController::class, 'search'])->name('icd11.search');
    Route::post('visits/{visit}/diagnoses', [DiagnosisController::class, 'store'])->name('visits.diagnoses.store');
    Route::post('visits/{visit}/order-and-send', [DiagnosisController::class, 'orderAndSend'])->name('visits.order-and-send');
    Route::post('visits/{visit}/send-to-lab', [OrderController::class, 'sendToLab'])
        ->name('visits.send-to-lab');
    Route::post('laboratory/visits/{visit}/tests', [LaboratoryController::class, 'addTests'])
        ->name('laboratory.visits.tests.store');
    Route::post('laboratory/visits/{visit}/return', [LaboratoryController::class, 'returnToDoctor'])
        ->name('laboratory.visits.return');
    Route::delete('laboratory/orders/{order}', [LaboratoryController::class, 'cancelTest'])
        ->name('laboratory.orders.cancel');
    Route::post('laboratory/orders/{order}/report', [LaboratoryController::class, 'submitReport'])
        ->name('laboratory.orders.report');
    Route::post('visits/{visit}/prescriptions', [PrescriptionController::class, 'store'])
        ->name('visits.prescriptions.store');
    Route::get('visits/{visit}/prescriptions/{prescription}/print', [PrescriptionController::class, 'print'])
        ->name('visits.prescriptions.print');
    Route::post('visits/{visit}/charges', [ChargeController::class, 'store'])
        ->name('visits.charges.store');

    Route::get('billing', [BillingController::class, 'index'])->name('billing.index');
    Route::post('billing/visits/{visit}/invoices', [BillingController::class, 'createInvoice'])
        ->name('billing.invoices.store');
    Route::post('billing/invoices/{invoice}/payments', [BillingController::class, 'takePayment'])
        ->name('billing.payments.store');
    Route::post('billing/charges/{charge}/void', [BillingController::class, 'voidCharge'])
        ->name('billing.charges.void');
    Route::post('billing/items/{item}/void', [BillingController::class, 'voidItem'])
        ->name('billing.items.void');
    Route::delete('visits/{visit}/prescriptions/{prescription}', [PrescriptionController::class, 'destroy'])
        ->name('visits.prescriptions.destroy');
    Route::controller(HandOverController::class)->prefix('visits/{visit}')->group(function () {
        Route::post('to-billing', 'toBilling')->name('visits.to-billing');
        Route::post('to-pharmacy', 'toPharmacy')->name('visits.to-pharmacy');
        Route::post('send-back', 'sendBack')->name('visits.send-back');
        Route::post('close', 'close')->name('visits.close');
        Route::post('dispense/{prescription}', 'dispense')->name('visits.dispense');
        Route::post('outside/{prescription}', 'buyOutside')->name('visits.outside');
        Route::post('finalize', 'finalize')->name('visits.finalize');
    });
    Route::get('billing/invoices/{invoice}/print', InvoicePrintController::class)->name('billing.invoices.print');
    Route::post('billing/shifts/open', [BillingController::class, 'openCashShift'])
        ->name('billing.shifts.open');
    Route::post('billing/shifts/{shift}/close', [BillingController::class, 'closeCashShift'])
        ->name('billing.shifts.close');
    Route::get('billing/payments/{payment}/receipt', [BillingController::class, 'receipt'])
        ->name('billing.payments.receipt');

    Route::get('setup', [SetupController::class, 'index'])->name('setup.index');
    Route::post('setup/stock/receive', [SetupController::class, 'receive'])->name('setup.stock.receive');
    Route::post('setup/stock/{batch}/count', [SetupController::class, 'count'])->name('setup.stock.count');
    Route::post('setup/{list}/{id?}', [SetupController::class, 'save'])->name('setup.save');
    Route::delete('setup/rooms/{id}', [SetupController::class, 'destroyRoom'])->name('setup.rooms.destroy');
    Route::get('branch-access', [BranchAccessController::class, 'index'])->name('branch-access.index');
    Route::put('branch-access', [BranchAccessController::class, 'update'])->name('branch-access.update');
    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::post('users', [UserController::class, 'store'])->name('users.store');
    Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::patch('users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::post('users/{user}/password', [UserController::class, 'resetPassword'])
        ->name('users.password.reset');
});

require __DIR__.'/settings.php';
