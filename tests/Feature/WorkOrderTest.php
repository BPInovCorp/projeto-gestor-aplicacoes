<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Entity;
use App\Models\Order;
use App\Models\User;
use App\Models\WorkOrder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function criarUtilizador(bool $ativo = true, string ...$permissoes): User
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'is_active' => $ativo,
        ]);

        assert($user instanceof User);

        if (!empty($permissoes)) {
            $user->givePermissionTo($permissoes);
        }

        return $user;
    }

    private function criarCliente(string $nome = 'Cliente OT Lda', string $nif = '500000200'): Entity
    {
        $country = Country::firstOrCreate(
            ['code' => 'PT'],
            ['name' => 'Portugal', 'is_active' => true]
        );

        return Entity::create([
            'name' => $nome,
            'is_client' => true,
            'is_supplier' => false,
            'nif' => $nif,
            'country_id' => $country->id,
            'is_active' => true,
        ]);
    }

    public function test_utilizador_nao_autenticado_e_redirecionado_ao_aceder_a_ordens_trabalho(): void
    {
        $this->get(route('work-orders.index'))->assertRedirect(route('login'));
    }

    public function test_utilizador_sem_permissao_recebe_forbidden(): void
    {
        $user = $this->criarUtilizador();

        $this->actingAs($user)->get(route('work-orders.index'))->assertForbidden();
    }

    public function test_utilizador_com_permissao_pode_criar_ordem_trabalho_com_numero_automatico(): void
    {
        $user = $this->criarUtilizador(true, 'ordens_trabalho.criar', 'ordens_trabalho.ler');
        $tecnico = $this->criarUtilizador(true);
        $cliente = $this->criarCliente();

        $encomenda = Order::create([
            'client_id' => $cliente->id,
            'status' => 'fechado',
        ]);

        $response = $this->actingAs($user)->post(route('work-orders.store'), [
            'number' => 9999,
            'client_id' => $cliente->id,
            'order_id' => $encomenda->id,
            'assigned_to' => $tecnico->id,
            'title' => 'Instalação de Equipamento',
            'description' => 'Configuração no local',
            'scheduled_date' => '2026-12-25',
            'priority' => 'alta',
            'status' => 'pendente',
        ]);

        $response->assertRedirect(route('work-orders.index'));

        $this->assertDatabaseHas('work_orders', [
            'number' => 1,
            'client_id' => $cliente->id,
            'order_id' => $encomenda->id,
            'assigned_to' => $tecnico->id,
            'title' => 'Instalação de Equipamento',
            'priority' => 'alta',
            'status' => 'pendente',
        ]);

        $this->assertDatabaseMissing('work_orders', ['number' => 9999]);
    }

    public function test_validacao_rejeita_encomenda_de_outro_cliente_e_responsavel_inativo(): void
    {
        $user = $this->criarUtilizador(true, 'ordens_trabalho.criar');
        $inativo = $this->criarUtilizador(false);
        $clienteA = $this->criarCliente('Cliente A', '500000201');
        $clienteB = $this->criarCliente('Cliente B', '500000202');

        $encomendaB = Order::create([
            'client_id' => $clienteB->id,
            'status' => 'fechado',
        ]);

        $response = $this->actingAs($user)->post(route('work-orders.store'), [
            'client_id' => $clienteA->id,
            'order_id' => $encomendaB->id,
            'assigned_to' => $inativo->id,
            'title' => 'Ordem Inválida',
            'priority' => 'normal',
            'status' => 'pendente',
        ]);

        $response->assertSessionHasErrors(['order_id', 'assigned_to']);
    }

    public function test_concluir_ordem_preenche_data_automaticamente_e_bloqueia_alteracoes_futuras(): void
    {
        $user = $this->criarUtilizador(true, 'ordens_trabalho.atualizar', 'ordens_trabalho.eliminar');
        $cliente = $this->criarCliente();

        $ordem = WorkOrder::create([
            'client_id' => $cliente->id,
            'title' => 'Manutenção Preventiva',
            'priority' => 'normal',
            'status' => 'em_progresso',
        ]);

        $responseUpdate = $this->actingAs($user)->put(route('work-orders.update', $ordem), [
            'client_id' => $cliente->id,
            'title' => 'Manutenção Preventiva',
            'priority' => 'normal',
            'status' => 'concluida',
        ]);

        $responseUpdate->assertRedirect(route('work-orders.index'));

        $ordem->refresh();
        $this->assertEquals('concluida', $ordem->status);
        $this->assertEquals(now()->toDateString(), $ordem->completed_date?->toDateString());

        $responseReabrir = $this->actingAs($user)->put(route('work-orders.update', $ordem), [
            'client_id' => $cliente->id,
            'title' => 'Manutenção Alterada',
            'priority' => 'alta',
            'status' => 'em_progresso',
        ]);
        $responseReabrir->assertStatus(422);

        $responseDelete = $this->actingAs($user)->delete(route('work-orders.destroy', $ordem));
        $responseDelete->assertStatus(422);
    }

    public function test_cancelar_ordem_nao_preenche_data_conclusao_e_bloqueia_eliminacao(): void
    {
        $user = $this->criarUtilizador(true, 'ordens_trabalho.atualizar', 'ordens_trabalho.eliminar');
        $cliente = $this->criarCliente();

        $ordem = WorkOrder::create([
            'client_id' => $cliente->id,
            'title' => 'Serviço Cancelado',
            'priority' => 'baixa',
            'status' => 'pendente',
        ]);

        $this->actingAs($user)->put(route('work-orders.update', $ordem), [
            'client_id' => $cliente->id,
            'title' => 'Serviço Cancelado',
            'priority' => 'baixa',
            'status' => 'cancelada',
            'completed_date' => '2026-12-31',
        ])->assertRedirect();

        $ordem->refresh();
        $this->assertEquals('cancelada', $ordem->status);
        $this->assertNull($ordem->completed_date);

        $this->actingAs($user)->delete(route('work-orders.destroy', $ordem))->assertStatus(422);
    }

    public function test_pode_eliminar_ordem_pendente(): void
    {
        $user = $this->criarUtilizador(true, 'ordens_trabalho.eliminar');
        $cliente = $this->criarCliente();

        $ordem = WorkOrder::create([
            'client_id' => $cliente->id,
            'title' => 'Ordem Rascunho',
            'priority' => 'normal',
            'status' => 'pendente',
        ]);

        $this->actingAs($user)->delete(route('work-orders.destroy', $ordem))->assertRedirect();
        $this->assertDatabaseMissing('work_orders', ['id' => $ordem->id]);
    }
}