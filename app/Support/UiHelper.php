<?php

namespace App\Support;

use App\Models\Barang;
use App\Models\PengajuanDosen;
use App\Models\PengajuanPlp;
use App\Models\PermintaanMhs;
use App\Models\StockOpname;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class UiHelper
{
    public const APP_NAME = 'Inventaris Bahan Habis Pakai';
    public const DEFAULT_LAB = 'Lab Fabrikasi';

    /**
     * Rumus Pengadaan 2 Semester sesuai Notulensi:
     * Jumlah Pengajuan = ceil((Total Permintaan - Sisa Stok) + Stok Minimum + Toleransi Gagal Potong)
     */
    public static function kebutuhan(int $mhs, float $perMhs, float $tolPersen, int $stok, int $min = 0): array
    {
        $totalPermintaan = $mhs * $perMhs;
        $gagalPotong = $totalPermintaan * ($tolPersen / 100);
        $kebutuhanKotor = (int) ceil(round($totalPermintaan + $gagalPotong, 6));
        $pengajuan = (int) ceil(round(max(0, ($totalPermintaan - $stok) + $min + $gagalPotong), 6));

        return [$kebutuhanKotor, $pengajuan, (int) $totalPermintaan, (int) ceil(round($gagalPotong, 6))];
    }

    /**
     * Konfigurasi tema warna sidebar & header per role/jabatan (sama persis dengan program sebelumnya).
     */
    public static function roleThemeMeta(string $roleKey, string $activeKey = '', string $jabKey = ''): array
    {
        if ($roleKey === 'dosen') {
            if ($jabKey === 'kalab') {
                return [
                    'theme' => '#4E2A7F',
                    'box' => '#5E3891',
                    'soft' => '#EFEAF6',
                    'border' => '#DCD0EC',
                    'role_short' => 'Dosen · Jabatan: Kalab',
                    'modul' => 'Modul: Approval Pengajuan & Permintaan',
                ];
            }

            if ($jabKey === 'kajur') {
                return [
                    'theme' => '#2D3A4A',
                    'box' => '#3B4A5C',
                    'soft' => '#EBEEF2',
                    'border' => '#D5DCE4',
                    'role_short' => 'Dosen · Jabatan: Kajur',
                    'modul' => $activeKey === 'approval_kajur'
                        ? 'Modul: Keputusan Final Pengadaan'
                        : 'Modul: Monitoring & Approval Jurusan',
                ];
            }

            if ($jabKey === 'koor') {
                return [
                    'theme' => '#0D4F8B',
                    'box' => '#1B62A3',
                    'soft' => '#EBF3FA',
                    'border' => '#CCE0F5',
                    'role_short' => 'Dosen · Koordinator MK',
                    'modul' => $activeKey === 'usulan_koor'
                        ? 'Modul: Usulan Bahan & RPS 2 Semester'
                        : 'Modul: Pemenuhan Kebutuhan Praktikum MK',
                ];
            }

            return [
                'theme' => '#1A44A7',
                'box' => '#2753BA',
                'soft' => '#EBF0FA',
                'border' => '#D0DCF5',
                'role_short' => 'Dosen Pengampu',
                'modul' => 'Modul: Permintaan & Usulan 2 Semester',
            ];
        }

        $themes = [
            'admin' => [
                'theme' => '#165B33',
                'box' => '#226B40',
                'soft' => '#E9F3EC',
                'border' => '#D2E5D8',
                'role_short' => 'Administrator',
                'modul' => 'Modul: Master Data & Hak Akses',
            ],
            'teknisi' => [
                'theme' => '#165B33',
                'box' => '#226B40',
                'soft' => '#E9F3EC',
                'border' => '#D2E5D8',
                'role_short' => 'Teknisi Lab',
                'modul' => in_array($activeKey, ['masuk', 'keluar', 'tinjau'], true)
                    ? 'Modul: Logistik & Pelayanan Lab'
                    : 'Modul: Bahan Habis Pakai',
            ],
            'plp' => [
                'theme' => '#0F5C5C',
                'box' => '#1B6B6B',
                'soft' => '#E6F2F2',
                'border' => '#CCE3E3',
                'role_short' => 'PLP Laboratorium',
                'modul' => $activeKey === 'cek_barang'
                    ? 'Modul: Verifikasi & Opname'
                    : (in_array($activeKey, ['pengajuan', 'pembelian'], true)
                        ? 'Modul: Pengajuan Pengadaan 2 Smt'
                        : 'Modul: Permintaan & Stok Lab'),
            ],
            'mahasiswa' => [
                'theme' => '#1A44A7',
                'box' => '#2753BA',
                'soft' => '#EBF0FA',
                'border' => '#D0DCF5',
                'role_short' => 'Mahasiswa (Individu)',
                'modul' => 'Modul: Pengambilan Praktikum Individu',
            ],
        ];

        return $themes[$roleKey] ?? $themes['admin'];
    }

    /**
     * Daftar grup menu sidebar beserta nama route Laravel masing-masing.
     */
    public static function menuGroups(string $roleKey, string $jabKey = ''): array
    {
        if ($roleKey === 'admin') {
            return [
                'MASTER DATA & AKUN' => [
                    'admin_dashboard' => ['label' => 'Dashboard Admin', 'route' => 'admin.dashboard'],
                    'admin_users' => ['label' => 'Pengguna & Mutasi Jabatan', 'route' => 'admin.users'],
                    'admin_matkul' => ['label' => 'Master Matkul & Pengampu', 'route' => 'admin.matkul'],
                    'admin_kategori' => ['label' => 'Kategori Barang', 'route' => 'admin.kategori'],
                ],
            ];
        }

        if ($roleKey === 'dosen') {
            if ($jabKey === 'kalab') {
                return [
                    'JABATAN: KEPALA LAB' => [
                        'approval_kalab' => ['label' => 'Approval Pengajuan PLP', 'route' => 'kalab.approval'],
                        'monitoring_kalab' => ['label' => 'Monitoring Pengajuan', 'route' => 'kalab.monitoring'],
                        'peringatan_kalab' => ['label' => 'Peringatan Stok Lab', 'route' => 'kalab.peringatan'],
                    ],
                    'PERAN DOSEN PENGAMPU' => [
                        'pengajuan_dosen' => ['label' => 'Permintaan & Usulan Bahan', 'route' => 'dosen.pengajuan'],
                    ],
                ];
            }

            if ($jabKey === 'kajur') {
                return [
                    'JABATAN: KETUA JURUSAN' => [
                        'dashboard_kajur' => ['label' => 'Dashboard Monitoring', 'route' => 'kajur.dashboard'],
                        'approval_kajur' => ['label' => 'Approval Final Pengadaan', 'route' => 'kajur.approval'],
                        'stok_kajur' => ['label' => 'Stok Bahan Lab', 'route' => 'kajur.stok'],
                        'rekap_kajur' => ['label' => 'Rekap Pengajuan & Beli', 'route' => 'kajur.rekap'],
                    ],
                    'PERAN DOSEN PENGAMPU' => [
                        'pengajuan_dosen' => ['label' => 'Permintaan & Usulan Bahan', 'route' => 'dosen.pengajuan'],
                    ],
                ];
            }

            if ($jabKey === 'koor') {
                return [
                    'KOORDINATOR MK' => [
                        'dashboard_koor' => ['label' => 'Dashboard Pemenuhan MK', 'route' => 'koor.dashboard'],
                        'usulan_koor' => ['label' => 'Usulan RPS (2 Smt)', 'route' => 'koor.usulan'],
                    ],
                    'PERAN DOSEN PENGAMPU' => [
                        'pengajuan_dosen' => ['label' => 'Permintaan & Usulan Bahan', 'route' => 'dosen.pengajuan'],
                    ],
                ];
            }

            return [
                'DOSEN PENGAMPU' => [
                    'pengajuan_dosen' => ['label' => 'Permintaan & Usulan Bahan', 'route' => 'dosen.pengajuan'],
                ],
            ];
        }

        if ($roleKey === 'plp') {
            return [
                'PERMINTAAN & PENGAJUAN' => [
                    'plp_dashboard' => ['label' => 'Dashboard PLP', 'route' => 'plp.dashboard'],
                    'plp_tinjau' => ['label' => 'Tinjau Pengajuan Dosen', 'route' => 'plp.tinjau'],
                    'plp_pengajuan' => ['label' => 'Pengajuan Pengadaan 2 Smt', 'route' => 'plp.pengajuan'],
                    'plp_pembelian' => ['label' => 'Pembelian / Pengadaan', 'route' => 'plp.pembelian'],
                    'plp_rekap' => ['label' => 'Rekap Pengajuan & Beli', 'route' => 'plp.rekap'],
                    'plp_laporan' => ['label' => 'Laporan Pengadaan', 'route' => 'plp.laporan'],
                ],
                'VERIFIKASI & OPNAME' => [
                    'plp_cek_barang' => ['label' => 'Cek Barang & Opname', 'route' => 'plp.cek_barang'],
                ],
                'STOK LABORATORIUM' => [
                    'plp_stok' => ['label' => 'Stok Bahan Lab', 'route' => 'plp.stok'],
                    'plp_rak' => ['label' => 'Area, Lemari & Rak', 'route' => 'plp.rak'],
                    'plp_peringatan' => ['label' => 'Peringatan Stok', 'route' => 'plp.peringatan'],
                ],
            ];
        }

                if ($roleKey === 'mahasiswa') {
            return [
                'PENGAMBILAN PRAKTIKUM' => [
                    'mahasiswa_permintaan' => ['label' => 'Katalog & Permintaan Bahan', 'route' => 'mahasiswa.permintaan'],
                    'mahasiswa_riwayat' => ['label' => 'Riwayat Permintaan', 'route' => 'mahasiswa.riwayat'],
                ],
            ];
        }

        return [];
    }

    /**
     * Badge angka notifikasi di sidebar dari tabel PDM nyata.
     */
    public static function sidebarBadges(?User $user = null): array
    {
        try {
            if (! Schema::hasTable('barang')) {
                return [];
            }

            $lowCount = Barang::whereColumn('stok', '<', 'minimum')->count();
            $waitDosen = PengajuanDosen::where('status', 'menunggu')->count();
            $waitKalab = PengajuanPlp::where('status', 'menunggu')->count();
            $waitKajur = PengajuanPlp::where('status', 'menunggu_kajur')->count();
            $readyBeli = PengajuanPlp::where('status', 'disetujui')
                ->whereRaw('(COALESCE(pesan, 0) + COALESCE(pesan_tambahan, 0)) > 0')
                ->count();
            $waitOpname = StockOpname::where('status', 'menunggu_cek_plp')->count();
            $waitMhs = PermintaanMhs::where('status', 'menunggu')->count();

            return [
                'peringatan_kalab' => $lowCount,
                'plp_peringatan' => $lowCount,
                'plp_tinjau' => $waitDosen,
                'approval_kalab' => $waitKalab,
                'approval_kajur' => $waitKajur,
                'plp_pembelian' => $readyBeli,
                'plp_cek_barang' => $waitOpname,
                'wait_mhs' => $waitMhs,
            ];
        } catch (\Throwable) {
            return [];
        }
    }

    public static function routeUrl(string $routeName): string
    {
        return Route::has($routeName) ? route($routeName) : '#';
    }
}
