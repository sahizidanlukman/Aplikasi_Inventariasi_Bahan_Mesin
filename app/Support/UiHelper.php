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
     * Konfigurasi tema POLBAN (Navy & Orange) yang konsisten di seluruh role.
     */
    public static function roleThemeMeta(string $roleKey, string $activeKey = '', string $jabKey = ''): array
    {
        $basePalette = [
            'theme' => '#1B3B82',
            'box' => '#F1F5F9',
            'soft' => '#EFF4FF',
            'border' => '#E2E8F0',
        ];

        if ($roleKey === 'dosen') {
            if ($jabKey === 'kalab') {
                return array_merge($basePalette, [
                    'role_short' => 'Kepala Lab',
                    'modul' => 'Approval & Monitoring Lab',
                ]);
            }

            if ($jabKey === 'kajur') {
                return array_merge($basePalette, [
                    'role_short' => 'Ketua Jurusan',
                    'modul' => $activeKey === 'approval_kajur'
                        ? 'Keputusan Final Pengadaan'
                        : 'Monitoring Jurusan',
                ]);
            }

            if ($jabKey === 'koor') {
                return array_merge($basePalette, [
                    'role_short' => 'Koordinator MK',
                    'modul' => $activeKey === 'usulan_koor'
                        ? 'Usulan Bahan & RPS'
                        : 'Pemenuhan Praktikum MK',
                ]);
            }

            return array_merge($basePalette, [
                'role_short' => 'Dosen Pengampu',
                'modul' => 'Permintaan Bahan Praktikum',
            ]);
        }

        $roles = [
            'admin' => [
                'role_short' => 'Administrator',
                'modul' => 'Master Data & Hak Akses',
            ],
            'teknisi' => [
                'role_short' => 'Teknisi Lab',
                'modul' => in_array($activeKey, ['teknisi_masuk', 'teknisi_keluar', 'teknisi_tinjau', 'masuk', 'keluar', 'tinjau'], true)
                    ? 'Logistik & Pelayanan Lab'
                    : 'Bahan Habis Pakai',
            ],
            'plp' => [
                'role_short' => 'PLP Laboratorium',
                'modul' => $activeKey === 'cek_barang'
                    ? 'Verifikasi & Opname'
                    : (in_array($activeKey, ['pengajuan', 'pembelian'], true)
                        ? 'Pengadaan 2 Semester'
                        : 'Inventarisasi & Stok Lab'),
            ],
            'mahasiswa' => [
                'role_short' => 'Mahasiswa',
                'modul' => 'Pengambilan Bahan Praktikum',
            ],
        ];

        return array_merge($basePalette, $roles[$roleKey] ?? $roles['admin']);
    }

    /**
     * Daftar grup menu sidebar beserta nama route Laravel dan ikon minimalis.
     */
    public static function menuGroups(string $roleKey, string $jabKey = ''): array
    {
        if ($roleKey === 'admin') {
            return [
                'MASTER DATA' => [
                    'admin_dashboard' => ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => 'dashboard'],
                    'admin_users' => ['label' => 'Pengguna & Jabatan', 'route' => 'admin.users', 'icon' => 'users'],
                    'admin_matkul' => ['label' => 'Master Matkul', 'route' => 'admin.matkul', 'icon' => 'book'],
                    'admin_kategori' => ['label' => 'Kategori Barang', 'route' => 'admin.kategori', 'icon' => 'tag'],
                ],
            ];
        }

        if ($roleKey === 'dosen') {
            if ($jabKey === 'kalab') {
                return [
                    'KEPALA LAB' => [
                        'approval_kalab' => ['label' => 'Approval PLP', 'route' => 'kalab.approval', 'icon' => 'check'],
                        'monitoring_kalab' => ['label' => 'Monitoring Pengajuan', 'route' => 'kalab.monitoring', 'icon' => 'clipboard'],
                        'peringatan_kalab' => ['label' => 'Peringatan Stok', 'route' => 'kalab.peringatan', 'icon' => 'alert'],
                    ],
                    'DOSEN PENGAMPU' => [
                        'pengajuan_dosen' => ['label' => 'Permintaan Bahan', 'route' => 'dosen.pengajuan', 'icon' => 'box'],
                    ],
                ];
            }

            if ($jabKey === 'kajur') {
                return [
                    'KETUA JURUSAN' => [
                        'dashboard_kajur' => ['label' => 'Dashboard', 'route' => 'kajur.dashboard', 'icon' => 'dashboard'],
                        'approval_kajur' => ['label' => 'Approval Final', 'route' => 'kajur.approval', 'icon' => 'check'],
                        'stok_kajur' => ['label' => 'Stok Bahan Lab', 'route' => 'kajur.stok', 'icon' => 'box'],
                        'rekap_kajur' => ['label' => 'Rekap Pengadaan', 'route' => 'kajur.rekap', 'icon' => 'file'],
                    ],
                    'DOSEN PENGAMPU' => [
                        'pengajuan_dosen' => ['label' => 'Permintaan Bahan', 'route' => 'dosen.pengajuan', 'icon' => 'clipboard'],
                    ],
                ];
            }

            if ($jabKey === 'koor') {
                return [
                    'KOORDINATOR MK' => [
                        'dashboard_koor' => ['label' => 'Pemenuhan MK', 'route' => 'koor.dashboard', 'icon' => 'dashboard'],
                        'usulan_koor' => ['label' => 'Usulan RPS (2 Smt)', 'route' => 'koor.usulan', 'icon' => 'cart'],
                    ],
                    'DOSEN PENGAMPU' => [
                        'pengajuan_dosen' => ['label' => 'Permintaan Bahan', 'route' => 'dosen.pengajuan', 'icon' => 'clipboard'],
                    ],
                ];
            }

            return [
                'DOSEN PENGAMPU' => [
                    'pengajuan_dosen' => ['label' => 'Permintaan Bahan', 'route' => 'dosen.pengajuan', 'icon' => 'clipboard'],
                ],
            ];
        }

        if ($roleKey === 'plp') {
            return [
                'PENGADAAN' => [
                    'plp_dashboard' => ['label' => 'Dashboard', 'route' => 'plp.dashboard', 'icon' => 'dashboard'],
                    'plp_tinjau' => ['label' => 'Tinjau Dosen', 'route' => 'plp.tinjau', 'icon' => 'clipboard'],
                    'plp_pengajuan' => ['label' => 'Pengajuan 2 Smt', 'route' => 'plp.pengajuan', 'icon' => 'cart'],
                    'plp_pembelian' => ['label' => 'Pembelian', 'route' => 'plp.pembelian', 'icon' => 'package'],
                    'plp_rekap' => ['label' => 'Rekap Pengadaan', 'route' => 'plp.rekap', 'icon' => 'file'],
                    'plp_laporan' => ['label' => 'Laporan', 'route' => 'plp.laporan', 'icon' => 'chart'],
                ],
                'STOK & OPNAME' => [
                    'plp_stok' => ['label' => 'Data Bahan Habis', 'route' => 'plp.stok', 'icon' => 'box'],
                    'plp_rak' => ['label' => 'Area & Rak', 'route' => 'plp.rak', 'icon' => 'layers'],
                    'plp_cek_barang' => ['label' => 'Cek & Opname', 'route' => 'plp.cek_barang', 'icon' => 'check'],
                    'plp_peringatan' => ['label' => 'Peringatan Stok', 'route' => 'plp.peringatan', 'icon' => 'alert'],
                ],
            ];
        }

        if ($roleKey === 'teknisi') {
            return [
                'LOGISTIK & PELAYANAN' => [
                    'teknisi_dashboard' => ['label' => 'Dashboard', 'route' => 'teknisi.dashboard', 'icon' => 'dashboard'],
                    'teknisi_masuk' => ['label' => 'Barang Masuk & Rak', 'route' => 'teknisi.masuk', 'icon' => 'package'],
                    'teknisi_tinjau' => ['label' => 'Tinjau Permintaan Mhs', 'route' => 'teknisi.tinjau', 'icon' => 'clipboard'],
                    'teknisi_keluar' => ['label' => 'Barang Keluar', 'route' => 'teknisi.keluar', 'icon' => 'cart'],
                ],
                'STOK & OPNAME' => [
                    'teknisi_opname' => ['label' => 'Stock Opname', 'route' => 'teknisi.opname', 'icon' => 'check'],
                    'teknisi_stok' => ['label' => 'Stok & Peringatan', 'route' => 'teknisi.stok', 'icon' => 'alert'],
                ],
            ];
        }

        if ($roleKey === 'mahasiswa') {
            return [
                'PRAKTIKUM' => [
                    'mahasiswa_permintaan' => ['label' => 'Permintaan Bahan', 'route' => 'mahasiswa.permintaan', 'icon' => 'box'],
                    'mahasiswa_riwayat' => ['label' => 'Riwayat Saya', 'route' => 'mahasiswa.riwayat', 'icon' => 'clipboard'],
                ],
            ];
        }

        return [];
    }

    /**
     * Inisial 2 huruf untuk avatar pengguna di topbar.
     */
    public static function userInitials(string $name): string
    {
        $clean = preg_replace('/\b(Dr|Ir|Prof|Pak|Bu|Bpk|Ibu)\.?\s+/iu', '', trim($name)) ?? trim($name);
        $clean = explode(',', $clean)[0];
        $parts = preg_split('/\s+/', trim($clean)) ?: [];
        if (count($parts) >= 2) {
            return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
        }

        return mb_strtoupper(mb_substr($parts[0] ?? 'U', 0, 2));
    }

    /**
     * Ikon SVG garis minimalis 18px untuk menu sidebar.
     */
    public static function menuIcon(string $icon): string
    {
        $paths = [
            'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>',
            'box' => '<path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/>',
            'package' => '<path d="M16.5 9.4 7.55 4.24"/><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><polyline points="3.29 7 12 12 20.71 7"/><line x1="12" y1="22" x2="12" y2="12"/>',
            'clipboard' => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M9 12h6"/><path d="M9 16h4"/>',
            'cart' => '<circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>',
            'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
            'chart' => '<path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>',
            'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
            'book' => '<path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>',
            'tag' => '<path d="M12 2H2v10l9.29 9.29c.94.94 2.48.94 3.42 0l6.58-6.58c.94-.94.94-2.48 0-3.42L12 2Z"/><path d="M7 7h.01"/>',
            'check' => '<path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10z"/><path d="m9 12 2 2 4-4"/>',
            'alert' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
            'layers' => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
        ];

        $d = $paths[$icon] ?? $paths['box'];

        return '<svg class="sb-link-icon" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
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
                'teknisi_tinjau' => $waitMhs,
                'teknisi_opname' => $waitOpname,
                'teknisi_stok' => $lowCount,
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
