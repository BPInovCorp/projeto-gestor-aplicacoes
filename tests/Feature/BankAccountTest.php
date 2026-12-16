<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BankAccountTest extends TestCase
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

    public function test_utilizador_nao_autenticado_nao_pode_aceder_a_contas_bancarias(): void
    {
        $this->get(route('bank-accounts.index'))->assertRedirect(route('login'));
    }

    public function test_utilizador_sem_permissao_recebe_forbidden(): void
    {
        $user = $this->criarUtilizador();

        $this->actingAs($user)->get(route('bank-accounts.index'))->assertForbidden();
    }

    public function test_utilizador_com_permissao_pode_gerir_contas_bancarias(): void
    {
        $user = $this->criarUtilizador('contas_bancarias.ler', 'contas_bancarias.gerir');

        $this->actingAs($user)->get(route('bank-accounts.index'))->assertOk();

        $response = $this->actingAs($user)->post(route('bank-accounts.store'), [
            'name' => 'Conta Empresa Principal',
            'iban' => 'PT50000100001234567890188',
            'bic' => 'CGDPTPL',
            'balance' => 5000.00,
            'is_active' => true,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('bank_accounts', [
            'name' => 'Conta Empresa Principal',
            'bic' => 'CGDPTPL',
            'balance' => 5000.00,
        ]);

        $conta = BankAccount::firstOrFail();
        $this->assertEquals('PT50000100001234567890188', $conta->iban);

        $responseUpdate = $this->actingAs($user)->put(route('bank-accounts.update', $conta), [
            'name' => 'Conta Principal Atualizada',
            'iban' => 'PT50000100001234567890188',
            'bic' => 'CGDPTPL',
            'is_active' => true,
        ]);

        $responseUpdate->assertRedirect();

        $this->assertDatabaseHas('bank_accounts', [
            'id' => $conta->id,
            'name' => 'Conta Principal Atualizada',
        ]);
    }

    public function test_validacao_rejeita_iban_invalido_ou_duplicado(): void
    {
        $user = $this->criarUtilizador('contas_bancarias.gerir');

        $responseInvalido = $this->actingAs($user)->post(route('bank-accounts.store'), [
            'name' => 'Conta Inválida',
            'iban' => 'IBANERRADO',
            'balance' => 100,
            'is_active' => true,
        ]);
        $responseInvalido->assertSessionHasErrors(['iban']);

        BankAccount::create([
            'name' => 'Conta A',
            'iban' => 'PT50000200009876543210922',
            'balance' => 10,
            'is_active' => true,
        ]);

        $responseDuplicado = $this->actingAs($user)->post(route('bank-accounts.store'), [
            'name' => 'Conta B',
            'iban' => 'pt50 0002 0000 9876 5432 1092 2',
            'balance' => 200,
            'is_active' => true,
        ]);
        $responseDuplicado->assertSessionHasErrors(['iban']);
    }

    public function test_pode_eliminar_conta_bancaria(): void
    {
        $user = $this->criarUtilizador('contas_bancarias.gerir');
        $conta = BankAccount::create([
            'name' => 'Conta a Remover',
            'iban' => 'PT50000300001111222233344',
            'balance' => 0,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->delete(route('bank-accounts.destroy', $conta));
        $response->assertRedirect();

        $this->assertDatabaseMissing('bank_accounts', ['id' => $conta->id]);
    }
}