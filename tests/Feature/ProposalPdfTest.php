<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\CompanySetting;
use App\Models\Country;
use App\Models\Entity;
use App\Models\Proposal;
use App\Models\ProposalItem;
use App\Models\User;
use App\Models\VatRate;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProposalPdfTest extends TestCase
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

    private function criarPropostaCompleta(): Proposal
    {
        $country = Country::create([
            'name' => 'Portugal',
            'code' => 'PT',
            'is_active' => true,
        ]);

        $client = Entity::create([
            'name' => 'Cliente Proposta Lda',
            'is_client' => true,
            'is_supplier' => false,
            'nif' => '500000003',
            'country_id' => $country->id,
            'is_active' => true,
        ]);

        $vatRate = VatRate::create([
            'name' => 'IVA Normal',
            'value' => 23.00,
            'is_active' => true,
        ]);

        $article = Article::create([
            'reference' => 'ART999',
            'name' => 'Serviço de Consultoria',
            'price' => 150.00,
            'vat_rate_id' => $vatRate->id,
            'is_active' => true,
        ]);

        $proposal = Proposal::create([
            'client_id' => $client->id,
            'status' => 'rascunho',
            'valid_until' => now()->addDays(30)->toDateString(),
            'notes' => 'Condições especiais de pagamento.',
        ]);

        ProposalItem::create([
            'proposal_id' => $proposal->id,
            'article_id' => $article->id,
            'quantity' => 2,
            'unit_price' => 150.00,
            'cost_price' => 75.00,
            'vat_rate_id' => $vatRate->id,
            'vat_percentage' => 23.00,
            'subtotal' => 300.00,
            'total' => 369.00,
        ]);

        $proposal->recalculateTotals();

        return $proposal;
    }

    public function test_utilizador_nao_autenticado_nao_pode_descarregar_pdf(): void
    {
        $proposal = $this->criarPropostaCompleta();

        $response = $this->get(route('proposals.pdf', $proposal));

        $response->assertRedirect(route('login'));
    }

    public function test_utilizador_sem_permissao_recebe_forbidden_ao_descarregar_pdf(): void
    {
        $user = $this->criarUtilizador();
        $proposal = $this->criarPropostaCompleta();

        $response = $this->actingAs($user)->get(route('proposals.pdf', $proposal));

        $response->assertForbidden();
    }

    public function test_utilizador_com_permissao_pode_descarregar_pdf_com_sucesso(): void
    {
        $user = $this->criarUtilizador('propostas.ler');
        $proposal = $this->criarPropostaCompleta();

        $response = $this->actingAs($user)->get(route('proposals.pdf', $proposal));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString("proposta-{$proposal->number}.pdf", (string) $response->headers->get('content-disposition'));
    }

    public function test_geracao_de_pdf_com_dados_de_empresa(): void
    {
        CompanySetting::create([
            'name' => 'Empresa Central Lda',
            'vat_number' => '599999999',
            'address' => 'Avenida Principal 123',
            'postal_code' => '1000-001',
            'city' => 'Lisboa',
        ]);

        $user = $this->criarUtilizador('propostas.ler');
        $proposal = $this->criarPropostaCompleta();

        $response = $this->actingAs($user)->get(route('proposals.pdf', $proposal));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }
}