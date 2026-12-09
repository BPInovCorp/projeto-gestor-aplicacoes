<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Country;
use App\Models\Entity;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SupplierOrder;
use App\Models\User;
use App\Models\VatRate;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function criarUtilizador(string ...$permissoes): User
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        assert($user instanceof User);

        if (!empty($permissoes)) {
            $user->givePermissionTo($permissoes);
        }

        return $user;
    }

    private function criarPais(): Country
    {
        return Country::create([
            'name' => 'Portugal',
            'code' => 'PT',
            'is_active' => true,
        ]);
    }

    private function criarCliente(Country $country): Entity
    {
        return Entity::create([
            'name' => 'Cliente Encomenda Lda',
            'is_client' => true,
            'is_supplier' => false,
            'nif' => '500000010',
            'country_id' => $country->id,
            'is_active' => true,
        ]);
    }

    private function criarFornecedor(Country $country, string $nome, string $nif): Entity
    {
        return Entity::create([
            'name' => $nome,
            'is_client' => false,
            'is_supplier' => true,
            'nif' => $nif,
            'country_id' => $country->id,
            'is_active' => true,
        ]);
    }

    private function criarTaxaIva(): VatRate
    {
        return VatRate::create([
            'name' => 'IVA Normal',
            'value' => 23.00,
            'is_active' => true,
        ]);
    }

    private function criarArtigo(VatRate $vatRate, string $ref, string $nome): Article
    {
        return Article::create([
            'reference' => $ref,
            'name' => $nome,
            'price' => 200.00,
            'vat_rate_id' => $vatRate->id,
            'is_active' => true,
        ]);
    }

    public function test_utilizador_nao_autenticado_nao_pode_converter_nem_listar(): void
    {
        $this->get(route('supplier-orders.index'))->assertRedirect(route('login'));
    }

    public function test_utilizador_sem_permissao_recebe_forbidden(): void
    {
        $user = $this->criarUtilizador();

        $this->actingAs($user)->get(route('supplier-orders.index'))->assertForbidden();
    }

    public function test_nao_e_possivel_converter_encomenda_de_cliente_em_rascunho(): void
    {
        $user = $this->criarUtilizador('encomendas.criar');
        $pais = $this->criarPais();
        $cliente = $this->criarCliente($pais);

        $order = Order::create([
            'client_id' => $cliente->id,
            'status' => 'rascunho',
        ]);

        $response = $this->actingAs($user)->post(route('orders.convert-suppliers', $order));

        $response->assertStatus(422);
    }

    public function test_nao_e_possivel_converter_encomenda_sem_fornecedores_nas_linhas(): void
    {
        $user = $this->criarUtilizador('encomendas.criar');
        $pais = $this->criarPais();
        $cliente = $this->criarCliente($pais);
        $iva = $this->criarTaxaIva();
        $artigo = $this->criarArtigo($iva, 'A1', 'Artigo 1');

        $order = Order::create([
            'client_id' => $cliente->id,
            'status' => 'fechado',
            'order_date' => now()->toDateString(),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'article_id' => $artigo->id,
            'supplier_id' => null,
            'quantity' => 1,
            'unit_price' => 100.00,
            'cost_price' => 60.00,
            'vat_rate_id' => $iva->id,
            'vat_percentage' => 23.00,
            'subtotal' => 100.00,
            'total' => 123.00,
        ]);

        $response = $this->actingAs($user)->post(route('orders.convert-suppliers', $order));

        $response->assertStatus(422);
    }

    public function test_nao_e_possivel_converter_se_existir_artigo_sem_preco_de_custo(): void
    {
        $user = $this->criarUtilizador('encomendas.criar');
        $pais = $this->criarPais();
        $cliente = $this->criarCliente($pais);
        $fornecedor = $this->criarFornecedor($pais, 'Fornecedor A', '500000011');
        $iva = $this->criarTaxaIva();
        $artigo = $this->criarArtigo($iva, 'A1', 'Artigo 1');

        $order = Order::create([
            'client_id' => $cliente->id,
            'status' => 'fechado',
            'order_date' => now()->toDateString(),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'article_id' => $artigo->id,
            'supplier_id' => $fornecedor->id,
            'quantity' => 1,
            'unit_price' => 100.00,
            'cost_price' => null,
            'vat_rate_id' => $iva->id,
            'vat_percentage' => 23.00,
            'subtotal' => 100.00,
            'total' => 123.00,
        ]);

        $response = $this->actingAs($user)->post(route('orders.convert-suppliers', $order));

        $response->assertStatus(422);
    }

    public function test_converte_encomenda_fechada_com_agrupamento_por_fornecedor_com_sucesso(): void
    {
        $user = $this->criarUtilizador('encomendas.criar', 'encomendas.ler');
        $pais = $this->criarPais();
        $cliente = $this->criarCliente($pais);
        $fornecedorA = $this->criarFornecedor($pais, 'Hardware Lda', '500000012');
        $fornecedorB = $this->criarFornecedor($pais, 'Cabos Lda', '500000013');
        $iva = $this->criarTaxaIva();

        $artigo1 = $this->criarArtigo($iva, 'ART01', 'Computador');
        $artigo2 = $this->criarArtigo($iva, 'ART02', 'Monitor');
        $artigo3 = $this->criarArtigo($iva, 'ART03', 'Cabo HDMI');

        $order = Order::create([
            'client_id' => $cliente->id,
            'status' => 'fechado',
            'order_date' => now()->toDateString(),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'article_id' => $artigo1->id,
            'supplier_id' => $fornecedorA->id,
            'quantity' => 2,
            'unit_price' => 500.00,
            'cost_price' => 300.00,
            'vat_rate_id' => $iva->id,
            'vat_percentage' => 23.00,
            'subtotal' => 1000.00,
            'total' => 1230.00,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'article_id' => $artigo2->id,
            'supplier_id' => $fornecedorA->id,
            'quantity' => 1,
            'unit_price' => 150.00,
            'cost_price' => 90.00,
            'vat_rate_id' => $iva->id,
            'vat_percentage' => 23.00,
            'subtotal' => 150.00,
            'total' => 184.50,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'article_id' => $artigo3->id,
            'supplier_id' => $fornecedorB->id,
            'quantity' => 5,
            'unit_price' => 20.00,
            'cost_price' => 8.00,
            'vat_rate_id' => $iva->id,
            'vat_percentage' => 23.00,
            'subtotal' => 100.00,
            'total' => 123.00,
        ]);

        $order->recalculateTotals();

        $response = $this->actingAs($user)->post(route('orders.convert-suppliers', $order));

        $response->assertRedirect(route('supplier-orders.index'));

        $this->assertDatabaseCount('supplier_orders', 2);

        $this->assertDatabaseHas('supplier_orders', [
            'client_order_id' => $order->id,
            'supplier_id' => $fornecedorA->id,
            'total_net' => 690.00,
            'total_vat' => 158.70,
            'total_amount' => 848.70,
            'status' => 'rascunho',
        ]);

        $this->assertDatabaseHas('supplier_orders', [
            'client_order_id' => $order->id,
            'supplier_id' => $fornecedorB->id,
            'total_net' => 40.00,
            'total_vat' => 9.20,
            'total_amount' => 49.20,
            'status' => 'rascunho',
        ]);

        $this->assertDatabaseCount('supplier_order_items', 3);
    }

    public function test_nao_e_possivel_converter_duas_vezes_para_fornecedores(): void
    {
        $user = $this->criarUtilizador('encomendas.criar');
        $pais = $this->criarPais();
        $cliente = $this->criarCliente($pais);
        $fornecedor = $this->criarFornecedor($pais, 'Fornecedor A', '500000014');
        $iva = $this->criarTaxaIva();
        $artigo = $this->criarArtigo($iva, 'A1', 'Artigo 1');

        $order = Order::create([
            'client_id' => $cliente->id,
            'status' => 'fechado',
            'order_date' => now()->toDateString(),
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'article_id' => $artigo->id,
            'supplier_id' => $fornecedor->id,
            'quantity' => 1,
            'unit_price' => 100.00,
            'cost_price' => 60.00,
            'vat_rate_id' => $iva->id,
            'vat_percentage' => 23.00,
            'subtotal' => 100.00,
            'total' => 123.00,
        ]);

        $this->actingAs($user)->post(route('orders.convert-suppliers', $order))->assertRedirect();

        $response = $this->actingAs($user)->post(route('orders.convert-suppliers', $order));

        $response->assertStatus(422);
    }

    public function test_utilizador_com_permissao_pode_eliminar_encomenda_de_fornecedor_em_rascunho(): void
    {
        $user = $this->criarUtilizador('encomendas.eliminar');
        $pais = $this->criarPais();
        $fornecedor = $this->criarFornecedor($pais, 'Fornecedor A', '500000015');

        $supplierOrder = SupplierOrder::create([
            'supplier_id' => $fornecedor->id,
            'status' => 'rascunho',
        ]);

        $response = $this->actingAs($user)->delete(route('supplier-orders.destroy', $supplierOrder));

        $response->assertRedirect();
        $this->assertDatabaseMissing('supplier_orders', ['id' => $supplierOrder->id]);
    }
}