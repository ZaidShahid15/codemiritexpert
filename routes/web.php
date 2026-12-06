<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\PortalAuthController;
use App\Http\Controllers\PortalDashboardController;
use Spatie\Honeypot\ProtectAgainstSpam;

Route::get('/',          [PageController::class, 'home'])->name('home');
Route::get('/services',  [PageController::class, 'services'])->name('services');
Route::get('/services/{slug}', [PageController::class, 'serviceDetail'])->name('services.detail');
Route::get('/work',      [PageController::class, 'work'])->name('work');
Route::get('/work/{slug}', [PageController::class, 'workDetail'])->name('work.detail');
Route::get('/ai-solutions', [PageController::class, 'aiSolutions'])->name('ai-solutions');
Route::get('/blog',          [PageController::class, 'blog'])->name('blog');
Route::get('/blog/{slug}',   [PageController::class, 'blogDetail'])->name('blog.detail');
Route::get('/about',     [PageController::class, 'about'])->name('about');
Route::get('/contact',   [PageController::class, 'contact'])->name('contact');

Route::post('/contact',  [ContactController::class, 'send'])
    ->middleware([ProtectAgainstSpam::class, 'throttle:public-forms'])
    ->name('contact.send');
Route::post('/audit-request', [ContactController::class, 'audit'])
    ->middleware([ProtectAgainstSpam::class, 'throttle:public-forms'])
    ->name('contact.audit');

Route::get('/law-firm-website-development', [PageController::class, 'lawFirmLanding'])->name('landing.law-firm');
Route::get('/clinic-website-development', [PageController::class, 'clinicLanding'])->name('landing.clinic');

Route::get('/privacy-policy', [PageController::class, 'privacy'])->name('privacy');
Route::get('/terms-and-conditions', [PageController::class, 'terms'])->name('terms');
Route::get('/sitemap', [PageController::class, 'sitemap'])->name('sitemap');
Route::get('/sitemap.xml', [PageController::class, 'sitemapXml'])->name('sitemap.xml');

// Secure session-verified portal (no "admin" keyword in URL, rotating one-time hash)
Route::get('/vault-access', [PortalAuthController::class, 'showLogin'])->name('portal.login');
Route::post('/vault-access', [PortalAuthController::class, 'login'])->middleware('throttle:10,1')->name('portal.login.submit');

Route::middleware('portal.session')->prefix('/desk/{token}')->where(['token' => '[A-Za-z0-9]{32,64}'])->group(function () {
    Route::get('/', [PortalDashboardController::class, 'index'])->name('portal.dashboard');
    Route::patch('/leads/{lead}/status', [PortalDashboardController::class, 'updateStatus'])->name('portal.leads.status');
    Route::patch('/leads/{lead}/stage', [PortalDashboardController::class, 'updateStage'])->name('portal.leads.stage');
    Route::patch('/leads/{lead}/followup-timer', [PortalDashboardController::class, 'updateFollowupTimer'])->name('portal.leads.followup.timer');
    Route::post('/leads/{lead}/followup-toggle', [PortalDashboardController::class, 'toggleFollowup'])->name('portal.leads.followup.toggle');
    Route::post('/leads/{lead}/followup-send', [PortalDashboardController::class, 'sendFollowup'])->name('portal.leads.followup.send');
    Route::delete('/leads/{lead}', [PortalDashboardController::class, 'destroy'])->name('portal.leads.destroy');
    Route::get('/export', [PortalDashboardController::class, 'export'])->name('portal.leads.export');
    Route::post('/logout', [PortalAuthController::class, 'logout'])->name('portal.logout');
});

