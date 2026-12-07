<?php

namespace App\Services;

use App\Models\Siswa;
use App\Models\SyncLog;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SispendikSyncService
{
    protected string $apiUrl;
    protected string $apiKey;
    protected int $timeout;

    public function __construct()
    {
        $this->apiUrl = trim((string) config('services.sispendik.api_url', ''));
        $this->apiKey = trim((string) config('services.sispendik.api_key', ''));
        $this->timeout = max(10, (int) config('services.sispendik.timeout', 60));
    }

    /**
     * Normalisasi base URL agar mendukung input dengan atau tanpa /api/v1
     */
    protected function resolveEndpoint(string $baseUrl, string $path): string
    {
        $trimmed = rtrim(trim($baseUrl), '/');
        $cleanPath = ltrim($path, '/');

        if (str_ends_with($trimmed, '/api/v1')) {
            return "{$trimmed}/{$cleanPath}";
        }

        if (str_ends_with($trimmed, '/api')) {
            return "{$trimmed}/v1/{$cleanPath}";
        }

        return "{$trimmed}/api/v1/{$cleanPath}";
    }

    /**
     * Cek koneksi & jumlah data peserta didik dari REST API Sispendik
     */
    public function checkConnection(?string $apiUrl = null, ?string $apiKey = null): array
    {
        $url = trim((string) ($apiUrl ?: $this->apiUrl));
        $key = trim((string) ($apiKey ?: $this->apiKey));

        if ($url === '' || $key === '') {
            return [
                'connected' => false,
                'configured' => false,
                'api_url' => $url,
                'total_peserta_didik' => 0,
                'message' => 'URL atau API Key Sispendik belum dikonfigurasi (isi SISPENDIK_API_URL & SISPENDIK_API_KEY di .env atau masukkan lewat form).',
            ];
        }

        try {
            $endpoint = $this->resolveEndpoint($url, 'peserta-didik');

            $response = Http::timeout(5)
                ->withHeaders([
                    'X-API-Key' => $key,
                    'Accept' => 'application/json',
                ])
                ->get($endpoint, ['per_page' => 1]);

            if ($response->successful()) {
                $body = $response->json();
                if (($body['status'] ?? null) === 'success') {
                    return [
                        'connected' => true,
                        'configured' => true,
                        'api_url' => $url,
                        'total_peserta_didik' => (int) ($body['meta']['total'] ?? 0),
                        'message' => 'REST API Sispendik online dan terhubung.',
                    ];
                }
            }

            $errMsg = $response->json('message') ?: "HTTP Status {$response->status()}";

            return [
                'connected' => false,
                'configured' => true,
                'api_url' => $url,
                'total_peserta_didik' => 0,
                'message' => "Gagal terhubung ke API Sispendik: {$errMsg}",
            ];
        } catch (\Throwable $e) {
            Log::warning("Gagal cek koneksi Sispendik API: {$e->getMessage()}");

            return [
                'connected' => false,
                'configured' => true,
                'api_url' => $url,
                'total_peserta_didik' => 0,
                'message' => 'API Sispendik tidak dapat dihubungi: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Sinkronisasi biodata siswa eksisting di E-Rapor dari API Sispendik berdasarkan NIS.
     * Hanya memperbarui kolom biodata; ID, sync_id, kelas_id, user_id, nilai, dan absensi tetap utuh.
     */
    public function syncBiodata(?string $apiUrl = null, ?string $apiKey = null, ?string $statusFilter = null): array
    {
        $url = trim((string) ($apiUrl ?: $this->apiUrl));
        $key = trim((string) ($apiKey ?: $this->apiKey));

        if ($url === '' || $key === '') {
            return [
                'success' => false,
                'message' => 'URL atau API Key Sispendik belum diisi. Atur SISPENDIK_API_URL dan SISPENDIK_API_KEY di .env atau isi langsung pada form.',
            ];
        }

        $endpoint = $this->resolveEndpoint($url, 'peserta-didik');

        $log = SyncLog::create([
            'source_url' => "http_api (sispendik) [{$url}]",
            'status' => 'in_progress',
            'message' => 'Memulai sinkronisasi biodata peserta didik dari Sispendik berdasarkan NIS...',
        ]);

        try {
            $remoteStudents = $this->fetchAllStudents($endpoint, $key, $statusFilter);

            $localSiswasByNis = [];
            foreach (Siswa::with('user')->whereNotNull('nis')->where('nis', '!=', '')->get() as $localSiswa) {
                $normalizedNis = trim((string) $localSiswa->nis);
                if ($normalizedNis !== '') {
                    $localSiswasByNis[$normalizedNis] = $localSiswa;
                }
            }

            $matchedCount = 0;
            $updatedCount = 0;
            $unchangedCount = 0;
            $notFoundCount = 0;

            DB::beginTransaction();
            try {
                foreach ($remoteStudents as $item) {
                    if (!is_array($item)) {
                        continue;
                    }

                    $nis = trim((string) ($item['nis'] ?? ''));
                    if ($nis === '' || !isset($localSiswasByNis[$nis])) {
                        $notFoundCount++;
                        continue;
                    }

                    $matchedCount++;
                    $siswa = $localSiswasByNis[$nis];

                    $payload = $this->mapBiodataPayload($item, $siswa);

                    if (empty($payload)) {
                        $unchangedCount++;
                        continue;
                    }

                    $siswa->fill($payload);

                    if ($siswa->isDirty()) {
                        $siswa->save();

                        // Selaraskan nama tampilan pada akun login siswa jika nama diperbarui
                        if (isset($payload['nama']) && $siswa->user && $siswa->user->name !== $payload['nama']) {
                            $siswa->user->update(['name' => $payload['nama']]);
                        }

                        $updatedCount++;
                    } else {
                        $unchangedCount++;
                    }
                }

                DB::commit();
            } catch (\Throwable $e) {
                DB::rollBack();
                throw $e;
            }

            $totalFromApi = count($remoteStudents);
            $message = "Sinkronisasi biodata Sispendik selesai. Dari {$totalFromApi} data Sispendik: {$matchedCount} cocok NIS ({$updatedCount} diperbarui, {$unchangedCount} sudah sama), {$notFoundCount} tidak ada di E-Rapor (dilewati). Nilai & absensi siswa tetap aman.";

            $log->update([
                'status' => 'success',
                'total_siswas' => $updatedCount,
                'message' => $message,
            ]);

            return [
                'success' => true,
                'message' => $message,
                'stats' => [
                    'total_from_api' => $totalFromApi,
                    'matched' => $matchedCount,
                    'updated' => $updatedCount,
                    'unchanged' => $unchangedCount,
                    'not_found' => $notFoundCount,
                ],
            ];
        } catch (\Throwable $e) {
            Log::error("SispendikSyncService error: {$e->getMessage()}");

            $log->update([
                'status' => 'failed',
                'message' => 'Gagal sinkronisasi biodata Sispendik: ' . $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Gagal sinkronisasi biodata Sispendik: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Ambil seluruh peserta didik dari Sispendik API (otomatis iterasi pagination)
     */
    protected function fetchAllStudents(string $endpoint, string $apiKey, ?string $statusFilter = null): array
    {
        $all = [];
        $page = 1;
        $maxPages = 100;

        do {
            $query = [
                'per_page' => 500,
                'page' => $page,
            ];

            if ($statusFilter !== null && trim($statusFilter) !== '') {
                $query['status'] = trim($statusFilter);
            }

            $response = Http::timeout($this->timeout)
                ->withHeaders([
                    'X-API-Key' => $apiKey,
                    'Accept' => 'application/json',
                ])
                ->get($endpoint, $query);

            if (!$response->successful()) {
                $errMsg = $response->json('message') ?: $response->body();
                throw new Exception("API Sispendik mengembalikan HTTP {$response->status()}: {$errMsg}");
            }

            $body = $response->json();
            if (($body['status'] ?? null) !== 'success' || !is_array($body['data'] ?? null)) {
                throw new Exception($body['message'] ?? 'Format respon API Sispendik tidak valid.');
            }

            $pageItems = $body['data'];
            foreach ($pageItems as $item) {
                $all[] = $item;
            }

            $lastPage = (int) ($body['meta']['last_page'] ?? $page);
            $page++;
        } while ($page <= $lastPage && $page <= $maxPages && !empty($pageItems));

        return $all;
    }

    /**
     * Petakan payload biodata dari Sispendik ke kolom biodata siswas di E-Rapor.
     * Hanya mengisi field yang bernilai (non-empty) agar data manual lokal tidak tertimpa null.
     * Kolom relasi (id, sync_id, user_id, school_id, kelas_id, kelas_nama, nis) tidak pernah disertakan.
     */
    protected function mapBiodataPayload(array $item, Siswa $existing): array
    {
        $payload = [];

        $assignIfFilled = static function (string $column, mixed $value) use (&$payload): void {
            if ($value === null) {
                return;
            }
            $str = trim((string) $value);
            if ($str !== '') {
                $payload[$column] = $str;
            }
        };

        $assignIfFilled('nisn', $item['nisn'] ?? null);
        $assignIfFilled('nama', $item['nama'] ?? null);
        $assignIfFilled('jenis_kelamin', $this->normalizeJenisKelamin($item['jenis_kelamin'] ?? null));
        $assignIfFilled('tempat_lahir', $item['tempat_lahir'] ?? null);
        $assignIfFilled('tgl_lahir', $this->normalizeDate($item['tanggal_lahir'] ?? null));
        $assignIfFilled('agama', $item['agama'] ?? null);
        $assignIfFilled('status_keluarga', $this->normalizeStatusKeluarga($item['status_anak'] ?? null));

        if (isset($item['anak_ke']) && $item['anak_ke'] !== '' && $item['anak_ke'] !== null) {
            $payload['anak_ke'] = (string) $item['anak_ke'];
        }

        $assignIfFilled('sekolah_asal', $item['sekolah_asal'] ?? null);
        $assignIfFilled('no_wa', $item['no_telp'] ?? null);

        $formattedAlamat = $this->formatAlamat(is_array($item['alamat'] ?? null) ? $item['alamat'] : []);
        $assignIfFilled('alamat', $formattedAlamat);

        $orangTua = is_array($item['orang_tua'] ?? null) ? $item['orang_tua'] : [];
        $ayah = is_array($orangTua['ayah'] ?? null) ? $orangTua['ayah'] : [];
        $ibu = is_array($orangTua['ibu'] ?? null) ? $orangTua['ibu'] : [];
        $wali = is_array($orangTua['wali'] ?? null) ? $orangTua['wali'] : [];

        $assignIfFilled('nama_ayah', $ayah['nama'] ?? null);
        $assignIfFilled('pekerjaan_ayah', $ayah['pekerjaan'] ?? null);
        $assignIfFilled('nama_ibu', $ibu['nama'] ?? null);
        $assignIfFilled('pekerjaan_ibu', $ibu['pekerjaan'] ?? null);

        $waOrtu = $this->firstNonEmpty([$ayah['no_telp'] ?? null, $ibu['no_telp'] ?? null]);
        $assignIfFilled('wa_ortu', $waOrtu);

        $alamatOrtuRaw = is_array($orangTua['alamat'] ?? null) ? $orangTua['alamat'] : [];
        $formattedAlamatOrtu = $this->formatAlamat($alamatOrtuRaw);
        if ($formattedAlamatOrtu !== null) {
            $payload['alamat_ortu'] = $formattedAlamatOrtu;
        } elseif (!empty($alamatOrtuRaw['sama_dengan_siswa']) && $formattedAlamat !== null) {
            $payload['alamat_ortu'] = $formattedAlamat;
        } elseif (empty($existing->alamat_ortu) && $formattedAlamat !== null) {
            $payload['alamat_ortu'] = $formattedAlamat;
        }

        $assignIfFilled('nama_wali', $wali['nama'] ?? null);
        $assignIfFilled('pekerjaan_wali', $wali['pekerjaan'] ?? null);
        $assignIfFilled('telp_wali', $wali['no_telp'] ?? null);

        return $payload;
    }

    protected function normalizeJenisKelamin(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        return match (strtolower(trim($raw))) {
            'l', 'laki-laki', 'laki laki' => 'Laki-laki',
            'p', 'perempuan' => 'Perempuan',
            default => null,
        };
    }

    protected function normalizeStatusKeluarga(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        return match (strtolower($trimmed)) {
            'kandung', 'anak kandung' => 'Anak Kandung',
            'tiri', 'anak tiri' => 'Anak Tiri',
            'angkat', 'anak angkat' => 'Anak Angkat',
            default => $trimmed,
        };
    }

    protected function normalizeDate(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        try {
            return Carbon::parse($raw)->format('Y-m-d');
        } catch (\Throwable) {
            return trim($raw);
        }
    }

    protected function formatAlamat(array $alamat): ?string
    {
        $base = $this->firstNonEmpty([$alamat['detail'] ?? null, $alamat['singkat'] ?? null]);
        $parts = [];

        if ($base !== null) {
            $parts[] = $base;
        }

        $baseLower = strtolower($base ?? '');

        $rt = trim((string) ($alamat['rt'] ?? ''));
        $rw = trim((string) ($alamat['rw'] ?? ''));
        if ($rt !== '' || $rw !== '') {
            $rtRw = trim(($rt !== '' ? "RT {$rt}" : '') . ($rt !== '' && $rw !== '' ? '/' : '') . ($rw !== '' ? "RW {$rw}" : ''));
            if ($rtRw !== '' && !str_contains($baseLower, 'rt')) {
                $parts[] = $rtRw;
            }
        }

        $regions = [
            ['value' => $alamat['desa'] ?? null, 'prefix' => 'Desa/Kel. '],
            ['value' => $alamat['kecamatan'] ?? null, 'prefix' => 'Kec. '],
            ['value' => $alamat['kabupaten'] ?? null, 'prefix' => ''],
            ['value' => $alamat['provinsi'] ?? null, 'prefix' => ''],
            ['value' => $alamat['kode_pos'] ?? null, 'prefix' => ''],
        ];

        foreach ($regions as $region) {
            $val = trim((string) ($region['value'] ?? ''));
            if ($val === '') {
                continue;
            }
            if ($baseLower !== '' && str_contains($baseLower, strtolower($val))) {
                continue;
            }
            $parts[] = $region['prefix'] . $val;
        }

        if (empty($parts)) {
            return null;
        }

        return implode(', ', $parts);
    }

    protected function firstNonEmpty(array $values): ?string
    {
        foreach ($values as $v) {
            if ($v !== null && trim((string) $v) !== '') {
                return trim((string) $v);
            }
        }

        return null;
    }
}
