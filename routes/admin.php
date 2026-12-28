<?php

use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\Auth\ConfirmPasswordController;
use App\Http\Controllers\Admin\Auth\ForcePasswordChangeController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\Auth\TwoFactorChallengeController;
use App\Http\Controllers\Admin\Auth\TwoFactorSetupController;
use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\NewsletterSubscriberController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\RegistrationController;
use App\Http\Controllers\Admin\ResumeController;
use App\Http\Controllers\Admin\SecurityController;
use App\Http\Controllers\Admin\SiteContentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin panel  (prefix: config('admin.path'), names: "admin.*")
|--------------------------------------------------------------------------
| Loaded from bootstrap/app.php with the "admin" middleware group.
| Sign-in flow: password -> 2FA (enrol or challenge) -> authenticated ->
| forced password change (if required) -> panel.
*/

Route::middleware('guest:admin')->group(function (): void {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:admin-login')->name('login.store');

    Route::get('two-factor/challenge', [TwoFactorChallengeController::class, 'create'])->name('two-factor.challenge');
    Route::post('two-factor/challenge', [TwoFactorChallengeController::class, 'store'])->middleware('throttle:admin-2fa')->name('two-factor.challenge.store');

    Route::get('two-factor/setup', [TwoFactorSetupController::class, 'create'])->name('two-factor.setup');
    Route::post('two-factor/setup', [TwoFactorSetupController::class, 'store'])->middleware('throttle:admin-2fa')->name('two-factor.setup.store');
});

Route::middleware(['auth:admin', 'admin.idle', 'admin.valid'])->group(function (): void {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('two-factor/recovery-codes', [TwoFactorSetupController::class, 'recoveryCodes'])->name('two-factor.recovery-codes');

    Route::get('password/change', [ForcePasswordChangeController::class, 'edit'])->name('password.force');
    Route::put('password/change', [ForcePasswordChangeController::class, 'update'])->name('password.force.update');

    Route::get('confirm-password', [ConfirmPasswordController::class, 'show'])->name('password.confirm');
    Route::post('confirm-password', [ConfirmPasswordController::class, 'store'])->middleware('throttle:admin-2fa')->name('password.confirm.store');

    Route::middleware('admin.password.changed')->group(function (): void {
        Route::redirect('/', '/'.config('admin.path').'/dashboard')->name('home');
        Route::get('dashboard', DashboardController::class)->name('dashboard');

        // Own profile & security
        Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [ProfileController::class, 'update'])->middleware('admin.confirm')->name('profile.update');

        Route::get('security', [SecurityController::class, 'index'])->name('security.index');
        Route::put('security/password', [SecurityController::class, 'updatePassword'])->name('security.password.update');
        Route::post('security/recovery-codes', [SecurityController::class, 'regenerateRecoveryCodes'])->middleware('admin.confirm')->name('security.recovery-codes.regenerate');
        Route::delete('security/sessions/others', [SecurityController::class, 'revokeOtherSessions'])->middleware('admin.confirm')->name('security.sessions.revoke-others');
        Route::delete('security/sessions/{session}', [SecurityController::class, 'revokeSession'])->middleware('admin.confirm')->where('session', '[A-Za-z0-9]{40}')->name('security.sessions.revoke');
        Route::get('security/two-factor', [TwoFactorSetupController::class, 'edit'])->middleware('admin.confirm')->name('security.two-factor.edit');
        Route::put('security/two-factor', [TwoFactorSetupController::class, 'update'])->middleware(['admin.confirm', 'throttle:admin-2fa'])->name('security.two-factor.update');

        // Admin user management (super-admin; enforced by AdminPolicy)
        Route::get('admins', [AdminUserController::class, 'index'])->name('admins.index');
        Route::get('admins/create', [AdminUserController::class, 'create'])->name('admins.create');
        Route::post('admins', [AdminUserController::class, 'store'])->name('admins.store');
        Route::get('admins/{admin}/edit', [AdminUserController::class, 'edit'])->middleware('admin.confirm')->name('admins.edit');
        Route::put('admins/{admin}', [AdminUserController::class, 'update'])->middleware('admin.confirm')->name('admins.update');
        Route::delete('admins/{admin}', [AdminUserController::class, 'destroy'])->middleware('admin.confirm')->name('admins.destroy');
        Route::post('admins/{admin}/reset-password', [AdminUserController::class, 'resetPassword'])->middleware('admin.confirm')->name('admins.reset-password');
        Route::post('admins/{admin}/reset-two-factor', [AdminUserController::class, 'resetTwoFactor'])->middleware('admin.confirm')->name('admins.reset-two-factor');
        Route::post('admins/{admin}/unlock', [AdminUserController::class, 'unlock'])->middleware('admin.confirm')->name('admins.unlock');

        // Homepage content (CMS). Section keys are limited to config/cms.php.
        Route::get('content', [SiteContentController::class, 'index'])->name('content.index');
        Route::get('content/page/{page}', [SiteContentController::class, 'page'])->where('page', '[a-z_]{1,50}')->name('content.page');
        Route::get('content/{section}/edit', [SiteContentController::class, 'edit'])->where('section', '[a-z_]{1,50}')->name('content.edit');
        Route::put('content/{section}', [SiteContentController::class, 'update'])->where('section', '[a-z_]{1,50}')->name('content.update');
        Route::patch('content/{section}/visibility', [SiteContentController::class, 'visibility'])->where('section', '[a-z_]{1,50}')->name('content.visibility');
        Route::delete('content/{section}', [SiteContentController::class, 'destroy'])->middleware('admin.confirm')->where('section', '[a-z_]{1,50}')->name('content.destroy');

        // Media library: view every image, delete uploads.
        Route::get('media', [MediaController::class, 'index'])->name('media.index');
        Route::delete('media/{file}', [MediaController::class, 'destroy'])->middleware('admin.confirm')->where('file', '[A-Za-z0-9_-]{1,100}\.(jpe?g|png|webp)')->name('media.destroy');

        // Gallery page: one form with every category and its photos
        Route::get('gallery', [GalleryController::class, 'index'])->name('gallery.index');
        Route::put('gallery', [GalleryController::class, 'update'])->name('gallery.update');
        Route::post('gallery/photos', [GalleryController::class, 'upload'])->name('gallery.photos.store');

        // Contact Us messages inbox
        Route::get('messages', [ContactMessageController::class, 'index'])->name('messages.index');
        Route::get('messages/{message}', [ContactMessageController::class, 'show'])->whereNumber('message')->name('messages.show');
        Route::delete('messages/{message}', [ContactMessageController::class, 'destroy'])->middleware('admin.confirm')->whereNumber('message')->name('messages.destroy');

        // Job applications from the Resume page
        Route::get('resumes', [ResumeController::class, 'index'])->name('resumes.index');
        Route::get('resumes/{resume}', [ResumeController::class, 'show'])->whereNumber('resume')->name('resumes.show');
        Route::get('resumes/{resume}/file', [ResumeController::class, 'download'])->whereNumber('resume')->name('resumes.download');
        Route::delete('resumes/{resume}', [ResumeController::class, 'destroy'])->middleware('admin.confirm')->whereNumber('resume')->name('resumes.destroy');

        // Admission requests from the Online Registration page
        Route::get('registrations', [RegistrationController::class, 'index'])->name('registrations.index');
        Route::get('registrations/{registration}', [RegistrationController::class, 'show'])->whereNumber('registration')->name('registrations.show');
        Route::get('registrations/{registration}/{file}', [RegistrationController::class, 'download'])->whereNumber('registration')->whereIn('file', ['photo', 'dmc'])->name('registrations.download');
        Route::delete('registrations/{registration}', [RegistrationController::class, 'destroy'])->middleware('admin.confirm')->whereNumber('registration')->name('registrations.destroy');

        // Newsletter subscribers inbox
        Route::get('subscribers', [NewsletterSubscriberController::class, 'index'])->name('subscribers.index');
        Route::delete('subscribers/{subscriber}', [NewsletterSubscriberController::class, 'destroy'])->middleware('admin.confirm')->name('subscribers.destroy');

        // Read-only audit log
        Route::get('audit-log', [AuditLogController::class, 'index'])->name('audit-log.index');
        Route::get('audit-log/{activity}', [AuditLogController::class, 'show'])->whereNumber('activity')->name('audit-log.show');
    });
});
