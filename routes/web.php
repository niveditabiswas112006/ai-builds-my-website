<?php

use App\Http\Controllers\AdminActivityReportController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\ClarificationController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\PublicationController;
use App\Http\Controllers\ResearchController;
use App\Http\Controllers\WebsiteEditorController;
use App\Http\Controllers\WebsiteGeneratorController;
use Illuminate\Support\Facades\Route;

// Public Landing Page
Route::get('/', [LandingController::class, 'index'])->name('landing');

// Public Published Business Websites (no auth required)
Route::get('/sites/{slug}', [PublicationController::class, 'showPublic'])
    ->where('slug', '[A-Za-z0-9\-]+')
    ->name('sites.public');

// Private Mobile-Friendly Auth & Signup Activity Report (protected by ADMIN_REPORT_TOKEN or ADMIN_EMAIL)
Route::get('/admin/activity-report', [AdminActivityReportController::class, 'index'])
    ->name('admin.activity-report');
Route::get('/admin/activity-report/export.csv', [AdminActivityReportController::class, 'exportCsv'])
    ->name('admin.activity-report.export');

// Controlled Asset Route (accessible to owner OR publicly when published as gallery/logo)
Route::get('/businesses/{business}/assets/{file}', [BusinessController::class, 'showAsset'])
    ->name('business.assets.show');

// Guest Authentication Routes
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});

// Authenticated Owner Workspace Routes
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [BusinessController::class, 'index'])->name('dashboard');

    // Business Onboarding & File Management
    Route::get('/businesses/create', [BusinessController::class, 'create'])->name('businesses.create');
    Route::post('/businesses', [BusinessController::class, 'store'])->name('businesses.store');
    Route::post('/businesses/{business}/files', [BusinessController::class, 'uploadFiles'])->name('businesses.files.upload');
    Route::delete('/businesses/{business}/files/{file}', [BusinessController::class, 'destroyFile'])->name('businesses.files.destroy');

    // Data Extraction & Research
    Route::get('/businesses/{business}/research', [ResearchController::class, 'show'])->name('businesses.research');
    Route::post('/businesses/{business}/research/run', [ResearchController::class, 'run'])
        ->middleware('throttle:ai-generation')
        ->name('businesses.research.run');

    // Verification & Clarification
    Route::get('/businesses/{business}/clarify', [ClarificationController::class, 'show'])->name('businesses.clarify');
    Route::post('/businesses/{business}/clarify', [ClarificationController::class, 'resolve'])->name('businesses.clarify.resolve');

    // AI Website Generation (rate-limited)
    Route::post('/businesses/{business}/generate', [WebsiteGeneratorController::class, 'generate'])
        ->middleware('throttle:ai-generation')
        ->name('businesses.generate');

    // Website Visual Editor
    Route::get('/websites/{website}/edit', [WebsiteEditorController::class, 'edit'])->name('websites.edit');
    Route::patch('/websites/{website}/sections/{section}', [WebsiteEditorController::class, 'updateSection'])->name('websites.sections.update');
    Route::post('/websites/{website}/sections/{section}/regenerate', [WebsiteEditorController::class, 'regenerateSection'])
        ->middleware('throttle:ai-generation')
        ->name('websites.sections.regenerate');
    Route::post('/websites/{website}/sections/{section}/accept-draft', [WebsiteEditorController::class, 'acceptDraft'])->name('websites.sections.accept-draft');
    Route::post('/websites/{website}/sections/{section}/reject-draft', [WebsiteEditorController::class, 'rejectDraft'])->name('websites.sections.reject-draft');
    Route::patch('/websites/{website}/theme', [WebsiteEditorController::class, 'updateTheme'])->name('websites.theme.update');
    Route::post('/websites/{website}/versions/{version}/restore', [WebsiteEditorController::class, 'restoreVersion'])->name('websites.versions.restore');

    // Preview & Publishing
    Route::get('/websites/{website}/preview', [PublicationController::class, 'preview'])->name('websites.preview');
    Route::post('/websites/{website}/publish', [PublicationController::class, 'publish'])->name('websites.publish');
    Route::post('/websites/{website}/unpublish', [PublicationController::class, 'unpublish'])->name('websites.unpublish');
});
