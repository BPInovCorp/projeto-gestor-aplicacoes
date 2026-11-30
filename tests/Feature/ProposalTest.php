<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Country;
use App\Models\Entity;
use App\Models\Proposal;
use App\Models\User;
use App\Models\VatRate;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProposalTest extends TestCase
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
            'name' => 'Cliente Exemplo Lda',
            'is_client' => true,
            'is_supplier' => false,
            'nif' => '500000001',
            'country_id' => $country->id,
            'is_active' => true,
        ]);
    }

    private function criarFornecedor(Country $country): Entity
    {
        return Entity::create([
            'name' => 'Fornecedor Exemplo Lda',
            'is_client' => false,
            'is_supplier' => true,
            'nif' => '500000002',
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
            'reference' => 'ART001',
            'name' => 'Software de Gestão',
            'price' => 100.00,
            'vat_rate_id' => $vatRate->id,
            'is_active' => true,
        ]);
    }

    public function test_utilizador_nao_autenticado_e_redirecionado_ao_aceder_a_propostas(): void
    {
        $response = $this->get(route('proposals.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_utilizador_sem_permissao_recebe_forbidden(): void
    {
        $user = $this->criarUtilizador();

        $response = $this->actingAs($user)->get(route('proposals.index'));

        $response->assertForbidden();
    }

    public function test_utilizador_com_permissao_pode_listar_propostas(): void
    {
        $user = $this->criarUtilizador('propostas.ler');

        $response = $this->actingAs($user)->get(route('proposals.index'));

        $response->assertOk();
    }

    public function test_utilizador_com_permissao_pode_criar_proposta_com_calculos_automaticos(): void
    {
        $user = $this->criarUtilizador('propostas.criar', 'propostas.ler');
        $pais = $this->criarPais();
        $cliente = $this->criarCliente($pais);
        $fornecedor = $this->criarFornecedor($pais);
        $iva = $this->criarTaxaIva();
        $artigo = $this->criarArtigo($iva);

        $dados = [
            'client_id' => $cliente->id,
            'valid_until' => now()->addDays(30)->toDateString(),
            'notes' => 'Proposta comercial preliminar',
            'items' => [
                [
                    'article_id' => $artigo->id,
                    'supplier_id' => $fornecedor->id,
                    'quantity' => 2,
                    'unit_price' => 100.00,
                    'cost_price' => 60.00,
                    'vat_rate_id' => $iva->id,
                ],
            ],
        ];

        $response = $this->actingAs($user)->post(route('proposals.store'), $dados);

        $response->assertRedirect(route('proposals.index'));

        $this->assertDatabaseHas('proposals', [
            'client_id' => $cliente->id,
            'number' => 1,
            'status' => 'rascunho',
            'total_cost' => 120.00,
            'total_net' => 200.00,
            'total_vat' => 46.00,
            'total_amount' => 246.00,
        ]);

        $this->assertDatabaseHas('proposal_items', [
            'article_id' => $artigo->id,
            'supplier_id' => $fornecedor->id,
            'quantity' => 2.00,
            'unit_price' => 100.00,
            'cost_price' => 60.00,
            'vat_percentage' => 23.00,
            'subtotal' => 200.00,
            'total' => 246.00,
        ]);
    }

    public function test_validacao_rejeita_entidade_que_nao_e_cliente(): void
    {
        $user = $this->criarUtilizador('propostas.criar');
        $pais = $this->criarPais();
        $fornecedor = $this->criarFornecedor($pais);
        $iva = $this->criarTaxaIva();
        $artigo = $this->criarArtigo($iva);

        $response = $this->actingAs($user)->post(route('proposals.store'), [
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
        $user = $this->criarUtilizador('propostas.criar');
        $pais = $this->criarPais();
        $cliente = $this->criarCliente($pais);
        $iva = $this->criarTaxaIva();
        $artigo = $this->criarArtigo($iva);

        $response = $this->actingAs($user)->post(route('proposals.store'), [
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

    public function test_utilizador_com_permissao_pode_atualizar_proposta(): void
    {
        $user = $this->criarUtilizador('propostas.atualizar', 'propostas.ler');
        $pais = $this->criarPais();
        $cliente = $this->criarCliente($pais);
        $iva = $this->criarTaxaIva();
        $artigo = $this->criarArtigo($iva);

        $proposal = Proposal::create([
            'client_id' => $cliente->id,
            'status' => 'rascunho',
            'valid_until' => now()->addDays(30)->toDateString(),
        ]);

        $dados = [
            'client_id' => $cliente->id,
            'valid_until' => now()->addDays(15)->toDateString(),
            'notes' => 'Proposta atualizada',
            'items' => [
                [
                    'article_id' => $artigo->id,
                    'quantity' => 3,
                    'unit_price' => 50.00,
                    'cost_price' => 20.00,
                    'vat_rate_id' => $iva->id,
                ],
            ],
        ];

        $response = $this->actingAs($user)->put(route('proposals.update', $proposal), $dados);

        $response->assertRedirect(route('proposals.index'));

        $this->assertDatabaseHas('proposals', [
            'id' => $proposal->id,
            'total_cost' => 60.00,
            'total_net' => 150.00,
            'total_vat' => 34.50,
            'total_amount' => 184.50,
        ]);
    }

    public function test_utilizador_com_permissao_pode_eliminar_proposta_e_linhas(): void
    {
        $user = $this->criarUtilizador('propostas.eliminar');
        $pais = $this->criarPais();
        $cliente = $this->criarCliente($pais);

        $proposal = Proposal::create([
            'client_id' => $cliente->id,
            'status' => 'rascunho',
        ]);

        $response = $this->actingAs($user)->delete(route('proposals.destroy', $proposal));

        $response->assertRedirect();
        $this->assertDatabaseMissing('proposals', ['id' => $proposal->id]);
    }
}