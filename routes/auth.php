<?php

use App\Http\Controllers\Auth\AuthenticationBootstrapController;
use App\Http\Controllers\Auth\ConfirmPasswordController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\ForgotOtpController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResendEnrolmentLinkController;
use App\Http\Controllers\Auth\ResetOtpController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use Illuminate\Support\Facades\Route;

// Guest routes (sin autenticar)
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'show'])->name('login');
    Route::get('register', [RegisterController::class, 'show'])->name('register');
    Route::post('register', [RegisterController::class, 'store'])
        ->middleware(['precognitive', 'throttle:registration'])
        ->name('register.store');
    Route::get('auth/google', [GoogleAuthController::class, 'redirect'])->middleware('throttle:10,1')->name('google.redirect');
    Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])->middleware('throttle:10,1')->name('google.callback');
    Route::post('login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
    Route::get('forgot-password', [ForgotPasswordController::class, 'show'])->name('password.request');
    Route::post('forgot-password', [ForgotPasswordController::class, 'store'])->name('password.email');
    Route::get('reset-password/{user}', [ResetPasswordController::class, 'show'])->middleware(['signed'])->name('password.reset');
    Route::post('reset-password/{user}', [ResetPasswordController::class, 'store'])->middleware(['signed'])->name('password.update');
    Route::get('forgot-otp', [ForgotOtpController::class, 'show'])->name('otp.forgot');
    Route::post('forgot-otp', [ForgotOtpController::class, 'store'])->name('otp.forgot.store');

    // Single-use AccountRecovery bootstrap (replaces the retired signed
    // otp.reset pair). The token is the credential; recovery never creates a
    // session and cannot be redeemed as an enrolment grant (or vice versa).
    // The confirm step keeps the pre-existing `otp` throttle.
    Route::get('reset-otp/{token}', [ResetOtpController::class, 'show'])->name('otp.reset');
    Route::post('reset-otp/{token}', [ResetOtpController::class, 'confirm'])->middleware('throttle:otp')->name('otp.reset.confirm');

    // Single-use two-factor bootstrap (replaces the retired signed otp.setup
    // pair). The token is the credential; the page never creates a session.
    //
    // An EXPIRED but genuine token renders the resend page instead of a dead
    // end, and the resend endpoint mints a new grant through the same issuance
    // path that mails it. Both axes are throttled: per source IP and per token
    // (keyed by a digest of the token, never the token itself).
    Route::get('auth/bootstrap/{token}/2fa', [AuthenticationBootstrapController::class, 'show'])
        ->middleware('throttle:otp')->name('auth.bootstrap.two-factor.show');
    Route::post('auth/bootstrap/{token}/2fa', [AuthenticationBootstrapController::class, 'confirm'])
        ->middleware('throttle:otp')->name('auth.bootstrap.two-factor.confirm');
    Route::post('auth/bootstrap/{token}/2fa/resend', [AuthenticationBootstrapController::class, 'resend'])
        ->middleware('throttle:enrolment-resend')->name('auth.bootstrap.two-factor.resend');

    // "I do not have an enrolment link": the token-free way back into the
    // enrolment flow, identified by email. Distinct from `otp/forgot` (which
    // requires an existing second factor) and throttled per IP and per
    // normalised address because it is unauthenticated and it sends mail.
    Route::get('auth/enrolment/resend', [ResendEnrolmentLinkController::class, 'show'])
        ->name('auth.enrolment.resend');
    Route::post('auth/enrolment/resend', [ResendEnrolmentLinkController::class, 'store'])
        ->middleware('throttle:enrolment-link')->name('auth.enrolment.resend.store');
});

Route::get('google/otp/setup', [GoogleAuthController::class, 'showOtpSetup'])->name('google.otp.setup');
Route::post('google/otp/setup', [GoogleAuthController::class, 'confirmOtpSetup'])->middleware('throttle:otp')->name('google.otp.confirm');

// Two-factor challenge (no requiere auth, pero sí session login.id)
Route::get('two-factor/challenge', [TwoFactorChallengeController::class, 'show'])->name('two-factor.login');
Route::post('two-factor/challenge', [TwoFactorChallengeController::class, 'store'])->middleware('throttle:otp')->name('two-factor.login.store');

// Address confirmation link.
//
// It must be reachable WITHOUT a session: registration ends on `/login`, so
// the person who clicks the mailed link has none, and putting it behind `auth`
// dead-ends the whole flow. The signature is the authority here (the `signed`
// middleware rejects a forged or expired URL before anything else runs) and
// the request still refuses a session that belongs to a DIFFERENT account.
// Confirming the link never opens a session either: a session is born only when
// the second factor is confirmed.
Route::get('verify-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed'])
    ->name('verification.verify');

// Auth routes (con autenticar)
Route::middleware('auth')->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('verify-email', [EmailVerificationController::class, 'show'])->name('verification.notice');
    Route::post('email/verification-notification', [EmailVerificationController::class, 'store'])->name('verification.send');
    Route::get('confirm-password', [ConfirmPasswordController::class, 'show'])->name('password.confirm');
    Route::post('confirm-password', [ConfirmPasswordController::class, 'store'])->name('password.confirm.store');
});
