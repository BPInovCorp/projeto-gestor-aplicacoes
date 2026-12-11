<?php

namespace Tests\Feature;

use App\Mail\SupplierPaymentProofMail;
use App\Models\CompanySetting;
use App\Models\Country;
use App\Models\Entity;
use App\Models\SupplierInvoice;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SupplierInvoicePaymentTest extends TestCase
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

    private function criarFornecedor(?string $email = 'fornecedor@exemplo.pt'): Entity
    {
        $country = Country::create([
            'name' => 'Portugal',
            'code' => 'PT',
            'is_active' => true,
        ]);

        return Entity::create([
            'name' => 'Fornecedor Email Lda',
            'is_client' => false,
            'is_supplier' => true,
            'nif' => '500000090',
            'email' => $email,
            'country_id' => $country->id,
            'is_active' => true,
        ]);
    }

    private function criarFatura(Entity $fornecedor, string $status = 'pendente', ?string $proofPath = null): SupplierInvoice
    {
        return SupplierInvoice::create([
            'supplier_id' => $fornecedor->id,
            'number' => 'FT 2026/777',
            'invoice_date' => '2026-12-01',
            'due_date' => '2026-12-31',
            'total_amount' => 450.00,
            'payment_proof_path' => $proofPath,
            'status' => $status,
        ]);
    }

    public function test_utilizador_nao_autenticado_nao_pode_pagar_fatura(): void
    {
        $fornecedor = $this->criarFornecedor();
        $fatura = $this->criarFatura($fornecedor);

        $this->post(route('supplier-invoices.pay', $fatura), [
            'send_email' => false,
        ])->assertRedirect(route('login'));
    }

    public function test_utilizador_sem_permissao_pagar_recebe_forbidden(): void
    {
        $user = $this->criarUtilizador('faturas_fornecedores.ler', 'faturas_fornecedores.atualizar');
        $fornecedor = $this->criarFornecedor();
        $fatura = $this->criarFatura($fornecedor);

        $this->actingAs($user)->post(route('supplier-invoices.pay', $fatura), [
            'send_email' => false,
        ])->assertForbidden();
    }

    public function test_pode_marcar_fatura_como_paga_sem_enviar_email(): void
    {
        Mail::fake();

        $user = $this->criarUtilizador('faturas_fornecedores.pagar');
        $fornecedor = $this->criarFornecedor();
        $fatura = $this->criarFatura($fornecedor);

        $response = $this->actingAs($user)->post(route('supplier-invoices.pay', $fatura), [
            'send_email' => false,
        ]);

        $response->assertRedirect(route('supplier-invoices.index'));

        $this->assertDatabaseHas('supplier_invoices', [
            'id' => $fatura->id,
            'status' => 'paga',
        ]);

        Mail::assertNothingSent();
    }

    public function test_pode_pagar_fatura_anexar_comprovativo_e_enviar_email_ao_fornecedor(): void
    {
        Mail::fake();
        Storage::fake('local');

        CompanySetting::create([
            'name' => 'Inovcorp Gestão',
            'vat_number' => '599999999',
        ]);

        $user = $this->criarUtilizador('faturas_fornecedores.pagar');
        $fornecedor = $this->criarFornecedor('financeiro@fornecedor.pt');
        $fatura = $this->criarFatura($fornecedor);
        $comprovativo = UploadedFile::fake()->create('comprovativo.pdf', 200, 'application/pdf');

        $response = $this->actingAs($user)->post(route('supplier-invoices.pay', $fatura), [
            'send_email' => true,
            'payment_proof' => $comprovativo,
        ]);

        $response->assertRedirect(route('supplier-invoices.index'));

        $fatura->refresh();
        $this->assertEquals('paga', $fatura->status);
        $this->assertNotNull($fatura->payment_proof_path);
        $this->assertTrue(Storage::disk('local')->exists($fatura->payment_proof_path));

        Mail::assertSent(SupplierPaymentProofMail::class, function (SupplierPaymentProofMail $mail) use ($fatura): bool {
            $mail->assertTo('financeiro@fornecedor.pt');
            $mail->assertHasSubject("Comprovativo de Pagamento - Fatura {$fatura->number}");
            $mail->assertSeeInHtml('Estimado(a) Fornecedor,');
            $mail->assertSeeInHtml('Enviamos em anexo o comprovativo de pagamento da fatura');
            $mail->assertSeeInHtml($fatura->number);
            $mail->assertSeeInHtml('Qualquer questão, entre em contacto connosco.');
            $mail->assertSeeInHtml('Inovcorp Gestão');

            return count($mail->attachments()) === 1;
        });
    }

    public function test_pode_enviar_email_reutilizando_comprovativo_existente(): void
    {
        Mail::fake();
        Storage::fake('local');

        $user = $this->criarUtilizador('faturas_fornecedores.pagar');
        $fornecedor = $this->criarFornecedor('pagamentos@fornecedor.pt');

        $file = UploadedFile::fake()->create('comprovativo_antigo.pdf', 150, 'application/pdf');
        $path = $file->store('supplier-invoices');

        $fatura = $this->criarFatura($fornecedor, 'pendente', $path);

        $response = $this->actingAs($user)->post(route('supplier-invoices.pay', $fatura), [
            'send_email' => true,
        ]);

        $response->assertRedirect(route('supplier-invoices.index'));

        $fatura->refresh();
        $this->assertEquals('paga', $fatura->status);

        Mail::assertSent(SupplierPaymentProofMail::class, function (SupplierPaymentProofMail $mail): bool {
            return $mail->hasTo('pagamentos@fornecedor.pt') && count($mail->attachments()) === 1;
        });
    }

    public function test_validacao_rejeita_envio_de_email_sem_comprovativo_ou_sem_email_do_fornecedor(): void
    {
        Mail::fake();

        $user = $this->criarUtilizador('faturas_fornecedores.pagar');
        $fornecedorSemEmail = $this->criarFornecedor(null);
        $fatura = $this->criarFatura($fornecedorSemEmail);

        $response = $this->actingAs($user)->post(route('supplier-invoices.pay', $fatura), [
            'send_email' => true,
        ]);

        $response->assertSessionHasErrors(['send_email', 'payment_proof']);
        Mail::assertNothingSent();
    }

    public function test_nao_e_possivel_pagar_fatura_ja_paga(): void
    {
        Mail::fake();

        $user = $this->criarUtilizador('faturas_fornecedores.pagar');
        $fornecedor = $this->criarFornecedor();
        $fatura = $this->criarFatura($fornecedor, 'paga');

        $response = $this->actingAs($user)->post(route('supplier-invoices.pay', $fatura), [
            'send_email' => false,
        ]);

        $response->assertSessionHasErrors(['status']);
        Mail::assertNothingSent();
    }
}