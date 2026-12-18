<?php

use App\Http\Controllers\Branch\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Branch\BranchDashboardController;
use App\Http\Controllers\Branch\BranchExpenseController;
use App\Http\Controllers\Branch\BranchExpenseTypeController;
use App\Http\Controllers\Branch\BranchPosController;
use App\Http\Controllers\Branch\BranchProductController;
use App\Http\Controllers\Branch\BranchPurchaseController;
use App\Http\Controllers\Branch\BranchStockTransferController;
use App\Http\Controllers\Branch\BranchUserController;
use App\Http\Controllers\Branch\CategoryController;
use App\Http\Controllers\Branch\ProfileController;
use App\Http\Controllers\Branch\RoleController;
use App\Http\Controllers\Branch\SubCategoryController;
use App\Http\Controllers\Branch\SubSubCategoryController;
use App\Http\Controllers\Branch\UnitController;
use Illuminate\Support\Facades\Route;

// Guest routes
Route::middleware('guest:branch')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('branch.login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);
});

// Authenticated Branch routes
Route::middleware(['auth:branch', 'verified.branch'])->group(function () {
    Route::get('/home', [BranchDashboardController::class, 'index'])->name('branch.dashboard');
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('branch.logout');
    Route::post('return-to-admin', [AuthenticatedSessionController::class, 'returnToAdmin'])->name('branch.return-to-admin');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('branch.profile.edit');
    Route::post('/profile/update', [ProfileController::class, 'update'])->name('branch.profile.update');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('branch.profile.password');

    // Access Control: Users (scoped to current branch)
    Route::get('/user/list', [BranchUserController::class, 'allUser'])->name('branch.user');
    Route::get('/user/create', [BranchUserController::class, 'userCreate'])->name('branch.user.create');
    Route::post('/user/store', [BranchUserController::class, 'storeUser'])->name('branch.user.store');
    Route::get('/user/edit/{id}', [BranchUserController::class, 'editUser'])->name('branch.user.edit');
    Route::post('/user/update/{id}', [BranchUserController::class, 'updateUser'])->name('branch.user.update');
    Route::delete('/user/trash/{id}', [BranchUserController::class, 'trashUser'])->name('branch.user.delete');
    Route::get('/user/deleted', [BranchUserController::class, 'userDeleted'])->name('branch.user.deleted');
    Route::delete('/user/delete/{id}', [BranchUserController::class, 'userDelete'])->name('branch.user.delete.forever');
    Route::put('/user/restore/{id}', [BranchUserController::class, 'userRestore'])->name('branch.user.restore');

    // Access Control: Roles (scoped to current branch)
    Route::resource('role', RoleController::class, ['as' => 'branch']);

    // Global Unique Catalog (Categories, SubCategories, SubSubCategories, Units — Delete disabled in Branch panel)
    Route::resource('category', CategoryController::class, ['as' => 'branch'])->except(['destroy']);
    Route::resource('sub-category', SubCategoryController::class, ['as' => 'branch'])->except(['destroy']);
    Route::resource('sub-sub-category', SubSubCategoryController::class, ['as' => 'branch'])->except(['destroy']);
    Route::resource('unit', UnitController::class, ['as' => 'branch'])->except(['destroy']);
    Route::get('/get-sub-categories/{categoryId}', [BranchProductController::class, 'getSubCategories'])->name('branch.get-sub-categories');
    Route::get('/get-sub-sub-categories/{subCategoryId}', [BranchProductController::class, 'getSubSubCategories'])->name('branch.get-sub-sub-categories');

    // Branch Products (Add non-manufacture, Edit own, List assigned/owned — Delete disabled in Branch panel)
    Route::resource('product', BranchProductController::class, ['as' => 'branch'])->except(['destroy']);

    // Branch POS & POS Orders (100% parity with Admin POS)
    Route::get('/pos', [BranchPosController::class, 'pos'])->name('branch.pos');
    Route::get('/pos/products', [BranchPosController::class, 'getPosProducts'])->name('branch.pos.getProducts');
    Route::get('/pos/subcategories/{id}', [BranchPosController::class, 'getPosSubcategories'])->name('branch.pos.getSubcategories');
    Route::get('/pos/recent-orders', [BranchPosController::class, 'getPosRecentOrders'])->name('branch.pos.recentOrders');
    Route::post('/pos/cart', [BranchPosController::class, 'savePosCart'])->name('branch.pos.cart');
    Route::post('/pos/update-stock', [BranchPosController::class, 'updatePosStock'])->name('branch.pos.updateStock');
    Route::post('/pos/store-order', [BranchPosController::class, 'storeOrder'])->name('branch.pos.store-order');
    Route::post('/pos/store-customer', [BranchPosController::class, 'storeCustomer'])->name('branch.pos.store-customer');
    Route::get('/pos-order', [BranchPosController::class, 'ordersIndex'])->name('branch.pos-order.index');
    Route::get('/pos-order/due-list', [BranchPosController::class, 'dueList'])->name('branch.pos-order.due-list');
    Route::get('/pos-order/export-list-excel', [BranchPosController::class, 'exportListExcel'])->name('branch.pos-order.export-list-excel');
    Route::get('/pos-order/export-list-pdf', [BranchPosController::class, 'exportListPdf'])->name('branch.pos-order.export-list-pdf');
    Route::get('/pos-order/export-pdf/{id}', [BranchPosController::class, 'exportPdf'])->name('branch.pos-order.export-pdf');
    Route::get('/pos-order/{id}', [BranchPosController::class, 'orderShow'])->name('branch.pos-order.show');
    Route::post('/pos-order/{id}/cancel', [BranchPosController::class, 'orderCancel'])->name('branch.pos-order.cancel');

    // Branch Purchases (InventoryPurchase)
    Route::get('/purchase', [BranchPurchaseController::class, 'index'])->name('branch.purchase.index');
    Route::get('/purchase/create', [BranchPurchaseController::class, 'create'])->name('branch.purchase.create');
    Route::post('/purchase', [BranchPurchaseController::class, 'store'])->name('branch.purchase.store');
    Route::get('/purchase/vendor-history', [BranchPurchaseController::class, 'vendorHistory'])->name('branch.purchase.vendor-history');
    Route::get('/purchase/vendor-history-pdf', [BranchPurchaseController::class, 'vendorHistoryPdf'])->name('branch.purchase.vendor-history-pdf');
    Route::get('/purchase/{id}', [BranchPurchaseController::class, 'show'])->name('branch.purchase.show');
    Route::post('/purchase/{id}/payment', [BranchPurchaseController::class, 'addPayment'])->name('branch.purchase.payment.store');
    Route::get('/purchase/{id}/payment-history', [BranchPurchaseController::class, 'paymentHistory'])->name('branch.purchase.payment-history');
    Route::post('/purchase/{id}/receive', [BranchPurchaseController::class, 'receive'])->name('branch.purchase.receive');
    Route::post('/purchase/{id}/cancel', [BranchPurchaseController::class, 'cancel'])->name('branch.purchase.cancel');

    // Branch Stock Transfer Requests (Any Branch <-> Any Branch)
    Route::get('/stock-transfer', [BranchStockTransferController::class, 'index'])->name('branch.stock-transfer.index');
    Route::get('/stock-transfer/create', [BranchStockTransferController::class, 'create'])->name('branch.stock-transfer.create');
    Route::post('/stock-transfer', [BranchStockTransferController::class, 'store'])->name('branch.stock-transfer.store');
    Route::get('/stock-transfer/source-products/{fromBranchId}', [BranchStockTransferController::class, 'getSourceBranchProducts'])->name('branch.stock-transfer.source-products');
    Route::get('/stock-transfer/{id}', [BranchStockTransferController::class, 'show'])->name('branch.stock-transfer.show');
    Route::post('/stock-transfer/{id}/approve', [BranchStockTransferController::class, 'approve'])->name('branch.stock-transfer.approve');
    Route::post('/stock-transfer/{id}/receive', [BranchStockTransferController::class, 'receive'])->name('branch.stock-transfer.receive');
    Route::post('/stock-transfer/{id}/cancel', [BranchStockTransferController::class, 'cancel'])->name('branch.stock-transfer.cancel');

    // Branch Expenses & Expense Types
    Route::get('/expense-types', [BranchExpenseTypeController::class, 'index'])->name('branch.expense-types.index');
    Route::post('/expense-types', [BranchExpenseTypeController::class, 'store'])->name('branch.expense-types.store');
    Route::put('/expense-types/{id}', [BranchExpenseTypeController::class, 'update'])->name('branch.expense-types.update');
    Route::delete('/expense-types/{id}', [BranchExpenseTypeController::class, 'destroy'])->name('branch.expense-types.destroy');

    Route::get('/expenses', [BranchExpenseController::class, 'index'])->name('branch.expenses.index');
    Route::get('/expenses/create', [BranchExpenseController::class, 'create'])->name('branch.expenses.create');
    Route::post('/expenses', [BranchExpenseController::class, 'store'])->name('branch.expenses.store');
    Route::get('/expenses/deposit/create', [BranchExpenseController::class, 'createDeposit'])->name('branch.expenses.deposit.create');
    Route::post('/expenses/deposit/store', [BranchExpenseController::class, 'storeDeposit'])->name('branch.expenses.deposit.store');
    Route::get('/expenses/deposit/history', [BranchExpenseController::class, 'depositHistory'])->name('branch.expenses.deposit.history');
    Route::get('/expenses/export-pdf', [BranchExpenseController::class, 'exportPdf'])->name('branch.expenses.export-pdf');
    Route::get('/expenses/{id}/edit', [BranchExpenseController::class, 'edit'])->name('branch.expenses.edit');
    Route::put('/expenses/{id}', [BranchExpenseController::class, 'update'])->name('branch.expenses.update');
    Route::delete('/expenses/{id}', [BranchExpenseController::class, 'destroy'])->name('branch.expenses.destroy');
});
