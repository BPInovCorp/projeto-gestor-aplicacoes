<?php

use App\Http\Controllers\UserController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\BankAccountController;
use App\Http\Controllers\CalendarEventActionController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CalendarEventController;
use App\Http\Controllers\CalendarEventTypeController;
use App\Http\Controllers\ClientLedgerController;
use App\Http\Controllers\CompanySettingController;
use App\Http\Controllers\ContactRoleController;
use App\Http\Controllers\DigitalArchiveController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProposalController;
use App\Http\Controllers\SupplierInvoiceController;
use App\Http\Controllers\SupplierOrderController;
use App\Http\Controllers\CountryController;
use App\Http\Controllers\VatRateController;
use App\Http\Controllers\ViesController;
use App\Http\Controllers\WorkOrderController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('empresa/logotipo', [CompanySettingController::class, 'logo'])->name('company.logo');

Route::get('painel', function () {
    return Inertia::render('Dashboard', [
        'stats' => [
            'clients' => \App\Models\Entity::clients()->count(),
            'suppliers' => \App\Models\Entity::suppliers()->count(),
            'proposals' => \App\Models\Proposal::count(),
            'orders' => \App\Models\Order::count(),
            'pending_invoices' => \App\Models\SupplierInvoice::where('status', 'pendente')->count(),
            'work_orders' => \App\Models\WorkOrder::where('status', 'pendente')->count(),
        ],
    ]);
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::resource('utilizadores', UserController::class)->parameters(['utilizadores' => 'user']);
    Route::resource('permissoes', RoleController::class)->parameters(['permissoes' => 'role'])->names('roles');
    
    Route::resource('entidades', \App\Http\Controllers\EntityController::class)->parameters(['entidades' => 'entity'])->names('entities');
    Route::post('vies/validar', ViesController::class)->name('vies.validar');
    Route::resource('contactos', ContactController::class)->parameters(['contactos' => 'contact'])->names('contacts');
    Route::get('artigos/{article}/foto', [ArticleController::class, 'photo'])->name('articles.photo');
    Route::resource('artigos', ArticleController::class)->parameters(['artigos' => 'article'])->names('articles');
    Route::get('propostas/{proposal}/pdf', [ProposalController::class, 'pdf'])->name('proposals.pdf');
    Route::post('propostas/{proposal}/fechar', [ProposalController::class, 'close'])->name('proposals.close');
    Route::post('propostas/{proposal}/converter', [ProposalController::class, 'convert'])->name('proposals.convert');
    Route::resource('propostas', ProposalController::class)->parameters(['propostas' => 'proposal'])->names('proposals');
    Route::get('encomendas-clientes/{order}/pdf', [OrderController::class, 'pdf'])->name('orders.pdf');
    Route::post('encomendas-clientes/{order}/fechar', [OrderController::class, 'close'])->name('orders.close');
    Route::post('encomendas-clientes/{order}/converter-fornecedores', [OrderController::class, 'convertToSupplierOrders'])->name('orders.convert-suppliers');
    Route::resource('encomendas-clientes', OrderController::class)->parameters(['encomendas-clientes' => 'order'])->names('orders');
    Route::resource('encomendas-fornecedores', SupplierOrderController::class)->parameters(['encomendas-fornecedores' => 'supplier_order'])->names('supplier-orders')->only(['index', 'show', 'destroy']);
    Route::get('faturas-fornecedores/{supplier_invoice}/documento', [SupplierInvoiceController::class, 'document'])->name('supplier-invoices.document');
    Route::get('faturas-fornecedores/{supplier_invoice}/comprovativo', [SupplierInvoiceController::class, 'paymentProof'])->name('supplier-invoices.payment-proof');
    Route::post('faturas-fornecedores/{supplier_invoice}/pagar', [SupplierInvoiceController::class, 'pay'])->name('supplier-invoices.pay');
    Route::resource('faturas-fornecedores', SupplierInvoiceController::class)->parameters(['faturas-fornecedores' => 'supplier_invoice'])->names('supplier-invoices');
    Route::resource('contas-bancarias', BankAccountController::class)->parameters(['contas-bancarias' => 'bank_account'])->names('bank-accounts')->except(['create', 'show', 'edit']);
    Route::resource('conta-corrente', ClientLedgerController::class)->parameters(['conta-corrente' => 'client_ledger_entry'])->names('client-ledger')->only(['index', 'store']);
    Route::get('arquivo-digital/{digital_archive}/download', [DigitalArchiveController::class, 'download'])->name('digital-archive.download');
    Route::resource('arquivo-digital', DigitalArchiveController::class)->parameters(['arquivo-digital' => 'digital_archive'])->names('digital-archive')->only(['index', 'store', 'destroy']);
    Route::resource('calendario', CalendarEventController::class)->parameters(['calendario' => 'calendar_event'])->names('calendar')->except(['create', 'show', 'edit']);
    Route::resource('ordens-trabalho', WorkOrderController::class)->parameters(['ordens-trabalho' => 'work_order'])->names('work-orders');

    Route::prefix('configuracoes')->name('settings.')->group(function () {
        Route::get('empresa', [CompanySettingController::class, 'edit'])->name('company.edit');
        Route::put('empresa', [CompanySettingController::class, 'update'])->name('company.update');
        Route::get('logs', [ActivityLogController::class, 'index'])->name('logs.index');
    });

    Route::middleware(['can:configuracoes.gerir'])->prefix('configuracoes')->name('settings.')->group(function () {
        Route::resource('paises', CountryController::class)->names('countries')->except(['create', 'show', 'edit']);
        Route::resource('funcoes-contacto', ContactRoleController::class)->names('contact-roles')->except(['create', 'show', 'edit']);
        Route::resource('taxas-iva', VatRateController::class)->names('vat-rates')->except(['create', 'show', 'edit']);
        Route::resource('tipos-calendario', CalendarEventTypeController::class)->names('calendar-event-types')->except(['create', 'show', 'edit']);
        Route::resource('acoes-calendario', CalendarEventActionController::class)->names('calendar-event-actions')->except(['create', 'show', 'edit']);
    });
});

require __DIR__.'/settings.php';
