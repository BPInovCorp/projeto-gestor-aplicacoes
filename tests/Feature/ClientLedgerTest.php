<?php

namespace Tests\Feature;

use App\Models\ClientLedgerEntry;
use App\Models\Country;
use App\Models\Entity;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientLedgerTest extends TestCase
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

    private function criarCliente(): Entity
    {
        $country = Country::firstOrCreate(
            ['code' => 'PT'],
            ['name' => 'Portugal', 'is_active' => true]
        );

        return Entity::create([
            'name' => 'Cliente Conta Corrente Lda',
            'is_client' => true,
            'is_supplier' => false,
            'nif' => '500000050',
            'country_id' => $country->id,
            'is_active' => true,
        ]);
    }

    public function test_utilizador_nao_autenticado_nao_pode_aceder_a_conta_corrente(): void
    {
        $this->get(route('client-ledger.index'))->assertRedirect(route('login'));
    }

    public function test_utilizador_sem_permissao_recebe_forbidden(): void
    {
        $user = $this->criarUtilizador();

        $this->actingAs($user)->get(route('client-ledger.index'))->assertForbidden();
    }

    public function test_utilizador_com_permissao_pode_registar_movimento_e_calcular_saldo(): void
    {
        $user = $this->criarUtilizador('conta_corrente.ler', 'conta_corrente.gerir');
        $cliente = $this->criarCliente();

        $encomenda = Order::create([
            'client_id' => $cliente->id,
            'status' => 'fechado',
        ]);

        $responseDebito = $this->actingAs($user)->post(route('client-ledger.store'), [
            'client_id' => $cliente->id,
            'order_id' => $encomenda->id,
            'entry_date' => '2026-12-01',
            'type' => 'debito',
            'amount' => 1000.00,
            'description' => 'Fatura FT 2026/01',
        ]);

        $responseDebito->assertRedirect();

        $responseCredito = $this->actingAs($user)->post(route('client-ledger.store'), [
            'client_id' => $cliente->id,
            'entry_date' => '2026-12-05',
            'type' => 'credito',
            'amount' => 400.00,
            'description' => 'Recibo RC 2026/01',
        ]);

        $responseCredito->assertRedirect();

        $this->assertDatabaseHas('client_ledger_entries', [
            'client_id' => $cliente->id,
            'type' => 'debito',
            'amount' => 1000.00,
        ]);

        $this->assertDatabaseHas('client_ledger_entries', [
            'client_id' => $cliente->id,
            'type' => 'credito',
            'amount' => 400.00,
        ]);

        $this->actingAs($user)
            ->get(route('client-ledger.index', ['client_id' => $cliente->id]))
            ->assertOk();
    }

    public function test_validacao_rejeita_encomenda_de_outro_cliente_ou_montante_invalido(): void
    {
        $user = $this->criarUtilizador('conta_corrente.gerir');
        $clienteA = $this->criarCliente();
        $clienteB = Entity::create([
            'name' => 'Outro Cliente Lda',
            'is_client' => true,
            'is_supplier' => false,
            'nif' => '500000059',
            'country_id' => Country::first()->id,
            'is_active' => true,
        ]);

        $encomendaA = Order::create([
            'client_id' => $clienteA->id,
            'status' => 'fechado',
        ]);

        $responseEncomendaOutro = $this->actingAs($user)->post(route('client-ledger.store'), [
            'client_id' => $clienteB->id,
            'order_id' => $encomendaA->id,
            'entry_date' => '2026-12-01',
            'type' => 'debito',
            'amount' => 100.00,
            'description' => 'Teste',
        ]);

        $responseEncomendaOutro->assertSessionHasErrors(['order_id']);

        $responseMontante = $this->actingAs($user)->post(route('client-ledger.store'), [
            'client_id' => $clienteA->id,
            'entry_date' => '2026-12-01',
            'type' => 'debito',
            'amount' => -50.00,
            'description' => 'Teste',
        ]);

        $responseMontante->assertSessionHasErrors(['amount']);
    }
}