@extends('layouts.app')

@section('header_cta')
    <a href="{{ route('plp.tinjau') }}" class="btn sec head-cta">Tinjau Pengajuan Dosen</a>
    <a href="{{ route('plp.pembelian') }}" class="btn sec head-cta">Pembelian</a>
@endsection

@section('content')
    <p class="sum">
        Rekap usulan dosen yang sudah diterima menjadi pengajuan pengadaan ke Kalab. Rumus:
        <code>ceil((Total Permintaan − Sisa Stok) + Stok Minimum + Toleransi Gagal Potong)</code>.
        Toleransi gagal potong diisi PLP untuk tiap bahan.
    </p>

    <div class="cards">
        <div>
            <span>Bahan Siap Diajukan</span>
            <strong style="color: var(--warn)">{{ $statistik['kandidat'] }}</strong>
        </div>
        <div>
            <span>Menunggu Kalab / Kajur</span>
            <strong>{{ $statistik['menunggu'] }}</strong>
        </div>
        <div>
            <span>Disetujui Final (Kajur)</span>
            <strong style="color: var(--ok)">{{ $statistik['disetujui'] }}</strong>
        </div>
        <div>
            <span>Ditolak</span>
            <strong style="color: var(--bad)">{{ $statistik['ditolak'] }}</strong>
        </div>
    </div>

    <h2 style="margin:18px 0 8px;font-size:16px">Bahan yang Siap Diajukan</h2>

    @if ($kandidat->isEmpty())
        <div class="empty">
            Belum ada usulan dosen (jenis usulan 2 semester) yang diterima dan menunggu pengadaan.
        </div>
    @else
        <div class="tablewrap">
            <table>
                <thead>
                    <tr>
                        <th>Bahan</th>
                        <th>Total Permintaan</th>
                        <th>Sisa Stok</th>
                        <th>Minimum</th>
                        <th>Toleransi Gagal Potong (%)</th>
                        <th>Jumlah Pesan</th>
                        <th>Catatan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($kandidat as $k)
                        <tr class="baris-kebutuhan"
                            data-total="{{ $k['total_permintaan'] }}"
                            data-stok="{{ $k['stok'] }}">
                            <td>
                                <strong>{{ $k['nama'] }}</strong><br>
                                <small class="muted">{{ $k['kode_barang'] }} &middot; {{ $k['ukuran'] }}</small><br>
                                <small class="muted">{{ $k['jumlah_pengajuan_dosen'] }} usulan dosen</small>
                            </td>
                            <td>{{ $k['total_permintaan'] }} {{ $k['satuan'] }}</td>
                            <td>{{ $k['stok'] }} {{ $k['satuan'] }}</td>
                            <td>
                                <input type="number" min="0" style="width:88px" class="in-minimum"
                                       name="minimum_baru" value="{{ old('minimum_baru', $k['minimum']) }}"
                                       form="form-{{ $k['kode_barang'] }}" required>
                            </td>
                            <td>
                                <input type="number" min="0" max="100" step="0.1" style="width:88px" class="in-toleransi"
                                       name="toleransi" value="{{ $toleransiAwal }}"
                                       form="form-{{ $k['kode_barang'] }}" required>
                            </td>
                            <td>
                                <strong class="out-pesan">{{ $k['pesan_awal'] }}</strong> {{ $k['satuan'] }}
                            </td>
                            <td>
                                <input type="text" maxlength="500" name="catatan" placeholder="Opsional"
                                       form="form-{{ $k['kode_barang'] }}">
                            </td>
                            <td>
                                <form id="form-{{ $k['kode_barang'] }}" method="post" action="{{ route('plp.pengajuan.simpan') }}"
                                      onsubmit="return confirm('Kirim pengajuan {{ $k['nama'] }} ke Kalab?')">
                                    @csrf
                                    <input type="hidden" name="kode_barang" value="{{ $k['kode_barang'] }}">
                                    <button type="submit" class="btn" style="padding:7px 12px;font-size:12.5px">Ajukan ke Kalab</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h2 style="margin:22px 0 8px;font-size:16px">Riwayat Pengajuan ke Kalab</h2>

    @if ($riwayat->isEmpty())
        <div class="empty">Belum ada pengajuan pengadaan yang dikirim.</div>
    @else
        <div class="tablewrap">
            <table>
                <thead>
                    <tr>
                        <th>ID Pengajuan</th>
                        <th>Tanggal</th>
                        <th>Bahan</th>
                        <th>Stok Saat Itu</th>
                        <th>Minimum Baru</th>
                        <th>Jumlah Pesan</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($riwayat as $r)
                        @php
                            $kelasChip = match ($r->status) {
                                'disetujui', 'dipesan', 'selesai' => 'ok',
                                'ditolak' => 'bad',
                                default => 'warn',
                            };
                            $namaBarang = $r->pengajuanDosens
                                ->flatMap(fn ($pd) => $pd->barangs->pluck('nama'))
                                ->unique()
                                ->implode(', ');
                        @endphp
                        <tr>
                            <td><strong>{{ $r->id_pengajuan_plp }}</strong></td>
                            <td>{{ $r->tanggal_pengajuan }}</td>
                            <td>{{ $namaBarang !== '' ? $namaBarang : '-' }}</td>
                            <td>{{ $r->stok_saat_itu }}</td>
                            <td>{{ $r->minimum_baru }}</td>
                            <td><strong>{{ $r->pesan }}</strong></td>
                            <td>
                                <span class="chip {{ $kelasChip }}">{{ strtoupper(str_replace('_', ' ', $r->status)) }}</span>
                                @if ($r->catatan)
                                    <br><small class="muted">{{ $r->catatan }}</small>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection

@push('scripts')
<script>
(function () {
    // Pratinjau hitungan di browser. Angka final tetap dihitung ulang di server saat dikirim.
    document.querySelectorAll('.baris-kebutuhan').forEach(function (baris) {
        var total = parseFloat(baris.dataset.total) || 0;
        var stok = parseFloat(baris.dataset.stok) || 0;
        var inMin = baris.querySelector('.in-minimum');
        var inTol = baris.querySelector('.in-toleransi');
        var out = baris.querySelector('.out-pesan');

        function hitung() {
            var min = parseFloat(inMin.value) || 0;
            var tol = parseFloat(inTol.value) || 0;
            var gagalPotong = total * (tol / 100);
            var hasil = Math.max(0, (total - stok) + min + gagalPotong);
            out.textContent = Math.ceil(+hasil.toFixed(6));
        }

        inMin.addEventListener('input', hitung);
        inTol.addEventListener('input', hitung);
        hitung();
    });
})();
</script>
@endpush