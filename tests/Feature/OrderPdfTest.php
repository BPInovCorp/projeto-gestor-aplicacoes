<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\CompanySetting;
use App\Models\Country;
use App\Models\Entity;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Models\VatRate;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderPdfTest extends TestCase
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

    private function criarEncomendaCompleta(string $status = 'rascunho'): Order
    {
        $country = Country::create([
            'name' => 'Portugal',
            'code' => 'PT',
            'is_active' => true,
        ]);

        $client = Entity::create([
            'name' => 'Cliente Encomenda PDF Lda',
            'is_client' => true,
            'is_supplier' => false,
            'nif' => '500000008',
            'country_id' => $country->id,
            'is_active' => true,
        ]);

        $vatRate = VatRate::create([
            'name' => 'IVA Normal',
            'value' => 23.00,
            'is_active' => true,
        ]);

        $article = Article::create([
            'reference' => 'ARTPDFENC',
            'name' => 'Painel Solar 400W',
            'price' => 250.00,
            'vat_rate_id' => $vatRate->id,
            'is_active' => true,
        ]);

        $order = Order::create([
            'client_id' => $client->id,
            'status' => $status,
            'order_date' => $status === 'fechado' ? now()->toDateString() : null,
            'valid_until' => now()->addDays(30)->toDateString(),
            'notes' => 'Entrega acordada nas instalações do cliente.',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'article_id' => $article->id,
            'quantity' => 4,
            'unit_price' => 250.00,
            'cost_price' => 180.00,
            'vat_rate_id' => $vatRate->id,
            'vat_percentage' => 23.00,
            'subtotal' => 1000.00,
            'total' => 1230.00,
        ]);

        $order->recalculateTotals();

        return $order;
    }

    public function test_utilizador_nao_autenticado_nao_pode_fechar_nem_descarregar_pdf(): void
    {
        $order = $this->criarEncomendaCompleta();

        $this->post(route('orders.close', $order))->assertRedirect(route('login'));
        $this->get(route('orders.pdf', $order))->assertRedirect(route('login'));
    }

    public function test_utilizador_sem_permissao_recebe_forbidden_ao_fechar_ou_descarregar_pdf(): void
    {
        $user = $this->criarUtilizador();
        $order = $this->criarEncomendaCompleta();

        $this->actingAs($user)->post(route('orders.close', $order))->assertForbidden();
        $this->actingAs($user)->get(route('orders.pdf', $order))->assertForbidden();
    }

    public function test_utilizador_com_permissao_pode_fechar_encomenda_em_rascunho(): void
    {
        $user = $this->criarUtilizador('encomendas.atualizar');
        $order = $this->criarEncomendaCompleta('rascunho');

        $response = $this->actingAs($user)->post(route('orders.close', $order));

        $response->assertRedirect();

        $order->refresh();
        $this->assertEquals('fechado', $order->status);
        $this->assertEquals(now()->toDateString(), $order->order_date?->toDateString());
        $this->assertEquals(now()->addDays(30)->toDateString(), $order->valid_until?->toDateString());
    }

    public function test_nao_e_possivel_fechar_encomenda_ja_fechada(): void
    {
        $user = $this->criarUtilizador('encomendas.atualizar');
        $order = $this->criarEncomendaCompleta('fechado');

        $response = $this->actingAs($user)->post(route('orders.close', $order));

        $response->assertStatus(422);
    }

    public function test_utilizador_com_permissao_pode_descarregar_pdf_com_sucesso(): void
    {
        $user = $this->criarUtilizador('encomendas.ler');
        $order = $this->criarEncomendaCompleta();

        $response = $this->actingAs($user)->get(route('orders.pdf', $order));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString("encomenda-{$order->number}.pdf", (string) $response->headers->get('content-disposition'));
    }

    public function test_geracao_de_pdf_com_dados_de_empresa(): void
    {
        CompanySetting::create([
            'name' => 'Empresa Central Lda',
            'vat_number' => '599999999',
            'address' => 'Rua Principal 50',
            'postal_code' => '1000-001',
            'city' => 'Lisboa',
        ]);

        $user = $this->criarUtilizador('encomendas.ler');
        $order = $this->criarEncomendaCompleta();

        $response = $this->actingAs($user)->get(route('orders.pdf', $order));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }
}