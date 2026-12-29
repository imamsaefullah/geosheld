<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CashEntryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\FeatureController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\LandingAdminController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LandingImageController;
use App\Http\Controllers\OutstandingController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentImportController;
use App\Http\Controllers\PrintAddressController;
use App\Http\Controllers\PrintSenderController;
use App\Http\Controllers\ProductionController;
use App\Http\Controllers\ProformaInvoiceController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\TaxInvoiceController;
use App\Http\Controllers\UserController;
use App\Support\LandingCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

Route::get('/', [LandingController::class, 'index'])->name('home');
Route::get('/produk/{slug}', [LandingController::class, 'show'])
    ->where('slug', '[a-z0-9-]+')
    ->name('landing.product');

Route::post('/kontak', function (Request $request): RedirectResponse {
    $validated = $request->validate([
        'product' => ['nullable', 'string', 'max:100'],
        'product_slug' => ['nullable', 'string', Rule::in(array_keys(LandingCatalog::all()))],
        'name' => ['required', 'string', 'max:100'],
        'email' => ['required', 'email', 'max:150'],
        'company' => ['nullable', 'string', 'max:150'],
        'message' => ['required', 'string', 'max:2000'],
    ]);

    $slug = $validated['product_slug'] ?? LandingCatalog::DEFAULT_SLUG;
    $product = LandingCatalog::find($slug) ?? LandingCatalog::find(LandingCatalog::DEFAULT_SLUG);

    // Permintaan penawaran disimpan di log untuk sementara. Ganti dengan pengiriman email atau penyimpanan database sesuai kebutuhan.
    logger()->info('Permintaan penawaran produk baru dari situs web', array_merge($validated, [
        'product_page' => $product['label'],
    ]));

    $redirectTo = $slug === LandingCatalog::DEFAULT_SLUG
        ? route('home')
        : route('landing.product', ['slug' => $slug]);

    return redirect()
        ->to($redirectTo.'#kontak')
        ->with('success', 'Terima kasih! Permintaan penawaran '.$product['enquiry_name'].' Anda telah kami terima. Tim penjualan kami akan segera menghubungi Anda.');
})->name('contact.send');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [ItemController::class, 'dashboard'])->name('dashboard');

    Route::middleware('feature:items.view')->group(function () {
        Route::get('/items', [ItemController::class, 'index'])->name('items.index');
        Route::get('/items/export', [ItemController::class, 'export'])->name('items.export');

        Route::middleware('feature:items.manage')->group(function () {
            Route::get('/items/create', [ItemController::class, 'create'])->name('items.create');
            Route::post('/items', [ItemController::class, 'store'])->name('items.store');
            Route::get('/items/{item}/edit', [ItemController::class, 'edit'])->name('items.edit');
            Route::put('/items/{item}', [ItemController::class, 'update'])->name('items.update');
            Route::delete('/items/{item}', [ItemController::class, 'destroy'])->name('items.destroy');
        });
    });

    Route::middleware('feature:customers.view')->group(function () {
        Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');

        Route::middleware('feature:customers.manage')->group(function () {
            Route::get('/customers/create', [CustomerController::class, 'create'])->name('customers.create');
            Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
            Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
            Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
            Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
        });
    });

    Route::middleware('feature:invoices.view')->group(function () {
        Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');

        Route::get('/proforma-invoices/{proformaInvoice}', [ProformaInvoiceController::class, 'show'])->whereNumber('proformaInvoice')->name('proforma-invoices.show');
        Route::get('/proforma-invoices/{proformaInvoice}/pelunasan', [ProformaInvoiceController::class, 'pelunasan'])->whereNumber('proformaInvoice')->name('proforma-invoices.pelunasan');
        Route::get('/purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'show'])->whereNumber('purchaseOrder')->name('purchase-orders.show');
        Route::get('/tax-invoices/{taxInvoice}', [TaxInvoiceController::class, 'show'])->whereNumber('taxInvoice')->name('tax-invoices.show');

        Route::middleware('feature:invoices.manage')->group(function () {
            Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
            Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');

            Route::get('/purchase-orders/create', [PurchaseOrderController::class, 'create'])->name('purchase-orders.create');
            Route::post('/purchase-orders', [PurchaseOrderController::class, 'store'])->name('purchase-orders.store');
            Route::get('/purchase-orders/{purchaseOrder}/edit', [PurchaseOrderController::class, 'edit'])->whereNumber('purchaseOrder')->name('purchase-orders.edit');
            Route::put('/purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'update'])->whereNumber('purchaseOrder')->name('purchase-orders.update');
            Route::delete('/purchase-orders/{purchaseOrder}', [PurchaseOrderController::class, 'destroy'])->whereNumber('purchaseOrder')->name('purchase-orders.destroy');

            Route::get('/proforma-invoices/create', [ProformaInvoiceController::class, 'create'])->name('proforma-invoices.create');
            Route::post('/proforma-invoices', [ProformaInvoiceController::class, 'store'])->name('proforma-invoices.store');
            Route::get('/tax-invoices/create', [TaxInvoiceController::class, 'create'])->name('tax-invoices.create');
            Route::get('/proforma-invoices/{proformaInvoice}/edit', [ProformaInvoiceController::class, 'edit'])->whereNumber('proformaInvoice')->name('proforma-invoices.edit');
            Route::put('/proforma-invoices/{proformaInvoice}', [ProformaInvoiceController::class, 'update'])->whereNumber('proformaInvoice')->name('proforma-invoices.update');
            Route::delete('/proforma-invoices/{proformaInvoice}', [ProformaInvoiceController::class, 'destroy'])->whereNumber('proformaInvoice')->name('proforma-invoices.destroy');
            Route::post('/proforma-invoices/{proformaInvoice}/pelunasan', [ProformaInvoiceController::class, 'storePelunasan'])->whereNumber('proformaInvoice')->name('proforma-invoices.pelunasan.store');

            Route::post('/tax-invoices', [TaxInvoiceController::class, 'store'])->name('tax-invoices.store');
            Route::delete('/tax-invoices/{taxInvoice}', [TaxInvoiceController::class, 'destroy'])->whereNumber('taxInvoice')->name('tax-invoices.destroy');
        });

        Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->whereNumber('invoice')->name('invoices.show');

        Route::middleware('feature:invoices.manage')->group(function () {
            Route::get('/invoices/{invoice}/edit', [InvoiceController::class, 'edit'])->whereNumber('invoice')->name('invoices.edit');
            Route::put('/invoices/{invoice}', [InvoiceController::class, 'update'])->whereNumber('invoice')->name('invoices.update');
            Route::delete('/invoices/{invoice}', [InvoiceController::class, 'destroy'])->whereNumber('invoice')->name('invoices.destroy');
        });
    });

    Route::middleware('feature:payments.view')->group(function () {
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/outstanding', [OutstandingController::class, 'index'])->name('payments.outstanding');
        Route::get('/payments/outstanding/export', [OutstandingController::class, 'export'])->name('payments.outstanding.export');

        Route::get('/kas', [CashEntryController::class, 'index'])->name('cash-entries.index');
        Route::get('/kas/export', [CashEntryController::class, 'export'])->name('cash-entries.export');

        Route::middleware('feature:payments.manage')->group(function () {
            Route::get('/payments/create', [PaymentController::class, 'create'])->name('payments.create');
            Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
            Route::get('/payments/import', [PaymentImportController::class, 'create'])->name('payments.import');
            Route::get('/payments/import/template', [PaymentImportController::class, 'template'])->name('payments.import.template');
            Route::post('/payments/import', [PaymentImportController::class, 'store'])->name('payments.import.store');
            Route::get('/kas/create', [CashEntryController::class, 'create'])->name('cash-entries.create');
            Route::post('/kas', [CashEntryController::class, 'store'])->name('cash-entries.store');
            Route::get('/kas/{cashEntry}/edit', [CashEntryController::class, 'edit'])->whereNumber('cashEntry')->name('cash-entries.edit');
            Route::put('/kas/{cashEntry}', [CashEntryController::class, 'update'])->whereNumber('cashEntry')->name('cash-entries.update');
            Route::delete('/kas/{cashEntry}', [CashEntryController::class, 'destroy'])->whereNumber('cashEntry')->name('cash-entries.destroy');
            Route::get('/payments/{payment}/edit', [PaymentController::class, 'edit'])->whereNumber('payment')->name('payments.edit');
            Route::put('/payments/{payment}', [PaymentController::class, 'update'])->whereNumber('payment')->name('payments.update');
            Route::delete('/payments/{payment}', [PaymentController::class, 'destroy'])->whereNumber('payment')->name('payments.destroy');
            Route::post('/payments/{payment}/allocations', [PaymentController::class, 'storeAllocation'])->whereNumber('payment')->name('payments.allocations.store');
            Route::delete('/payments/{payment}/allocations/{allocation}', [PaymentController::class, 'destroyAllocation'])
                ->whereNumber('payment')
                ->whereNumber('allocation')
                ->name('payments.allocations.destroy');
        });

        Route::get('/payments/{payment}', [PaymentController::class, 'show'])->whereNumber('payment')->name('payments.show');
    });

    Route::middleware('feature:productions.view')->group(function () {
        Route::get('/productions', [ProductionController::class, 'index'])->name('productions.index');

        Route::middleware('feature:productions.create')->group(function () {
            Route::post('/productions', [ProductionController::class, 'store'])->name('productions.store');
        });
    });

    Route::middleware('feature:movements.view')->group(function () {
        Route::get('/movements', [StockMovementController::class, 'index'])->name('movements.index');

        Route::middleware('feature:movements.create')->group(function () {
            Route::post('/movements', [StockMovementController::class, 'store'])->name('movements.store');
        });
    });

    Route::prefix('laporan')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');

        Route::middleware('feature:items.view')->group(function () {
            Route::get('/stok', [ReportController::class, 'stock'])->name('stock');
            Route::get('/stok/export', [ReportController::class, 'stockExport'])->name('stock.export');
        });

        Route::middleware('feature:movements.view')->group(function () {
            Route::get('/mutasi-stok', [ReportController::class, 'movements'])->name('movements');
            Route::get('/mutasi-stok/export', [ReportController::class, 'movementsExport'])->name('movements.export');
        });

        Route::middleware('feature:invoices.view')->group(function () {
            Route::get('/invoice', [ReportController::class, 'invoices'])->name('invoices');
            Route::get('/invoice/export', [ReportController::class, 'invoicesExport'])->name('invoices.export');
        });

        Route::middleware('feature:payments.view')->group(function () {
            Route::get('/piutang', [ReportController::class, 'receivables'])->name('receivables');
            Route::get('/piutang/export', [ReportController::class, 'receivablesExport'])->name('receivables.export');
            Route::get('/pembayaran', [ReportController::class, 'payments'])->name('payments');
            Route::get('/pembayaran/export', [ReportController::class, 'paymentsExport'])->name('payments.export');
            Route::get('/kas', [ReportController::class, 'cash'])->name('cash');
            Route::get('/kas/export', [ReportController::class, 'cashExport'])->name('cash.export');
        });
    });

    Route::middleware('superadmin')->group(function () {
        Route::post('/movements/{movement}/cancel', [StockMovementController::class, 'cancel'])->name('movements.cancel');
        Route::delete('/movements/{movement}', [StockMovementController::class, 'destroy'])->name('movements.destroy');
        Route::resource('users', UserController::class)->except(['show']);
        Route::get('/features', [FeatureController::class, 'index'])->name('features.index');
        Route::put('/features', [FeatureController::class, 'update'])->name('features.update');

        Route::get('/print-addresses', [PrintAddressController::class, 'index'])->name('print-addresses.index');
        Route::get('/print-addresses/print', [PrintAddressController::class, 'print'])->name('print-addresses.print');
        Route::post('/print-addresses', [PrintAddressController::class, 'store'])->name('print-addresses.store');
        Route::put('/print-addresses/{printAddress}', [PrintAddressController::class, 'update'])->whereNumber('printAddress')->name('print-addresses.update');
        Route::delete('/print-addresses/{printAddress}', [PrintAddressController::class, 'destroy'])->whereNumber('printAddress')->name('print-addresses.destroy');

        Route::get('/print-senders', [PrintSenderController::class, 'index'])->name('print-senders.index');
        Route::post('/print-senders', [PrintSenderController::class, 'store'])->name('print-senders.store');
        Route::put('/print-senders/{printSender}', [PrintSenderController::class, 'update'])->whereNumber('printSender')->name('print-senders.update');
        Route::delete('/print-senders/{printSender}', [PrintSenderController::class, 'destroy'])->whereNumber('printSender')->name('print-senders.destroy');

        Route::get('/landing-page', [LandingAdminController::class, 'index'])->name('landing-admin.index');
        Route::get('/landing-page/teks', [LandingController::class, 'edit'])->name('landing-settings.edit');
        Route::put('/landing-page/teks', [LandingController::class, 'update'])->name('landing-settings.update');

        Route::get('/landing-page/images', [LandingImageController::class, 'index'])->name('landing-images.index');
        Route::post('/landing-page/images/gallery', [LandingImageController::class, 'storeGallery'])->name('landing-images.gallery.store');
        Route::put('/landing-page/images/{landingImage}', [LandingImageController::class, 'update'])->whereNumber('landingImage')->name('landing-images.update');
        Route::patch('/landing-page/images/{landingImage}/move', [LandingImageController::class, 'move'])->whereNumber('landingImage')->name('landing-images.move');
        Route::delete('/landing-page/images/{landingImage}', [LandingImageController::class, 'destroy'])->whereNumber('landingImage')->name('landing-images.destroy');
    });

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
