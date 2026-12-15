<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Entity;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function criarUtilizador(string ...$permissoes): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        assert($user instanceof User);
        if (!empty($permissoes)) {
            $user->givePermissionTo($permissoes);
        }
        return $user;
    }

    private function criarPais(): Country
    {
        return Country::firstOrCreate(['code' => 'PT'], ['name' => 'Portugal', 'is_active' => true]);
    }

    public function test_utilizador_nao_autenticado_nao_pode_aceder_a_logs(): void
    {
        $this->get(route('settings.logs.index'))->assertRedirect(route('login'));
    }

    public function test_utilizador_sem_permissao_logs_recebe_forbidden(): void
    {
        $user = $this->criarUtilizador();
        $this->actingAs($user)->get(route('settings.logs.index'))->assertForbidden();
    }

    public function test_utilizador_com_permissao_pode_aceder_a_logs(): void
    {
        $user = $this->criarUtilizador('logs.ler');
        $this->actingAs($user)->get(route('settings.logs.index'))->assertOk();
    }

    public function test_operacoes_de_entidade_registam_logs_automaticamente(): void
    {
        $user = $this->criarUtilizador('entidades.criar', 'logs.ler');
        $pais = $this->criarPais();
        
        $this->actingAs($user)->post(route('entities.store'), [
            'name' => 'Entidade Log Teste',
            'is_client' => true,
            'is_supplier' => false,
            'nif' => '500000099',
            'country_id' => $pais->id,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('settings.logs.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('logs.data')
                ->where('logs.data.0.action', 'Criar')
                ->where('logs.data.0.menu', 'Entidades')
            );
    }

    public function test_filtros_de_logs_funcionam(): void
    {
        $user = $this->criarUtilizador('entidades.criar', 'logs.ler');
        $pais = $this->criarPais();
        
        $this->actingAs($user)->post(route('entities.store'), [
            'name' => 'Filtro Teste',
            'is_client' => true,
            'is_supplier' => false,
            'nif' => '500000088',
            'country_id' => $pais->id,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('settings.logs.index', ['menu' => 'Entidades']))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('filters.menu', 'Entidades'));

        $this->actingAs($user)
            ->get(route('settings.logs.index', ['menu' => 'Artigos']))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('logs.data', 0));
    }
}