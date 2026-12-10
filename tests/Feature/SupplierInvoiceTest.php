<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Entity;
use App\Models\SupplierInvoice;
use App\Models\SupplierOrder;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SupplierInvoiceTest extends TestCase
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

    private function criarPais(): Country
    {
        return Country::create([
            'name' => 'Portugal',
            'code' => 'PT',
            'is_active' => true,
        ]);
    }

    private function criarFornecedor(Country $country, string $nome = 'Fornecedor Lda', string $nif = '500000020'): Entity
    {
        return Entity::create([
            'name' => $nome,
            'is_client' => false,
            'is_supplier' => true,
            'nif' => $nif,
            'country_id' => $country->id,
            'is_active' => true,
        ]);
    }

    private function criarCliente(Country $country): Entity
    {
        return Entity::create([
            'name' => 'Cliente Lda',
            'is_client' => true,
            'is_supplier' => false,
            'nif' => '500000021',
            'country_id' => $country->id,
            'is_active' => true,
        ]);
    }

    public function test_utilizador_nao_autenticado_e_redirecionado_ao_aceder_a_faturas(): void
    {
        $this->get(route('supplier-invoices.index'))->assertRedirect(route('login'));
    }

    public function test_utilizador_sem_permissao_recebe_forbidden(): void
    {
        $user = $this->criarUtilizador();

        $this->actingAs($user)->get(route('supplier-invoices.index'))->assertForbidden();
    }

    public function test_utilizador_com_permissao_pode_listar_faturas(): void
    {
        $user = $this->criarUtilizador('faturas_fornecedores.ler');

        $this->actingAs($user)->get(route('supplier-invoices.index'))->assertOk();
    }

    public function test_utilizador_com_permissao_pode_criar_fatura_com_documento_e_encomenda_fechada(): void
    {
        Storage::fake('local');

        $user = $this->criarUtilizador('faturas_fornecedores.criar', 'faturas_fornecedores.ler');
        $pais = $this->criarPais();
        $fornecedor = $this->criarFornecedor($pais);

        $encomenda = SupplierOrder::create([
            'supplier_id' => $fornecedor->id,
            'status' => 'fechado',
            'order_date' => now()->toDateString(),
            'total_amount' => 1230.00,
        ]);

        $documento = UploadedFile::fake()->create('fatura.pdf', 500, 'application/pdf');

        $response = $this->actingAs($user)->post(route('supplier-invoices.store'), [
            'supplier_id' => $fornecedor->id,
            'supplier_order_id' => $encomenda->id,
            'number' => 'FT 2026/001',
            'invoice_date' => '2026-12-01',
            'due_date' => '2026-12-31',
            'total_amount' => 1230.00,
            'document' => $documento,
        ]);

        $response->assertRedirect(route('supplier-invoices.index'));

        $this->assertDatabaseHas('supplier_invoices', [
            'supplier_id' => $fornecedor->id,
            'supplier_order_id' => $encomenda->id,
            'number' => 'FT 2026/001',
            'total_amount' => 1230.00,
            'status' => 'pendente',
        ]);

        $fatura = SupplierInvoice::where('number', 'FT 2026/001')->firstOrFail();
        $this->assertNotNull($fatura->document_path);
        $this->assertTrue(Storage::disk('local')->exists($fatura->document_path));
    }

    public function test_validacao_rejeita_entidade_nao_fornecedora_datas_invalidas_e_valor_negativo(): void
    {
        $user = $this->criarUtilizador('faturas_fornecedores.criar');
        $pais = $this->criarPais();
        $cliente = $this->criarCliente($pais);

        $response = $this->actingAs($user)->post(route('supplier-invoices.store'), [
            'supplier_id' => $cliente->id,
            'number' => 'FT 01',
            'invoice_date' => '2026-12-10',
            'due_date' => '2026-12-01',
            'total_amount' => -50,
        ]);

        $response->assertSessionHasErrors(['supplier_id', 'due_date', 'total_amount']);
    }

    public function test_validacao_garante_unicidade_composta_por_fornecedor(): void
    {
        $user = $this->criarUtilizador('faturas_fornecedores.criar');
        $pais = $this->criarPais();
        $fornecedorA = $this->criarFornecedor($pais, 'Fornecedor A', '500000031');
        $fornecedorB = $this->criarFornecedor($pais, 'Fornecedor B', '500000032');

        SupplierInvoice::create([
            'supplier_id' => $fornecedorA->id,
            'number' => 'FT 100',
            'invoice_date' => '2026-12-01',
            'due_date' => '2026-12-31',
            'total_amount' => 100.00,
            'status' => 'pendente',
        ]);

        $responseMesmoFornecedor = $this->actingAs($user)->post(route('supplier-invoices.store'), [
            'supplier_id' => $fornecedorA->id,
            'number' => 'FT 100',
            'invoice_date' => '2026-12-01',
            'due_date' => '2026-12-31',
            'total_amount' => 200.00,
        ]);
        $responseMesmoFornecedor->assertSessionHasErrors(['number']);

        $responseOutroFornecedor = $this->actingAs($user)->post(route('supplier-invoices.store'), [
            'supplier_id' => $fornecedorB->id,
            'number' => 'FT 100',
            'invoice_date' => '2026-12-01',
            'due_date' => '2026-12-31',
            'total_amount' => 200.00,
        ]);
        $responseOutroFornecedor->assertRedirect(route('supplier-invoices.index'));
    }

    public function test_validacao_rejeita_encomenda_em_rascunho_ou_de_outro_fornecedor(): void
    {
        $user = $this->criarUtilizador('faturas_fornecedores.criar');
        $pais = $this->criarPais();
        $fornecedorA = $this->criarFornecedor($pais, 'Fornecedor A', '500000041');
        $fornecedorB = $this->criarFornecedor($pais, 'Fornecedor B', '500000042');

        $encomendaRascunho = SupplierOrder::create([
            'supplier_id' => $fornecedorA->id,
            'status' => 'rascunho',
        ]);

        $encomendaOutro = SupplierOrder::create([
            'supplier_id' => $fornecedorB->id,
            'status' => 'fechado',
        ]);

        $responseRascunho = $this->actingAs($user)->post(route('supplier-invoices.store'), [
            'supplier_id' => $fornecedorA->id,
            'supplier_order_id' => $encomendaRascunho->id,
            'number' => 'FT 01',
            'invoice_date' => '2026-12-01',
            'due_date' => '2026-12-31',
            'total_amount' => 100.00,
        ]);
        $responseRascunho->assertSessionHasErrors(['supplier_order_id']);

        $responseOutro = $this->actingAs($user)->post(route('supplier-invoices.store'), [
            'supplier_id' => $fornecedorA->id,
            'supplier_order_id' => $encomendaOutro->id,
            'number' => 'FT 02',
            'invoice_date' => '2026-12-01',
            'due_date' => '2026-12-31',
            'total_amount' => 100.00,
        ]);
        $responseOutro->assertSessionHasErrors(['supplier_order_id']);
    }

    public function test_utilizador_pode_aceder_a_documento_protegido_e_eliminar_fatura_pendente(): void
    {
        Storage::fake('local');

        $user = $this->criarUtilizador('faturas_fornecedores.ler', 'faturas_fornecedores.atualizar');
        $pais = $this->criarPais();
        $fornecedor = $this->criarFornecedor($pais);

        $file = UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf');
        $path = $file->store('supplier-invoices');

        $fatura = SupplierInvoice::create([
            'supplier_id' => $fornecedor->id,
            'number' => 'FT 500',
            'invoice_date' => '2026-12-01',
            'due_date' => '2026-12-31',
            'total_amount' => 500.00,
            'document_path' => $path,
            'status' => 'pendente',
        ]);

        $this->actingAs($user)->get(route('supplier-invoices.document', $fatura))->assertOk();

        $this->actingAs($user)->delete(route('supplier-invoices.destroy', $fatura))->assertRedirect();

        $this->assertDatabaseMissing('supplier_invoices', ['id' => $fatura->id]);
        $this->assertFalse(Storage::disk('local')->exists($path));
    }

    public function test_nao_e_possivel_alterar_nem_eliminar_fatura_paga(): void
    {
        $user = $this->criarUtilizador('faturas_fornecedores.atualizar');
        $pais = $this->criarPais();
        $fornecedor = $this->criarFornecedor($pais);

        $fatura = SupplierInvoice::create([
            'supplier_id' => $fornecedor->id,
            'number' => 'FT 999',
            'invoice_date' => '2026-12-01',
            'due_date' => '2026-12-31',
            'total_amount' => 999.00,
            'status' => 'paga',
        ]);

        $responseUpdate = $this->actingAs($user)->put(route('supplier-invoices.update', $fatura), [
            'supplier_id' => $fornecedor->id,
            'number' => 'FT 999',
            'invoice_date' => '2026-12-01',
            'due_date' => '2026-12-31',
            'total_amount' => 1000.00,
        ]);
        $responseUpdate->assertStatus(422);

        $responseDelete = $this->actingAs($user)->delete(route('supplier-invoices.destroy', $fatura));
        $responseDelete->assertStatus(422);
    }
}