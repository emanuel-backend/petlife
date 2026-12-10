<?php

use App\Modules\Identity\Http\Controllers\ProfileController;
use App\Modules\Pets\Http\Controllers\PetController;
use App\Modules\Progress\HealthRecords\Http\Controllers\HealthRecordsPageController;
use App\Modules\Progress\HealthRecords\Http\Controllers\PetHealthObservationController;
use App\Modules\Progress\HealthRecords\Http\Controllers\PetMedicationRecordController;
use App\Modules\Progress\HealthRecords\Http\Controllers\PetVaccinationRecordController;
use App\Modules\Progress\HealthRecords\Http\Controllers\PetVeterinaryVisitController;
use App\Modules\Progress\HealthRecords\Http\Controllers\PetWeightRecordController;
use App\Modules\Progress\PetDevelopment\Http\Controllers\PetDevelopmentPageController;
use App\Modules\Progress\PetDevelopment\Http\Controllers\PetDevelopmentRecordController;
use App\Modules\Progress\PetDevelopment\Http\Controllers\PetMilestoneController;
use App\Modules\Progress\TaskProgress\Http\Controllers\TaskProgressController;
use App\Modules\Progress\TaskProgress\Http\Controllers\TaskProgressPageController;
use App\Modules\Tasks\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        return Inertia::render('Dashboard');
    })->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/pets', [PetController::class, 'index'])->name('pets.index');
    Route::get('/pets/create', [PetController::class, 'create'])->name('pets.create');
    Route::post('/pets', [PetController::class, 'store'])->name('pets.store');
    Route::get('/pets/{pet}/photo', [PetController::class, 'photo'])->name('pets.photo');
    Route::patch('/pets/{pet}/restore', [PetController::class, 'restore'])->name('pets.restore');
    Route::get('/pets/{pet}/health-records', [HealthRecordsPageController::class, 'show'])->name('pets.health-records.index');
    Route::get('/pets/{pet}/development', [PetDevelopmentPageController::class, 'show'])->name('pets.development.index');
    Route::get('/pets/{pet}/edit', [PetController::class, 'edit'])->name('pets.edit');
    Route::put('/pets/{pet}', [PetController::class, 'update'])->name('pets.update');
    Route::delete('/pets/{pet}', [PetController::class, 'destroy'])->name('pets.destroy');
    Route::get('/pets/{pet}', [PetController::class, 'show'])->name('pets.show');

    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::get('/tasks/create', [TaskController::class, 'create'])->name('tasks.create');
    Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::get('/tasks/{task}/edit', [TaskController::class, 'edit'])->name('tasks.edit');
    Route::put('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::patch('/tasks/{task}/complete', [TaskController::class, 'complete'])->name('tasks.complete');
    Route::patch('/tasks/{task}/cancel', [TaskController::class, 'cancel'])->name('tasks.cancel');
    Route::get('/tasks/{task}', [TaskController::class, 'show'])->name('tasks.show');
    Route::patch('/task-series/{taskSeries}/end', [TaskController::class, 'endSeries'])->name('task-series.end');

    Route::get('/task-progress', TaskProgressPageController::class)->name('task-progress.index');
    Route::get('/api/task-progress', TaskProgressController::class)->name('api.task-progress.index');

    Route::prefix('api/pets/{pet}')->name('api.pets.')->group(function () {
        Route::get('/weight-records', [PetWeightRecordController::class, 'index'])->name('weight-records.index');
        Route::post('/weight-records', [PetWeightRecordController::class, 'store'])->name('weight-records.store');
        Route::get('/weight-records/{record}', [PetWeightRecordController::class, 'show'])->name('weight-records.show');
        Route::put('/weight-records/{record}', [PetWeightRecordController::class, 'update'])->name('weight-records.update');
        Route::delete('/weight-records/{record}', [PetWeightRecordController::class, 'destroy'])->name('weight-records.destroy');

        Route::get('/vaccination-records', [PetVaccinationRecordController::class, 'index'])->name('vaccination-records.index');
        Route::post('/vaccination-records', [PetVaccinationRecordController::class, 'store'])->name('vaccination-records.store');
        Route::get('/vaccination-records/{record}', [PetVaccinationRecordController::class, 'show'])->name('vaccination-records.show');
        Route::put('/vaccination-records/{record}', [PetVaccinationRecordController::class, 'update'])->name('vaccination-records.update');
        Route::delete('/vaccination-records/{record}', [PetVaccinationRecordController::class, 'destroy'])->name('vaccination-records.destroy');

        Route::get('/veterinary-visits', [PetVeterinaryVisitController::class, 'index'])->name('veterinary-visits.index');
        Route::post('/veterinary-visits', [PetVeterinaryVisitController::class, 'store'])->name('veterinary-visits.store');
        Route::get('/veterinary-visits/{record}', [PetVeterinaryVisitController::class, 'show'])->name('veterinary-visits.show');
        Route::put('/veterinary-visits/{record}', [PetVeterinaryVisitController::class, 'update'])->name('veterinary-visits.update');
        Route::delete('/veterinary-visits/{record}', [PetVeterinaryVisitController::class, 'destroy'])->name('veterinary-visits.destroy');

        Route::get('/medication-records', [PetMedicationRecordController::class, 'index'])->name('medication-records.index');
        Route::post('/medication-records', [PetMedicationRecordController::class, 'store'])->name('medication-records.store');
        Route::get('/medication-records/{record}', [PetMedicationRecordController::class, 'show'])->name('medication-records.show');
        Route::put('/medication-records/{record}', [PetMedicationRecordController::class, 'update'])->name('medication-records.update');
        Route::delete('/medication-records/{record}', [PetMedicationRecordController::class, 'destroy'])->name('medication-records.destroy');

        Route::get('/health-observations', [PetHealthObservationController::class, 'index'])->name('health-observations.index');
        Route::post('/health-observations', [PetHealthObservationController::class, 'store'])->name('health-observations.store');
        Route::get('/health-observations/{record}', [PetHealthObservationController::class, 'show'])->name('health-observations.show');
        Route::put('/health-observations/{record}', [PetHealthObservationController::class, 'update'])->name('health-observations.update');
        Route::delete('/health-observations/{record}', [PetHealthObservationController::class, 'destroy'])->name('health-observations.destroy');

        Route::get('/milestones', [PetMilestoneController::class, 'index'])->name('milestones.index');
        Route::post('/milestones', [PetMilestoneController::class, 'store'])->name('milestones.store');
        Route::get('/milestones/{record}', [PetMilestoneController::class, 'show'])->name('milestones.show');
        Route::put('/milestones/{record}', [PetMilestoneController::class, 'update'])->name('milestones.update');
        Route::delete('/milestones/{record}', [PetMilestoneController::class, 'destroy'])->name('milestones.destroy');

        Route::get('/development-records', [PetDevelopmentRecordController::class, 'index'])->name('development-records.index');
        Route::post('/development-records', [PetDevelopmentRecordController::class, 'store'])->name('development-records.store');
        Route::get('/development-records/{record}', [PetDevelopmentRecordController::class, 'show'])->name('development-records.show');
        Route::put('/development-records/{record}', [PetDevelopmentRecordController::class, 'update'])->name('development-records.update');
        Route::delete('/development-records/{record}', [PetDevelopmentRecordController::class, 'destroy'])->name('development-records.destroy');
    });
});
