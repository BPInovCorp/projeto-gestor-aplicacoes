<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleManagementTest extends TestCase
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

    public function test_utilizador_nao_autenticado_nao_pode_aceder_a_grupos_de_permissoes(): void
    {
        $this->get(route('roles.index'))->assertRedirect(route('login'));
        $this->get(route('roles.create'))->assertRedirect(route('login'));
    }

    public function test_utilizador_sem_permissao_recebe_forbidden(): void
    {
        $user = $this->criarUtilizador();

        $this->actingAs($user)->get(route('roles.index'))->assertForbidden();
        $this->actingAs($user)->get(route('roles.create'))->assertForbidden();
    }

    public function test_utilizador_com_permissao_pode_criar_grupo_com_permissoes(): void
    {
        $user = $this->criarUtilizador('permissoes.gerir');

        $response = $this->actingAs($user)->post(route('roles.store'), [
            'name' => 'auditor',
            'is_active' => true,
            'permissions' => [
                'entidades.ler',
                'artigos.ler',
                'logs.ler',
            ],
        ]);

        $response->assertRedirect(route('roles.index'));

        $this->assertDatabaseHas('roles', [
            'name' => 'auditor',
            'is_active' => true,
        ]);

        $role = Role::findByName('auditor');
        $this->assertTrue($role->hasPermissionTo('entidades.ler'));
        $this->assertTrue($role->hasPermissionTo('artigos.ler'));
        $this->assertTrue($role->hasPermissionTo('logs.ler'));
    }

    public function test_utilizador_com_permissao_pode_atualizar_grupo(): void
    {
        $user = $this->criarUtilizador('permissoes.gerir');
        $role = Role::create(['name' => 'assistente', 'guard_name' => 'web']);
        $role->setAttribute('is_active', true);
        $role->save();

        $response = $this->actingAs($user)->put(route('roles.update', $role), [
            'name' => 'assistente_senior',
            'is_active' => false,
            'permissions' => [
                'contactos.ler',
            ],
        ]);

        $response->assertRedirect(route('roles.index'));

        $this->assertDatabaseHas('roles', [
            'id' => $role->id,
            'name' => 'assistente_senior',
            'is_active' => false,
        ]);
    }

    public function test_nao_e_possivel_desativar_nem_eliminar_grupo_administrador(): void
    {
        $user = $this->criarUtilizador('permissoes.gerir');
        $adminRole = Role::findByName('administrador');

        $responseUpdate = $this->actingAs($user)->put(route('roles.update', $adminRole), [
            'name' => 'administrador',
            'is_active' => false,
            'permissions' => [],
        ]);
        $responseUpdate->assertStatus(422);

        $responseDelete = $this->actingAs($user)->delete(route('roles.destroy', $adminRole));
        $responseDelete->assertStatus(422);
    }

    public function test_nao_e_possivel_eliminar_grupo_com_utilizadores_associados(): void
    {
        $user = $this->criarUtilizador('permissoes.gerir');
        $role = Role::create(['name' => 'operador', 'guard_name' => 'web']);
        $role->setAttribute('is_active', true);
        $role->save();

        $outroUser = User::factory()->create();
        $outroUser->assignRole('operador');

        $response = $this->actingAs($user)->delete(route('roles.destroy', $role));
        $response->assertStatus(422);

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    public function test_pode_eliminar_grupo_sem_utilizadores_associados(): void
    {
        $user = $this->criarUtilizador('permissoes.gerir');
        $role = Role::create(['name' => 'temporario', 'guard_name' => 'web']);
        $role->setAttribute('is_active', true);
        $role->save();

        $response = $this->actingAs($user)->delete(route('roles.destroy', $role));
        $response->assertRedirect();

        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
    }

    public function test_grupo_inativo_nao_pode_ser_atribuido_a_novos_utilizadores(): void
    {
        $admin = $this->criarUtilizador('utilizadores.criar');
        $role = Role::create(['name' => 'antigo', 'guard_name' => 'web']);
        $role->setAttribute('is_active', false);
        $role->save();

        $response = $this->actingAs($admin)->post(route('utilizadores.store'), [
            'name' => 'Novo Utilizador',
            'email' => 'novo@exemplo.pt',
            'role' => 'antigo',
            'is_active' => true,
        ]);

        $response->assertSessionHasErrors(['role']);
    }
}