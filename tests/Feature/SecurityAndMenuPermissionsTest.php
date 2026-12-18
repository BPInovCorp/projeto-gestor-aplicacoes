<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class SecurityAndMenuPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    private function criarUtilizadorComRole(string $roleName): User
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        assert($user instanceof User);
        $user->assignRole($roleName);

        return $user;
    }

    public function test_partilha_global_de_permissoes_via_inertia(): void
    {
        $comercial = $this->criarUtilizadorComRole('gestor_comercial');

        $this->actingAs($comercial)
            ->get(route('dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('auth.permissions')
                ->where('auth.permissions', fn (\Illuminate\Support\Collection $perms) => $perms->contains('propostas.criar') && !$perms->contains('faturas_fornecedores.pagar'))
            );
    }

    public function test_utilizador_comercial_bloqueado_em_rotas_financeiras_e_de_gestao(): void
    {
        $comercial = $this->criarUtilizadorComRole('gestor_comercial');

        $this->actingAs($comercial)->get(route('bank-accounts.index'))->assertForbidden();
        $this->actingAs($comercial)->get(route('client-ledger.index'))->assertForbidden();
        $this->actingAs($comercial)->get(route('supplier-invoices.index'))->assertForbidden();
        $this->actingAs($comercial)->get(route('utilizadores.index'))->assertForbidden();
        $this->actingAs($comercial)->get(route('roles.index'))->assertForbidden();
        $this->actingAs($comercial)->get(route('settings.company.edit'))->assertForbidden();
        $this->actingAs($comercial)->get(route('settings.logs.index'))->assertForbidden();
    }

    public function test_utilizador_financeiro_bloqueado_em_rotas_comerciais_e_operacionais(): void
    {
        $financeiro = $this->criarUtilizadorComRole('financeiro');

        $this->actingAs($financeiro)->get(route('proposals.index'))->assertForbidden();
        $this->actingAs($financeiro)->get(route('orders.index'))->assertForbidden();
        $this->actingAs($financeiro)->get(route('work-orders.index'))->assertForbidden();
        $this->actingAs($financeiro)->get(route('calendar.index'))->assertForbidden();
        $this->actingAs($financeiro)->get(route('utilizadores.index'))->assertForbidden();
    }

    public function test_utilizador_operacional_bloqueado_em_vendas_financeiro_e_acessos(): void
    {
        $operacional = $this->criarUtilizadorComRole('operacional');

        $this->actingAs($operacional)->get(route('work-orders.index'))->assertOk();
        $this->actingAs($operacional)->get(route('calendar.index'))->assertOk();

        $this->actingAs($operacional)->get(route('entities.index'))->assertForbidden();
        $this->actingAs($operacional)->get(route('proposals.index'))->assertForbidden();
        $this->actingAs($operacional)->get(route('bank-accounts.index'))->assertForbidden();
        $this->actingAs($operacional)->get(route('utilizadores.index'))->assertForbidden();
    }

    public function test_administrador_tem_acesso_irrestrito(): void
    {
        $admin = $this->criarUtilizadorComRole('administrador');

        $this->actingAs($admin)->get(route('dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('utilizadores.index'))->assertOk();
        $this->actingAs($admin)->get(route('roles.index'))->assertOk();
        $this->actingAs($admin)->get(route('entities.index', ['type' => 'cliente']))->assertOk();
        $this->actingAs($admin)->get(route('contacts.index'))->assertOk();
        $this->actingAs($admin)->get(route('articles.index'))->assertOk();
        $this->actingAs($admin)->get(route('proposals.index'))->assertOk();
        $this->actingAs($admin)->get(route('orders.index'))->assertOk();
        $this->actingAs($admin)->get(route('supplier-orders.index'))->assertOk();
        $this->actingAs($admin)->get(route('supplier-invoices.index'))->assertOk();
        $this->actingAs($admin)->get(route('bank-accounts.index'))->assertOk();
        $this->actingAs($admin)->get(route('client-ledger.index'))->assertOk();
        $this->actingAs($admin)->get(route('digital-archive.index'))->assertOk();
        $this->actingAs($admin)->get(route('calendar.index'))->assertOk();
        $this->actingAs($admin)->get(route('work-orders.index'))->assertOk();
        $this->actingAs($admin)->get(route('settings.company.edit'))->assertOk();
        $this->actingAs($admin)->get(route('settings.logs.index'))->assertOk();
    }
}