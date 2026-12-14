<?php

namespace Tests\Feature;

use App\Models\CalendarEvent;
use App\Models\CalendarEventAction;
use App\Models\CalendarEventType;
use App\Models\Country;
use App\Models\Entity;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class CalendarEventTest extends TestCase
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

    private function criarTipo(): CalendarEventType
    {
        return CalendarEventType::create([
            'name' => 'Reunião Comercial',
            'color' => '#3b82f6',
            'is_active' => true,
        ]);
    }

    private function criarAcao(): CalendarEventAction
    {
        return CalendarEventAction::create([
            'name' => 'Apresentação de Proposta',
            'is_active' => true,
        ]);
    }

    private function criarEntidade(string $nome = 'Cliente Calendário Lda', string $nif = '500000100'): Entity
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

    public function test_utilizador_nao_autenticado_e_redirecionado_ao_aceder_ao_calendario(): void
    {
        $this->get(route('calendar.index'))->assertRedirect(route('login'));
    }

    public function test_utilizador_sem_permissao_recebe_forbidden(): void
    {
        $user = $this->criarUtilizador();

        $this->actingAs($user)->get(route('calendar.index'))->assertForbidden();
    }

    public function test_utilizador_pode_criar_atividade_com_partilha_e_conhecimento(): void
    {
        $responsavel = $this->criarUtilizador('calendario.criar', 'calendario.ler');
        $partilhado = $this->criarUtilizador('calendario.ler');
        $conhecimento = $this->criarUtilizador('calendario.ler');
        $tipo = $this->criarTipo();
        $acao = $this->criarAcao();
        $entidade = $this->criarEntidade();

        $response = $this->actingAs($responsavel)->post(route('calendar.store'), [
            'event_date' => '2026-12-20',
            'start_time' => '09:30',
            'duration_minutes' => 90,
            'entity_id' => $entidade->id,
            'calendar_event_type_id' => $tipo->id,
            'calendar_event_action_id' => $acao->id,
            'description' => 'Reunião inicial com cliente',
            'status' => 'pendente',
            'shared_user_ids' => [$partilhado->id],
            'knowledge_user_ids' => [$conhecimento->id],
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('calendar_events', [
            'user_id' => $responsavel->id,
            'entity_id' => $entidade->id,
            'event_date' => '2026-12-20',
            'duration_minutes' => 90,
            'status' => 'pendente',
        ]);

        $evento = CalendarEvent::firstOrFail();
        $this->assertEquals('2026-12-20T09:30:00', $evento->start_at);
        $this->assertEquals('2026-12-20T11:00:00', $evento->end_at);

        $this->assertDatabaseHas('calendar_event_user', [
            'calendar_event_id' => $evento->id,
            'user_id' => $partilhado->id,
            'type' => 'partilha',
        ]);

        $this->assertDatabaseHas('calendar_event_user', [
            'calendar_event_id' => $evento->id,
            'user_id' => $conhecimento->id,
            'type' => 'conhecimento',
        ]);
    }

    public function test_validacao_rejeita_dados_invalidos(): void
    {
        $user = $this->criarUtilizador('calendario.criar');

        $response = $this->actingAs($user)->post(route('calendar.store'), [
            'event_date' => 'data-invalida',
            'start_time' => '99:99',
            'duration_minutes' => 2,
            'status' => 'invalido',
        ]);

        $response->assertSessionHasErrors([
            'event_date',
            'start_time',
            'duration_minutes',
            'calendar_event_type_id',
            'calendar_event_action_id',
            'status',
        ]);
    }

    public function test_visibilidade_e_permissoes_entre_responsavel_partilha_e_conhecimento(): void
    {
        $responsavel = $this->criarUtilizador('calendario.ler', 'calendario.atualizar', 'calendario.eliminar');
        $partilhado = $this->criarUtilizador('calendario.ler', 'calendario.atualizar', 'calendario.eliminar');
        $conhecimento = $this->criarUtilizador('calendario.ler', 'calendario.atualizar', 'calendario.eliminar');
        $estranho = $this->criarUtilizador('calendario.ler', 'calendario.atualizar');

        $tipo = $this->criarTipo();
        $acao = $this->criarAcao();

        $evento = CalendarEvent::create([
            'user_id' => $responsavel->id,
            'calendar_event_type_id' => $tipo->id,
            'calendar_event_action_id' => $acao->id,
            'event_date' => '2026-12-21',
            'start_time' => '14:00',
            'duration_minutes' => 60,
            'status' => 'pendente',
        ]);

        $evento->sharedUsers()->attach($partilhado->id, ['type' => 'partilha']);
        $evento->knowledgeUsers()->attach($conhecimento->id, ['type' => 'conhecimento']);

        $this->actingAs($estranho)
            ->get(route('calendar.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('events', 0));

        $this->actingAs($conhecimento)
            ->get(route('calendar.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('events', 1));

        $payloadUpdate = [
            'event_date' => '2026-12-21',
            'start_time' => '15:00',
            'duration_minutes' => 45,
            'calendar_event_type_id' => $tipo->id,
            'calendar_event_action_id' => $acao->id,
            'status' => 'concluido',
        ];

        $this->actingAs($conhecimento)->put(route('calendar.update', $evento), $payloadUpdate)->assertForbidden();
        $this->actingAs($estranho)->put(route('calendar.update', $evento), $payloadUpdate)->assertForbidden();

        $this->actingAs($partilhado)->put(route('calendar.update', $evento), $payloadUpdate)->assertRedirect();
        $this->assertDatabaseHas('calendar_events', [
            'id' => $evento->id,
            'status' => 'concluido',
            'duration_minutes' => 45,
        ]);

        $this->actingAs($partilhado)->delete(route('calendar.destroy', $evento))->assertForbidden();

        $this->actingAs($responsavel)->delete(route('calendar.destroy', $evento))->assertRedirect();
        $this->assertDatabaseMissing('calendar_events', ['id' => $evento->id]);
    }

    public function test_administrador_pode_filtrar_por_utilizador_e_entidade(): void
    {
        $admin = $this->criarUtilizador();
        $admin->assignRole('administrador');

        $utilizadorA = $this->criarUtilizador('calendario.ler');
        $utilizadorB = $this->criarUtilizador('calendario.ler');
        $entidadeA = $this->criarEntidade('Entidade Alpha', '500000101');
        $entidadeB = $this->criarEntidade('Entidade Beta', '500000102');
        $tipo = $this->criarTipo();
        $acao = $this->criarAcao();

        CalendarEvent::create([
            'user_id' => $utilizadorA->id,
            'entity_id' => $entidadeA->id,
            'calendar_event_type_id' => $tipo->id,
            'calendar_event_action_id' => $acao->id,
            'event_date' => '2026-12-22',
            'start_time' => '10:00',
            'duration_minutes' => 30,
            'status' => 'pendente',
        ]);

        CalendarEvent::create([
            'user_id' => $utilizadorB->id,
            'entity_id' => $entidadeB->id,
            'calendar_event_type_id' => $tipo->id,
            'calendar_event_action_id' => $acao->id,
            'event_date' => '2026-12-23',
            'start_time' => '11:00',
            'duration_minutes' => 60,
            'status' => 'pendente',
        ]);

        $this->actingAs($admin)
            ->get(route('calendar.index', ['user_id' => $utilizadorA->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('events', 1));

        $this->actingAs($admin)
            ->get(route('calendar.index', ['entity_id' => $entidadeB->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('events', 1));
    }
}