<?php

namespace Tests\Feature;

use App\Models\DetailBarangPengadaan;
use App\Models\DistribusiBarang;
use App\Models\Invoice;
use App\Models\AnggaranUnit;
use App\Models\Pembayaran;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ProcurementReportApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_it_returns_the_archive_analytics_contract_and_real_procurement_row(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');

        $user = $this->createUser('archive-contract');
        $request = $this->createRequest(
            $user,
            '2035-08-12',
            'selesai',
            'Archive Contract API',
            'Laptop Arsip Kontrak API',
            'Peralatan TI'
        );
        $supplier = $this->createSupplier('Archive Contract Supplier', 'Peralatan TI');
        $purchase = Pembelian::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2035-08-15',
            'pembelian_status' => 'selesai',
        ]);
        $invoice = Invoice::query()->create([
            'pembelian_id' => $purchase->pembelian_id,
            'invoice_nomor' => 'INV-ARCHIVE-CONTRACT-API',
            'tgl' => '2035-08-17',
            'total' => 20_000_000,
        ]);
        Pembayaran::query()->create([
            'invoice_id' => $invoice->invoice_id,
            'pembayaran_jenis' => 'pelunasan',
            'pembayaran_jumlah' => 20_000_000,
            'pembayaran_tgl' => '2035-08-19',
            'pembayaran_status' => 'berhasil',
        ]);
        DistribusiBarang::query()->create([
            'pembelian_id' => $purchase->pembelian_id,
            'distribusi_tgl' => '2035-08-21',
            'penerima' => 'Unit Archive Contract API',
            'distribusi_status' => 'diterima_unit',
        ]);

        $response = $this->getJson(
            '/api/v1/laporan/pengadaan?tahun=2035&q=Archive%20Contract%20API'
        )
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'permohonan_id',
                        'id',
                        'unit',
                        'barang',
                        'qty',
                        'anggaran',
                        'total_realisasi',
                        'supplier',
                        'kategori',
                        'status',
                        'status_code',
                        'tglSelesai',
                        'distribusi',
                        'timeline' => [
                            '*' => ['key', 'title', 'desc', 'date', 'date_iso', 'actor', 'done'],
                        ],
                    ],
                ],
                'meta' => [
                    'summary' => [
                        'total_nilai_pengadaan',
                        'total_nilai_pengadaan_label',
                        'total_anggaran_disetujui',
                        'total_anggaran_disetujui_label',
                        'total_item_selesai',
                        'total_pengadaan_ditolak',
                        'total_pengadaan',
                        'periode',
                    ],
                    'analytics' => [
                        'cards' => [
                            '*' => ['key', 'title', 'value', 'value_numeric', 'trend', 'trend_up'],
                        ],
                        'top_units',
                        'units',
                        'categories',
                        'total_items',
                        'total_records',
                        'period_trend',
                        'period',
                        'previous_period',
                    ],
                    'filters' => ['years', 'units', 'categories', 'suppliers', 'statuses'],
                    'pagination' => [
                        'current_page',
                        'per_page',
                        'total',
                        'last_page',
                        'from',
                        'to',
                    ],
                    'query' => ['q', 'tahun', 'unit', 'kategori', 'supplier_id', 'status'],
                    'generated_at',
                ],
            ]);

        $this->assertSame(1, $response->json('meta.pagination.total'));
        $this->assertSame('Selesai', $response->json('data.0.status'));
        $this->assertSame('Peralatan TI', $response->json('data.0.kategori'));
        $this->assertSame('Rp 20.000.000', $response->json('data.0.total_realisasi'));
        $this->assertSame('2035-08-21', $response->json('data.0.tgl_selesai_iso'));
        $this->assertCount(8, $response->json('data.0.timeline'));
        $this->assertContains($supplier->supplier_id, $response->json('meta.filters.suppliers.*.value'));
    }

    public function test_it_supports_year_status_category_supplier_search_and_pagination_filters(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');

        $user = $this->createUser('archive-filter');
        $completed = $this->createRequest(
            $user,
            '2034-02-10',
            'selesai',
            'Archive Filter API Completed',
            'Meja Arsip Filter API',
            'Perabotan'
        );
        $pending = $this->createRequest(
            $user,
            '2034-02-11',
            'menunggu_verifikasi_biro_2',
            'Archive Filter API Pending',
            'Server Arsip Filter API',
            'Peralatan TI'
        );
        $otherCompleted = $this->createRequest(
            $user,
            '2034-02-12',
            'selesai',
            'Archive Filter API Other Supplier',
            'Meja Arsip Supplier Lain',
            'Perabotan'
        );
        $supplier = $this->createSupplier('Archive Filter Supplier', 'Perabotan');
        $otherSupplier = $this->createSupplier('Archive Filter Other Supplier', 'Perabotan');

        Pembelian::query()->create([
            'permohonan_id' => $completed->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2034-02-12',
            'pembelian_status' => 'selesai',
        ]);
        Pembelian::query()->create([
            'permohonan_id' => $otherCompleted->permohonan_id,
            'supplier_id' => $otherSupplier->supplier_id,
            'tgl_pesan' => '2034-02-13',
            'pembelian_status' => 'selesai',
        ]);

        $response = $this->getJson(
            '/api/v1/laporan/pengadaan?tahun=2034&status=selesai&kategori=perabotan&supplier_id='.
            $supplier->supplier_id.'&'.
            'q=Archive%20Filter%20API&per_page=1&page=1'
        )
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.permohonan_id', $completed->permohonan_id)
            ->assertJsonPath('data.0.status_filter', 'selesai')
            ->assertJsonPath('data.0.kategori_code', 'perabotan')
            ->assertJsonPath('meta.pagination.current_page', 1)
            ->assertJsonPath('meta.pagination.per_page', 1)
            ->assertJsonPath('meta.pagination.total', 1)
            ->assertJsonPath('meta.analytics.total_records', 2)
            ->assertJsonPath('meta.query.supplier_id', $supplier->supplier_id);

        $this->assertNotSame($completed->permohonan_id, $pending->permohonan_id);
        $this->assertNotSame($completed->permohonan_id, $otherCompleted->permohonan_id);
        $this->assertSame('2034', (string) $response->json('data.0.tahun'));
    }

    public function test_it_only_returns_completed_and_rejected_rows_in_the_detailed_archive_table(): void
    {
        Carbon::setTestNow('2037-08-25 09:00:00');

        $user = $this->createUser('archive-final-rows');
        $completed = $this->createRequest(
            $user,
            '2037-08-10',
            'selesai',
            'Archive Final Completed',
            'Kursi Arsip Selesai',
            'Perabotan'
        );
        $supplier = $this->createSupplier('Archive Final Supplier', 'Perabotan');
        Pembelian::query()->create([
            'permohonan_id' => $completed->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2037-08-10',
            'pembelian_status' => 'selesai',
        ]);
        $rejected = $this->createRequest(
            $user,
            '2037-08-11',
            'ditolak',
            'Archive Final Rejected',
            'Laptop Arsip Ditolak',
            'Peralatan TI'
        );
        $pending = $this->createRequest(
            $user,
            '2037-08-12',
            'menunggu_verifikasi_biro_2',
            'Archive Final Pending',
            'ATK Arsip Pending',
            'ATK'
        );

        $response = $this->getJson('/api/v1/laporan/pengadaan?tahun=2037')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.pagination.total', 2);

        $returnedIds = $response->json('data.*.permohonan_id');
        $returnedStatuses = $response->json('data.*.status_filter');

        $this->assertEqualsCanonicalizing(
            [$completed->permohonan_id, $rejected->permohonan_id],
            $returnedIds
        );
        $this->assertEqualsCanonicalizing(['selesai', 'ditolak'], $returnedStatuses);
        $this->assertNotContains($pending->permohonan_id, $returnedIds);
    }

    public function test_it_exports_a_tabular_csv_by_period_with_optional_unit_and_category_filters(): void
    {
        Carbon::setTestNow('2037-08-25 09:00:00');

        $user = $this->createUser('archive-export-filter');
        $matching = $this->createRequest(
            $user,
            '2037-03-10',
            'selesai',
            'Archive Export Matching',
            'Meja untuk export terfilter',
            'Perabotan'
        );
        $excluded = $this->createRequest(
            $user,
            '2037-03-11',
            'selesai',
            'Archive Export Excluded',
            'Laptop untuk export terfilter',
            'Peralatan TI'
        );
        $sameUnitDifferentCategory = $this->createRequest(
            $user,
            '2037-03-12',
            'selesai',
            'Archive Export Same Unit Different Category',
            'Laptop Unit Terpilih',
            'Peralatan TI'
        );
        $differentUnitSameCategory = $this->createRequest(
            $user,
            '2037-03-13',
            'selesai',
            'Archive Export Different Unit Same Category',
            'Lemari Unit Lain',
            'Perabotan'
        );
        $matching->update(['unit_pemohon' => 'Unit Ekspor Terpilih']);
        $excluded->update(['unit_pemohon' => 'Unit Ekspor Lain']);
        $sameUnitDifferentCategory->update(['unit_pemohon' => 'Unit Ekspor Terpilih']);
        $differentUnitSameCategory->update(['unit_pemohon' => 'Unit Ekspor Lain']);

        $matchingSupplier = $this->createSupplier('Supplier Export Perabotan', 'Perabotan');
        $excludedSupplier = $this->createSupplier('Supplier Export Peralatan', 'Peralatan TI');
        Pembelian::query()->create([
            'permohonan_id' => $matching->permohonan_id,
            'supplier_id' => $matchingSupplier->supplier_id,
            'tgl_pesan' => '2037-03-12',
            'pembelian_status' => 'selesai',
        ]);
        Pembelian::query()->create([
            'permohonan_id' => $excluded->permohonan_id,
            'supplier_id' => $excludedSupplier->supplier_id,
            'tgl_pesan' => '2037-03-13',
            'pembelian_status' => 'selesai',
        ]);
        Pembelian::query()->create([
            'permohonan_id' => $sameUnitDifferentCategory->permohonan_id,
            'supplier_id' => $excludedSupplier->supplier_id,
            'tgl_pesan' => '2037-03-14',
            'pembelian_status' => 'selesai',
        ]);
        Pembelian::query()->create([
            'permohonan_id' => $differentUnitSameCategory->permohonan_id,
            'supplier_id' => $matchingSupplier->supplier_id,
            'tgl_pesan' => '2037-03-15',
            'pembelian_status' => 'selesai',
        ]);

        $response = $this->get(
            '/api/v1/laporan/pengadaan/export?tahun=2037&unit=Unit%20Ekspor%20Terpilih&kategori=perabotan'
        )
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->assertHeader('content-disposition', 'attachment; filename="arsip-pengadaan-2037-unit-kategori.csv"');

        $csv = (string) $response->getContent();

        $this->assertStringStartsWith("\xEF\xBB\xBFsep=;\r\n", $csv);

        $csvHeader = static function (string $content): array {
            $records = preg_split('/\r\n/', trim(substr($content, 3)));

            return str_getcsv($records[1], ';', '"', '');
        };
        $records = preg_split('/\r\n/', trim(substr($csv, 3)));
        $header = $csvHeader($csv);
        $dataRow = str_getcsv($records[2], ';', '"', '');

        $this->assertSame([
            'ID Pengadaan',
            'Unit Pemohon',
            'Barang',
            'Jumlah',
            'Tanggal Pengajuan',
            'Supplier',
            'Kategori Barang',
            'Anggaran (Rp)',
            'Total Realisasi (Rp)',
            'Status',
            'Tanggal Selesai',
        ], $header);
        $this->assertCount(count($header), $dataRow);
        $this->assertSame('Unit Ekspor Terpilih', $dataRow[1]);
        $this->assertSame('Meja untuk export terfilter', $dataRow[2]);
        $this->assertStringNotContainsString('Unit Ekspor Lain', $csv);
        $this->assertStringNotContainsString('Laptop untuk export terfilter', $csv);

        $unitCsv = (string) $this->get(
            '/api/v1/laporan/pengadaan/export?tahun=2037&filter_unit=1&unit=Unit%20Ekspor%20Terpilih'
        )
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename="arsip-pengadaan-2037-unit.csv"')
            ->getContent();
        $categoryCsv = (string) $this->get(
            '/api/v1/laporan/pengadaan/export?tahun=2037&filter_kategori=1&kategori=perabotan'
        )
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename="arsip-pengadaan-2037-kategori.csv"')
            ->getContent();

        $this->assertStringContainsString('Meja untuk export terfilter', $unitCsv);
        $this->assertStringContainsString('Laptop Unit Terpilih', $unitCsv);
        $this->assertStringNotContainsString('Lemari Unit Lain', $unitCsv);

        $this->assertStringContainsString('Meja untuk export terfilter', $categoryCsv);
        $this->assertStringContainsString('Lemari Unit Lain', $categoryCsv);
        $this->assertStringNotContainsString('Laptop Unit Terpilih', $categoryCsv);
        $this->assertContains('Unit Pemohon', $csvHeader($unitCsv));
        $this->assertNotContains('Kategori Barang', $csvHeader($unitCsv));
        $this->assertContains('Kategori Barang', $csvHeader($categoryCsv));
        $this->assertNotContains('Unit Pemohon', $csvHeader($categoryCsv));
        $this->assertNotSame($unitCsv, $categoryCsv);

        $allUnitsCsv = (string) $this->get(
            '/api/v1/laporan/pengadaan/export?tahun=2037&filter_unit=1'
        )
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename="arsip-pengadaan-2037-unit.csv"')
            ->getContent();
        $allCategoriesCsv = (string) $this->get(
            '/api/v1/laporan/pengadaan/export?tahun=2037&filter_kategori=1'
        )
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename="arsip-pengadaan-2037-kategori.csv"')
            ->getContent();
        $combinedScopeCsv = (string) $this->get(
            '/api/v1/laporan/pengadaan/export?tahun=2037&filter_unit=1&filter_kategori=1'
        )
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename="arsip-pengadaan-2037-unit-kategori.csv"')
            ->getContent();

        $this->assertContains('Unit Pemohon', $csvHeader($allUnitsCsv));
        $this->assertNotContains('Kategori Barang', $csvHeader($allUnitsCsv));
        $this->assertContains('Kategori Barang', $csvHeader($allCategoriesCsv));
        $this->assertNotContains('Unit Pemohon', $csvHeader($allCategoriesCsv));
        $this->assertContains('Unit Pemohon', $csvHeader($combinedScopeCsv));
        $this->assertContains('Kategori Barang', $csvHeader($combinedScopeCsv));
        $this->assertNotSame($allUnitsCsv, $allCategoriesCsv);
    }

    public function test_it_returns_all_units_for_archive_analytics(): void
    {
        Carbon::setTestNow('2036-08-25 09:00:00');

        $user = $this->createUser('archive-all-units');
        $supplier = $this->createSupplier('Archive Analytics Unit Supplier', 'Peralatan TI');

        foreach (range(1, 6) as $number) {
            $request = $this->createRequest(
                $user,
                '2036-08-'.str_pad((string) $number, 2, '0', STR_PAD_LEFT),
                'selesai',
                'Archive analytics all units '.$number,
                'Barang Unit '.$number,
                'Peralatan TI'
            );

            $request->update(['unit_pemohon' => 'Unit Analitik '.$number]);
            Pembelian::query()->create([
                'permohonan_id' => $request->permohonan_id,
                'supplier_id' => $supplier->supplier_id,
                'tgl_pesan' => '2036-08-'.str_pad((string) ($number + 10), 2, '0', STR_PAD_LEFT),
                'pembelian_status' => 'selesai',
            ]);
        }

        $response = $this->getJson('/api/v1/laporan/pengadaan?tahun=2036')
            ->assertOk()
            ->assertJsonCount(5, 'meta.analytics.top_units');

        $unitNames = $response->json('meta.analytics.units.*.name');

        foreach (array_map(fn (int $number): string => 'Unit Analitik '.$number, range(1, 6)) as $unit) {
            $this->assertContains($unit, $unitNames);
        }
    }

    public function test_it_uses_purchase_orders_for_unit_category_and_period_analytics(): void
    {
        Carbon::setTestNow('2037-08-25 09:00:00');

        $user = $this->createUser('archive-purchase-order-analytics');
        $unitWithoutBudget = 'Unit Aktif Tanpa Pengadaan '.uniqid();
        Role::query()->create([
            'role_name' => $unitWithoutBudget,
            'kode_unit' => 'unit-tanpa-anggaran-'.uniqid(),
            'urutan' => 999,
            'aktif' => true,
        ]);
        $withPurchaseOrder = $this->createRequest(
            $user,
            '2037-08-10',
            'selesai',
            'Archive analytics with PO',
            'Laptop dengan PO',
            'Peralatan TI'
        );
        $withoutPurchaseOrder = $this->createRequest(
            $user,
            '2037-08-11',
            'selesai',
            'Archive analytics without PO',
            'Meja tanpa PO',
            'Perabotan'
        );

        $withPurchaseOrder->update([
            'unit_pemohon' => 'Unit Dengan PO',
            'estimasi_anggaran' => 500_000_000,
        ]);
        $withoutPurchaseOrder->update(['unit_pemohon' => 'Unit Tanpa PO']);
        DetailBarangPengadaan::query()
            ->where('permohonan_id', $withPurchaseOrder->permohonan_id)
            ->update(['detail_jumlah' => 2]);
        DetailBarangPengadaan::query()
            ->where('permohonan_id', $withoutPurchaseOrder->permohonan_id)
            ->update(['detail_jumlah' => 8]);

        $supplier = $this->createSupplier('Archive Purchase Order Supplier', 'Peralatan TI');
        Pembelian::query()->create([
            'permohonan_id' => $withPurchaseOrder->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2037-08-12',
            'pembelian_status' => 'selesai',
        ]);
        AnggaranUnit::query()->create([
            'nama_unit' => 'Unit Dengan PO',
            'tahun_anggaran' => 2037,
            'total_anggaran' => 1_000_000_000,
            'total_permohonan' => 0,
            'total_disetujui' => 0,
            'realisasi_pembelian' => 0,
        ]);
        AnggaranUnit::query()->create([
            'nama_unit' => 'Unit Tanpa Pengadaan',
            'tahun_anggaran' => 2037,
            'total_anggaran' => 750_000_000,
            'total_permohonan' => 0,
            'total_disetujui' => 0,
            'realisasi_pembelian' => 0,
        ]);

        $response = $this->getJson('/api/v1/laporan/pengadaan?tahun=2037')
            ->assertOk()
            ->assertJsonPath('meta.analytics.total_items', 2)
            ->assertJsonPath('meta.analytics.total_records', 1);

        $units = collect($response->json('meta.analytics.units'))->keyBy('name');

        $this->assertSame('Rp 500.000.000', $units->get('Unit Dengan PO')['amount']);
        $this->assertSame('Rp 1.000.000.000', $units->get('Unit Dengan PO')['budget']);
        $this->assertSame(50, $units->get('Unit Dengan PO')['pct']);
        $this->assertSame('Rp 0', $units->get('Unit Tanpa Pengadaan')['amount']);
        $this->assertSame('Rp 750.000.000', $units->get('Unit Tanpa Pengadaan')['budget']);
        $this->assertSame(0, $units->get('Unit Tanpa Pengadaan')['pct']);
        $this->assertSame('Rp 0', $units->get($unitWithoutBudget)['amount']);
        $this->assertSame('Rp 0', $units->get($unitWithoutBudget)['budget']);
        $this->assertSame(0, $units->get($unitWithoutBudget)['pct']);

        $periodTrend = collect($response->json('meta.analytics.period_trend'))->keyBy('year');

        // Nilai tahun aktif harus sama dengan total grafik unit dan tidak
        // memasukkan permohonan yang belum memiliki PO.
        $this->assertSame(500_000_000.0, (float) $periodTrend->get(2037)['value_numeric']);

        $categories = $response->json('meta.analytics.categories');

        $this->assertSame([2, 0, 0], array_column($categories, 'item_count'));
    }

    public function test_it_returns_three_archive_categories_using_item_percentages(): void
    {
        Carbon::setTestNow('2037-08-25 09:00:00');

        $user = $this->createUser('archive-category-percentages');
        $fixtures = [
            ['supplier_category' => 'Peralatan TI', 'quantity' => 1],
            ['supplier_category' => 'Perabotan', 'quantity' => 3],
            ['supplier_category' => 'ATK', 'quantity' => 6],
        ];

        foreach ($fixtures as $index => $fixture) {
            $request = $this->createRequest(
                $user,
                '2037-08-'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                'selesai',
                'Archive category percentage '.($index + 1),
                'Barang Kategori '.($index + 1),
                $fixture['supplier_category']
            );
            DetailBarangPengadaan::query()
                ->where('permohonan_id', $request->permohonan_id)
                ->update(['detail_jumlah' => $fixture['quantity']]);

            $supplier = $this->createSupplier(
                'Archive Category Supplier '.($index + 1),
                $fixture['supplier_category']
            );
            Pembelian::query()->create([
                'permohonan_id' => $request->permohonan_id,
                'supplier_id' => $supplier->supplier_id,
                'tgl_pesan' => '2037-08-'.str_pad((string) ($index + 10), 2, '0', STR_PAD_LEFT),
                'pembelian_status' => 'selesai',
            ]);
        }

        $categories = $this->getJson('/api/v1/laporan/pengadaan?tahun=2037')
            ->assertOk()
            ->json('meta.analytics.categories');

        $this->assertSame(array_values($categories), $categories);
        $this->assertSame(
            ['peralatan', 'perabotan', 'alat_tulis_kantor'],
            array_column($categories, 'value')
        );
        $this->assertSame([1, 3, 6], array_column($categories, 'item_count'));
        $this->assertEquals([10, 30, 60], array_column($categories, 'percentage'));
    }

    public function test_it_uses_budget_periods_and_limits_the_archive_trend_to_the_latest_five(): void
    {
        foreach ([2089, 2090, 2091] as $year) {
            $this->createBudgetPeriod($year);
        }

        $availablePeriods = $this->getJson('/api/v1/laporan/pengadaan?tahun=2091')
            ->assertOk()
            ->json('meta.analytics.period_trend');

        $this->assertSame([2089, 2090, 2091], array_column($availablePeriods, 'year'));

        foreach ([2092, 2093, 2094] as $year) {
            $this->createBudgetPeriod($year);
        }

        $latestPeriods = $this->getJson('/api/v1/laporan/pengadaan?tahun=2094')
            ->assertOk()
            ->json('meta.analytics.period_trend');

        $this->assertCount(5, $latestPeriods);
        $this->assertSame([2090, 2091, 2092, 2093, 2094], array_column($latestPeriods, 'year'));
    }

    private function createBudgetPeriod(int $year): AnggaranUnit
    {
        return AnggaranUnit::query()->create([
            'nama_unit' => 'Unit Periode Grafik '.$year.' '.uniqid(),
            'tahun_anggaran' => $year,
            'total_anggaran' => 1_000_000,
            'total_permohonan' => 0,
            'total_disetujui' => 0,
            'realisasi_pembelian' => 0,
        ]);
    }

    private function createUser(string $suffix): User
    {
        $role = Role::query()->firstOrCreate([
            'role_name' => 'Archive API Role '.ucfirst($suffix),
        ]);

        return User::query()->create([
            'role_id' => $role->role_id,
            'email' => $suffix.'-'.uniqid().'@example.test',
            'password' => 'password',
        ]);
    }

    private function createSupplier(string $name, string $category): Supplier
    {
        return Supplier::query()->create([
            'supplier_name' => $name.' '.uniqid(),
            'alamat' => 'Yogyakarta',
            'no_telp' => '0274-000000',
            'jenis_barang' => $category,
        ]);
    }

    private function createRequest(
        User $user,
        string $date,
        string $status,
        string $reason,
        string $item,
        string $category
    ): PermohonanPengadaan {
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $user->user_id,
            'unit_pemohon' => 'Unit '.$category,
            'tgl_pengajuan' => $date,
            'alasan' => $reason,
            'estimasi_anggaran' => 20_000_000,
            'prioritas' => 'sedang',
            'permohonan_status' => $status,
        ]);

        DetailBarangPengadaan::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'nama_barang' => $item,
            'detail_jumlah' => 4,
            'spesifikasi' => 'Spesifikasi pengujian arsip pengadaan.',
        ]);

        return $request;
    }
}
