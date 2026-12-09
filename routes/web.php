<?php

use App\Http\Controllers\ConsultantChatController;
use App\Http\Controllers\TwiSpeechController;
use App\Http\Controllers\ConsultantRequestController;
use App\Http\Controllers\ConsultantRequestQueueController;
use App\Http\Controllers\DispatchController;
use App\Http\Controllers\EmergencyHelpController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HospitalBedsController;
use App\Http\Controllers\HospitalDashboardController;
use App\Http\Controllers\HospitalSettingsController;
use App\Http\Controllers\HospitalStaffController;
use App\Http\Controllers\HospitalSubmissionStatusController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MediContextController;
use App\Http\Controllers\PatientAssessmentController;
use App\Http\Controllers\PatientIntakeController;
use App\Http\Controllers\PatientRoutingController;
use App\Http\Controllers\PatientSubmissionController;
use App\Http\Controllers\PlatformHospitalController;
use App\Http\Controllers\PlatformHospitalStaffController;
use App\Http\Controllers\WalkInIntakeController;
use App\Http\Controllers\WorkspaceEntryController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('medi/context', MediContextController::class)->name('medi.context');
Route::post('speech/twi', TwiSpeechController::class)
    ->middleware('throttle:8,1')->name('speech.twi');
Route::get('hospital/login', [WorkspaceEntryController::class, 'hospitalLogin'])->name('hospital.login');
Route::get('platform/login', [WorkspaceEntryController::class, 'platformLogin'])->name('platform.login');
Route::get('hospitals/{hospital:slug}', [WorkspaceEntryController::class, 'tenant'])->name('hospital.entry');
Route::post('locale', LocaleController::class)->name('locale.store');
Route::get('emergency', EmergencyHelpController::class)->name('emergency');
Route::post('consultant/chat', [ConsultantChatController::class, 'store'])
    ->middleware('throttle:12,1')->name('consultant.chat.store');
Route::post('consultant/chat/stream', [ConsultantChatController::class, 'stream'])
    ->middleware('throttle:12,1')->name('consultant.chat.stream');
Route::post('consultant/chat/intake', [ConsultantChatController::class, 'startIntake'])
    ->middleware('throttle:5,1')->name('consultant.chat.intake');
Route::delete('consultant/chat', [ConsultantChatController::class, 'destroy'])
    ->name('consultant.chat.destroy');
Route::post('consultant/request', [ConsultantRequestController::class, 'store'])
    ->middleware('throttle:5,10')->name('consultant.request.store');
Route::post('consultant/request/verify', [ConsultantRequestController::class, 'confirm'])
    ->middleware('throttle:10,1')->name('consultant.request.confirm');
Route::post('consultant/request/resend', [ConsultantRequestController::class, 'resend'])
    ->middleware('throttle:3,10')->name('consultant.request.resend');
Route::delete('consultant/request', [ConsultantRequestController::class, 'destroy'])
    ->name('consultant.request.destroy');
Route::get('walk-in/{hospital:slug}', [WalkInIntakeController::class, 'show'])
    ->name('walk-in.show');
Route::post('walk-in/{hospital:slug}', [WalkInIntakeController::class, 'start'])
    ->middleware('throttle:10,1')->name('walk-in.start');

Route::prefix('intake')->name('intake.')->group(function () {
    Route::get('/', [PatientIntakeController::class, 'start'])->name('start');
    Route::post('lookup', [PatientIntakeController::class, 'lookup'])->middleware('throttle:5,1')->name('lookup');
    Route::get('verify-phone', [PatientIntakeController::class, 'verifyPhone'])->name('phone.verify');
    Route::post('verify-phone', [PatientIntakeController::class, 'confirmPhone'])
        ->middleware('throttle:10,1')->name('phone.confirm');
    Route::post('verify-phone/resend', [PatientIntakeController::class, 'resendPhoneCode'])
        ->middleware('throttle:3,10')->name('phone.resend');
    Route::post('profile', [PatientIntakeController::class, 'storeProfile'])->name('profile.store');
    Route::get('identity', [PatientIntakeController::class, 'identity'])->name('identity');
    Route::post('identity', [PatientIntakeController::class, 'storeIdentity'])->name('identity.store');
    Route::get('history', [PatientIntakeController::class, 'history'])->name('history');
    Route::post('history', [PatientIntakeController::class, 'storeHistory'])->name('history.store');
    Route::get('visit', [PatientIntakeController::class, 'visit'])->name('visit');
    Route::post('visit', [PatientIntakeController::class, 'storeVisit'])->name('visit.store');
    Route::get('visit/current', [PatientIntakeController::class, 'editVisit'])->name('visit.edit');
    Route::patch('visit/current', [PatientIntakeController::class, 'updateVisit'])->name('visit.update');
    Route::get('review', [PatientIntakeController::class, 'review'])->name('review');
    Route::post('review', [PatientIntakeController::class, 'store'])->name('store');
    Route::get('complete', [PatientIntakeController::class, 'complete'])->name('complete');
});

Route::prefix('intake/assessment')->name('assessment.')->group(function () {
    Route::get('/', [PatientAssessmentController::class, 'ready'])->name('ready');
    Route::post('/', [PatientAssessmentController::class, 'storeAnswer'])->name('answer.store');
    Route::get('safety', [PatientAssessmentController::class, 'safety'])->name('safety');
    Route::post('safety', [PatientAssessmentController::class, 'storeSafety'])->name('safety.store');
    Route::get('emergency', [PatientAssessmentController::class, 'emergency'])->name('emergency');
    Route::get('result', [PatientAssessmentController::class, 'result'])->name('result');
    Route::post('result/recover', [PatientAssessmentController::class, 'recover'])->name('recover');
});

Route::prefix('intake/routing')->name('routing.')->group(function () {
    Route::get('/', [PatientRoutingController::class, 'index'])->name('index');
    Route::post('/', [PatientRoutingController::class, 'store'])->name('store');
    Route::get('selected', [PatientRoutingController::class, 'selected'])->name('selected');
});

Route::prefix('intake/submission')->name('submission.')->group(function () {
    Route::get('track', [PatientSubmissionController::class, 'track'])->name('track');
    Route::get('recent', [PatientSubmissionController::class, 'recent'])->name('recent');
    Route::post('recent/{submission}', [PatientSubmissionController::class, 'openRecent'])
        ->middleware('throttle:10,1')->name('recent.open');
    Route::get('/', [PatientSubmissionController::class, 'review'])->name('review');
    Route::post('/', [PatientSubmissionController::class, 'store'])->name('store');
    Route::get('receipt', [PatientSubmissionController::class, 'receipt'])->name('receipt');
    Route::get('complete', [PatientSubmissionController::class, 'complete'])->name('complete');
    Route::post('ambulance-request', [PatientSubmissionController::class, 'requestAmbulanceDemo'])
        ->middleware('throttle:3,10')->name('ambulance-request');
    Route::post('ambulance-location', [PatientSubmissionController::class, 'shareAmbulanceLocation'])
        ->middleware('throttle:8,1')->name('ambulance-location');
    Route::get('ambulance-demo', [PatientSubmissionController::class, 'ambulanceDemo'])
        ->name('ambulance-demo');
});

Route::middleware(['auth', 'verified', 'staff.tenant'])->group(function () {
    Route::get('demo/hospital', HospitalDashboardController::class)->name('demo.admissions');
    Route::get('hospital/dispatch', [DispatchController::class, 'index'])->name('dispatch.index');
    Route::patch('hospital/dispatch/{ambulanceRequest}', [DispatchController::class, 'update'])->name('dispatch.update');
    Route::get('dashboard', HospitalDashboardController::class)->name('dashboard');
    Route::get('hospital/beds', HospitalBedsController::class)->name('hospital.beds');
    Route::patch('dashboard/submissions/{submission}', HospitalSubmissionStatusController::class)
        ->name('dashboard.submissions.status');

    Route::get('hospital/settings', [HospitalSettingsController::class, 'edit'])
        ->name('hospital.settings.edit');
    Route::patch('hospital/settings', [HospitalSettingsController::class, 'update'])
        ->name('hospital.settings.update');
    Route::get('hospital/staff', [HospitalStaffController::class, 'index'])
        ->name('hospital.staff.index');
    Route::post('hospital/staff', [HospitalStaffController::class, 'store'])
        ->name('hospital.staff.store');
    Route::patch('hospital/staff/{staffUser}', [HospitalStaffController::class, 'update'])
        ->name('hospital.staff.update');
});

Route::middleware(['auth', 'verified'])->prefix('platform')->name('platform.')->group(function () {
    Route::get('/', [PlatformHospitalController::class, 'index'])->name('index');
    Route::post('hospitals', [PlatformHospitalController::class, 'store'])->name('hospitals.store');
    Route::get('hospitals/{hospital}', [PlatformHospitalController::class, 'show'])
        ->name('hospitals.show');
    Route::get('hospitals/{hospital}/staff', [PlatformHospitalStaffController::class, 'index'])->name('hospitals.staff.index');
    Route::post('hospitals/{hospital}/staff', [PlatformHospitalStaffController::class, 'store'])->name('hospitals.staff.store');
    Route::patch('hospitals/{hospital}/staff/{staffUser}', [PlatformHospitalStaffController::class, 'update'])->name('hospitals.staff.update');
    Route::delete('hospitals/{hospital}/staff/{staffUser}', [PlatformHospitalStaffController::class, 'destroy'])->name('hospitals.staff.destroy');
    Route::post('hospitals/{hospital}/initial-admin', [PlatformHospitalController::class, 'storeInitialAdmin'])
        ->name('hospitals.initial-admin.store');
    Route::patch('hospitals/{hospital}', [PlatformHospitalController::class, 'update'])
        ->name('hospitals.update');
    Route::get('consultant-requests', [ConsultantRequestQueueController::class, 'index'])
        ->name('consultant-requests.index');
    Route::patch('consultant-requests/{consultantRequest}', [ConsultantRequestQueueController::class, 'update'])
        ->name('consultant-requests.update');
});

require __DIR__.'/settings.php';
