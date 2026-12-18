<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

//Route::get('/', function () {
////    return view('welcome');
//    return view('frontend.index');
//});

Route::get('/run-migrations', function () {
    try {
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        return \Illuminate\Support\Facades\Artisan::output();
    } catch (\Exception $e) {
        return $e->getMessage();
    }
})->middleware(['auth:admin', 'role:Super Admin']);

Route::get('/',[\App\Http\Controllers\FrontendController::class,'index'])->name('index');
Route::get('wishlist',[\App\Http\Controllers\FrontendController::class,'wishlist'])->name('wishlist');
Route::get('cart',[\App\Http\Controllers\FrontendController::class,'cart'])->name('cart');
Route::post('cart/add',[\App\Http\Controllers\FrontendController::class,'addToCart'])->name('cart.add');
Route::post('cart/remove',[\App\Http\Controllers\FrontendController::class,'removeFromCart'])->name('cart.remove');
Route::post('cart/update',[\App\Http\Controllers\FrontendController::class,'updateCart'])->name('cart.update');
Route::post('cart/update-variation',[\App\Http\Controllers\FrontendController::class,'updateVariation'])->name('cart.update-variation');
Route::post('cart/clear',[\App\Http\Controllers\FrontendController::class,'clearCart'])->name('cart.clear');
Route::post('cart/apply-coupon',[\App\Http\Controllers\FrontendController::class,'applyCoupon'])->name('cart.apply-coupon');
Route::post('cart/remove-coupon',[\App\Http\Controllers\FrontendController::class,'removeCoupon'])->name('cart.remove-coupon');
Route::get('checkout',[\App\Http\Controllers\FrontendController::class,'checkout'])->name('checkout');
Route::post('place-order',[\App\Http\Controllers\FrontendController::class,'placeOrder'])->name('place.order');
Route::get('about',[\App\Http\Controllers\FrontendController::class,'about'])->name('about');
Route::get('contact',[\App\Http\Controllers\FrontendController::class,'contact'])->name('contact');
Route::post('contact/store', [\App\Http\Controllers\FrontendController::class, 'storeContact'])->name('contact.store');
Route::post('subscribe', [\App\Http\Controllers\FrontendController::class, 'storeSubscribe'])->name('subscribe.store');
Route::get('ajax-search', [\App\Http\Controllers\FrontendController::class, 'ajaxSearch'])->name('ajax-search');
Route::get('shop',[\App\Http\Controllers\FrontendController::class,'shop'])->name('shop');
Route::get('today-deal',[\App\Http\Controllers\FrontendController::class,'deal'])->name('deal');
Route::get('category-product/{slug}',[\App\Http\Controllers\FrontendController::class,'shop'])->name('category.products');
Route::get('/product/quick-view', [App\Http\Controllers\FrontendController::class, 'quickView'])->name('quick-view');
Route::get('product/{id}',[\App\Http\Controllers\FrontendController::class,'details'])->name('product.details');
Route::post('product/review/submit',[\App\Http\Controllers\FrontendController::class,'submitReview'])->name('review.submit');

// Wishlist AJAX routes
Route::post('wishlist/toggle',[\App\Http\Controllers\FrontendController::class,'toggleWishlist'])->name('wishlist.toggle');
Route::post('wishlist/remove',[\App\Http\Controllers\FrontendController::class,'removeWishlist'])->name('wishlist.remove');

Route::middleware(['auth:admin', 'can:pos_order.create'])->group(function () {
    Route::get('/pos/sale', [\App\Http\Controllers\Admin\AdminController::class, 'pos'])->name('admin.pos');
    Route::post('/pos/cart', [\App\Http\Controllers\Admin\AdminController::class, 'savePosCart'])->name('admin.pos.cart');
    Route::post('/pos/update-stock', [\App\Http\Controllers\Admin\AdminController::class, 'updatePosStock'])->name('admin.pos.updateStock');
    Route::get('/pos/get-products', [\App\Http\Controllers\Admin\AdminController::class, 'getPosProducts'])->name('admin.pos.getProducts');
    Route::get('/pos/get-subcategories/{id}', [\App\Http\Controllers\Admin\AdminController::class, 'getPosSubcategories'])->name('admin.pos.getSubcategories');
    Route::get('/pos/recent-orders', [\App\Http\Controllers\Admin\AdminController::class, 'getPosRecentOrders'])->name('admin.pos.recentOrders');
});
Route::get('clear-cache', function () {
    Artisan::call('config:clear');
    Artisan::call('cache:clear');
    Artisan::call('config:cache');
    return redirect('/');
})->middleware(['auth:admin', 'role:Super Admin']);

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::prefix('dealer')->name('dealer.')->group(function () {
    Route::get('/login', [\App\Http\Controllers\Dealer\AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [\App\Http\Controllers\Dealer\AuthController::class, 'login'])->name('login.submit');

    Route::middleware('auth:dealer')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Dealer\DashboardController::class, 'index'])->name('dashboard');
        
        Route::get('/profile', [\App\Http\Controllers\Dealer\ProfileController::class, 'edit'])->name('profile');
        Route::post('/profile', [\App\Http\Controllers\Dealer\ProfileController::class, 'update'])->name('profile.update');
        
        Route::post('/logout', [\App\Http\Controllers\Dealer\AuthController::class, 'logout'])->name('logout');
        
        Route::get('/pos', [\App\Http\Controllers\Dealer\PosController::class, 'index'])->name('pos');
        Route::get('/pos/products', [\App\Http\Controllers\Dealer\PosController::class, 'getProducts'])->name('pos.products');
        Route::get('/pos/subcategories/{id}', [\App\Http\Controllers\Dealer\PosController::class, 'getSubCategories'])->name('pos.subcategories');
        Route::post('/pos/order-request', [\App\Http\Controllers\Dealer\PosController::class, 'submitOrderRequest'])->name('pos.order-request');
        
        // Dealer Order Requests
        Route::get('/order-requests', [\App\Http\Controllers\Dealer\OrderRequestController::class, 'index'])->name('order-requests.index');
        Route::get('/order-requests/{id}', [\App\Http\Controllers\Dealer\OrderRequestController::class, 'show'])->name('order-requests.show');
        Route::delete('/order-requests/{id}', [\App\Http\Controllers\Dealer\OrderRequestController::class, 'destroy'])->name('order-requests.destroy');

        // Dealer Orders
        Route::get('/orders', [\App\Http\Controllers\Dealer\OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{id}', [\App\Http\Controllers\Dealer\OrderController::class, 'show'])->name('orders.show');
        Route::get('/orders/{id}/pdf', [\App\Http\Controllers\Dealer\OrderController::class, 'downloadPdf'])->name('orders.pdf');
        Route::get('/orders/{type}/{id}/history', [\App\Http\Controllers\Admin\OrderHistoryController::class, 'getHistory'])->name('orders.history');

        // Dealer Wallet & Payments
        Route::get('/wallet', [\App\Http\Controllers\Dealer\WalletController::class, 'index'])->name('wallet.index');
        Route::get('/incentives', [\App\Http\Controllers\Dealer\WalletController::class, 'incentives'])->name('incentives.index');
        Route::get('/wallet/receipt/{id}', [\App\Http\Controllers\Dealer\WalletController::class, 'receipt'])->name('wallet.receipt');
        Route::get('/wallet/receipt/{id}/pdf', [\App\Http\Controllers\Dealer\WalletController::class, 'receiptPdf'])->name('wallet.receipt-pdf');
        Route::get('/payments', [\App\Http\Controllers\Dealer\WalletController::class, 'payments'])->name('payments.index');

        Route::get('/back-to-admin', [\App\Http\Controllers\Admin\DealerImpersonationController::class, 'backToAdmin'])->name('back');
    });
});

Route::prefix('mypanel')->name('mypanel.')->group(function () {
    Route::get('/', fn () => redirect()->route('mypanel.login'));
    Route::get('/login', [\App\Http\Controllers\WorkerPanel\AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [\App\Http\Controllers\WorkerPanel\AuthController::class, 'login'])->name('login.submit');

    Route::middleware('auth:worker')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\WorkerPanel\DashboardController::class, 'index'])->name('dashboard');

        Route::get('/profile', [\App\Http\Controllers\WorkerPanel\ProfileController::class, 'edit'])->name('profile');
        Route::post('/profile', [\App\Http\Controllers\WorkerPanel\ProfileController::class, 'update'])->name('profile.update');

        Route::post('/logout', [\App\Http\Controllers\WorkerPanel\AuthController::class, 'logout'])->name('logout');

        Route::get('/manufactures', [\App\Http\Controllers\WorkerPanel\ManufactureOrderController::class, 'index'])->name('manufactures.index');
        Route::get('/manufactures/dealer/{dealerId}', [\App\Http\Controllers\WorkerPanel\ManufactureOrderController::class, 'dealerInvoices'])->name('manufactures.dealer');
        Route::get('/manufactures/dealer/{dealerId}/orders', [\App\Http\Controllers\WorkerPanel\ManufactureOrderController::class, 'dealerOrders'])->name('manufactures.dealer.orders');
        Route::get('/manufactures/{id}', [\App\Http\Controllers\WorkerPanel\ManufactureOrderController::class, 'show'])->name('manufactures.show');
        Route::get('/manufactures/{id}/print', [\App\Http\Controllers\WorkerPanel\ManufactureOrderController::class, 'print'])->name('manufactures.print');

        Route::get('/invoices', [\App\Http\Controllers\WorkerPanel\InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/payments', [\App\Http\Controllers\WorkerPanel\InvoiceController::class, 'payments'])->name('payments.index');

        Route::get('/back-to-admin', [\App\Http\Controllers\Admin\WorkerImpersonationController::class, 'backToAdmin'])->name('back');
    });
});

require __DIR__.'/auth.php';
