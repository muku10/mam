<?php

use App\Http\Controllers\Site\ContactController;
use App\Http\Controllers\Site\GalleryController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\NewsletterController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\RegistrationController;
use App\Http\Controllers\Site\ResumeController;
use App\Http\Controllers\Site\RobotsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public site
|--------------------------------------------------------------------------
| No authentication of any kind exists on the public site. Add new pages
| inside the "public" throttle group (see README > Adding a site page).
*/

Route::middleware('throttle:public')->group(function (): void {
    Route::get('/', HomeController::class)->name('home');
    // Content pages: the route name is also the view (resources/views/site/{name}.blade.php).
    Route::get('/about', PageController::class)->name('about');
    Route::get('/inspiration', PageController::class)->name('inspiration');
    Route::get('/visionary-leader', PageController::class)->name('leader');
    Route::get('/vision-mission', PageController::class)->name('vision');
    Route::get('/principal-message', PageController::class)->name('principal');
    Route::get('/school-objectives', PageController::class)->name('objectives');
    Route::get('/admission-rules', PageController::class)->name('admission-rules');
    Route::get('/app-assistance', PageController::class)->name('app-assistance');
    Route::get('/alumni', PageController::class)->name('alumni');
    Route::get('/contact', PageController::class)->name('contact');
    Route::get('/resume', PageController::class)->name('resume');
    Route::get('/online-registration', PageController::class)->name('registration');
    Route::get('/mandatory-public-disclosure', PageController::class)->name('disclosure');
    // No year in these addresses: it is in the page name, which the admin edits.
    Route::get('/fee-structure', PageController::class)->name('fee-structure');
    Route::get('/book-list', PageController::class)->name('book-list');
    Route::get('/school-erp-software', PageController::class)->name('school-erp');
    Route::get('/gallery', GalleryController::class)->name('gallery');
    Route::get('/robots.txt', RobotsController::class)->name('robots');
});

Route::post('/newsletter', [NewsletterController::class, 'store'])
    ->middleware('throttle:newsletter')
    ->name('newsletter.subscribe');

Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:contact')
    ->name('contact.send');

Route::post('/resume', [ResumeController::class, 'store'])
    ->middleware('throttle:resume')
    ->name('resume.send');

Route::post('/online-registration', [RegistrationController::class, 'store'])
    ->middleware('throttle:registration')
    ->name('registration.send');
