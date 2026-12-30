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
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\PublicController;
use App\Http\Middleware\InCompany;
use App\Http\Middleware\PlatformAdmin;
use App\Http\Middleware\SignedIn;
use App\Services\Documents;
use App\Services\Lists;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Actions
|--------------------------------------------------------------------------
| What the screens send. They run with the same session and CSRF protection
| as the pages. An Inertia request is answered with a redirect; a plain
| request gets JSON, which the screens use for small lookups.
|
| The prefix is /api, added in bootstrap/app.php.
*/

Route::get('/blog', [PublicController::class, 'posts']);
Route::get('/blog/{slug}', [PublicController::class, 'post']);
Route::get('/assistant', [PublicController::class, 'assistant']);
Route::post('/assistant', [PublicController::class, 'ask'])->middleware('throttle:questions');

Route::prefix('auth')->controller(AuthController::class)->group(function () {
    Route::get('/me', 'me');
    Route::post('/logout', 'destroy');
    Route::post('/login', 'store')->middleware('throttle:login');
    Route::get('/google/start', 'google')->middleware('throttle:google');
    Route::get('/google/callback', 'googleBack')->middleware('throttle:google');
    Route::post('/google/code', 'googleCode')->middleware('throttle:login');
    Route::middleware('throttle:signup')->group(function () {
        Route::post('/signup', 'signup');
        Route::post('/forgot', 'forgot');
        Route::post('/demo', 'demo');
    });
    Route::middleware('throttle:otp')->group(function () {
        Route::post('/otp', 'otp');
        Route::post('/otp/resend', 'resend');
    });
    Route::middleware('throttle:links')->group(function () {
        Route::post('/invite', 'invite');
        Route::post('/invite/accept', 'acceptInvite');
        Route::post('/reset', 'reset');
    });
});

Route::prefix('auth')->middleware(SignedIn::class)->group(function () {
    Route::patch('/profile', [ProfileController::class, 'update']);
    Route::get('/sessions', [ProfileController::class, 'sessions']);
    Route::delete('/sessions', [ProfileController::class, 'endSessions']);
    Route::middleware('throttle:confirm')->group(function () {
        Route::post('/password', [ProfileController::class, 'password']);
        Route::post('/2fa/start', [ProfileController::class, 'startTwoStep']);
        Route::post('/2fa/enable', [ProfileController::class, 'enableTwoStep']);
        Route::post('/2fa/disable', [ProfileController::class, 'disableTwoStep']);
    });

    Route::controller(OrganizationController::class)->group(function () {
        Route::get('/organizations', 'index');
        Route::post('/company', 'store');
        Route::post('/open/{id}', 'open');
        Route::post('/leave/{id}', 'leave');
        Route::delete('/invitations/{id}', 'decline');
        Route::delete('/requests/{id}', 'withdraw');
        Route::middleware('throttle:join')->group(function () {
            Route::post('/confirm-email', 'confirmEmail');
            Route::post('/invitations/{id}/accept', 'accept');
            Route::post('/requests', 'ask');
        });
    });
});

Route::prefix('platform')->middleware([SignedIn::class, PlatformAdmin::class])->controller(PlatformController::class)->group(function () {
    Route::get('/companies', 'companies');
    Route::patch('/companies/{id}', 'updateCompany');
    Route::post('/companies/{id}/payments', 'pay');
    Route::post('/companies/{id}/no-request', 'dropRequest');
    Route::post('/payments/{id}/cancel', 'cancelPayment');
    Route::get('/people', 'people');
    Route::post('/reset-link', 'resetLink');
    Route::get('/assistant', 'assistantSettings');
    Route::put('/assistant', 'saveAssistant');
    Route::delete('/assistant/key', 'forgetAssistantKey');
    Route::get('/google', 'googleSettings');
    Route::put('/google', 'saveGoogle');
    Route::delete('/google', 'forgetGoogle');
    Route::get('/posts', 'posts');
    Route::post('/posts', 'storePost');
    Route::put('/posts/{id}', 'updatePost');
    Route::delete('/posts/{id}', 'destroyPost');
});

Route::prefix('c/{co}')->middleware([SignedIn::class, InCompany::class])->group(function () {
    Route::controller(ReportController::class)->group(function () {
        Route::get('/dashboard', 'dashboard');
        Route::get('/team-names', 'team');
        Route::get('/search', 'search');
        Route::get('/reports/{key}', 'show');
        Route::get('/vat/{from}/{to}', 'vat');
    });

    Route::controller(DocumentController::class)->prefix('documents')->group(function () {
        Route::get('/', 'index');
        Route::post('/{type}', 'store')->whereIn('type', array_keys(Documents::TYPES));
        Route::get('/{id}', 'show');
        Route::put('/{id}', 'update');
        Route::delete('/{id}', 'destroy');
        Route::post('/{id}/approve', 'approve');
        Route::post('/{id}/void', 'void');
        Route::post('/{id}/printed', 'printed');
    });

    Route::controller(PaymentController::class)->group(function () {
        Route::get('/payments', 'index');
        Route::post('/payments', 'store');
        Route::get('/payments/{id}', 'show');
        Route::put('/payments/{id}/allocations', 'match');
        Route::post('/payments/{id}/void', 'void');
        Route::post('/payments/{id}/cheque', 'cheque');
        Route::get('/cheques', 'cheques');
    });

    Route::controller(JournalController::class)->group(function () {
        Route::get('/journals', 'index');
        Route::post('/journals', 'store');
        Route::get('/journals/{id}', 'show');
        Route::post('/journals/{id}/void', 'void');
        Route::post('/vat-settlement', 'settleVat');
        Route::get('/bank/{id}/lines', 'bankLines');
        Route::post('/bank/mark', 'mark');
        Route::get('/opening', 'opening');
        Route::put('/opening', 'saveOpening');
        Route::get('/opening-stock', 'openingStock');
        Route::put('/opening-stock', 'saveOpeningStock');
    });

    Route::controller(StockController::class)->group(function () {
        Route::get('/stock-vouchers', 'index');
        Route::post('/stock/adjust', 'adjust');
        Route::post('/stock/transfer', 'transfer');
        Route::post('/barcodes/fill', 'fillBarcodes');
    });

    Route::controller(FileController::class)->group(function () {
        Route::get('/files', 'index');
        Route::post('/files', 'store');
        Route::get('/files/{id}', 'show');
        Route::delete('/files/{id}', 'destroy');
        Route::get('/logo', 'logo');
        Route::post('/logo', 'saveLogo');
        Route::delete('/logo', 'dropLogo');
    });

    Route::controller(PosController::class)->prefix('pos')->group(function () {
        Route::get('/', 'counter');
        Route::get('/sales', 'sales');
        Route::get('/receipt/{id}', 'receipt');
        Route::post('/sale', 'sell');
        Route::post('/holds', 'hold');
        Route::delete('/holds/{id}', 'dropHold');
        Route::put('/settings', 'settings');
    });

    Route::controller(ProductionController::class)->group(function () {
        Route::get('/boms', 'recipes');
        Route::post('/boms', 'saveRecipe');
        Route::put('/boms/{id}', 'saveRecipe');
        Route::delete('/boms/{id}', 'dropRecipe');
        Route::get('/productions', 'batches');
        Route::post('/productions', 'make');
        Route::post('/productions/{id}/void', 'void');
        Route::get('/work-orders', 'work');
        Route::post('/work-orders', 'saveWork');
        Route::put('/work-orders/{id}', 'saveWork');
        Route::post('/work-orders/{id}/start', 'start');
        Route::post('/work-orders/{id}/cancel', 'cancel');
        Route::post('/work-orders/{id}/finish', 'finish');
        Route::get('/materials', 'materials');
        Route::get('/making-report', 'report');
    });

    Route::controller(StaffController::class)->group(function () {
        Route::get('/attendance', 'attendance');
        Route::put('/attendance', 'mark');
        Route::get('/payroll', 'index');
        Route::post('/payroll', 'store');
        Route::get('/payroll/{id}', 'show');
        Route::put('/payroll/{id}', 'update');
        Route::delete('/payroll/{id}', 'destroy');
        Route::post('/payroll/{id}/approve', 'approve');
        Route::post('/payroll/{id}/pay', 'pay');
        Route::post('/payroll/{id}/void', 'void');
    });

    Route::controller(SettingsController::class)->group(function () {
        Route::put('/organization', 'organization');
        Route::put('/print', 'print');
        Route::get('/team', 'team');
        Route::post('/team', 'invite');
        Route::patch('/team/{id}', 'changeRole');
        Route::delete('/team/{id}', 'removeMember');
        Route::post('/team/requests/{id}', 'acceptRequest');
        Route::delete('/team/requests/{id}', 'declineRequest');
        Route::delete('/invites/{id}', 'dropInvite');
        Route::put('/report-rights', 'reportRights');
        Route::post('/ask-plan', 'askPlan');
        Route::get('/usage', 'usage');
        Route::get('/export', 'export');
    });

    Route::controller(ListController::class)->group(function () {
        Route::post('/import/{what}', 'import')->whereIn('what', ['contacts', 'products']);
        Route::post('/products/variants', 'variants');
        $names = array_keys(Lists::NAMES);
        Route::get('/{name}', 'index')->whereIn('name', $names);
        Route::post('/{name}', 'store')->whereIn('name', $names);
        Route::get('/{name}/{id}', 'show')->whereIn('name', $names);
        Route::put('/{name}/{id}', 'update')->whereIn('name', $names);
        Route::delete('/{name}/{id}', 'destroy')->whereIn('name', $names);
    });
});
