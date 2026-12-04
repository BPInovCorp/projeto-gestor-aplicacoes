<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Country;
use App\Models\Entity;
use App\Models\Order;
use App\Models\User;
use App\Models\VatRate;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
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
            'nif' => '500000006',
            'country_id' => $country->id,
            'is_active' => true,
        ]);
    }

    private function criarFornecedor(Country $country): Entity
    {
        return Entity::create([
            'name' => 'Fornecedor Linha Lda',
            'is_client' => false,
            'is_supplier' => true,
            'nif' => '500000007',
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

    private function criarArtigo(VatRate $vatRate): Article
    {
        return Article::create([
            'reference' => 'ARTENC',
            'name' => 'Equipamento Comercial',
            'price' => 200.00,
            'vat_rate_id' => $vatRate->id,
            'is_active' => true,
        ]);
    }

    public function test_utilizador_nao_autenticado_e_redirecionado_ao_aceder_a_encomendas(): void
    {
        $response = $this->get(route('orders.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_utilizador_sem_permissao_recebe_forbidden(): void
    {
        $user = $this->criarUtilizador();

        $response = $this->actingAs($user)->get(route('orders.index'));

        $response->assertForbidden();
    }

    public function test_utilizador_com_permissao_pode_listar_encomendas(): void
    {
        $user = $this->criarUtilizador('encomendas.ler');

        $response = $this->actingAs($user)->get(route('orders.index'));

        $response->assertOk();
    }

    public function test_utilizador_com_permissao_pode_criar_encomenda_direta_com_calculos_automaticos(): void
    {
        $user = $this->criarUtilizador('encomendas.criar', 'encomendas.ler');
        $pais = $this->criarPais();
        $cliente = $this->criarCliente($pais);
        $fornecedor = $this->criarFornecedor($pais);
        $iva = $this->criarTaxaIva();
        $artigo = $this->criarArtigo($iva);

        $dados = [
            'client_id' => $cliente->id,
            'valid_until' => now()->addDays(30)->toDateString(),
            'notes' => 'Encomenda criada diretamente',
            'items' => [
                [
                    'article_id' => $artigo->id,
                    'supplier_id' => $fornecedor->id,
                    'quantity' => 2,
                    'unit_price' => 200.00,
                    'cost_price' => 120.00,
                    'vat_rate_id' => $iva->id,
                ],
            ],
        ];

        $response = $this->actingAs($user)->post(route('orders.store'), $dados);

        $response->assertRedirect(route('orders.index'));

        $this->assertDatabaseHas('orders', [
            'client_id' => $cliente->id,
            'proposal_id' => null,
            'number' => 1,
            'status' => 'rascunho',
            'total_cost' => 240.00,
            'total_net' => 400.00,
            'total_vat' => 92.00,
            'total_amount' => 492.00,
        ]);

        $this->assertDatabaseHas('order_items', [
            'article_id' => $artigo->id,
            'supplier_id' => $fornecedor->id,
            'quantity' => 2.00,
            'unit_price' => 200.00,
            'cost_price' => 120.00,
            'vat_percentage' => 23.00,
            'subtotal' => 400.00,
            'total' => 492.00,
        ]);
    }

    public function test_validacao_rejeita_entidade_que_nao_e_cliente(): void
    {
        $user = $this->criarUtilizador('encomendas.criar');
        $pais = $this->criarPais();
        $fornecedor = $this->criarFornecedor($pais);
        $iva = $this->criarTaxaIva();
        $artigo = $this->criarArtigo($iva);

        $response = $this->actingAs($user)->post(route('orders.store'), [
            'client_id' => $fornecedor->id,
            'items' => [
                [
                    'article_id' => $artigo->id,
                    'quantity' => 1,
                    'unit_price' => 10,
                    'vat_rate_id' => $iva->id,
                ],
            ],
        ]);

        $response->assertSessionHasErrors(['client_id']);
    }

    public function test_validacao_rejeita_quantidade_zero_ou_negativa(): void
    {
        $user = $this->criarUtilizador('encomendas.criar');
        $pais = $this->criarPais();
        $cliente = $this->criarCliente($pais);
        $iva = $this->criarTaxaIva();
        $artigo = $this->criarArtigo($iva);

        $response = $this->actingAs($user)->post(route('orders.store'), [
            'client_id' => $cliente->id,
            'items' => [
                [
                    'article_id' => $artigo->id,
                    'quantity' => 0,
                    'unit_price' => 10,
                    'vat_rate_id' => $iva->id,
                ],
            ],
        ]);

        $response->assertSessionHasErrors(['items.0.quantity']);
    }

    public function test_utilizador_com_permissao_pode_atualizar_encomenda_em_rascunho(): void
    {
        $user = $this->criarUtilizador('encomendas.atualizar', 'encomendas.ler');
        $pais = $this->criarPais();
        $cliente = $this->criarCliente($pais);
        $iva = $this->criarTaxaIva();
        $artigo = $this->criarArtigo($iva);

        $order = Order::create([
            'client_id' => $cliente->id,
            'status' => 'rascunho',
            'valid_until' => now()->addDays(30)->toDateString(),
        ]);

        $dados = [
            'client_id' => $cliente->id,
            'valid_until' => now()->addDays(20)->toDateString(),
            'notes' => 'Encomenda atualizada',
            'items' => [
                [
                    'article_id' => $artigo->id,
                    'quantity' => 3,
                    'unit_price' => 100.00,
                    'cost_price' => 50.00,
                    'vat_rate_id' => $iva->id,
                ],
            ],
        ];

        $response = $this->actingAs($user)->put(route('orders.update', $order), $dados);

        $response->assertRedirect(route('orders.index'));

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'total_cost' => 150.00,
            'total_net' => 300.00,
            'total_vat' => 69.00,
            'total_amount' => 369.00,
        ]);
    }

    public function test_nao_e_possivel_alterar_nem_eliminar_encomenda_fechada(): void
    {
        $user = $this->criarUtilizador('encomendas.atualizar', 'encomendas.eliminar');
        $pais = $this->criarPais();
        $cliente = $this->criarCliente($pais);
        $iva = $this->criarTaxaIva();
        $artigo = $this->criarArtigo($iva);

        $order = Order::create([
            'client_id' => $cliente->id,
            'status' => 'fechado',
        ]);

        $responseUpdate = $this->actingAs($user)->put(route('orders.update', $order), [
            'client_id' => $cliente->id,
            'items' => [
                [
                    'article_id' => $artigo->id,
                    'quantity' => 1,
                    'unit_price' => 10,
                    'vat_rate_id' => $iva->id,
                ],
            ],
        ]);
        $responseUpdate->assertStatus(422);

        $responseDelete = $this->actingAs($user)->delete(route('orders.destroy', $order));
        $responseDelete->assertStatus(422);
    }

    public function test_utilizador_com_permissao_pode_eliminar_encomenda_em_rascunho(): void
    {
        $user = $this->criarUtilizador('encomendas.eliminar');
        $pais = $this->criarPais();
        $cliente = $this->criarCliente($pais);

        $order = Order::create([
            'client_id' => $cliente->id,
            'status' => 'rascunho',
        ]);

        $response = $this->actingAs($user)->delete(route('orders.destroy', $order));

        $response->assertRedirect();
        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
    }
}