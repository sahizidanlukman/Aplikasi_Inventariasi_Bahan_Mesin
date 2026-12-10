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
use App\Support\UiHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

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