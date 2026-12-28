@extends('layouts.app')

@section('header_cta')
    <a href="{{ route('plp.tinjau') }}" class="btn sec head-cta">Tinjau Pengajuan Dosen</a>
    <a href="{{ route('plp.pembelian') }}" class="btn sec head-cta">Pembelian Pengadaan</a>
@endsection

@section('content')
    <p class="sum">
        Hitung pengadaan 2 semester per bahan. Rumus: <code>ceil((Total Beli &minus; Stok Efektif) + Minimum + Toleransi)</code>.
    </p>

    <div class="cards" style="grid-template-columns: repeat(auto-fit, minmax(170px, 1fr))">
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
            <span>Dinyatakan Mencukupi</span>
            <strong style="color: var(--ok)">{{ $statistik['mencukupi'] }}</strong>
        </div>
        <div>
            <span>Ditolak</span>
            <strong style="color: var(--bad)">{{ $statistik['ditolak'] }}</strong>
        </div>
    </div>

    <form method="get" action="{{ route('plp.pengajuan') }}" class="filter">
        <div>
            <label for="pengajuanCari">Cari Bahan</label>
            <input id="pengajuanCari" type="text" name="cari" value="{{ $filter['cari'] ?? '' }}"
                   placeholder="Kode atau nama bahan...">
        </div>
        <div>
            <label for="filterRiwayat">Status Riwayat</label>
            <select id="filterRiwayat" name="status_riwayat">
                <option value="">Semua Riwayat</option>
                <option value="menunggu" @selected(($filter['status_riwayat'] ?? '') === 'menunggu')>Menunggu (Kalab / Kajur)</option>
                <option value="disetujui" @selected(($filter['status_riwayat'] ?? '') === 'disetujui')>Disetujui / Dipesan / Selesai</option>
                <option value="ditolak" @selected(($filter['status_riwayat'] ?? '') === 'ditolak')>Ditolak</option>
                <option value="mencukupi" @selected(($filter['status_riwayat'] ?? '') === 'mencukupi')>Mencukupi</option>
            </select>
        </div>
        <div style="flex:0 0 auto;display:flex;gap:8px;align-items:center">
            <button type="submit" class="btn">Filter</button>
            <a href="{{ route('plp.pengajuan') }}" class="reset">Reset</a>
        </div>
    </form>

    <h2>Kandidat Pengadaan per Bahan ({{ $kandidat->count() }})</h2>

    @if ($kandidat->isEmpty())
        <div class="empty">
            Belum ada usulan dosen (2 semester) yang siap diproses. Konfirmasi usulan dosen di menu Tinjau terlebih dahulu.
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
                            $kode = $item['kode_barang'];
                            $idForm = 'form-ajukan-' . $kode;
                        @endphp
                        <tr>
                            <td>
                                <strong>{{ $item['nama'] }}</strong>
                                @if ($item['is_tambahan'])
                                    <span class="chip warn" style="margin-left:4px">Tambahan</span>
                                @endif
                                <br>
                                <small class="muted">{{ $kode }} &middot; {{ $item['ukuran'] }}</small>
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
                                <label for="min-{{ $kode }}" style="font-size:11.5px;margin:4px 0 2px">Minimum ({{ $item['satuan'] }})</label>
                                <input id="min-{{ $kode }}"
                                       type="number"
                                       name="minimum_baru"
                                       form="{{ $idForm }}"
                                       value="{{ $item['minimum'] }}"
                                       min="0"
                                       step="1"
                                       style="width:88px;padding:5px 8px"
                                       required>
                            </td>
                            <td style="min-width:130px">
                                <div style="display:flex;gap:6px;align-items:center">
                                    <input id="tol-{{ $kode }}"
                                           type="number"
                                           name="toleransi"
                                           form="{{ $idForm }}"
                                           value="{{ $toleransiAwal }}"
                                           min="0"
                                           step="1"
                                           aria-label="Toleransi {{ $item['nama'] }} (jumlah {{ $item['satuan'] }})"
                                           style="width:70px;padding:5px 8px"
                                           required>
                                    <span class="muted">{{ $item['satuan'] }}</span>
                                </div>
                                <small class="muted">tambahan gagal potong</small>
                            </td>
                            <td style="min-width:155px">
                                <label for="harga-{{ $kode }}" style="font-size:11.5px;margin:0 0 2px">
                                    Harga per {{ $item['satuan'] }}
                                </label>
                                <input id="harga-{{ $kode }}"
                                       type="number"
                                       name="harga_satuan"
                                       form="{{ $idForm }}"
                                       value="{{ $item['harga_satuan'] !== null ? (int) $item['harga_satuan'] : '' }}"
                                       min="0"
                                       step="100"
                                       placeholder="Rp..."
                                       style="width:130px;padding:5px 8px"
                                       required>
                            </td>
                            <td style="min-width:140px">
                                <strong id="preview-pesan-{{ $kode }}">{{ $item['pesan_awal'] }}</strong> {{ $item['satuan'] }}
                                <br>
                                <small class="muted" id="preview-total-{{ $kode }}">
                                    @if ($item['total_harga_awal'] !== null && $item['pesan_awal'] > 0)
                                        Rp {{ number_format($item['total_harga_awal'], 0, ',', '.') }}
                                    @else
                                        Total: -
                                    @endif
                                </small>
                            </td>
                            <td style="min-width:210px">
                                <input id="catatan-{{ $kode }}"
                                       type="text"
                                       name="catatan"
                                       form="{{ $idForm }}"
                                       maxlength="500"
                                       placeholder="Catatan (wajib bila Mencukupi padahal perlu beli)"
                                       style="width:100%;padding:5px 8px;margin-bottom:6px">
                                <details>
                                    <summary style="cursor:pointer;font-size:12px;color:var(--theme);font-weight:600">
                                        Lihat detail ({{ $item['rincian_dosen']->count() }} usulan)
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
                            <td style="min-width:150px">
                                <form id="{{ $idForm }}"
                                      method="post"
                                      action="{{ route('plp.pengajuan.simpan') }}"
                                      data-total-beli="{{ $item['total_permintaan_beli'] }}"
                                      data-stok="{{ $item['stok_efektif'] }}"
                                      data-nama="{{ $item['nama'] }}"
                                      data-satuan="{{ $item['satuan'] }}"
                                      style="margin:0;display:flex;flex-direction:column;gap:6px">
                                    @csrf
                                    <input type="hidden" name="kode_barang" value="{{ $kode }}">
                                    <button type="submit"
                                            id="btn-ajukan-{{ $kode }}"
                                            class="btn"
                                            style="padding:7px 12px;font-size:12.5px"
                                            {{ $item['mencukupi'] ? 'disabled' : '' }}>
                                        Ajukan ke Kalab
                                    </button>
                                    <button type="submit"
                                            id="btn-cukup-{{ $kode }}"
                                            class="btn sec"
                                            formaction="{{ route('plp.pengajuan.mencukupi') }}"
                                            formnovalidate
                                            style="padding:7px 12px;font-size:12.5px">
                                        Mencukupi
                                    </button>
                                </form>
                                @if ($item['mencukupi'])
                                    <small class="muted">Hasil hitungan: tidak perlu beli</small>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h2>Riwayat Pengajuan Pengadaan ({{ $riwayat->count() }})</h2>

    @if ($riwayat->isEmpty())
        <div class="empty">Belum ada riwayat pengajuan pengadaan.</div>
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
                                'ditolak', 'ditolak_kalab', 'dibatalkan' => 'bad',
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
                                'dibatalkan' => 'Dibatalkan',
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
                            <td>
                                <span class="chip {{ $chipTahap }}">{{ $labelTahap }}</span>
                                @if ($r['status'] === 'mencukupi' && $r['catatan'])
                                    <br><small class="muted">{{ $r['catatan'] }}</small>
                                @elseif ($r['status'] === 'dibatalkan' && $r['catatan'])
                                    @php
                                        $alasanBatal = preg_match('/\[Dibatalkan PLP:\s*(.+?)\]/', (string) $r['catatan'], $mBatal)
                                            ? $mBatal[1]
                                            : $r['catatan'];
                                    @endphp
                                    <br><small class="muted">Alasan: {{ $alasanBatal }}</small>
                                @endif
                            </td>
                            <td>
                                {{ $r['keputusan_kajur'] ? strtoupper($r['keputusan_kajur']) : '-' }}
                                @if ($r['catatan_kajur'])
                                    <br><small class="muted">{{ $r['catatan_kajur'] }}</small>
                                @endif
                                @if (in_array($r['status'], ['menunggu', 'disetujui'], true))
                                    <details style="margin-top:6px">
                                        <summary style="cursor:pointer;font-size:12px;color:var(--bad);font-weight:700">Batalkan</summary>
                                        <form method="post" action="{{ route('plp.pengajuan.batal', $r['id_pengajuan_plp']) }}" class="inline" style="margin-top:6px"
                                              onsubmit="return confirm('Batalkan pengajuan {{ $r['id_pengajuan_plp'] }}?');">
                                            @csrf
                                            @method('PATCH')
                                            <input type="text" name="alasan" minlength="3" maxlength="500" placeholder="Alasan (mis. salah input)" style="width:170px;padding:5px 8px;font-size:12px" required>
                                            <button type="submit" class="btn sec" style="padding:5px 10px;font-size:12px;color:var(--bad);border-color:#FDA29B">Batalkan</button>
                                        </form>
                                    </details>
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

    document.querySelectorAll('form[id^="form-ajukan-"]').forEach(function (form) {
        const kode = form.id.replace('form-ajukan-', '');
        const totalBeli = parseFloat(form.dataset.totalBeli || '0');
        const stokEfektif = parseFloat(form.dataset.stok || '0');
        const nama = form.dataset.nama || 'bahan ini';
        const satuan = form.dataset.satuan || '';

        const minInput = document.getElementById('min-' + kode);
        const tolInput = document.getElementById('tol-' + kode);
        const hargaInput = document.getElementById('harga-' + kode);
        const catatanInput = document.getElementById('catatan-' + kode);
        const elPesan = document.getElementById('preview-pesan-' + kode);
        const elTotal = document.getElementById('preview-total-' + kode);
        const tombolAjukan = document.getElementById('btn-ajukan-' + kode);
        const tombolCukup = document.getElementById('btn-cukup-' + kode);

        let pesanSekarang = 0;

        function hitung() {
            const minimum = parseInt(minInput.value, 10) || 0;
            const toleransi = parseInt(tolInput.value, 10) || 0;
            const hasil = Math.max(0, (totalBeli - stokEfektif) + minimum + toleransi);
            pesanSekarang = Math.ceil(+hasil.toFixed(6));

            elPesan.textContent = pesanSekarang;

            const harga = parseFloat(hargaInput.value);
            elTotal.textContent = (!isNaN(harga) && pesanSekarang > 0)
                ? formatRupiah(pesanSekarang * harga)
                : 'Total: -';

            tombolAjukan.disabled = pesanSekarang === 0;
        }

        [minInput, tolInput, hargaInput].forEach(function (input) {
            input.addEventListener('input', hitung);
        });

        tombolCukup.addEventListener('click', function (e) {
            if (pesanSekarang > 0 && catatanInput.value.trim() === '') {
                e.preventDefault();
                alert('Hasil hitungan masih perlu beli ' + pesanSekarang + ' ' + satuan
                    + '. Isi catatan alasan jika ' + nama + ' tetap dinyatakan mencukupi.');
                catatanInput.focus();
                return;
            }

            if (!confirm('Nyatakan ' + nama + ' mencukupi? Tidak ada pembelian dan tidak diteruskan ke Kalab.')) {
                e.preventDefault();
            }
        });

        hitung();
    });
})();
</script>
@endpush