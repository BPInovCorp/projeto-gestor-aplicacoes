<?php

namespace Tests\Feature;

use App\Models\CompanySetting;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CompanySettingTest extends TestCase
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

    public function test_utilizador_nao_autenticado_nao_pode_aceder_a_configuracoes_da_empresa(): void
    {
        $this->get(route('settings.company.edit'))->assertRedirect(route('login'));
        $this->put(route('settings.company.update'), ['name' => 'Teste'])->assertRedirect(route('login'));
    }

    public function test_utilizador_sem_permissao_recebe_forbidden(): void
    {
        $user = $this->criarUtilizador();

        $this->actingAs($user)->get(route('settings.company.edit'))->assertForbidden();
        $this->actingAs($user)->put(route('settings.company.update'), ['name' => 'Teste'])->assertForbidden();
    }

    public function test_utilizador_com_permissao_pode_visualizar_formulario_da_empresa(): void
    {
        $user = $this->criarUtilizador('empresa.gerir');

        $this->actingAs($user)->get(route('settings.company.edit'))->assertOk();
    }

    public function test_utilizador_com_permissao_pode_atualizar_empresa_com_upload_de_logotipo(): void
    {
        Storage::fake('local');

        $user = $this->criarUtilizador('empresa.gerir');
        $logo = UploadedFile::fake()->image('logo.png', 200, 60);

        $response = $this->actingAs($user)->put(route('settings.company.update'), [
            'name' => 'Inovcorp Lda',
            'vat_number' => '500123456',
            'address' => 'Rua Inovação 10',
            'postal_code' => '4000-001',
            'city' => 'Porto',
            'logo' => $logo,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('company_settings', [
            'name' => 'Inovcorp Lda',
            'vat_number' => '500123456',
            'address' => 'Rua Inovação 10',
            'postal_code' => '4000-001',
            'city' => 'Porto',
        ]);

        $company = CompanySetting::firstOrFail();
        $this->assertNotNull($company->logo_path);
        $this->assertTrue(Storage::disk('local')->exists($company->logo_path));
    }

    public function test_validacao_rejeita_nome_em_falta_e_ficheiro_invalido(): void
    {
        $user = $this->criarUtilizador('empresa.gerir');

        $docInvalido = UploadedFile::fake()->create('doc.txt', 10, 'text/plain');

        $response = $this->actingAs($user)->put(route('settings.company.update'), [
            'name' => '',
            'logo' => $docInvalido,
        ]);

        $response->assertSessionHasErrors(['name', 'logo']);
    }

    public function test_rota_publica_de_logotipo_serve_ficheiro_ou_devolve_404(): void
    {
        Storage::fake('local');

        $this->get(route('company.logo'))->assertNotFound();

        $file = UploadedFile::fake()->image('logo.png');
        $path = $file->store('company');

        CompanySetting::create([
            'name' => 'Empresa Teste',
            'logo_path' => $path,
        ]);

        $response = $this->get(route('company.logo'));
        $response->assertOk();
    }
}