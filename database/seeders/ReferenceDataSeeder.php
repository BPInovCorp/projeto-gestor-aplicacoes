<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\BankAccount;
use App\Models\CalendarEventAction;
use App\Models\CalendarEventType;
use App\Models\CompanySetting;
use App\Models\Contact;
use App\Models\ContactRole;
use App\Models\Country;
use App\Models\Entity;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Proposal;
use App\Models\ProposalItem;
use App\Models\SupplierInvoice;
use App\Models\SupplierOrder;
use App\Models\SupplierOrderItem;
use App\Models\VatRate;
use App\Models\WorkOrder;
use Illuminate\Database\Seeder;

class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        $countries = [
            ['name' => 'Portugal', 'code' => 'PT'],
            ['name' => 'Espanha', 'code' => 'ES'],
            ['name' => 'França', 'code' => 'FR'],
        ];

        foreach ($countries as $country) {
            Country::firstOrCreate(['code' => $country['code']], ['name' => $country['name'], 'is_active' => true]);
        }

        $contactRoles = ['Diretor', 'Gerente', 'Comercial', 'Financeiro'];

        foreach ($contactRoles as $role) {
            ContactRole::firstOrCreate(['name' => $role], ['is_active' => true]);
        }

        $calendarEventTypes = [
            ['name' => 'Reunião', 'color' => '#3B82F6'],
            ['name' => 'Chamada', 'color' => '#10B981'],
        ];

        foreach ($calendarEventTypes as $type) {
            CalendarEventType::firstOrCreate(['name' => $type['name']], ['color' => $type['color'], 'is_active' => true]);
        }

        $calendarEventActions = ['Preparar', 'Executar'];

        foreach ($calendarEventActions as $action) {
            CalendarEventAction::firstOrCreate(['name' => $action], ['is_active' => true]);
        }

        $vatRates = [
            ['name' => 'Taxa Normal', 'value' => 23.00],
            ['name' => 'Taxa Intermédia', 'value' => 13.00],
            ['name' => 'Taxa Reduzida', 'value' => 6.00],
            ['name' => 'Isento', 'value' => 0.00],
        ];

        foreach ($vatRates as $vat) {
            VatRate::updateOrCreate(['name' => $vat['name']], ['value' => $vat['value'], 'is_active' => true]);
        }

        if (CompanySetting::count() === 0) {
            CompanySetting::create([
                'name' => 'Inovcorp Soluções Tecnológicas, Lda.',
                'vat_number' => '500123456',
                'address' => 'Avenida Principal, 123',
                'postal_code' => '1000-001',
                'city' => 'Lisboa',
            ]);
        }

        $portugal = Country::where('code', 'PT')->first();
        $vatNormal = VatRate::where('value', 23.00)->first();
        $diretorRole = ContactRole::first();

        $hashWorten = hash('sha256', '502905187');
        $cliente1 = Entity::firstOrCreate(['nif_hash' => $hashWorten], [
            'name' => 'WORTEN - EQUIPAMENTOS PARA O LAR S A',
            'is_client' => true,
            'is_supplier' => false,
            'nif' => '502905187',
            'address' => 'Avenida Dom Afonso Henriques',
            'postal_code' => '2740-021',
            'city' => 'Porto Salvo',
            'country_id' => $portugal?->id,
            'phone' => '210000000',
            'email' => 'geral@worten.pt',
            'is_active' => true,
        ]);

        $hashContinente = hash('sha256', '502011486');
        $cliente2 = Entity::firstOrCreate(['nif_hash' => $hashContinente], [
            'name' => 'CONTINENTE HIPERMERCADOS S A',
            'is_client' => true,
            'is_supplier' => false,
            'nif' => '502011486',
            'address' => 'Rua João Mendonça 505',
            'postal_code' => '4464-503',
            'city' => 'Senhora da Hora',
            'country_id' => $portugal?->id,
            'phone' => '220000000',
            'email' => 'geral@continente.pt',
            'is_active' => true,
        ]);

        $hashTech = hash('sha256', '509888777');
        $fornecedor1 = Entity::firstOrCreate(['nif_hash' => $hashTech], [
            'name' => 'TECHSUPPLY - DISTRIBUICAO DE HARDWARE LDA',
            'is_client' => false,
            'is_supplier' => true,
            'nif' => '509888777',
            'address' => 'Zona Industrial do Porto',
            'postal_code' => '4000-100',
            'city' => 'Porto',
            'country_id' => $portugal?->id,
            'phone' => '221111111',
            'email' => 'compras@techsupply.pt',
            'is_active' => true,
        ]);

        Contact::firstOrCreate(['email' => 'joao.silva@worten.pt'], [
            'entity_id' => $cliente1->id,
            'contact_role_id' => $diretorRole?->id,
            'first_name' => 'João',
            'last_name' => 'Silva',
            'phone' => '210000001',
            'mobile' => '910000001',
            'rgpd_consent' => true,
            'is_active' => true,
        ]);

        $artigo1 = Article::firstOrCreate(['reference' => 'SRV001'], [
            'name' => 'Servidor Cloud Dedicado',
            'description' => 'Servidor VPS de alta performance com SSD',
            'price' => 250.00,
            'vat_rate_id' => $vatNormal?->id,
            'is_active' => true,
        ]);

        $artigo2 = Article::firstOrCreate(['reference' => 'LIC001'], [
            'name' => 'Licença Software de Gestão',
            'description' => 'Licença anual de utilização',
            'price' => 1200.00,
            'vat_rate_id' => $vatNormal?->id,
            'is_active' => true,
        ]);

        if (Proposal::count() === 0 && $vatNormal) {
            $proposal = Proposal::create([
                'client_id' => $cliente1->id,
                'proposal_date' => now()->toDateString(),
                'valid_until' => now()->addDays(30)->toDateString(),
                'status' => 'fechado',
                'notes' => 'Proposta comercial aprovada para instalação.',
            ]);

            ProposalItem::create([
                'proposal_id' => $proposal->id,
                'article_id' => $artigo1->id,
                'supplier_id' => $fornecedor1->id,
                'quantity' => 2,
                'unit_price' => 250.00,
                'cost_price' => 150.00,
                'vat_rate_id' => $vatNormal->id,
                'vat_percentage' => 23.00,
                'subtotal' => 500.00,
                'total' => 615.00,
            ]);

            $proposal->recalculateTotals();
        }

        if (Order::count() === 0 && $vatNormal) {
            $order = Order::create([
                'client_id' => $cliente2->id,
                'status' => 'fechado',
                'order_date' => now()->toDateString(),
                'notes' => 'Encomenda direta de equipamentos.',
            ]);

            OrderItem::create([
                'order_id' => $order->id,
                'article_id' => $artigo2->id,
                'supplier_id' => $fornecedor1->id,
                'quantity' => 1,
                'unit_price' => 1200.00,
                'cost_price' => 800.00,
                'vat_rate_id' => $vatNormal->id,
                'vat_percentage' => 23.00,
                'subtotal' => 1200.00,
                'total' => 1476.00,
            ]);

            $order->recalculateTotals();
        }

        if (SupplierOrder::count() === 0 && $vatNormal) {
            $supplierOrder = SupplierOrder::create([
                'supplier_id' => $fornecedor1->id,
                'order_date' => now()->toDateString(),
                'status' => 'fechado',
                'notes' => 'Encomenda de compra a fornecedor.',
            ]);

            SupplierOrderItem::create([
                'supplier_order_id' => $supplierOrder->id,
                'article_id' => $artigo1->id,
                'quantity' => 2,
                'unit_price' => 150.00,
                'vat_rate_id' => $vatNormal->id,
                'vat_percentage' => 23.00,
                'subtotal' => 300.00,
                'total' => 369.00,
            ]);

            $supplierOrder->recalculateTotals();
        }

        if (SupplierInvoice::count() === 0) {
            SupplierInvoice::create([
                'supplier_id' => $fornecedor1->id,
                'number' => 'FT 2026/001',
                'invoice_date' => now()->subDays(5)->toDateString(),
                'due_date' => now()->addDays(25)->toDateString(),
                'total_amount' => 369.00,
                'status' => 'pendente',
            ]);
        }

        if (BankAccount::count() === 0) {
            BankAccount::create([
                'name' => 'CGD - Conta Principal',
                'iban' => 'PT50000100001234567890188',
                'bic' => 'CGDPTPL',
                'balance' => 15000.00,
                'is_active' => true,
            ]);
        }

        if (WorkOrder::count() === 0) {
            WorkOrder::create([
                'client_id' => $cliente1->id,
                'title' => 'Configuração de Servidores',
                'description' => 'Instalação e testes na infraestrutura do cliente.',
                'scheduled_date' => now()->addDays(2)->toDateString(),
                'priority' => 'alta',
                'status' => 'pendente',
            ]);
        }
    }
}