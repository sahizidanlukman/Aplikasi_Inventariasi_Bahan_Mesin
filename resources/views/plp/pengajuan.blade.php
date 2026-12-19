@extends('layouts.app')

@section('header_cta')
    <a href="{{ route('plp.tinjau') }}" class="btn sec head-cta">Tinjau Pengajuan Dosen</a>
    <a href="{{ route('plp.pembelian') }}" class="btn sec head-cta">Pembelian Pengadaan</a>
@endsection

@section('content')
    <p class="sum">
        Hitung kebutuhan pengadaan 2 semester per bahan berdasarkan usulan dosen yang sudah dikonfirmasi.
        Rumus: <code>ceil((Total Beli - Stok) + Minimum + Total Beli &times; Toleransi%)</code>.
    </p>

    <div class="cards">
        <div>
            <span>Kandidat Bahan</span>
            <strong>{{ $statistik['kandidat'] }}</strong>
        </div>
        <div>
            <span>Menunggu Persetujuan</span>
            <strong style="color: var(--warn)">{{ $statistik['menunggu'] }}</strong>
        </div>
        <div>
            <span>Disetujui / Selesai</span>
            <strong style="color: var(--ok)">{{ $statistik['disetujui'] }}</strong>
        </div>
        <div>
            <span>Ditolak</span>
            <strong style="color: var(--bad)">{{ $statistik['ditolak'] }}</strong>
        </div>
    </div>

    <h2>Kandidat Pengadaan per Bahan ({{ $kandidat->count() }})</h2>

    @if ($kandidat->isEmpty())
        <div class="empty">
            Belum ada usulan dosen (2 semester) yang siap diajukan. Konfirmasi usulan dosen di menu Tinjau terlebih dahulu.
        </div>
    @else
        <div class="tablewrap">
            <table>
                <thead>
                    <tr>
                        <th>Bahan</th>
                        <th>Total Permintaan</th>
                        <th>Stok &amp; Minimum</th>
                        <th>Toleransi</th>
                        <th>Harga per Satuan Beli</th>
                        <th>Pesan &amp; Total Harga</th>
                        <th>Catatan &amp; Rincian</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($kandidat as $item)
                        @php
                            $idForm = 'form-ajukan-' . $item['kode_barang'];
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $item['nama'] }}</strong>
                                @if ($item['is_tambahan'])
                                    <span class="chip warn" style="margin-left:4px">Tambahan</span>
                                @endif
                                <br>
                                <small class="muted">{{ $item['kode_barang'] }} &middot; {{ $item['ukuran'] }}</small>
                            </td>
                            <td>
                                <strong>{{ $item['total_permintaan_pakai'] }}</strong> {{ $item['satuan_pakai'] }}
                                @if ($item['faktor_konversi'] > 1)
                                    <br>
                                    <small class="muted">
                                        &asymp; {{ rtrim(rtrim(number_format($item['total_permintaan_beli'], 2, '.', ''), '0'), '.') }} {{ $item['satuan'] }}
                                    </small>
                                @endif
                            </td>
                            <td style="min-width:165px">
                                Stok: <strong>{{ $item['stok'] }}</strong> {{ $item['satuan'] }}
                                @if ($item['pesan_berjalan'] > 0)
                                    <br>
                                    <small class="muted">
                                        Sedang dipesan: <strong>{{ $item['pesan_berjalan'] }} {{ $item['satuan'] }}</strong>
                                        ({{ implode(', ', $item['id_pengajuan_berjalan']) }})
                                    </small>
                                @endif
                                <br>
                                <label for="min-{{ $item['kode_barang'] }}" style="font-size:11.5px;margin:4px 0 2px">Minimum ({{ $item['satuan'] }})</label>
                                <input id="min-{{ $item['kode_barang'] }}"
                                       type="number"
                                       name="minimum_baru"
                                       form="{{ $idForm }}"
                                       value="{{ $item['minimum'] }}"
                                       min="0"
                                       class="input-hitung"
                                       data-kode="{{ $item['kode_barang'] }}"
                                       style="width:88px;padding:5px 8px"
                                       required>
                            </td>
                            <td style="min-width:145px">
                                <div style="display:flex;gap:4px;align-items:center">
                                    <input type="number"
                                           name="toleransi"
                                           form="{{ $idForm }}"
                                           value="{{ $toleransiAwal }}"
                                           min="0"
                                           step="0.5"
                                           class="input-hitung"
                                           data-kode="{{ $item['kode_barang'] }}"
                                           aria-label="Toleransi {{ $item['nama'] }}"
                                           style="width:70px;padding:5px 8px"
                                           required>
                                    <select name="tipe_toleransi"
                                            form="{{ $idForm }}"
                                            class="input-hitung"
                                            data-kode="{{ $item['kode_barang'] }}"
                                            style="width:82px;padding:5px 6px">
                                        <option value="persen">%</option>
                                        <option value="satuan">{{ $item['satuan'] }}</option>
                                    </select>
                                </div>
                            </td>
                            <td style="min-width:155px">
                                <label for="harga-{{ $item['kode_barang'] }}" style="font-size:11.5px;margin:0 0 2px">
                                    Harga per {{ $item['satuan'] }}
                                </label>
                                <input id="harga-{{ $item['kode_barang'] }}"
                                       type="number"
                                       name="harga_satuan"
                                       form="{{ $idForm }}"
                                       value="{{ $item['harga_satuan'] !== null ? (int) $item['harga_satuan'] : '' }}"
                                       min="0"
                                       step="100"
                                       placeholder="Rp..."
                                       class="input-hitung"
                                       data-kode="{{ $item['kode_barang'] }}"
                                       style="width:130px;padding:5px 8px"
                                       {{ $item['mencukupi'] ? '' : 'required' }}>
                            </td>
                            <td style="min-width:140px">
                                <strong id="preview-pesan-{{ $item['kode_barang'] }}">{{ $item['pesan_awal'] }}</strong> {{ $item['satuan'] }}
                                <br>
                                <small class="muted" id="preview-total-{{ $item['kode_barang'] }}">
                                    @if ($item['total_harga_awal'] !== null)
                                        Rp {{ number_format($item['total_harga_awal'], 0, ',', '.') }}
                                    @else
                                        Total: -
                                    @endif
                                </small>
                            </td>
                            <td style="min-width:210px">
                                <input type="text"
                                       name="catatan"
                                       form="{{ $idForm }}"
                                       maxlength="500"
                                       placeholder="Catatan tambahan (opsional)"
                                       style="width:100%;padding:5px 8px;margin-bottom:6px">
                                <details>
                                    <summary style="cursor:pointer;font-size:12px;color:var(--theme);font-weight:600">
                                        Rincian {{ $item['rincian_dosen']->count() }} usulan dosen
                                    </summary>
                                    <ul style="margin:6px 0 0;padding-left:16px;font-size:12px">
                                        @foreach ($item['rincian_dosen'] as $r)
                                            <li>
                                                <strong>{{ $r['nama_dosen'] }}</strong> ({{ $r['matkul'] }}, {{ $r['kelas'] }}, {{ $r['jml_mhs'] }} mhs):
                                                {{ $r['jumlah_diminta'] }} {{ $r['satuan_pakai'] }}
                                            </li>
                                        @endforeach
                                    </ul>
                                </details>
                            </td>
                            <td>
                                <form id="{{ $idForm }}"
                                      method="post"
                                      action="{{ route('plp.pengajuan.simpan') }}"
                                      data-total-beli="{{ $item['total_permintaan_beli'] }}"
                                      data-stok="{{ $item['stok_efektif'] }}"
                                      data-satuan="{{ $item['satuan'] }}"
                                      style="margin:0">
                                    @csrf
                                    <input type="hidden" name="kode_barang" value="{{ $item['kode_barang'] }}">
                                    @if ($item['mencukupi'])
                                        <span class="chip ok">Mencukupi</span><br>
                                        <small class="muted">Tidak perlu beli</small>
                                    @else
                                        <button type="submit" class="btn" style="padding:7px 12px;font-size:12.5px">
                                            Ajukan ke Kalab
                                        </button>
                                    @endif
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h2>Riwayat Pengajuan Pengadaan ({{ $riwayat->count() }})</h2>

    @if ($riwayat->isEmpty())
        <div class="empty">Belum ada riwayat pengajuan pengadaan ke Kalab.</div>
    @else
        <div class="tablewrap">
            <table>
                <thead>
                    <tr>
                        <th>ID &amp; Tanggal</th>
                        <th>Bahan</th>
                        <th>Rincian Dosen</th>
                        <th>Stok / Min</th>
                        <th>Pesan</th>
                        <th>Tambahan Kalab</th>
                        <th>Harga &amp; Total</th>
                        <th>Tahap</th>
                        <th>Keputusan Kajur</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($riwayat as $r)
                        @php
                            $chipTahap = match ($r['status']) {
                                'disetujui', 'selesai', 'mencukupi' => 'ok',
                                'ditolak', 'ditolak_kalab' => 'bad',
                                default => 'warn',
                            };
                            $labelTahap = match ($r['status']) {
                                'menunggu' => 'Menunggu Kalab',
                                'menunggu_kajur' => 'Menunggu Kajur',
                                'ditolak_kalab' => 'Ditolak Kalab',
                                'disetujui' => 'Disetujui',
                                'ditolak' => 'Ditolak Kajur',
                                'mencukupi' => 'Mencukupi',
                                'dipesan' => 'Dipesan',
                                'selesai' => 'Selesai',
                                default => strtoupper($r['status']),
                            };
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $r['id_pengajuan_plp'] }}</strong><br>
                                <small class="muted">{{ $r['tanggal_pengajuan'] }}</small>
                            </td>
                            <td>
                                <strong>{{ $r['nama_barang'] }}</strong><br>
                                <small class="muted">{{ $r['kode_barang'] }}</small>
                            </td>
                            <td>
                                @if ($r['rincian_dosen']->isEmpty())
                                    <span class="muted">-</span>
                                @else
                                    <details>
                                        <summary style="cursor:pointer;font-size:12px;color:var(--theme);font-weight:600">
                                            {{ $r['rincian_dosen']->count() }} usulan
                                        </summary>
                                        <ul style="margin:4px 0 0;padding-left:16px;font-size:12px">
                                            @foreach ($r['rincian_dosen'] as $d)
                                                <li>{{ $d['nama_dosen'] }} ({{ $d['matkul'] }}): {{ $d['jumlah_diminta'] }} {{ $d['satuan_pakai'] }}</li>
                                            @endforeach
                                        </ul>
                                    </details>
                                @endif
                            </td>
                            <td>{{ $r['stok_saat_itu'] }} / {{ $r['minimum_baru'] }} {{ $r['satuan'] }}</td>
                            <td><strong>{{ $r['pesan'] }}</strong> {{ $r['satuan'] }}</td>
                            <td>
                                @if ($r['pesan_tambahan'] > 0)
                                    <span class="chip warn">+{{ $r['pesan_tambahan'] }} {{ $r['satuan'] }}</span>
                                @else
                                    <span class="muted">0</span>
                                @endif
                            </td>
                            <td>
                                @if ($r['harga_satuan'] !== null)
                                    Rp {{ number_format($r['harga_satuan'], 0, ',', '.') }}<br>
                                    <small class="muted">Total: Rp {{ number_format($r['total_harga'], 0, ',', '.') }}</small>
                                @else
                                    <span class="muted">-</span>
                                @endif
                            </td>
                            <td><span class="chip {{ $chipTahap }}">{{ $labelTahap }}</span></td>
                            <td>
                                {{ $r['keputusan_kajur'] ? strtoupper($r['keputusan_kajur']) : '-' }}
                                @if ($r['catatan_kajur'])
                                    <br><small class="muted">{{ $r['catatan_kajur'] }}</small>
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
    function formatRupiah(angka) {
        return 'Rp ' + Math.round(angka).toLocaleString('id-ID');
    }

    document.querySelectorAll('.input-hitung').forEach(function (input) {
        const eventName = input.tagName === 'SELECT' ? 'change' : 'input';
        input.addEventListener(eventName, function () {
            const kode = input.dataset.kode;
            const form = document.getElementById('form-ajukan-' + kode);
            if (!form) return;

            const totalBeli = parseFloat(form.dataset.totalBeli || '0');
            const stok = parseInt(form.dataset.stok || '0', 10);
            const minInput = document.getElementById('min-' + kode);
            const tolInput = form.querySelector('input[name="toleransi"]') || document.querySelector('input[name="toleransi"][form="' + form.id + '"]');
            const tipeTolInput = form.querySelector('select[name="tipe_toleransi"]') || document.querySelector('select[name="tipe_toleransi"][form="' + form.id + '"]');
            const hargaInput = document.getElementById('harga-' + kode);

            const minimum = parseInt(minInput ? minInput.value : '0', 10) || 0;
            const toleransi = parseFloat(tolInput ? tolInput.value : '0') || 0;
            const tipeToleransi = tipeTolInput ? tipeTolInput.value : 'persen';
            const harga = parseFloat(hargaInput ? hargaInput.value : '');

            const gagalPotong = tipeToleransi === 'satuan'
                ? toleransi
                : totalBeli * (toleransi / 100);
            const pesan = Math.ceil(Math.max(0, (totalBeli - stok) + minimum + gagalPotong));

            const elPesan = document.getElementById('preview-pesan-' + kode);
            const elTotal = document.getElementById('preview-total-' + kode);
            if (elPesan) elPesan.textContent = pesan;
            if (elTotal) {
                elTotal.textContent = !isNaN(harga) ? formatRupiah(pesan * harga) : 'Total: -';
            }
        });
    });
})();
</script>
@endpush
