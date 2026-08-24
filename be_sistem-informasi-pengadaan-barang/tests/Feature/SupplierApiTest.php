<?php

namespace Tests\Feature;

use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SupplierApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_it_creates_updates_and_deletes_supplier_with_automatic_code(): void
    {
        $payload = $this->payload('PT Supplier API Test');

        $created = $this->postJson('/api/v1/supplier', $payload)
            ->assertCreated()
            ->assertJsonPath('data.supplier_name', 'PT Supplier API Test');

        $supplierId = $created->json('data.supplier_id');
        $supplierCode = sprintf('SUP-%03d', $supplierId);
        $created->assertJsonPath('data.supplier_code', $supplierCode);

        $payload['supplier_name'] = 'PT Supplier API Test Diperbarui';
        $payload['no_telp'] = '0274-555777';

        $this->putJson("/api/v1/supplier/{$supplierId}", $payload)
            ->assertOk()
            ->assertJsonPath('data.supplier_code', $supplierCode)
            ->assertJsonPath('data.supplier_name', 'PT Supplier API Test Diperbarui')
            ->assertJsonPath('data.no_telp', '0274-555777');

        $this->deleteJson("/api/v1/supplier/{$supplierId}")
            ->assertOk()
            ->assertJsonPath('message', "Supplier {$supplierCode} berhasil dihapus.");

        $this->assertDatabaseMissing('supplier', ['supplier_id' => $supplierId]);
    }

    public function test_supplier_code_cannot_be_submitted_by_user(): void
    {
        $this->postJson('/api/v1/supplier', [
            ...$this->payload('PT Supplier Kode Manual'),
            'supplier_code' => 'SUP-999',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['supplier_code']);
    }

    public function test_supplier_used_by_purchase_cannot_be_deleted(): void
    {
        $supplier = Supplier::query()->create($this->payload('PT Supplier Digunakan'));
        $role = Role::query()->create(['role_name' => 'Unit Pemohon Supplier Test']);
        $user = User::query()->create([
            'role_id' => $role->role_id,
            'user_name' => 'Pemohon Supplier Test',
            'email' => 'supplier-test@example.test',
            'password' => 'password',
        ]);
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $user->user_id,
            'tgl_pengajuan' => '2035-08-18',
            'alasan' => 'Pengujian supplier',
            'permohonan_status' => 'disetujui',
        ]);
        Pembelian::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2035-08-18',
            'pembelian_status' => 'diproses',
        ]);

        $this->deleteJson("/api/v1/supplier/{$supplier->supplier_id}")
            ->assertConflict()
            ->assertJsonPath(
                'message',
                'Supplier tidak dapat dihapus karena sudah digunakan pada transaksi pembelian.'
            );

        $this->assertDatabaseHas('supplier', ['supplier_id' => $supplier->supplier_id]);
    }

    /**
     * @return array<string, string>
     */
    private function payload(string $name): array
    {
        return [
            'supplier_name' => $name,
            'no_telp' => '0274-555123',
            'jenis_barang' => 'Peralatan TI',
            'alamat' => 'Yogyakarta',
        ];
    }
}
