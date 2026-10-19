<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureUserHasRole;
use App\Models\Invoice;
use App\Models\Pembayaran;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentBankDetailsApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withMiddleware([Authenticate::class, EnsureUserHasRole::class]);
        Storage::fake('public');
    }

    public function test_head_and_cashier_can_save_and_edit_bank_details_without_losing_leading_zeroes(): void
    {
        foreach ([Role::KEPALA_BIRO_2, Role::UNIT_KASIR] as $roleCode) {
            $user = $this->account($roleCode);
            $invoice = $this->invoice($user);
            $this->actingAs($user);
            $this->getJson('/api/v1/pembayaran/banks')->assertOk()
                ->assertJsonStructure(['data' => ['*' => ['value', 'label', 'min_digits', 'max_digits']]]);

            $payload = $this->payload($invoice);
            $created = $this->post('/api/v1/pembayaran', $payload, ['Accept' => 'application/json'])
                ->assertCreated()
                ->assertJsonPath('data.nama_bank', 'BCA')
                ->assertJsonPath('data.no_rekening', '0012345678');
            $paymentId = $created->json('data.pembayaran_id');
            $filePath = $created->json('data.pembayaran_file');

            $this->assertDatabaseHas('pembayaran', [
                'pembayaran_id' => $paymentId, 'nama_bank' => 'BCA', 'no_rekening' => '0012345678',
            ]);
            unset($payload['pembayaran_file']);
            $payload['nama_bank'] = 'BRI';
            $payload['no_rekening'] = '001234567890123';
            $this->putJson('/api/v1/pembayaran/'.$paymentId, $payload)
                ->assertOk()
                ->assertJsonPath('data.nama_bank', 'BRI')
                ->assertJsonPath('data.no_rekening', '001234567890123')
                ->assertJsonPath('data.pembayaran_file', $filePath);

            $this->getJson('/api/v1/invoice?q='.$invoice->invoice_nomor)->assertOk()
                ->assertJsonPath('data.0.pembayaran.0.no_rekening', '001234567890123');
            $this->getJson('/api/v1/pembayaran?q='.$invoice->invoice_nomor)->assertOk()
                ->assertJsonPath('data.0.nama_bank', 'BRI')
                ->assertJsonPath('data.0.no_rekening', '001234567890123');

            $payload['no_rekening'] = '123';
            $this->putJson('/api/v1/pembayaran/'.$paymentId, $payload)
                ->assertUnprocessable()->assertJsonValidationErrors(['no_rekening']);
            $this->assertSame('001234567890123', Pembayaran::query()->findOrFail($paymentId)->no_rekening);
        }
    }

    public function test_bank_and_account_validation_rejects_invalid_values_before_storing_payment_or_file(): void
    {
        $user = $this->account(Role::UNIT_KASIR);
        $invoice = $this->invoice($user);
        $this->actingAs($user);
        $originalCount = Pembayaran::query()->count();
        $cases = [
            [['nama_bank' => null], 'nama_bank'],
            [['nama_bank' => 'Bank Tidak Terdaftar'], 'nama_bank'],
            [['no_rekening' => null], 'no_rekening'],
            [['no_rekening' => 1234567890], 'no_rekening'],
            [['no_rekening' => '12345abc90'], 'no_rekening'],
            [['no_rekening' => '12345 7890'], 'no_rekening'],
            [['no_rekening' => '12345678.9'], 'no_rekening'],
            [['no_rekening' => '1e12345678'], 'no_rekening'],
            [['no_rekening' => '0000000000'], 'no_rekening'],
            [['no_rekening' => '123456789'], 'no_rekening'],
            [['no_rekening' => '12345678901'], 'no_rekening'],
            [['nama_bank' => 'BNI', 'no_rekening' => '123456'], 'no_rekening'],
            [['nama_bank' => 'Mandiri', 'no_rekening' => '12345678901'], 'no_rekening'],
            [['nama_bank' => 'BRI', 'no_rekening' => '123456789012'], 'no_rekening'],
        ];
        foreach ($cases as [$overrides, $field]) {
            $this->postJson('/api/v1/pembayaran', array_replace($this->payload($invoice), $overrides))
                ->assertUnprocessable()->assertJsonValidationErrors([$field]);
        }
        $this->assertSame($originalCount, Pembayaran::query()->count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_old_payments_without_bank_details_remain_readable_and_can_be_completed(): void
    {
        $user = $this->account(Role::KEPALA_BIRO_2);
        $invoice = $this->invoice($user);
        $payload = $this->payload($invoice);
        unset($payload['nama_bank'], $payload['no_rekening'], $payload['pembayaran_file']);
        $payment = Pembayaran::query()->create($payload);
        $this->actingAs($user)->getJson('/api/v1/invoice?q='.$invoice->invoice_nomor)
            ->assertOk()->assertJsonPath('data.0.pembayaran.0.nama_bank', null);

        $this->putJson('/api/v1/pembayaran/'.$payment->pembayaran_id, [
            ...$payload, 'nama_bank' => 'BNI', 'no_rekening' => '0012345',
        ])->assertOk()->assertJsonPath('data.no_rekening', '0012345');
    }

    private function payload(Invoice $invoice): array
    {
        return [
            'invoice_id' => $invoice->invoice_id,
            'nama_bank' => 'BCA',
            'no_rekening' => '0012345678',
            'pembayaran_jenis' => 'dp',
            'pembayaran_jumlah' => 100_000,
            'pembayaran_tgl' => '2036-06-12',
            'pembayaran_status' => 'menunggu',
            'pembayaran_file' => UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'),
        ];
    }

    private function account(string $roleCode): User
    {
        $role = Role::query()->firstOrCreate(['role_name' => Role::displayNameFor($roleCode)]);
        return User::query()->create([
            'role_id' => $role->role_id,
            'email' => uniqid('bank-payment-').'@example.test',
            'password' => 'password',
        ]);
    }

    private function invoice(User $user): Invoice
    {
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $user->user_id,
            'unit_pemohon' => 'Unit Pengujian Bank',
            'tgl_pengajuan' => '2036-06-01',
            'alasan' => 'Pengujian data rekening pembayaran.',
            'estimasi_anggaran' => 1_000_000,
            'prioritas' => 'sedang',
            'permohonan_status' => 'diproses_pembelian',
        ]);
        $supplier = Supplier::query()->create([
            'supplier_name' => 'Supplier Bank '.uniqid(),
            'alamat' => 'Yogyakarta',
            'no_telp' => '0274-000000',
            'jenis_barang' => 'Peralatan',
        ]);
        $purchase = Pembelian::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2036-06-02',
            'pembelian_status' => 'diproses',
        ]);
        return Invoice::query()->create([
            'pembelian_id' => $purchase->pembelian_id,
            'invoice_nomor' => 'INV-BANK-'.uniqid(),
            'tgl' => '2036-06-03',
            'tgl_jatuh_tempo' => '2036-06-20',
            'total' => 1_000_000,
        ]);
    }
}
