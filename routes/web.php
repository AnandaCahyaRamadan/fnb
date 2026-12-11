<?php

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Pages\AccountingManager;
use App\Livewire\Pages\AttendanceManager;
use App\Livewire\Pages\PayrollManager;
use App\Livewire\Pages\BranchStorefront;
use App\Livewire\Pages\CatalogManager;
use App\Livewire\Pages\CustomerLoyalty;
use App\Livewire\Pages\Dashboard;
use App\Livewire\Pages\HomeEntry;
use App\Livewire\Pages\InventoryManager;
use App\Livewire\Pages\LandingPage;
use App\Livewire\Pages\OrdersIndex;
use App\Livewire\Pages\PosTerminal;
use App\Livewire\Pages\PurchaseManager;
use App\Livewire\Pages\ReportsCenter;
use App\Livewire\Pages\SaasAdminDashboard;
use App\Livewire\Pages\SettingsManager;
use App\Livewire\Pages\SubscriptionManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', HomeEntry::class)->name('home');
Route::get('/store/{tenantSlug}/{branchCode}', BranchStorefront::class)->name('storefront.branch');
Route::get('/qris-media/{filename}', function (string $filename) {
    $safe = basename($filename);
    $path = 'qris/'.$safe;
    if (! Storage::disk('public')->exists($path)) {
        abort(404);
    }

    return response()->file(Storage::disk('public')->path($path));
})->where('filename', '[A-Za-z0-9._-]+')->name('qris.media');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', Register::class)->name('register');
});

Route::middleware('auth')->group(function (): void {
    Route::middleware('subscription.active')->group(function (): void {
        Route::get('/dashboard', Dashboard::class)->name('dashboard');
        Route::get('/pos', PosTerminal::class)->middleware('permission:pos.access')->name('pos');
        Route::get('/orders', OrdersIndex::class)->middleware('permission:pos.access,reports.view')->name('orders');
        Route::get('/catalog', CatalogManager::class)->middleware('permission:catalog.manage')->name('catalog');
        Route::get('/customers', CustomerLoyalty::class)->middleware('permission:customers.manage,loyalty.manage')->name('customers');
        Route::get('/inventory', InventoryManager::class)->middleware('permission:inventory.manage')->name('inventory');
        Route::get('/purchases', PurchaseManager::class)->middleware('permission:purchase.manage')->name('purchases');
        Route::get('/accounting', AccountingManager::class)->middleware('permission:accounting.manage')->name('accounting');
        Route::get('/reports', ReportsCenter::class)->middleware('permission:reports.view')->name('reports');
        Route::get('/settings', SettingsManager::class)->middleware('permission:settings.manage,users.manage')->name('settings');
        Route::get('/attendances', AttendanceManager::class)->name('attendances');
        Route::get('/payrolls', PayrollManager::class)->middleware('permission:accounting.manage,settings.manage')->name('payrolls');
    });

    Route::get('/subscription', SubscriptionManager::class)->middleware('permission:subscription.manage')->name('subscription');

    Route::middleware('platform.admin')->group(function (): void {
        Route::get('/saas-admin', SaasAdminDashboard::class)->name('saas.admin');
    });

    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');
});
