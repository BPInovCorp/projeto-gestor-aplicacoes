<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\DigitalArchive;
use App\Models\Entity;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DigitalArchiveTest extends TestCase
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

    public function test_utilizador_nao_autenticado_nao_pode_aceder_ao_arquivo_digital(): void
    {
        $this->get(route('digital-archive.index'))->assertRedirect(route('login'));
    }

    public function test_utilizador_sem_permissao_recebe_forbidden(): void
    {
        $user = $this->criarUtilizador();

        $this->actingAs($user)->get(route('digital-archive.index'))->assertForbidden();
    }

    public function test_utilizador_com_permissao_pode_carregar_e_listar_documentos(): void
    {
        Storage::fake('local');

        $user = $this->criarUtilizador('arquivo_digital.ler', 'arquivo_digital.gerir');
        $file = UploadedFile::fake()->create('contrato.pdf', 300, 'application/pdf');

        $response = $this->actingAs($user)->post(route('digital-archive.store'), [
            'title' => 'Contrato de Prestação de Serviços',
            'category' => 'Legal',
            'document' => $file,
            'notes' => 'Assinado digitalmente',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('digital_archives', [
            'title' => 'Contrato de Prestação de Serviços',
            'category' => 'Legal',
            'original_filename' => 'contrato.pdf',
            'uploaded_by' => $user->id,
        ]);

        $archive = DigitalArchive::firstOrFail();
        $this->assertTrue(Storage::disk('local')->exists($archive->file_path));

        $this->actingAs($user)->get(route('digital-archive.index'))->assertOk();
    }

    public function test_utilizador_pode_descarregar_e_eliminar_documento(): void
    {
        Storage::fake('local');

        $user = $this->criarUtilizador('arquivo_digital.ler', 'arquivo_digital.gerir');
        $file = UploadedFile::fake()->create('relatorio.pdf', 200, 'application/pdf');
        $path = $file->store('digital-archive');

        $archive = DigitalArchive::create([
            'title' => 'Relatório Anual',
            'category' => 'Financeiro',
            'file_path' => $path,
            'original_filename' => 'relatorio.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 204800,
            'uploaded_by' => $user->id,
        ]);

        $this->actingAs($user)->get(route('digital-archive.download', $archive))->assertOk();

        $responseDelete = $this->actingAs($user)->delete(route('digital-archive.destroy', $archive));
        $responseDelete->assertRedirect();

        $this->assertDatabaseMissing('digital_archives', ['id' => $archive->id]);
        $this->assertFalse(Storage::disk('local')->exists($path));
    }
}