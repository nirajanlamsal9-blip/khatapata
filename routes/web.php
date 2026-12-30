<?php

use App\Http\Controllers\Account\AuthController;
use App\Http\Controllers\Account\OrganizationController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Books\DocumentController;
use App\Http\Controllers\Books\FileController;
use App\Http\Controllers\Books\JournalController;
use App\Http\Controllers\Books\ListController;
use App\Http\Controllers\Books\PaymentController;
use App\Http\Controllers\Books\PosController;
use App\Http\Controllers\Books\ProductionController;
use App\Http\Controllers\Books\ReportController;
use App\Http\Controllers\Books\SettingsController;
use App\Http\Controllers\Books\StaffController;
use App\Http\Controllers\Books\StockController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\PublicController;
use App\Http\Middleware\InCompany;
use App\Http\Middleware\PlatformAdmin;
use App\Http\Middleware\SignedIn;
use App\Services\Lists;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Screens
|--------------------------------------------------------------------------
| Every address here answers with an Inertia page. What the pages send back
| is in routes/actions.php.
*/

// ---------- pages anyone can open
Route::inertia('/features', 'public/Features');
Route::inertia('/pricing', 'public/Pricing');
Route::inertia('/business', 'public/Business');
Route::inertia('/about', 'public/About');
Route::inertia('/compare', 'public/Compare');
Route::inertia('/tools', 'public/Tools');
Route::inertia('/privacy', 'public/Legal', ['page' => 'privacy']);
Route::inertia('/terms', 'public/Legal', ['page' => 'terms']);
Route::redirect('/accountants', '/business#accountants');
Route::redirect('/guides', '/');
Route::get('/blog', [PublicController::class, 'blog']);
Route::get('/blog/{slug}', [PublicController::class, 'article']);
Route::inertia('/invite', 'auth/Invite');
Route::inertia('/reset', 'auth/Reset');

// ---------- logging in
foreach (['/login' => ['auth/Login', '/organizations'], '/signup' => ['auth/Signup', '/'], '/forgot' => ['auth/Forgot', '/organizations']] as $path => [$page, $home]) {
    Route::get($path, fn (Request $request) => $request->user() ? redirect($request->user()->isDemo() ? '/' : $home) : inertia($page, ['why' => $request->query('google')]));
}

// ---------- the landing page for visitors, Home for people who are signed in
Route::get('/', HomeController::class);

Route::middleware(SignedIn::class)->group(function () {
    Route::get('/organizations', [OrganizationController::class, 'screen']);
    Route::inertia('/new-company', 'NewCompany');
    Route::get('/w/{slug}', [OrganizationController::class, 'workspace']);
    Route::get('/super', [PlatformController::class, 'screen'])->middleware(PlatformAdmin::class);
    Route::get('/settings/platform', [PlatformController::class, 'screen'])->middleware(PlatformAdmin::class);
    Route::get('/settings/profile', [ProfileController::class, 'screen']);

    // ---------- inside one company
    Route::middleware(InCompany::class)->group(function () {
        $paper = 'quotation|sales_order|invoice|credit_note|purchase_order|bill|expense|debit_note';
        Route::get('/papers/{type}', [DocumentController::class, 'list'])->where('type', $paper);
        Route::get('/paper/new/{type}', [DocumentController::class, 'create'])->where('type', $paper);
        Route::get('/paper/{id}', [DocumentController::class, 'view']);
        Route::get('/paper/{id}/edit', [DocumentController::class, 'edit']);
        Route::get('/approvals', [DocumentController::class, 'approvals']);

        Route::get('/money/{type}', [PaymentController::class, 'list'])->whereIn('type', ['receipt', 'payment']);
        Route::get('/money/{type}/new', [PaymentController::class, 'create'])->whereIn('type', ['receipt', 'payment']);
        Route::get('/payment/{id}', [PaymentController::class, 'view']);
        Route::get('/accounting/cheques', [PaymentController::class, 'chequeScreen']);

        $kinds = ['journal', 'transfer', 'quick_payment', 'quick_receipt'];
        Route::get('/journals/{kind}', [JournalController::class, 'list'])->whereIn('kind', $kinds);
        Route::get('/journals/{kind}/new', [JournalController::class, 'create'])->whereIn('kind', $kinds);
        Route::get('/journal/{id}', [JournalController::class, 'view']);
        Route::get('/accounting/banks', [JournalController::class, 'banks']);
        Route::get('/accounting/bank', [JournalController::class, 'matching']);
        Route::get('/settings/opening', [JournalController::class, 'openingScreen']);

        Route::get('/contacts/{kind}', [ListController::class, 'screen'])->whereIn('kind', ['all', 'customers', 'suppliers', 'leads'])->defaults('name', 'contacts');
        Route::get('/contact/{id}', [ListController::class, 'contact']);
        Route::get('/inventory/products', [ListController::class, 'screen'])->defaults('name', 'products');
        Route::get('/inventory/variants', [ListController::class, 'variantsScreen']);
        Route::get('/inventory/labels', [StockController::class, 'labels']);
        Route::get('/list/{name}', [ListController::class, 'screen'])->whereIn('name', array_keys(Lists::NAMES));
        Route::get('/stock/{kind}', [StockController::class, 'list'])->whereIn('kind', ['transfer', 'adjustment']);
        Route::get('/stock/{kind}/new', [StockController::class, 'create'])->whereIn('kind', ['transfer', 'adjustment']);
        Route::get('/files', [FileController::class, 'screen']);

        Route::get('/pos', [PosController::class, 'screen']);
        Route::get('/production', [ProductionController::class, 'screen']);
        Route::get('/work-orders', [ProductionController::class, 'workScreen']);
        Route::get('/materials', [ProductionController::class, 'materialsScreen']);
        Route::get('/making-report', [ProductionController::class, 'reportScreen']);
        Route::get('/attendance', [StaffController::class, 'attendanceScreen']);
        Route::get('/payroll', [StaffController::class, 'list']);
        Route::get('/payroll/{id}', [StaffController::class, 'view']);

        Route::get('/reports', [ReportController::class, 'list']);
        Route::get('/reports/{key}', [ReportController::class, 'view']);

        Route::inertia('/settings/organization', 'settings/Organization');
        Route::inertia('/settings/invoice', 'settings/InvoiceSettings');
        Route::inertia('/settings/templates', 'settings/PrintTemplates');
        Route::inertia('/settings/data', 'settings/ImportExport');
        Route::get('/settings/team', [SettingsController::class, 'teamScreen']);
        Route::get('/settings/subscription', [SettingsController::class, 'subscription']);
    });
});

Route::fallback([HomeController::class, 'nothing']);
