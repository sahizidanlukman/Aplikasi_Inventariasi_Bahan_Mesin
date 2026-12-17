<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Pembelian;
use App\Models\PengajuanDosen;
use App\Models\PengajuanPlp;
use App\Models\PermintaanMhs;
use App\Models\StockOpname;
use App\Models\KategoriBarang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;


class KajurController extends Controller
{
    public function dashboard(): View
    {
        $kpi = [
            'total_barang' => Barang::count(),
            'stok_kritis' => Barang::whereColumn('stok', '<', 'minimum')->count(),
            'stok_habis' => Barang::where('stok', '<=', 0)->count(),
            'pengajuan_dosen' => PengajuanDosen::count(),
            'pengajuan_plp_total' => PengajuanPlp::count(),
            'pengajuan_plp_menunggu' => PengajuanPlp::where('status', 'menunggu')->count(),
            'pembelian_total' => Pembelian::count(),
            'permintaan_mhs' => PermintaanMhs::count(),
            'opname_menunggu' => StockOpname::where('status', 'menunggu_cek_plp')->count(),
        ];

        // 5 bahan paling kritis (selisih minimum - stok paling besar)
        $barangKritis = Barang::with('kategori')
            ->whereColumn('stok', '<', 'minimum')
            ->orderByRaw('(minimum - stok) DESC')
            ->limit(5)
            ->get();

        // 5 pengajuan pengadaan PLP terbaru
        $pengajuanTerbaru = PengajuanPlp::with(['plp.user', 'kalab.dosen.user'])
            ->orderByDesc('tanggal_pengajuan')
            ->orderByDesc('id_pengajuan_plp')
            ->limit(5)
            ->get();

        // 5 catatan stock opname terbaru
        $opnameTerbaru = StockOpname::with(['barang', 'teknisi.user'])
            ->orderByDesc('tanggal_opname')
            ->orderByDesc('id_opname')
            ->limit(5)
            ->get();

        return view('kajur.dashboard', [
            'title' => 'Dashboard Monitoring (Kajur)',
            'activeKey' => 'dashboard_kajur',
            'kpi' => $kpi,
            'barangKritis' => $barangKritis,
            'pengajuanTerbaru' => $pengajuanTerbaru,
            'opnameTerbaru' => $opnameTerbaru,
        ]);
    }

     /**
  * Monitoring Stok Bahan Laboratorium (read-only) beserta lokasi Area -> Lemari -> Rak.
  */
 public function stok(Request $request): View
 {
     $q = trim((string) $request->query('q', ''));
     $kategori = trim((string) $request->query('kategori', ''));
     $status = trim((string) $request->query('status', 'semua'));

     if (! in_array($status, ['semua', 'aman', 'menipis', 'habis'], true)) {
         $status = 'semua';
     }

     $query = Barang::with('kategori')
         ->orderByRaw('CASE WHEN stok <= 0 THEN 0 WHEN stok < minimum THEN 1 ELSE 2 END')
         ->orderBy('nama');

     if ($status === 'habis') {
         $query->where('stok', '<=', 0);
     } elseif ($status === 'menipis') {
         $query->where('stok', '>', 0)->whereColumn('stok', '<', 'minimum');
     } elseif ($status === 'aman') {
         $query->whereColumn('stok', '>=', 'minimum');
     }

     if ($kategori !== '') {
         $query->where('kode_kategori', $kategori);
     }

     if ($q !== '') {
         $query->where(function ($sub) use ($q) {
             $sub->where('kode_barang', 'like', "%{$q}%")
                 ->orWhere('nama', 'like', "%{$q}%")
                 ->orWhere('ukuran', 'like', "%{$q}%")
                 ->orWhere('spesifikasi', 'like', "%{$q}%");
         });
     }

     $barangs = $query->get();
     $kategoris = KategoriBarang::orderBy('kode_kategori')->get();

     // Ambil lokasi Area -> Lemari -> Rak dari tabel penempatan_rak sesuai PDM
     $penempatans = DB::table('penempatan_rak as pr')
         ->leftJoin('area as a', 'a.id_area', '=', 'pr.id_area')
         ->leftJoin('lemari as l', function ($join) {
             $join->on('l.id_area', '=', 'pr.id_area')
                 ->on('l.nomor_lemari', '=', 'pr.nomor_lemari');
         })
         ->select(
             'pr.kode_barang',
             'pr.id_area',
             'a.nama_area',
             'pr.nomor_lemari',
             'l.nama_lemari',
             'pr.nomor_rak',
             'pr.jumlah_di_rak'
         )
         ->orderBy('pr.id_area')
         ->orderBy('pr.nomor_lemari')
         ->orderBy('pr.nomor_rak')
         ->get()
         ->groupBy('kode_barang');

     $stats = [
         'total' => Barang::count(),
         'aman' => Barang::whereColumn('stok', '>=', 'minimum')->count(),
         'menipis' => Barang::where('stok', '>', 0)->whereColumn('stok', '<', 'minimum')->count(),
         'habis' => Barang::where('stok', '<=', 0)->count(),
     ];

     return view('kajur.stok', [
         'title' => 'Stok Bahan Laboratorium',
         'activeKey' => 'stok_kajur',
         'q' => $q,
         'kategori' => $kategori,
         'status' => $status,
         'barangs' => $barangs,
         'kategoris' => $kategoris,
         'penempatans' => $penempatans,
         'stats' => $stats,
     ]);
 }
}