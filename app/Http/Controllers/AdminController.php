<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Dosen;
use App\Models\Jabatan;
use App\Models\Kalab;
use App\Models\KategoriBarang;
use App\Models\Mahasiswa;
use App\Models\MasterMatkul;
use App\Models\PengajuanPlp;
use App\Models\Plp;
use App\Models\Teknisi;
use App\Models\User;
use App\Services\AdminExcelService;
use App\Support\UiHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminController extends Controller
{
    /**
     * Halaman Dashboard Administrator: KPI sistem & daftar pejabat dosen aktif.
     */
    public function dashboard(): View
    {
        $totalUser = User::count();
        $totalDosen = Dosen::count();
        $totalMatkul = MasterMatkul::count();
        $totalBarang = Barang::count();
        $totalKategori = KategoriBarang::count();

        $dosens = Dosen::with(['user', 'jabatan', 'kalab'])
            ->orderBy('id_jabatan')
            ->get();

        return view('admin.dashboard', [
            'title' => 'Dashboard Administrator',
            'activeKey' => 'admin_dashboard',
            'totalUser' => $totalUser,
            'totalDosen' => $totalDosen,
            'totalMatkul' => $totalMatkul,
            'totalBarang' => $totalBarang,
            'totalKategori' => $totalKategori,
            'dosens' => $dosens,
        ]);
    }

    /**
     * Halaman Kelola Pengguna & Mutasi Jabatan Dosen.
     */
    public function users(): View
    {
        $users = User::with(['dosen.jabatan', 'dosen.kalab', 'plp', 'teknisi', 'mahasiswa'])
            ->orderBy('id_user')
            ->get();

        $dosens = Dosen::with(['user', 'jabatan'])
            ->orderBy('nip')
            ->get();

        $jabatans = Jabatan::orderBy('id_jabatan')->get();

        return view('admin.users', [
            'title' => 'Kelola Pengguna & Mutasi Jabatan',
            'activeKey' => 'admin_users',
            'users' => $users,
            'dosens' => $dosens,
            'jabatans' => $jabatans,
        ]);
    }

    /**
     * Tambah akun pengguna baru ke tabel `user` + tabel subtype sesuai role.
     */
    public function storeUser(Request $request): RedirectResponse
    {
        $role = $request->input('role');

        $rules = [
            'nama' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:100', 'unique:user,username'],
            'email' => ['required', 'email', 'max:150', 'unique:user,email'],
            'password' => ['required', 'string', 'min:4'],
            'role' => ['required', Rule::in(['admin', 'dosen', 'plp', 'teknisi', 'mahasiswa'])],
        ];

        // Tambah aturan validasi khusus sesuai tabel subtype PDM
        if ($role === 'dosen') {
            $rules['nip'] = ['required', 'string', 'max:30', 'unique:dosen,nip'];
            $rules['id_jabatan'] = ['required', 'exists:jabatan,id_jabatan'];
            $rules['prodi'] = ['required', 'string', 'max:100'];
        } elseif ($role === 'plp') {
            $rules['nip'] = ['required', 'string', 'max:30', 'unique:plp,nip'];
        } elseif ($role === 'teknisi') {
            $rules['nip'] = ['required', 'string', 'max:30', 'unique:teknisi,nip'];
        } elseif ($role === 'mahasiswa') {
            $rules['nim'] = ['required', 'string', 'max:20', 'unique:mahasiswa,nim'];
            $rules['prodi'] = ['required', 'string', 'max:100'];
            $rules['kelas'] = ['required', 'string', 'max:20'];
        }

        $data = $request->validate($rules);

        // Gunakan DB::transaction agar jika insert subtype gagal, insert `user` ikut dibatalkan
        DB::transaction(function () use ($data) {
            $idUser = $this->generateNextUserId();
            $labDefault = UiHelper::DEFAULT_LAB;

            User::create([
                'id_user' => $idUser,
                'username' => trim($data['username']),
                'password_hash' => Hash::make($data['password']),
                'nama' => trim($data['nama']),
                'email' => strtolower(trim($data['email'])),
                'role' => $data['role'],
            ]);

            if ($data['role'] === 'dosen') {
                Dosen::create([
                    'nip' => trim($data['nip']),
                    'id_user' => $idUser,
                    'id_jabatan' => $data['id_jabatan'],
                    'prodi' => trim($data['prodi']),
                    'lab' => $labDefault,
                ]);

                // Jika langsung diangkat sebagai Kalab (JAB-02), wajib masuk tabel `kalab`
                if ($data['id_jabatan'] === 'JAB-02') {
                    Kalab::firstOrCreate(['nip' => trim($data['nip'])]);
                }
            } elseif ($data['role'] === 'plp') {
                Plp::create([
                    'nip' => trim($data['nip']),
                    'id_user' => $idUser,
                    'lab' => $labDefault,
                ]);
            } elseif ($data['role'] === 'teknisi') {
                Teknisi::create([
                    'nip' => trim($data['nip']),
                    'id_user' => $idUser,
                    'lab' => $labDefault,
                ]);
            } elseif ($data['role'] === 'mahasiswa') {
                Mahasiswa::create([
                    'nim' => trim($data['nim']),
                    'id_user' => $idUser,
                    'prodi' => trim($data['prodi']),
                    'kelas' => trim($data['kelas']),
                ]);
            }
        });

        return redirect()
            ->route('admin.users')
            ->with('ok', "Akun {$data['nama']} ({$data['role']}) berhasil ditambahkan.");
    }

    /**
     * Mutasi jabatan dosen (Dosen Biasa <-> Kalab <-> Kajur) + sinkronisasi tabel `kalab`.
     */
    public function mutasiJabatan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nip' => ['required', 'exists:dosen,nip'],
            'id_jabatan' => ['required', 'exists:jabatan,id_jabatan'],
        ]);

        $dosen = Dosen::with(['user', 'jabatan'])->findOrFail($data['nip']);
        $jabatanBaru = Jabatan::findOrFail($data['id_jabatan']);

        DB::transaction(function () use ($dosen, $data) {
            // Jika mengangkat Kalab (JAB-02) atau Kajur (JAB-03) baru, turunkan pejabat lama ke Dosen Biasa (JAB-01)
            if (in_array($data['id_jabatan'], ['JAB-02', 'JAB-03'], true)) {
                $pejabatLama = Dosen::where('id_jabatan', $data['id_jabatan'])
                    ->where('nip', '!=', $dosen->nip)
                    ->get();

                foreach ($pejabatLama as $lama) {
                    $lama->update(['id_jabatan' => 'JAB-01']);

                    // Hapus dari tabel `kalab` hanya jika belum pernah dipakai di `pengajuan_plp` (FK RESTRICT)
                    if ($data['id_jabatan'] === 'JAB-02' && ! PengajuanPlp::where('nip_kalab', $lama->nip)->exists()) {
                        Kalab::where('nip', $lama->nip)->delete();
                    }
                }
            }

            $dosen->update(['id_jabatan' => $data['id_jabatan']]);

            // Sinkronisasi tabel `kalab` sesuai PDM
            if ($data['id_jabatan'] === 'JAB-02') {
                Kalab::firstOrCreate(['nip' => $dosen->nip]);
            } elseif (! PengajuanPlp::where('nip_kalab', $dosen->nip)->exists()) {
                Kalab::where('nip', $dosen->nip)->delete();
            }
        });

        return redirect()
            ->route('admin.users')
            ->with('ok', "Jabatan {$dosen->user->nama} berhasil dimutasi menjadi {$jabatanBaru->nama_jabatan}.");
    }
    /**
     * Halaman Master Mata Kuliah & Pemetaan Dosen Pengampu (`master_matkul` + `dosen_matkul`).
     */
    public function matkul(): View
    {
        $matkuls = MasterMatkul::with(['dosens.user', 'koordinator.user'])
            ->orderBy('kode')
            ->get();

        $dosens = Dosen::with(['user', 'jabatan'])
            ->orderBy('nip')
            ->get();

        return view('admin.matkul', [
            'title' => 'Master Mata Kuliah & Dosen Pengampu',
            'activeKey' => 'admin_matkul',
            'matkuls' => $matkuls,
            'dosens' => $dosens,
        ]);
    }

    /**
     * Tambah mata kuliah baru + opsional langsung assign dosen pengampu.
     */
    public function storeMatkul(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:master_matkul,kode'],
            'nama' => ['required', 'string', 'max:150'],
            'prodi' => ['required', 'string', 'max:100'],
            'semester' => ['required', 'integer', 'min:1', 'max:8'],
            'jobsheet' => ['nullable', 'string', 'max:255'],
            'nip_koordinator' => ['nullable', 'exists:dosen,nip'],
            'dosen_nips' => ['nullable', 'array'],
            'dosen_nips.*' => ['exists:dosen,nip'],
        ]);

        DB::transaction(function () use ($data) {
            $nipKoor = filled($data['nip_koordinator'] ?? null) ? trim($data['nip_koordinator']) : null;

            $matkul = MasterMatkul::create([
                'kode' => strtoupper(trim($data['kode'])),
                'nama' => trim($data['nama']),
                'prodi' => trim($data['prodi']),
                'semester' => (int) $data['semester'],
                'lab' => UiHelper::DEFAULT_LAB,
                'jobsheet' => $data['jobsheet'] ? trim($data['jobsheet']) : null,
                'nip_koordinator' => $nipKoor,
            ]);

            $nips = $data['dosen_nips'] ?? [];
            if ($nipKoor && ! in_array($nipKoor, $nips, true)) {
                $nips[] = $nipKoor;
            }
            if (! empty($nips)) {
                $matkul->dosens()->sync($nips);
            }
        });

        return redirect()
            ->route('admin.matkul')
            ->with('ok', "Mata kuliah {$data['nama']} ({$data['kode']}) berhasil ditambahkan.");
    }

    /**
     * Atur / perbarui Koordinator MK (`master_matkul.nip_koordinator`) & dosen pengampu (`dosen_matkul`).
     */
    public function syncDosenMatkul(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode_matkul' => ['required', 'exists:master_matkul,kode'],
            'nip_koordinator' => ['nullable', 'exists:dosen,nip'],
            'dosen_nips' => ['nullable', 'array'],
            'dosen_nips.*' => ['exists:dosen,nip'],
        ]);

        $matkul = MasterMatkul::findOrFail($data['kode_matkul']);
        $nipKoor = filled($data['nip_koordinator'] ?? null) ? trim($data['nip_koordinator']) : null;
        $nips = $data['dosen_nips'] ?? [];

        if ($nipKoor && ! in_array($nipKoor, $nips, true)) {
            $nips[] = $nipKoor;
        }

        DB::transaction(function () use ($matkul, $nipKoor, $nips) {
            $matkul->update(['nip_koordinator' => $nipKoor]);
            $matkul->dosens()->sync($nips);
        });

        return redirect()
            ->route('admin.matkul')
            ->with('ok', "Koordinator MK & dosen pengampu untuk {$matkul->nama} berhasil diperbarui.");
    }

    /**
     * Hapus mata kuliah (dicek dulu agar tidak melanggar FK `pengajuan_dosen`).
     */
    public function destroyMatkul(string $kode): RedirectResponse
    {
        $matkul = MasterMatkul::findOrFail($kode);

        if ($matkul->pengajuanDosens()->exists()) {
            return redirect()
                ->route('admin.matkul')
                ->with('bad', "Mata kuliah {$matkul->nama} tidak dapat dihapus karena sudah dipakai pada data pengajuan dosen.");
        }

        DB::transaction(function () use ($matkul) {
            $matkul->dosens()->detach();
            $matkul->delete();
        });

        return redirect()
            ->route('admin.matkul')
            ->with('ok', "Mata kuliah {$matkul->nama} berhasil dihapus.");
    }

    /**
     * Halaman Master Kategori Barang (`kategori_barang`).
     */
    public function kategori(): View
    {
        $kategoris = KategoriBarang::withCount('barangs')
            ->orderBy('kode_kategori')
            ->get();

        return view('admin.kategori', [
            'title' => 'Master Kategori Barang',
            'activeKey' => 'admin_kategori',
            'kategoris' => $kategoris,
        ]);
    }

    /**
     * Tambah kategori barang baru.
     */
    public function storeKategori(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode_kategori' => ['required', 'string', 'max:10', 'unique:kategori_barang,kode_kategori'],
            'nama_kategori' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string'],
        ]);

        KategoriBarang::create([
            'kode_kategori' => strtoupper(trim($data['kode_kategori'])),
            'nama_kategori' => trim($data['nama_kategori']),
            'deskripsi' => $data['deskripsi'] ? trim($data['deskripsi']) : null,
        ]);

        return redirect()
            ->route('admin.kategori')
            ->with('ok', "Kategori {$data['nama_kategori']} berhasil ditambahkan.");
    }

    /**
     * Hapus kategori barang (dicek dulu agar tidak melanggar FK `barang`).
     */
    public function destroyKategori(string $kode): RedirectResponse
    {
        $kategori = KategoriBarang::findOrFail($kode);

        if ($kategori->barangs()->exists()) {
            return redirect()
                ->route('admin.kategori')
                ->with('bad', "Kategori {$kategori->nama_kategori} tidak dapat dihapus karena masih digunakan oleh data barang.");
        }

        $kategori->delete();

        return redirect()
            ->route('admin.kategori')
            ->with('ok', "Kategori {$kategori->nama_kategori} berhasil dihapus.");
    }
    // =========================================================================
    // IMPORT & EXPORT EXCEL (PENGGUNA / MAHASISWA, MATA KULIAH, KATEGORI)
    // =========================================================================

    public function templateMahasiswa(AdminExcelService $excel): BinaryFileResponse
    {
        $path = $excel->buildTemplateMahasiswa();

        return response()
            ->download($path, 'template_import_mahasiswa.xlsx')
            ->deleteFileAfterSend(true);
    }

    public function templateUsers(AdminExcelService $excel): BinaryFileResponse
    {
        $path = $excel->buildTemplateSemuaPengguna();

        return response()
            ->download($path, 'template_import_semua_pengguna.xlsx')
            ->deleteFileAfterSend(true);
    }

    public function exportUsers(AdminExcelService $excel): BinaryFileResponse
    {
        $path = $excel->buildExportUsers();

        return response()
            ->download($path, 'data_pengguna_' . now()->format('Y-m-d') . '.xlsx')
            ->deleteFileAfterSend(true);
    }

    public function importUsers(Request $request, AdminExcelService $excel): RedirectResponse
    {
        $request->validate([
            'file_excel' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
        ], [
            'file_excel.required' => 'Pilih file Excel (.xlsx) terlebih dahulu sebelum mengimpor.',
            'file_excel.mimes' => 'Format file harus .xlsx atau .csv.',
        ]);

        $file = $request->file('file_excel');
        $result = $excel->importUsers($file->getRealPath(), $file->getClientOriginalExtension());

        return $this->redirectImportResult('admin.users', 'pengguna', $result);
    }

    public function templateMatkul(AdminExcelService $excel): BinaryFileResponse
    {
        $path = $excel->buildTemplateMatkul();

        return response()
            ->download($path, 'template_import_matkul.xlsx')
            ->deleteFileAfterSend(true);
    }

    public function exportMatkul(AdminExcelService $excel): BinaryFileResponse
    {
        $path = $excel->buildExportMatkul();

        return response()
            ->download($path, 'data_matkul_' . now()->format('Y-m-d') . '.xlsx')
            ->deleteFileAfterSend(true);
    }

    public function importMatkul(Request $request, AdminExcelService $excel): RedirectResponse
    {
        $request->validate([
            'file_excel' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
        ], [
            'file_excel.required' => 'Pilih file Excel (.xlsx) terlebih dahulu.',
            'file_excel.mimes' => 'Format file harus .xlsx atau .csv.',
        ]);

        $file = $request->file('file_excel');
        $result = $excel->importMatkul($file->getRealPath(), $file->getClientOriginalExtension());

        return $this->redirectImportResult('admin.matkul', 'mata kuliah', $result);
    }

    public function templateKategori(AdminExcelService $excel): BinaryFileResponse
    {
        $path = $excel->buildTemplateKategori();

        return response()
            ->download($path, 'template_import_kategori_barang.xlsx')
            ->deleteFileAfterSend(true);
    }

    public function exportKategori(AdminExcelService $excel): BinaryFileResponse
    {
        $path = $excel->buildExportKategori();

        return response()
            ->download($path, 'data_kategori_barang_' . now()->format('Y-m-d') . '.xlsx')
            ->deleteFileAfterSend(true);
    }

    public function importKategori(Request $request, AdminExcelService $excel): RedirectResponse
    {
        $request->validate([
            'file_excel' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
        ], [
            'file_excel.required' => 'Pilih file Excel (.xlsx) terlebih dahulu.',
            'file_excel.mimes' => 'Format file harus .xlsx atau .csv.',
        ]);

        $file = $request->file('file_excel');
        $result = $excel->importKategori($file->getRealPath(), $file->getClientOriginalExtension());

        return $this->redirectImportResult('admin.kategori', 'kategori barang', $result);
    }

    /**
     * Format pesan hasil import Excel agar Admin tahu jumlah berhasil & baris yang dilewati.
     *
     * @param  array{inserted: int, skipped: int, errors: array<int, string>}  $result
     */
    private function redirectImportResult(string $routeName, string $label, array $result): RedirectResponse
    {
        $inserted = $result['inserted'];
        $skipped = $result['skipped'];
        $errors = $result['errors'];

        if ($inserted === 0 && ! empty($errors)) {
            $ringkas = implode(' | ', array_slice($errors, 0, 3));
            return redirect()
                ->route($routeName)
                ->with('bad', "Gagal mengimpor {$label}. {$ringkas}");
        }

        if ($inserted === 0) {
            return redirect()
                ->route($routeName)
                ->with('warn', "Tidak ada baris data {$label} yang ditemukan di file Excel.");
        }

        $msg = "Berhasil mengimpor {$inserted} data {$label} dari Excel.";
        if ($skipped > 0) {
            $detail = implode(' | ', array_slice($errors, 0, 3));
            $msg .= " ({$skipped} baris dilewati: {$detail})";
        }

        return redirect()
            ->route($routeName)
            ->with($skipped > 0 ? 'warn' : 'ok', $msg);
    }

    /**
     * Membuat ID user otomatis berformat USR-001, USR-002, dst.
     */
    private function generateNextUserId(): string
    {
        $max = 0;
        foreach (User::pluck('id_user') as $id) {
            if (preg_match('/(\d+)$/', (string) $id, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }

        return 'USR-' . str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
    }
}