<?php

namespace App\Services\Procurement;

use App\Models\ApprovalPengadaan;
use App\Models\PermohonanPengadaan;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class PurchaseRequestPdfService
{
    private const PAGE_WIDTH = 595.28;

    private const PAGE_HEIGHT = 841.89;

    private const MARGIN_X = 45.0;

    private const TABLE_WIDTH = 505.0;

    private const TABLE_COLUMNS = [
        ['label' => 'No', 'width' => 22.0],
        ['label' => "Nama Barang\n(Spesifikasi)", 'width' => 145.0],
        ['label' => 'Qty', 'width' => 28.0],
        ['label' => 'Unit Desc', 'width' => 45.0],
        ['label' => 'Unit Price', 'width' => 62.0],
        ['label' => 'Sub Total Budget', 'width' => 68.0],
        ['label' => "User Vendor\nRekomendasi", 'width' => 72.0],
        ['label' => "Status\nPemesanan", 'width' => 63.0],
    ];

    private const COLOR_INK = [0.09, 0.14, 0.11];

    private const COLOR_MUTED = [0.35, 0.40, 0.36];

    private const COLOR_GREEN = [0.145, 0.337, 0.247];

    private const COLOR_LINE = [0.74, 0.79, 0.75];

    private const COLOR_HEADER = [0.93, 0.95, 0.93];

    private const SIGNATURE_MAX_PIXELS = 12_000_000;

    private const SIGNATURE_RASTER_WIDTH = 1200;

    private const SIGNATURE_RASTER_HEIGHT = 600;

    /** @var array<string, int> */
    private const HELVETICA_WIDTHS = [
        ' ' => 278,
        '&' => 667,
        '-' => 333,
        'A' => 667,
        'B' => 667,
        'C' => 722,
        'D' => 722,
        'E' => 667,
        'F' => 611,
        'G' => 778,
        'H' => 722,
        'I' => 278,
        'J' => 500,
        'K' => 667,
        'L' => 556,
        'M' => 833,
        'N' => 722,
        'O' => 778,
        'P' => 667,
        'Q' => 778,
        'R' => 722,
        'S' => 667,
        'T' => 611,
        'U' => 722,
        'V' => 667,
        'W' => 944,
        'X' => 667,
        'Y' => 667,
        'Z' => 611,
        'a' => 556,
        'b' => 556,
        'c' => 500,
        'd' => 556,
        'e' => 556,
        'f' => 278,
        'g' => 556,
        'h' => 556,
        'i' => 222,
        'j' => 222,
        'k' => 500,
        'l' => 222,
        'm' => 833,
        'n' => 556,
        'o' => 556,
        'p' => 556,
        'q' => 556,
        'r' => 333,
        's' => 500,
        't' => 278,
        'u' => 556,
        'v' => 500,
        'w' => 722,
        'x' => 500,
        'y' => 500,
        'z' => 500,
        "\x97" => 1000,
    ];

    /** @var array<string, int> */
    private const HELVETICA_BOLD_WIDTHS = [
        ' ' => 278,
        '&' => 722,
        '-' => 333,
        'A' => 722,
        'B' => 722,
        'C' => 722,
        'D' => 722,
        'E' => 667,
        'F' => 611,
        'G' => 778,
        'H' => 722,
        'I' => 278,
        'J' => 556,
        'K' => 722,
        'L' => 611,
        'M' => 833,
        'N' => 722,
        'O' => 778,
        'P' => 667,
        'Q' => 778,
        'R' => 722,
        'S' => 667,
        'T' => 611,
        'U' => 722,
        'V' => 667,
        'W' => 944,
        'X' => 667,
        'Y' => 667,
        'Z' => 611,
        'a' => 556,
        'b' => 611,
        'c' => 556,
        'd' => 611,
        'e' => 556,
        'f' => 333,
        'g' => 611,
        'h' => 611,
        'i' => 278,
        'j' => 278,
        'k' => 556,
        'l' => 278,
        'm' => 889,
        'n' => 611,
        'o' => 611,
        'p' => 611,
        'q' => 611,
        'r' => 444,
        's' => 556,
        't' => 333,
        'u' => 611,
        'v' => 556,
        'w' => 778,
        'x' => 556,
        'y' => 556,
        'z' => 500,
        "\x97" => 1000,
    ];

    /** @var array<int, string> */
    private array $pages = [];

    private string $content = '';

    private float $y = 0.0;

    /** @var array<int, array{d: string, fill: array<int, float>, translate: array{0: float, 1: float}}> | null */
    private ?array $logoPaths = null;

    /** @var array<string, array{name: string, width: int, height: int, data: string}> */
    private array $images = [];

    public function store(PermohonanPengadaan $request): string
    {
        $request->loadMissing(['user', 'detailBarangPengadaan', 'approvalPengadaan.user']);

        $path = 'procurement-requests/generated/'.$request->kodePermohonan().'-surat-permintaan-pembelian.pdf';
        $written = Storage::disk('public')->put($path, $this->render($request));

        if (! $written) {
            throw new RuntimeException('Surat Permintaan Pembelian tidak dapat disimpan.');
        }

        return $path;
    }

    public function render(PermohonanPengadaan $request): string
    {
        $request->loadMissing(['user', 'detailBarangPengadaan', 'approvalPengadaan.user']);
        $this->pages = [];
        $this->content = '';
        $this->images = [];

        $this->startPage();
        $this->drawPageHeader($request);
        $this->drawMetadata($request);
        $this->drawTableHeader();

        foreach ($request->detailBarangPengadaan->values() as $index => $detail) {
            $row = [
                (string) ($index + 1),
                $detail->nama_barang.' '.$detail->spesifikasi,
                (string) $detail->detail_jumlah,
                $detail->unit_desc ?: ($detail->satuan ?: '—'),
                $this->money($detail->harga_satuan),
                $this->money((int) $detail->detail_jumlah * (int) $detail->harga_satuan),
                $detail->vendor_rekomendasi_user ?: '—',
                'Belum dipesan',
            ];
            $rowHeight = $this->tableRowHeight($row);

            if ($this->y - $rowHeight < 92) {
                $this->finishPage();
                $this->startPage();
                $this->drawPageHeader($request, true);
                $this->drawTableHeader();
            }

            $this->drawTableRow($row, $rowHeight);
        }

        if ($this->y - 28 < 170) {
            $this->finishPage();
            $this->startPage();
            $this->drawPageHeader($request, true);
        }

        $this->drawTotal($request);
        $this->drawSignatures($request);
        $this->finishPage();

        return $this->buildPdf($this->pages);
    }

    private function startPage(): void
    {
        $this->content = '';
        $this->y = self::PAGE_HEIGHT - 36;
    }

    private function finishPage(): void
    {
        if ($this->content !== '') {
            $this->pages[] = $this->content;
        }
    }

    private function drawPageHeader(PermohonanPengadaan $request, bool $continuation = false): void
    {
        $headerBaselineY = $this->y;
        $headerCenterX = self::PAGE_WIDTH / 2;

        // Align the mark visually with the first line of the institution name.
        // The SVG is drawn from its top edge, so its top must sit above the text baseline.
        $this->drawLogo(self::MARGIN_X + 2, $headerBaselineY + 18, 24, 31.1);
        $this->centeredMastheadText(
            'Universitas Kristen Duta Wacana',
            $headerCenterX,
            $headerBaselineY,
            11,
            'F2',
            self::COLOR_GREEN
        );
        $this->centeredMastheadText(
            'Unit Logistik & Inventaris',
            $headerCenterX,
            $headerBaselineY - 15,
            8.5,
            'F1',
            self::COLOR_MUTED
        );
        $this->text('PP', self::PAGE_WIDTH - self::MARGIN_X, $headerBaselineY, 13, 'F2', self::COLOR_GREEN, 'right');
        $this->line(self::MARGIN_X, $headerBaselineY - 27, self::PAGE_WIDTH - self::MARGIN_X, $headerBaselineY - 27, 0.9, self::COLOR_GREEN);

        if ($continuation) {
            $this->centeredMastheadText(
                'PERMINTAAN PEMBELIAN — LANJUTAN',
                $headerCenterX,
                $this->y - 52,
                11,
                'F2',
                self::COLOR_INK
            );
            $this->y -= 84;

            return;
        }

        $this->centeredMastheadText(
            'PERMINTAAN PEMBELIAN',
            $headerCenterX,
            $this->y - 52,
            13,
            'F2',
            self::COLOR_INK
        );
        $this->text('No. : '.$request->nomorSuratPermintaanPembelian(), self::PAGE_WIDTH - self::MARGIN_X, $this->y - 73, 8.5, 'F1', self::COLOR_MUTED, 'right');
        $this->y -= 101;
    }

    private function drawMetadata(PermohonanPengadaan $request): void
    {
        $leftX = self::MARGIN_X;
        $rightX = 307.0;
        $columnWidth = 243.0;
        $rowGap = 7.0;
        $metadata = [
            [
                ['Unit Pemohon', $request->unit_pemohon ?: $request->user?->unit_pemohon],
                ['Role Unit Pemohon', $request->rolePengaju()],
            ],
            [
                ['No. TOR/Kas Bon/Permintaan', $request->nomor_tor_kas_bon_permintaan],
                ['Tgl. Pengajuan', $this->date($request->tgl_pengajuan)],
            ],
            [
                ['Tgl. TOR/Kas Bon/Permintaan', $this->date($request->tanggal_tor_kas_bon_permintaan)],
                ['Tgl. Dibutuhkan', $this->date($request->tanggal_dibutuhkan)],
            ],
            [
                ['Kode Budget/COA', $request->kode_budget_coa],
                ['Nama Kegiatan', $request->nama_kegiatan],
            ],
        ];

        foreach ($metadata as $row) {
            $leftHeight = $this->drawField($leftX, $this->y, $columnWidth, $row[0][0], $row[0][1]);
            $rightHeight = $this->drawField($rightX, $this->y, $columnWidth, $row[1][0], $row[1][1]);
            $this->y -= max($leftHeight, $rightHeight) + $rowGap;
        }

        $this->y -= 1;
        $this->drawField(self::MARGIN_X, $this->y, self::TABLE_WIDTH, 'Tujuan Pengiriman', $request->tujuan_pengiriman);
        $this->y -= 28;
    }

    private function drawField(float $x, float $y, float $width, string $label, mixed $value): float
    {
        $labelWidth = 108.0;
        $this->text($label, $x, $y, 7.3, 'F2', self::COLOR_INK);
        $this->text(':', $x + $labelWidth - 9, $y, 7.3, 'F2', self::COLOR_MUTED);

        $lines = $this->wrapLines($this->displayValue($value), $width - $labelWidth, 8.1);
        foreach ($lines as $lineIndex => $line) {
            $this->rawText($line, $x + $labelWidth, $y - ($lineIndex * 10.5), 8.1, 'F1', self::COLOR_INK);
        }

        $lineY = $y - (count($lines) * 10.5) - 3;
        $this->line($x + $labelWidth, $lineY, $x + $width, $lineY, 0.25, self::COLOR_LINE);

        return max(18.0, count($lines) * 10.5 + 6);
    }

    private function drawTableHeader(): void
    {
        $height = 34.0;
        $top = $this->y - 4;
        $bottom = $top - $height;
        $this->rect(self::MARGIN_X, $bottom, self::TABLE_WIDTH, $height, self::COLOR_LINE, self::COLOR_HEADER);

        $x = self::MARGIN_X;
        foreach (self::TABLE_COLUMNS as $column) {
            $this->line($x, $bottom, $x, $top, 0.35, self::COLOR_LINE);
            $lines = $this->wrapHeaderLines($column['label'], $column['width'] - 6, 6.4);
            $lineStart = $top - 12 + (max(0, count($lines) - 1) * 4);
            foreach ($lines as $lineIndex => $line) {
                $this->rawText(
                    $line,
                    $x + ($column['width'] / 2),
                    $lineStart - ($lineIndex * 8),
                    6.4,
                    'F2',
                    self::COLOR_INK,
                    'center'
                );
            }
            $x += $column['width'];
        }

        $this->line($x, $bottom, $x, $top, 0.35, self::COLOR_LINE);
        $this->y = $bottom;
    }

    /** @param array<int, string> $row */
    private function tableRowHeight(array $row): float
    {
        $maxLines = 1;

        foreach (self::TABLE_COLUMNS as $index => $column) {
            $lines = $this->wrapLines($row[$index] ?? '—', $column['width'] - 7, 6.9);
            $maxLines = max($maxLines, min(3, count($lines)));
        }

        return max(25.0, 8.0 + ($maxLines * 8.5));
    }

    /** @param array<int, string> $row */
    private function drawTableRow(array $row, float $height): void
    {
        $top = $this->y;
        $bottom = $top - $height;
        $this->line(self::MARGIN_X, $bottom, self::MARGIN_X + self::TABLE_WIDTH, $bottom, 0.35, self::COLOR_LINE);

        $x = self::MARGIN_X;
        foreach (self::TABLE_COLUMNS as $index => $column) {
            $this->line($x, $bottom, $x, $top, 0.35, self::COLOR_LINE);
            $lines = array_slice($this->wrapLines($row[$index] ?? '—', $column['width'] - 7, 6.9), 0, 3);
            $align = in_array($index, [0, 2, 3, 4, 5, 7], true) ? 'center' : 'left';
            $textX = $align === 'center' ? $x + ($column['width'] / 2) : $x + 3.5;
            $textY = $top - 11;

            foreach ($lines as $lineIndex => $line) {
                $this->rawText($line, $textX, $textY - ($lineIndex * 8.5), 6.9, 'F1', self::COLOR_INK, $align);
            }

            $x += $column['width'];
        }

        $this->line($x, $bottom, $x, $top, 0.35, self::COLOR_LINE);
        $this->y = $bottom;
    }

    private function drawTotal(PermohonanPengadaan $request): void
    {
        $total = $request->detailBarangPengadaan->sum(
            fn ($detail): int => (int) $detail->detail_jumlah * (int) $detail->harga_satuan
        );
        $height = 24.0;
        $top = $this->y;
        $bottom = $top - $height;
        $this->rect(self::MARGIN_X, $bottom, self::TABLE_WIDTH, $height, self::COLOR_LINE, [0.97, 0.98, 0.97]);

        $x = self::MARGIN_X;
        foreach (self::TABLE_COLUMNS as $column) {
            $this->line($x, $bottom, $x, $top, 0.35, self::COLOR_LINE);
            $x += $column['width'];
        }
        $this->line($x, $bottom, $x, $top, 0.35, self::COLOR_LINE);
        $subtotalLeft = self::MARGIN_X + 22 + 145 + 28 + 45 + 62;
        $subtotalRight = $subtotalLeft + 68;
        $this->text('TOTAL', $subtotalLeft - 8, $top - 15, 7.2, 'F2', self::COLOR_INK, 'right');
        $this->text($this->money($total), $subtotalRight - 5, $top - 15, 6.8, 'F2', self::COLOR_INK, 'right');
        $this->y = $bottom;
    }

    private function drawSignatures(PermohonanPengadaan $request): void
    {
        $this->y -= 28;
        $this->text(
            'Yogyakarta, '.($request->tgl_pengajuan?->translatedFormat('j F Y') ?? '—'),
            self::PAGE_WIDTH - self::MARGIN_X,
            $this->y,
            8.2,
            'F1',
            self::COLOR_MUTED,
            'right'
        );
        $this->y -= 25;

        $signatureColumns = [
            ['Pemohon,', null, null],
            [
                'Disetujui,',
                'Kepala Biro 2',
                $this->signatureForApproval($request, ApprovalPengadaan::LEVEL_KEPALA_BIRO_2),
            ],
            [
                'Disetujui,',
                'Wakil Rektor 2',
                $this->signatureForApproval($request, ApprovalPengadaan::LEVEL_WAKIL_REKTOR_2),
            ],
        ];
        $columnWidth = self::TABLE_WIDTH / count($signatureColumns);

        foreach ($signatureColumns as $index => [$label, $caption, $signature]) {
            $x = self::MARGIN_X + (($index + 0.5) * $columnWidth);
            $this->text($label, $x, $this->y, 8.0, 'F2', self::COLOR_INK, 'center');
            $lineY = $this->y - 47;

            if ($signature !== null) {
                $this->drawImage($signature, $x, $lineY + 6, 96, 31);
            }

            $this->line($x - 52, $lineY, $x + 52, $lineY, 0.35, self::COLOR_LINE);

            if ($caption !== null) {
                $this->text($caption, $x, $lineY - 13, 7.2, 'F1', self::COLOR_MUTED, 'center');
            }
        }
    }

    /**
     * @return array{name: string, width: int, height: int, data: string}|null
     */
    private function signatureForApproval(PermohonanPengadaan $request, int $approvalLevel): ?array
    {
        $approval = $request->approvalPengadaan->first(
            fn (ApprovalPengadaan $approval): bool => (int) $approval->approval_level === $approvalLevel
                && in_array(
                    strtolower(trim((string) $approval->approval_status)),
                    ['disetujui', 'approve', 'approved'],
                    true
                )
        );

        if (! $approval instanceof ApprovalPengadaan) {
            return null;
        }

        return $this->signatureImage(
            $approval->tanda_tangan_file ?: $approval->user?->tanda_tangan_file
        );
    }

    /**
     * Converts permitted signature formats to compact RGB JPEG data that the
     * handcrafted PDF writer can embed as an Image XObject.
     *
     * @return array{name: string, width: int, height: int, data: string}|null
     */
    private function signatureImage(?string $path): ?array
    {
        $path = trim((string) $path);

        if ($path === ''
            || ! function_exists('imagecreatefromstring')
            || ! function_exists('imagejpeg')) {
            return null;
        }

        $disk = Storage::disk('local');

        if (! $disk->exists($path)) {
            return null;
        }

        try {
            $contents = $disk->get($path);
            $size = @getimagesizefromstring($contents);
        } catch (\Throwable) {
            return null;
        }

        if (! is_array($size)) {
            return null;
        }

        $sourceWidth = (int) ($size[0] ?? 0);
        $sourceHeight = (int) ($size[1] ?? 0);

        if ($sourceWidth < 1
            || $sourceHeight < 1
            || ($sourceWidth * $sourceHeight) > self::SIGNATURE_MAX_PIXELS) {
            return null;
        }

        $source = @imagecreatefromstring($contents);

        if ($source === false) {
            return null;
        }

        $scale = min(
            1,
            self::SIGNATURE_RASTER_WIDTH / $sourceWidth,
            self::SIGNATURE_RASTER_HEIGHT / $sourceHeight
        );
        $width = max(1, (int) round($sourceWidth * $scale));
        $height = max(1, (int) round($sourceHeight * $scale));
        $canvas = imagecreatetruecolor($width, $height);

        if ($canvas === false) {
            imagedestroy($source);

            return null;
        }

        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);
        imagealphablending($source, true);
        imagecopyresampled(
            $canvas,
            $source,
            0,
            0,
            0,
            0,
            $width,
            $height,
            $sourceWidth,
            $sourceHeight
        );
        imagedestroy($source);

        ob_start();
        $written = imagejpeg($canvas, null, 85);
        $jpeg = ob_get_clean();
        imagedestroy($canvas);

        if (! $written || ! is_string($jpeg) || $jpeg === '') {
            return null;
        }

        $key = hash('sha256', $jpeg);

        if (! isset($this->images[$key])) {
            $this->images[$key] = [
                'name' => 'Im'.(count($this->images) + 1),
                'width' => $width,
                'height' => $height,
                'data' => $jpeg,
            ];
        }

        return $this->images[$key];
    }

    /** @param array{name: string, width: int, height: int, data: string} $image */
    private function drawImage(array $image, float $centerX, float $bottomY, float $maxWidth, float $maxHeight): void
    {
        $scale = min($maxWidth / $image['width'], $maxHeight / $image['height']);
        $width = $image['width'] * $scale;
        $height = $image['height'] * $scale;

        $this->content .= sprintf(
            "q %s 0 0 %s %s %s cm /%s Do Q\n",
            $this->number($width),
            $this->number($height),
            $this->number($centerX - ($width / 2)),
            $this->number($bottomY),
            $image['name']
        );
    }

    private function drawLogo(float $x, float $top, float $width, float $height): void
    {
        $paths = $this->logoPaths();
        if ($paths === []) {
            return;
        }

        $scale = min($width / 325, $height / 421);
        foreach ($paths as $path) {
            $commands = $this->svgPathToPdfCommands($path['d'], $path['translate'], $x, $top, $scale);
            if ($commands === '') {
                continue;
            }

            $this->content .= sprintf(
                "q %s rg %s f Q\n",
                $this->color($path['fill']),
                $commands
            );
        }
    }

    /**
     * @return array<int, array{d: string, fill: array<int, float>, translate: array{0: float, 1: float}}>
     */
    private function logoPaths(): array
    {
        if ($this->logoPaths !== null) {
            return $this->logoPaths;
        }

        $candidates = [
            base_path('../fe_sistem-informasi-pengadaan-barang/src/assets/logo-ukdw.svg'),
            base_path('resources/assets/logo-ukdw.svg'),
            public_path('assets/logo-ukdw.svg'),
        ];
        $svg = null;

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                $svg = @file_get_contents($candidate);
                if ($svg !== false) {
                    break;
                }
            }
        }

        if ($svg === null || $svg === false) {
            return $this->logoPaths = [];
        }

        preg_match_all('/<path\\b([^>]*)>/i', $svg, $matches);
        $paths = [];

        foreach ($matches[1] as $attributes) {
            if (! preg_match('/\\bd="([^"]*)"/i', $attributes, $dMatch)) {
                continue;
            }

            $fill = '#000000';
            if (preg_match('/\\bfill="([^"]*)"/i', $attributes, $fillMatch)) {
                $fill = $fillMatch[1];
            }

            $translate = [0.0, 0.0];
            if (preg_match('/translate\\s*\\(\\s*([-+]?\\d*\\.?\\d+)(?:[\\s,]+([-+]?\\d*\\.?\\d+))?\\s*\\)/i', $attributes, $translateMatch)) {
                $translate = [
                    (float) $translateMatch[1],
                    isset($translateMatch[2]) ? (float) $translateMatch[2] : 0.0,
                ];
            }

            $paths[] = [
                'd' => $dMatch[1],
                'fill' => $this->svgColor($fill),
                'translate' => $translate,
            ];
        }

        return $this->logoPaths = $paths;
    }

    /**
     * The supplied UKDW mark only uses absolute M/C/Z path commands.
     * Keeping it as vector paths preserves its transparent background in the PDF.
     *
     * @param  array{0: float, 1: float}  $translate
     */
    private function svgPathToPdfCommands(string $path, array $translate, float $x, float $top, float $scale): string
    {
        preg_match_all('/[MCZ]|[-+]?(?:\\d+(?:\\.\\d*)?|\\.\\d+)(?:[eE][-+]?\\d+)?/i', $path, $matches);
        $tokens = $matches[0];
        $index = 0;
        $command = null;
        $pdf = '';

        $point = function (float $pointX, float $pointY) use ($translate, $x, $top, $scale): array {
            return [
                $x + (($translate[0] + $pointX) * $scale),
                $top - (($translate[1] + $pointY) * $scale),
            ];
        };

        while ($index < count($tokens)) {
            $token = $tokens[$index++];
            if (preg_match('/^[A-Za-z]$/', $token) === 1) {
                $command = strtoupper($token);
                if ($command === 'Z') {
                    $pdf .= 'h ';
                    $command = null;
                }

                continue;
            }

            if ($command === 'M') {
                if ($index >= count($tokens)) {
                    break;
                }

                $next = $tokens[$index++];
                if (preg_match('/^[A-Za-z]$/', $next) === 1) {
                    $index--;
                    break;
                }

                [$moveX, $moveY] = $point((float) $token, (float) $next);
                $pdf .= $this->number($moveX).' '.$this->number($moveY).' m ';
                $command = null;

                continue;
            }

            if ($command === 'C') {
                if ($index + 4 >= count($tokens)) {
                    break;
                }

                $controlOne = $point((float) $token, (float) $tokens[$index++]);
                $controlTwo = $point((float) $tokens[$index++], (float) $tokens[$index++]);
                $end = $point((float) $tokens[$index++], (float) $tokens[$index++]);
                $pdf .= implode(' ', [
                    $this->number($controlOne[0]),
                    $this->number($controlOne[1]),
                    $this->number($controlTwo[0]),
                    $this->number($controlTwo[1]),
                    $this->number($end[0]),
                    $this->number($end[1]),
                    'c',
                ]).' ';
            }
        }

        return trim($pdf);
    }

    /** @return array<int, float> */
    private function svgColor(string $color): array
    {
        $color = trim($color);
        if (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $color, $match) !== 1) {
            return [0.0, 0.0, 0.0];
        }

        $hex = $match[1];
        if (strlen($hex) === 3) {
            $hex = implode('', array_map(fn (string $part): string => $part.$part, str_split($hex)));
        }

        return [
            hexdec(substr($hex, 0, 2)) / 255,
            hexdec(substr($hex, 2, 2)) / 255,
            hexdec(substr($hex, 4, 2)) / 255,
        ];
    }

    private function date(mixed $date): string
    {
        return $date?->format('d/m/Y') ?? '—';
    }

    private function displayValue(mixed $value): string
    {
        $value = trim((string) $value);

        return $value !== '' ? $value : '—';
    }

    private function money(mixed $value): string
    {
        return 'Rp '.number_format((int) $value, 0, ',', '.');
    }

    /** @return array<int, string> */
    private function wrapLines(string $text, float $width, float $size): array
    {
        $encoded = $this->toPdfEncoding($text);
        $encoded = trim((string) preg_replace('/\s+/', ' ', $encoded));

        if ($encoded === '') {
            return ['—'];
        }

        $words = explode(' ', $encoded);
        $lines = [];
        $line = '';

        foreach ($words as $word) {
            $candidate = $line === '' ? $word : $line.' '.$word;

            if ($this->textWidth($candidate, $size) <= $width) {
                $line = $candidate;

                continue;
            }

            if ($line !== '') {
                $lines[] = $line;
                $line = '';
            }

            if ($this->textWidth($word, $size) <= $width) {
                $line = $word;

                continue;
            }

            $chunks = str_split($word);
            foreach ($chunks as $character) {
                $candidate = $line.$character;
                if ($this->textWidth($candidate, $size) > $width && $line !== '') {
                    $lines[] = $line;
                    $line = $character;
                } else {
                    $line = $candidate;
                }
            }
        }

        if ($line !== '') {
            $lines[] = $line;
        }

        return $lines === [] ? ['—'] : $lines;
    }

    /** @return array<int, string> */
    private function wrapHeaderLines(string $text, float $width, float $size): array
    {
        $segments = preg_split('/\R/u', $text) ?: [$text];
        $lines = [];

        foreach ($segments as $segment) {
            foreach ($this->wrapLines($segment, $width, $size) as $line) {
                $lines[] = $line;
            }
        }

        return $lines === [] ? ['—'] : $lines;
    }

    /**
     * Helvetica is proportional, so the approximate width used for general
     * table wrapping is not precise enough to align the three masthead lines.
     */
    private function centeredMastheadText(
        string $text,
        float $centerX,
        float $y,
        float $size,
        string $font,
        array $color
    ): void {
        $encoded = $this->toPdfEncoding($text);

        $this->rawText(
            $encoded,
            $centerX - ($this->mastheadTextWidth($encoded, $size, $font) / 2),
            $y,
            $size,
            $font,
            $color
        );
    }

    private function mastheadTextWidth(string $text, float $size, string $font): float
    {
        $widths = $font === 'F2' ? self::HELVETICA_BOLD_WIDTHS : self::HELVETICA_WIDTHS;
        $units = 0;

        foreach (str_split($text) as $character) {
            $units += $widths[$character] ?? 556;
        }

        return ($units / 1000) * $size;
    }

    private function text(string $text, float $x, float $y, float $size, string $font, array $color, string $align = 'left'): void
    {
        $this->rawText($this->toPdfEncoding($text), $x, $y, $size, $font, $color, $align);
    }

    private function rawText(string $text, float $x, float $y, float $size, string $font, array $color, string $align = 'left'): void
    {
        $width = $this->textWidth($text, $size);
        $textX = match ($align) {
            'center' => $x - ($width / 2),
            'right' => $x - $width,
            default => $x,
        };
        $this->content .= sprintf(
            "q %s rg BT /%s %s Tf 1 0 0 1 %s %s Tm (%s) Tj ET Q\n",
            $this->color($color),
            $font,
            $this->number($size),
            $this->number($textX),
            $this->number($y),
            $this->escapeText($text)
        );
    }

    private function line(float $x1, float $y1, float $x2, float $y2, float $width, array $color): void
    {
        $this->content .= sprintf(
            "q %s RG %s w %s %s m %s %s l S Q\n",
            $this->color($color),
            $this->number($width),
            $this->number($x1),
            $this->number($y1),
            $this->number($x2),
            $this->number($y2)
        );
    }

    private function rect(float $x, float $y, float $width, float $height, array $stroke, ?array $fill = null): void
    {
        $commands = ['q'];
        if ($fill !== null) {
            $commands[] = $this->color($fill).' rg';
        }
        $commands[] = $this->color($stroke).' RG';
        $commands[] = '0.45 w';
        $commands[] = implode(' ', [
            $this->number($x),
            $this->number($y),
            $this->number($width),
            $this->number($height),
            're',
        ]);
        $commands[] = $fill === null ? 'S' : 'B';
        $commands[] = 'Q';
        $this->content .= implode(' ', $commands)."\n";
    }

    private function buildPdf(array $pages): string
    {
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];
        $imageReferences = [];

        foreach ($this->images as $image) {
            $imageObject = count($objects) + 1;
            $imageReferences[$image['name']] = $imageObject.' 0 R';
            $objects[$imageObject] = '<< /Type /XObject /Subtype /Image'
                .' /Width '.$image['width']
                .' /Height '.$image['height']
                .' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode'
                .' /Length '.strlen($image['data'])." >>\nstream\n"
                .$image['data']."\nendstream";
        }

        $imageResources = $imageReferences === []
            ? ''
            : ' /XObject << '.implode(' ', array_map(
                fn (string $name, string $reference): string => '/'.$name.' '.$reference,
                array_keys($imageReferences),
                $imageReferences
            )).' >>';
        $procSet = $imageReferences === [] ? '/PDF /Text' : '/PDF /Text /ImageC';
        $pageReferences = [];

        foreach ($pages as $pageContent) {
            $pageObject = count($objects) + 1;
            $contentObject = $pageObject + 1;
            $pageReferences[] = $pageObject.' 0 R';
            $objects[$pageObject] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.self::PAGE_WIDTH.' '.self::PAGE_HEIGHT.'] /Resources << /ProcSet ['.$procSet.'] /Font << /F1 3 0 R /F2 4 0 R >>'.$imageResources.' >> /Contents '.$contentObject.' 0 R >>';
            $objects[$contentObject] = '<< /Length '.strlen($pageContent)." >>\nstream\n{$pageContent}endstream";
        }

        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $pageReferences).'] /Count '.count($pageReferences).' >>';
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0 => 0];

        foreach ($objects as $number => $object) {
            $offsets[$number] = strlen($pdf);
            $pdf .= $number." 0 obj\n{$object}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";

        for ($number = 1; $number <= count($objects); $number++) {
            $pdf .= sprintf('%010d 00000 n ', $offsets[$number])."\n";
        }

        return $pdf
            ."trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\n"
            ."startxref\n{$xrefOffset}\n%%EOF\n";
    }

    private function toPdfEncoding(string $text): string
    {
        $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);

        return $encoded === false ? preg_replace('/[^\x20-\x7E]/', '?', $text) ?? '' : $encoded;
    }

    private function escapeText(string $text): string
    {
        return strtr($text, [
            '\\' => '\\\\',
            '(' => '\\(',
            ')' => '\\)',
            "\r" => '',
            "\n" => ' ',
        ]);
    }

    private function textWidth(string $text, float $size): float
    {
        return strlen($text) * $size * 0.47;
    }

    private function color(array $color): string
    {
        return implode(' ', array_map($this->number(...), $color));
    }

    private function number(float|int $value): string
    {
        return number_format((float) $value, 3, '.', '');
    }
}
