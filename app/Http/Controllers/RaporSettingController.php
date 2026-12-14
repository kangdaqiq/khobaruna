<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\School;
use App\Services\SignatureImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RaporSettingController extends Controller
{
    /**
     * Halaman Pengaturan Rapor & Tanda Tangan
     */
    public function index()
    {
        $school = School::first();
        if (!$school) {
            return redirect()->route('admin.sync.index')->with('error', 'Silakan lakukan sinkronisasi data sekolah terlebih dahulu.');
        }

        // Ambil seluruh guru yang menjadi wali kelas
        $waliKelasGurus = Guru::whereHas('kelasWali')
            ->orWhereIn('id', Kelas::whereNotNull('wali_kelas_id')->pluck('wali_kelas_id'))
            ->orWhere('is_wali_kelas', true)
            ->with('kelasWali')
            ->orderBy('nama')
            ->get();

        // Jika belum ada yang ditandai, ambil semua kelas dan gurunya
        if ($waliKelasGurus->isEmpty()) {
            $waliKelasGurus = Guru::whereIn('nama', Kelas::whereNotNull('wali_kelas_nama')->pluck('wali_kelas_nama'))
                ->orderBy('nama')
                ->get();
        }

        return view('pages.admin.rapor-setting.index', [
            'title' => 'Pengaturan Cetak Rapor & Tanda Tangan',
            'school' => $school,
            'waliKelasGurus' => $waliKelasGurus,
        ]);
    }

    /**
     * Update Pengaturan Titimangsa, Kepala Sekolah, & TTD/Stempel Sekolah
     */
    public function update(Request $request, SignatureImageService $signatureService)
    {
        $school = School::firstOrFail();

        $validated = $request->validate([
            'tahun_ajaran' => 'required|string|max:20',
            'semester' => 'required|in:1,2,Ganjil,Genap',
            'titimangsa_tempat' => 'required|string|max:100',
            'titimangsa_tanggal' => 'required|date',
            'headmaster_name' => 'required|string|max:150',
            'headmaster_nip' => 'nullable|string|max:50',
            'headmaster_signature' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'school_stamp' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'name' => 'nullable|string|max:200',
            'npsn' => 'nullable|string|max:50',
            'nis_nss_nds' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'kelurahan' => 'nullable|string|max:120',
            'kecamatan' => 'nullable|string|max:120',
            'kota_kabupaten' => 'nullable|string|max:120',
            'provinsi' => 'nullable|string|max:120',
            'website' => 'nullable|string|max:200',
            'email' => 'nullable|string|max:150',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'logo_yayasan' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
        ]);

        $payload = [
            'tahun_ajaran' => $validated['tahun_ajaran'],
            'semester' => $validated['semester'],
            'titimangsa_tempat' => $validated['titimangsa_tempat'],
            'titimangsa_tanggal' => $validated['titimangsa_tanggal'],
            'headmaster_name' => $validated['headmaster_name'],
            'headmaster_nip' => $validated['headmaster_nip'] ?? '-',
        ];

        foreach (['name', 'npsn', 'nis_nss_nds', 'address', 'kelurahan', 'kecamatan', 'kota_kabupaten', 'provinsi', 'website', 'email'] as $field) {
            if ($request->has($field)) {
                $payload[$field] = $validated[$field];
            }
        }

        // Upload Logo Sekolah (Cover Pelengkap Rapor)
        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $fileName = 'logo_sekolah_' . time() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('logos', $fileName, 'public');
            $payload['logo'] = '/storage/' . $path;
        }

        // Upload Logo Yayasan (Cover Pelengkap Rapor)
        if ($request->hasFile('logo_yayasan')) {
            $file = $request->file('logo_yayasan');
            $fileName = 'logo_yayasan_' . time() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('logos', $fileName, 'public');
            $payload['logo_yayasan'] = '/storage/' . $path;
        }

        // Upload TTD Kepala Sekolah (Distandarkan ke 400x150 px PNG transparan)
        if ($request->hasFile('headmaster_signature')) {
            $payload['headmaster_signature'] = $signatureService->storeSignature(
                $request->file('headmaster_signature'),
                'signatures',
                'ttd_kepsek_' . time()
            );
        }

        // Upload Stempel Sekolah (Distandarkan ke 240x240 px PNG transparan)
        if ($request->hasFile('school_stamp')) {
            $payload['school_stamp'] = $signatureService->storeStamp(
                $request->file('school_stamp'),
                'stamps',
                'stempel_sekolah_' . time()
            );
        }

        $school->update($payload);

        return back()->with('success', 'Pengaturan titimangsa, kepala sekolah, dan tanda tangan berhasil disimpan.');
    }

    /**
     * Upload Tanda Tangan Wali Kelas
     */
    public function uploadWalas(Request $request, $guruId, SignatureImageService $signatureService)
    {
        $guru = Guru::findOrFail($guruId);

        $request->validate([
            'signature' => 'required|image|mimes:png,jpg,jpeg,webp|max:2048',
        ]);

        $path = $signatureService->storeSignature(
            $request->file('signature'),
            'signatures',
            'ttd_walas_' . $guru->id . '_' . time()
        );

        $guru->update([
            'signature' => $path,
        ]);

        return back()->with('success', "Tanda tangan untuk Wali Kelas {$guru->nama} berhasil diunggah dan distandarkan.");
    }

    /**
     * Hapus Tanda Tangan Wali Kelas
     */
    public function deleteWalasSignature($guruId)
    {
        $guru = Guru::findOrFail($guruId);
        $guru->update(['signature' => null]);
        return back()->with('success', "Tanda tangan Wali Kelas {$guru->nama} berhasil dihapus.");
    }

    /**
     * Hapus Tanda Tangan Tertentu
     */
    public function removeSignature(Request $request, $type, $id = null)
    {
        $school = School::firstOrFail();

        if ($type === 'kepsek') {
            $school->update(['headmaster_signature' => null]);
            return back()->with('success', 'Tanda tangan Kepala Sekolah berhasil dihapus.');
        } elseif ($type === 'stempel') {
            $school->update(['school_stamp' => null]);
            return back()->with('success', 'Stempel Sekolah berhasil dihapus.');
        } elseif ($type === 'walas' && $id) {
            $guru = Guru::findOrFail($id);
            $guru->update(['signature' => null]);
            return back()->with('success', "Tanda tangan Wali Kelas {$guru->nama} berhasil dihapus.");
        }

        return back();
    }
}
