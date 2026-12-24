<?php

namespace App\Services;

use Generator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\ODS\Reader as OdsReader;
use OpenSpout\Reader\ReaderInterface;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;

class ExcelImportService
{
    /**
     * Daftar field target yang didukung oleh sistem.
     */
    public const TARGET_FIELDS = [
        'name' => 'Nama Lengkap / Full Name',
        'phone' => 'No. HP / WhatsApp',
        'email' => 'Email',
        'company' => 'Perusahaan / Company',
        'position' => 'Jabatan / Position',
        'industry' => 'Industri / Industry',
        'sub_industry' => 'Sub-Industri / Sub-Industry',
        'ignore' => '— Abaikan Kolom Ini —',
    ];

    /**
     * Kamus sinonim bilingual (Indonesia & Inggris) untuk auto-detect header.
     */
    private const HEADER_ALIASES = [
        'sub_industry' => [
            'sub_industry', 'sub industry', 'sub-industry', 'subindustry',
            'sub industri', 'sub-industri', 'subindustri',
            'sub sector', 'sub_sector', 'sub-sector', 'sub sektor', 'sub-sektor',
            'spesialisasi', 'niche', 'kategori usaha',
        ],
        'industry' => [
            'industry', 'industri', 'sector', 'sektor', 'business sector',
            'bidang', 'bidang usaha', 'line of business', 'category', 'kategori',
        ],
        'email' => [
            'email', 'e-mail', 'email address', 'alamat email', 'mail', 'surel',
            'work email', 'corporate email', 'email perusahaan',
        ],
        'phone' => [
            'phone', 'phone number', 'mobile', 'mobile number', 'whatsapp', 'wa',
            'no wa', 'no. wa', 'nomor wa', 'no hp', 'no. hp', 'nomor hp',
            'hp', 'telp', 'telepon', 'telephone', 'contact', 'no telp', 'kontak',
            'handphone', 'cell', 'cellphone',
        ],
        'position' => [
            'position', 'jabatan', 'job title', 'title', 'role', 'posisi',
            'designation', 'occupation', 'pangkat', 'level', 'fungsi',
        ],
        'company' => [
            'company', 'company name', 'perusahaan', 'nama perusahaan',
            'instansi', 'organization', 'organisation', 'organisasi',
            'agency', 'institution', 'corporate', 'pt', 'firm', 'affiliation',
        ],
        'name' => [
            'name', 'full name', 'fullname', 'nama', 'nama lengkap',
            'participant', 'participant name', 'nama peserta', 'guest',
            'guest name', 'nama tamu', 'pic', 'person', 'contact name', 'attendee',
        ],
    ];

    /**
     * Buat instance OpenSpout reader berdasarkan ekstensi file.
     */
    public function createReader(string $filePath, string $extension): ReaderInterface
    {
        $ext = strtolower($extension);

        return match ($ext) {
            'csv', 'txt' => $this->createCsvReader($filePath),
            'ods' => new OdsReader(),
            'xlsx' => new XlsxReader(),
            default => throw new \InvalidArgumentException("Format file .{$ext} tidak didukung. Gunakan format .xlsx, .csv, atau .ods."),
        };
    }

    /**
     * Deteksi delimiter CSV (comma, semicolon, atau tab) agar file Excel region ID/EN terbaca mulus.
     */
    private function createCsvReader(string $filePath): CsvReader
    {
        $delimiter = ',';
        $handle = @fopen($filePath, 'r');
        if ($handle !== false) {
            $firstLine = fgets($handle) ?: '';
            fclose($handle);

            $delimiters = [';' => substr_count($firstLine, ';'), ',' => substr_count($firstLine, ','), "\t" => substr_count($firstLine, "\t")];
            arsort($delimiters);
            $bestDelimiter = array_key_first($delimiters);
            if ($bestDelimiter && $delimiters[$bestDelimiter] > 0) {
                $delimiter = $bestDelimiter;
            }
        }

        return new CsvReader(new CsvOptions(FIELD_DELIMITER: $delimiter));
    }

    /**
     * Baca header, auto-detect mapping kolom, 5 baris preview, dan hitung total baris data.
     */
    public function parsePreview(string $filePath, string $extension, int $previewLimit = 5): array
    {
        $reader = $this->createReader($filePath, $extension);
        $reader->open($filePath);

        $headers = [];
        $previewRows = [];
        $totalRows = 0;

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $rowIndex => $row) {
                    $cells = array_map(fn ($v) => $this->stringifyCell($v), $row->toArray());

                    // Skip baris kosong sepenuhnya
                    if ($this->isRowEmpty($cells)) {
                        continue;
                    }

                    if (empty($headers)) {
                        $headers = $this->normalizeHeaders($cells);
                        continue;
                    }

                    $totalRows++;
                    if (count($previewRows) < $previewLimit) {
                        // Pastikan panjang array sejajar dengan jumlah header
                        $padded = array_pad(array_slice($cells, 0, count($headers)), count($headers), '');
                        $previewRows[] = $padded;
                    }
                }
                // Hanya baca sheet pertama
                break;
            }
        } finally {
            $reader->close();
        }

        if (empty($headers)) {
            throw new \RuntimeException('File kosong atau tidak memiliki baris header.');
        }

        $suggestedMapping = $this->autoDetectMapping($headers);

        return [
            'headers' => $headers,
            'mapping' => $suggestedMapping,
            'preview_rows' => $previewRows,
            'total_rows' => $totalRows,
        ];
    }

    /**
     * Streaming generator untuk membaca seluruh baris berdasarkan mapping kolom pilihan user.
     * Hemat memori untuk ribuan-puluhan ribu baris.
     */
    public function streamMappedRows(string $filePath, string $extension, array $columnMapping): Generator
    {
        $reader = $this->createReader($filePath, $extension);
        $reader->open($filePath);

        $headerFound = false;

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $cells = array_map(fn ($v) => $this->stringifyCell($v), $row->toArray());

                    if ($this->isRowEmpty($cells)) {
                        continue;
                    }

                    if (!$headerFound) {
                        $headerFound = true;
                        continue;
                    }

                    $mapped = [
                        'name' => '',
                        'phone' => '',
                        'email' => '',
                        'company' => '',
                        'position' => '',
                        'industry' => '',
                        'sub_industry' => '',
                    ];

                    foreach ($columnMapping as $colIndex => $targetField) {
                        if ($targetField === 'ignore' || !array_key_exists($targetField, $mapped)) {
                            continue;
                        }
                        $val = trim((string) ($cells[$colIndex] ?? ''));
                        if ($val !== '' && $mapped[$targetField] === '') {
                            $mapped[$targetField] = $val;
                        }
                    }

                    yield $mapped;
                }
                break;
            }
        } finally {
            $reader->close();
        }
    }

    /**
     * Auto-detect mapping kolom dari header Excel (ID + EN).
     *
     * @return array<int, string>
     */
    public function autoDetectMapping(array $headers): array
    {
        $mapping = [];
        $usedTargets = [];

        // Pass 1: Exact match (prioritas tinggi)
        foreach ($headers as $idx => $header) {
            $normalized = $this->normalizeHeaderKey($header);
            foreach (self::HEADER_ALIASES as $target => $aliases) {
                if (in_array($target, $usedTargets, true)) {
                    continue;
                }
                if (in_array($normalized, $aliases, true)) {
                    $mapping[$idx] = $target;
                    $usedTargets[] = $target;
                    break;
                }
            }
        }

        // Pass 2: Partial / substring match untuk header yang agak panjang
        foreach ($headers as $idx => $header) {
            if (isset($mapping[$idx])) {
                continue;
            }
            $normalized = $this->normalizeHeaderKey($header);
            if ($normalized === '') {
                $mapping[$idx] = 'ignore';
                continue;
            }

            $matched = 'ignore';
            foreach (self::HEADER_ALIASES as $target => $aliases) {
                if (in_array($target, $usedTargets, true)) {
                    continue;
                }
                foreach ($aliases as $alias) {
                    if (strlen($alias) >= 3 && (str_contains($normalized, $alias) || str_contains($alias, $normalized))) {
                        $matched = $target;
                        $usedTargets[] = $target;
                        break 2;
                    }
                }
            }

            $mapping[$idx] = $matched;
        }

        ksort($mapping);

        return $mapping;
    }

    private function normalizeHeaders(array $cells): array
    {
        // Buang trailing kolom kosong di ujung kanan
        while (!empty($cells) && trim((string) end($cells)) === '') {
            array_pop($cells);
        }

        $headers = [];
        foreach ($cells as $idx => $cell) {
            $label = trim((string) $cell);
            $headers[] = $label !== '' ? $label : 'Kolom ' . ($idx + 1);
        }

        return $headers;
    }

    private function normalizeHeaderKey(string $header): string
    {
        $clean = strtolower(trim($header));
        $clean = preg_replace('/[^a-z0-9\s\-_]/', ' ', $clean);
        $clean = preg_replace('/\s+/', ' ', (string) $clean);

        return trim((string) $clean);
    }

    private function isRowEmpty(array $cells): bool
    {
        foreach ($cells as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    private function stringifyCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return trim((string) $value);
    }

    /**
     * Simpan file upload sementara di storage/app/temp_imports dan kembalikan token + ekstensi.
     */
    public function storeTempFile(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'xlsx');
        if (!in_array($ext, ['xlsx', 'csv', 'ods', 'txt'], true)) {
            throw new \InvalidArgumentException("Format file .{$ext} tidak didukung. Gunakan format .xlsx, .csv, atau .ods.");
        }

        $dir = storage_path('app/temp_imports');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $token = Str::uuid()->toString();
        $file->move($dir, "{$token}.{$ext}");

        return [
            'token' => $token,
            'extension' => $ext,
            'path' => "{$dir}/{$token}.{$ext}",
        ];
    }

    /**
     * Ambil path file sementara berdasarkan token & ekstensi (aman dari path traversal).
     */
    public function resolveTempFile(string $token, string $extension): string
    {
        $safeToken = preg_replace('/[^a-zA-Z0-9\-]/', '', $token);
        $safeExt = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($extension));
        $path = storage_path("app/temp_imports/{$safeToken}.{$safeExt}");

        if (!is_file($path)) {
            throw new \RuntimeException('File import sementara sudah kadaluarsa atau tidak ditemukan. Silakan upload ulang.');
        }

        return $path;
    }

    /**
     * Hapus file sementara setelah proses import selesai.
     */
    public function deleteTempFile(string $path): void
    {
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * Normalisasi nomor telepon untuk pengecekan duplikat (08xx / 628xx -> 628xx).
     */
    public function normalizePhoneKey(?string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $phone);
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }
        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }
}
