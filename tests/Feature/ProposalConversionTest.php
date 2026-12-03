<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Country;
use App\Models\Entity;
use App\Models\Order;
use App\Models\Proposal;
use App\Models\ProposalItem;
use App\Models\User;
use App\Models\VatRate;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProposalConversionTest extends TestCase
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

    private function criarPropostaCompleta(string $status = 'rascunho'): Proposal
    {
        $country = Country::create([
            'name' => 'Portugal',
            'code' => 'PT',
            'is_active' => true,
        ]);

        $client = Entity::create([
            'name' => 'Cliente Teste Lda',
            'is_client' => true,
            'is_supplier' => false,
            'nif' => '500000004',
            'country_id' => $country->id,
            'is_active' => true,
        ]);

        $supplier = Entity::create([
            'name' => 'Fornecedor Teste Lda',
            'is_client' => false,
            'is_supplier' => true,
            'nif' => '500000005',
            'country_id' => $country->id,
            'is_active' => true,
        ]);

        $vatRate = VatRate::create([
            'name' => 'IVA Normal',
            'value' => 23.00,
            'is_active' => true,
        ]);

        $article = Article::create([
            'reference' => 'ARTCONV',
            'name' => 'Servidor Dedicado',
            'price' => 500.00,
            'vat_rate_id' => $vatRate->id,
            'is_active' => true,
        ]);

        $proposal = Proposal::create([
            'client_id' => $client->id,
            'status' => $status,
            'proposal_date' => $status === 'fechado' ? now()->toDateString() : null,
            'valid_until' => now()->addDays(30)->toDateString(),
            'notes' => 'Proposta pronta a converter',
        ]);

        ProposalItem::create([
            'proposal_id' => $proposal->id,
            'article_id' => $article->id,
            'supplier_id' => $supplier->id,
            'quantity' => 1,
            'unit_price' => 500.00,
            'cost_price' => 350.00,
            'vat_rate_id' => $vatRate->id,
            'vat_percentage' => 23.00,
            'subtotal' => 500.00,
            'total' => 615.00,
        ]);

        $proposal->recalculateTotals();

        return $proposal;
    }

    public function test_utilizador_nao_autenticado_nao_pode_fechar_nem_converter_proposta(): void
    {
        $proposal = $this->criarPropostaCompleta();

        $this->post(route('proposals.close', $proposal))->assertRedirect(route('login'));
        $this->post(route('proposals.convert', $proposal))->assertRedirect(route('login'));
    }

    public function test_utilizador_sem_permissao_recebe_forbidden_ao_fechar_ou_converter(): void
    {
        $user = $this->criarUtilizador();
        $proposal = $this->criarPropostaCompleta();

        $this->actingAs($user)->post(route('proposals.close', $proposal))->assertForbidden();
        $this->actingAs($user)->post(route('proposals.convert', $proposal))->assertForbidden();
    }

    public function test_utilizador_com_permissao_pode_fechar_proposta_em_rascunho(): void
    {
        $user = $this->criarUtilizador('propostas.atualizar');
        $proposal = $this->criarPropostaCompleta('rascunho');

        $response = $this->actingAs($user)->post(route('proposals.close', $proposal));

        $response->assertRedirect();

        $proposal->refresh();
        $this->assertEquals('fechado', $proposal->status);
        $this->assertEquals(now()->toDateString(), $proposal->proposal_date?->toDateString());
        $this->assertEquals(now()->addDays(30)->toDateString(), $proposal->valid_until?->toDateString());
    }

    public function test_nao_e_possivel_fechar_proposta_ja_fechada(): void
    {
        $user = $this->criarUtilizador('propostas.atualizar');
        $proposal = $this->criarPropostaCompleta('fechado');

        $response = $this->actingAs($user)->post(route('proposals.close', $proposal));

        $response->assertStatus(422);
    }

    public function test_nao_e_possivel_alterar_nem_eliminar_proposta_fechada(): void
    {
        $user = $this->criarUtilizador('propostas.atualizar', 'propostas.eliminar');
        $proposal = $this->criarPropostaCompleta('fechado');

        $responseUpdate = $this->actingAs($user)->put(route('proposals.update', $proposal), [
            'client_id' => $proposal->client_id,
            'items' => [
                [
                    'article_id' => $proposal->items->first()->article_id,
                    'quantity' => 1,
                    'unit_price' => 10,
                    'vat_rate_id' => $proposal->items->first()->vat_rate_id,
                ],
            ],
        ]);
        $responseUpdate->assertStatus(422);

        $responseDelete = $this->actingAs($user)->delete(route('proposals.destroy', $proposal));
        $responseDelete->assertStatus(422);
    }

    public function test_nao_e_possivel_converter_proposta_em_rascunho(): void
    {
        $user = $this->criarUtilizador('propostas.converter');
        $proposal = $this->criarPropostaCompleta('rascunho');

        $response = $this->actingAs($user)->post(route('proposals.convert', $proposal));

        $response->assertStatus(422);
    }

    public function test_utilizador_com_permissao_pode_converter_proposta_fechada_em_encomenda(): void
    {
        $user = $this->criarUtilizador('propostas.converter');
        $proposal = $this->criarPropostaCompleta('fechado');

        $response = $this->actingAs($user)->post(route('proposals.convert', $proposal));

        $response->assertRedirect(route('proposals.index'));

        $this->assertDatabaseHas('orders', [
            'proposal_id' => $proposal->id,
            'client_id' => $proposal->client_id,
            'status' => 'rascunho',
            'number' => 1,
            'total_cost' => 350.00,
            'total_net' => 500.00,
            'total_vat' => 115.00,
            'total_amount' => 615.00,
        ]);

        $this->assertDatabaseHas('order_items', [
            'article_id' => $proposal->items->first()->article_id,
            'quantity' => 1.00,
            'unit_price' => 500.00,
            'cost_price' => 350.00,
            'vat_percentage' => 23.00,
            'subtotal' => 500.00,
            'total' => 615.00,
        ]);
    }

    public function test_nao_e_possivel_converter_proposta_duas_vezes(): void
    {
        $user = $this->criarUtilizador('propostas.converter');
        $proposal = $this->criarPropostaCompleta('fechado');

        $this->actingAs($user)->post(route('proposals.convert', $proposal))->assertRedirect();

        $response = $this->actingAs($user)->post(route('proposals.convert', $proposal));

        $response->assertStatus(422);
    }
}