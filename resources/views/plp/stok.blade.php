@extends('layouts.app')

@section('header_cta')
    <a href="#formTambahBarang" class="btn head-cta" id="btnBukaTambahBarang">+ Tambah Bahan</a>
    <a href="{{ route('plp.rak') }}" class="btn sec head-cta">Lihat Lokasi Rak</a>
@endsection

@push('styles')
<style>
    .btn-hapus {
        background: #FFFFFF;
        color: var(--bad);
        border: 1px solid #FDA29B;
    }
    .btn-hapus:hover {
        background: var(--bad-bg);
    }
    .btn-sm {
        padding: 6px 12px;
        font-size: 12.5px;
        border-radius: 8px;
    }
    .aksi-grup {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
        align-items: center;
    }
    .aksi-grup form {
        margin: 0;
    }
</style>
@endpush

@section('content')
    <p class="sum">
        Kelola master bahan laboratorium, pantau jumlah stok terkini, batas minimum, dan lokasi penyimpanannya di rak.
    </p>

    <div class="cards">
        <div>
            <span>Total Jenis Bahan</span>
            <strong>{{ $statistikStok['total'] }}</strong>
        </div>
        <div>
            <span>Stok Aman</span>
            <strong style="color: var(--ok)">{{ $statistikStok['aman'] }}</strong>
        </div>
        <div>
            <span>Stok Menipis</span>
            <strong style="color: var(--warn)">{{ $statistikStok['menipis'] }}</strong>
        </div>
        <div>
            <span>Stok Habis</span>
            <strong style="color: var(--bad)">{{ $statistikStok['habis'] }}</strong>
        </div>
    </div>

    <form method="get" action="{{ route('plp.stok') }}" class="filter">
        <div>
            <label for="filterCari">Cari Bahan</label>
            <input id="filterCari" type="text" name="cari" value="{{ $filter['cari'] }}"
                   placeholder="Kode, nama bahan, ukuran, atau spesifikasi...">
        </div>
        <div>
            <label for="filterKategori">Kategori</label>
            <select id="filterKategori" name="kategori">
                <option value="">Semua Kategori</option>
                @foreach ($daftarKategori as $kategori)
                    <option value="{{ $kategori->kode_kategori }}" @selected($filter['kategori'] === $kategori->kode_kategori)>
                        {{ $kategori->nama_kategori }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="filterStatus">Status Stok</label>
            <select id="filterStatus" name="status_stok">
                <option value="">Semua Status</option>
                <option value="aman" @selected($filter['status_stok'] === 'aman')>Stok Aman (&ge; Min)</option>
                <option value="perhatian" @selected($filter['status_stok'] === 'perhatian')>Di Bawah Minimum (&lt; Min)</option>
                <option value="menipis" @selected($filter['status_stok'] === 'menipis')>Menipis (&gt; 0 &amp; &lt; Min)</option>
                <option value="habis" @selected($filter['status_stok'] === 'habis')>Stok Habis (0)</option>
            </select>
        </div>
        <div>
            <label for="filterLab">Laboratorium</label>
            <select id="filterLab" name="lab">
                <option value="">Semua Lab</option>
                @foreach ($daftarLab as $namaLab)
                    <option value="{{ $namaLab }}" @selected($filter['lab'] === $namaLab)>{{ $namaLab }}</option>
                @endforeach
            </select>
        </div>
        <div style="flex:0 0 auto;display:flex;gap:8px;align-items:center">
            <button type="submit" class="btn">Terapkan</button>
            <a href="{{ route('plp.stok') }}" class="reset">Reset</a>
        </div>
    </form>

    <div class="box" id="formTambahBarang">
        <h3>Tambah Bahan Laboratorium Baru</h3>
        <form method="post" action="{{ route('plp.stok.simpan') }}" class="form">
            @csrf
            <input type="hidden" name="_mode" value="tambah">

            <div class="grid3">
                <div>
                    <label for="tambahKode">Kode Barang *</label>
                    <input id="tambahKode" type="text" name="kode_barang" maxlength="20" required
                           value="{{ old('_mode') === 'tambah' ? old('kode_barang') : '' }}"
                           placeholder="Contoh: MPK-0035">
                </div>
                <div>
                    <label for="tambahKategori">Kategori Barang *</label>
                    <select id="tambahKategori" name="kode_kategori" required>
                        <option value="">-- Pilih Kategori --</option>
                        @foreach ($daftarKategori as $kategori)
                            <option value="{{ $kategori->kode_kategori }}"
                                @selected(old('_mode') === 'tambah' && old('kode_kategori') === $kategori->kode_kategori)>
                                {{ $kategori->nama_kategori }} ({{ $kategori->kode_kategori }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="tambahNama">Nama Bahan *</label>
                    <input id="tambahNama" type="text" name="nama" maxlength="150" required
                           value="{{ old('_mode') === 'tambah' ? old('nama') : '' }}"
                           placeholder="Contoh: Besi Hollow 40x40">
                </div>
            </div>

            <div class="grid3">
                <div>
                    <label for="tambahUkuran">Ukuran *</label>
                    <input id="tambahUkuran" type="text" name="ukuran" maxlength="100" required
                           value="{{ old('_mode') === 'tambah' ? old('ukuran') : '' }}"
                           placeholder="Contoh: 40 × 40 mm × 600 cm">
                </div>
                <div>
                    <label for="tambahSatuan">Satuan *</label>
                    <input id="tambahSatuan" type="text" name="satuan" maxlength="30" required
                           value="{{ old('_mode') === 'tambah' ? old('satuan') : '' }}"
                           placeholder="Contoh: cm / lembar / batang / pcs">
                </div>
                <div>
                    <label for="tambahUkuranPcs">Isi per Pcs (opsional)</label>
                    <input id="tambahUkuranPcs" type="number" step="0.01" min="0" name="ukuran_pcs"
                           value="{{ old('_mode') === 'tambah' ? old('ukuran_pcs') : '' }}"
                           placeholder="Contoh: 100">
                </div>
            </div>

            <div class="grid3">
                <div>
                    <label for="tambahStok">Stok Saat Ini *</label>
                    <input id="tambahStok" type="number" min="0" name="stok" required
                           value="{{ old('_mode') === 'tambah' ? old('stok') : '0' }}">
                </div>
                <div>
                    <label for="tambahMinimum">Batas Stok Minimum *</label>
                    <input id="tambahMinimum" type="number" min="0" name="minimum" required
                           value="{{ old('_mode') === 'tambah' ? old('minimum') : '0' }}">
                </div>
                <div>
                    <label for="tambahLab">Laboratorium *</label>
                    <input id="tambahLab" type="text" name="lab" maxlength="100" required
                           value="{{ old('_mode') === 'tambah' ? old('lab') : \App\Support\UiHelper::DEFAULT_LAB }}">
                </div>
            </div>

            <div>
                <label for="tambahSpesifikasi">Spesifikasi / Keterangan Tambahan</label>
                <input id="tambahSpesifikasi" type="text" name="spesifikasi" maxlength="255"
                       value="{{ old('_mode') === 'tambah' ? old('spesifikasi') : '' }}"
                       placeholder="Contoh: Seri 6061, 1 batang = 100 cm">
            </div>

            <button type="submit" class="btn">Simpan Bahan Baru</button>
        </form>
    </div>

    <h2>Daftar Stok Bahan Lab ({{ $daftarBarang->count() }})</h2>

    @if ($daftarBarang->isEmpty())
        <div class="empty">
            Tidak ada bahan laboratorium yang cocok dengan filter pencarian.
        </div>
    @else
        <div class="tablewrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama &amp; Spesifikasi</th>
                        <th>Kategori</th>
                        <th>Stok</th>
                        <th>Minimum</th>
                        <th>Lokasi Rak</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($daftarBarang as $barang)
                        <tr>
                            <td>
                                <strong>{{ $barang['kode_barang'] }}</strong><br>
                                <small class="muted">{{ $barang['lab'] }}</small>
                            </td>
                            <td>
                                <strong>{{ $barang['nama'] }}</strong><br>
                                <small class="muted">{{ $barang['ukuran'] }}</small>
                                @if ($barang['spesifikasi'])
                                    <details style="margin-top:4px">
                                        <summary style="cursor:pointer;font-size:12px;color:var(--theme);font-weight:600">Lihat detail</summary>
                                        <small class="muted">{{ $barang['spesifikasi'] }}</small>
                                    </details>
                                @endif
                            </td>
                            <td>
                                {{ $barang['nama_kategori'] }}<br>
                                <small class="muted">{{ $barang['kode_kategori'] }}</small>
                            </td>
                            <td>
                                <strong>{{ $barang['stok'] }}</strong> {{ $barang['satuan'] }}
                                @if ($barang['ukuran_pcs'] !== null)
                                    <br><small class="muted">1 pcs = {{ rtrim(rtrim((string) $barang['ukuran_pcs'], '0'), '.') }} {{ $barang['satuan'] }}</small>
                                @endif
                            </td>
                            <td>{{ $barang['minimum'] }} {{ $barang['satuan'] }}</td>
                            <td>
                                @if ($barang['lokasi_rak']->isEmpty())
                                    <span class="muted">Belum ditempatkan</span>
                                @else
                                    @foreach ($barang['lokasi_rak'] as $lokasi)
                                        <div style="margin-bottom:3px">
                                            <span class="chip ok">{{ $lokasi->nomor_rak }}</span>
                                            <small class="muted">{{ $lokasi->nama_lemari }} ({{ $lokasi->jumlah_di_rak }})</small>
                                        </div>
                                    @endforeach
                                @endif
                            </td>
                            <td>
                                <span class="chip {{ $barang['kelas_chip'] }}">{{ $barang['label_status'] }}</span>
                            </td>
                            <td>
                                <div class="aksi-grup">
                                    <button type="button"
                                            class="btn sec btn-sm btn-ubah-barang"
                                            data-action="{{ route('plp.stok.perbarui', $barang['kode_barang']) }}"
                                            data-kode="{{ $barang['kode_barang'] }}"
                                            data-kategori="{{ $barang['kode_kategori'] }}"
                                            data-nama="{{ $barang['nama'] }}"
                                            data-ukuran="{{ $barang['ukuran'] }}"
                                            data-spesifikasi="{{ $barang['spesifikasi'] ?? '' }}"
                                            data-satuan="{{ $barang['satuan'] }}"
                                            data-ukuran-pcs="{{ $barang['ukuran_pcs'] ?? '' }}"
                                            data-stok="{{ $barang['stok'] }}"
                                            data-minimum="{{ $barang['minimum'] }}"
                                            data-lab="{{ $barang['lab'] }}">
                                        Ubah
                                    </button>
                                    <form method="post"
                                          action="{{ route('plp.stok.hapus', $barang['kode_barang']) }}"
                                          onsubmit="return confirm('Hapus bahan {{ $barang['kode_barang'] }} ({{ $barang['nama'] }})?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-hapus">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="dsn-modal-backdrop {{ old('_mode') === 'ubah' ? 'open' : '' }}" id="modalUbahBarang" aria-hidden="{{ old('_mode') === 'ubah' ? 'false' : 'true' }}">
        <div class="dsn-modal" role="dialog" aria-modal="true" aria-labelledby="judulModalUbah">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
                <h3 id="judulModalUbah" style="margin:0">Ubah Data Bahan</h3>
                <button type="button" class="btn sec btn-sm" id="btnTutupModalUbah">Tutup</button>
            </div>

            <form method="post"
                  id="formUbahBarang"
                  action="{{ old('_mode') === 'ubah' && old('_kode_ubah') ? route('plp.stok.perbarui', old('_kode_ubah')) : '#' }}"
                  class="form">
                @csrf
                @method('PUT')
                <input type="hidden" name="_mode" value="ubah">
                <input type="hidden" name="_kode_ubah" id="ubahKodeTersembunyi" value="{{ old('_kode_ubah') }}">

                <div class="grid2">
                    <div>
                        <label for="ubahKodeTampil">Kode Barang</label>
                        <input id="ubahKodeTampil" type="text" readonly
                               value="{{ old('_mode') === 'ubah' ? old('_kode_ubah') : '' }}"
                               style="background:#F8FAFC;color:#475467;font-weight:700">
                    </div>
                    <div>
                        <label for="ubahKategori">Kategori *</label>
                        <select id="ubahKategori" name="kode_kategori" required>
                            @foreach ($daftarKategori as $kategori)
                                <option value="{{ $kategori->kode_kategori }}"
                                    @selected(old('_mode') === 'ubah' && old('kode_kategori') === $kategori->kode_kategori)>
                                    {{ $kategori->nama_kategori }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <label for="ubahNama">Nama Bahan *</label>
                <input id="ubahNama" type="text" name="nama" maxlength="150" required
                       value="{{ old('_mode') === 'ubah' ? old('nama') : '' }}">

                <div class="grid2">
                    <div>
                        <label for="ubahUkuran">Ukuran *</label>
                        <input id="ubahUkuran" type="text" name="ukuran" maxlength="100" required
                               value="{{ old('_mode') === 'ubah' ? old('ukuran') : '' }}">
                    </div>
                    <div>
                        <label for="ubahSatuan">Satuan *</label>
                        <input id="ubahSatuan" type="text" name="satuan" maxlength="30" required
                               value="{{ old('_mode') === 'ubah' ? old('satuan') : '' }}">
                    </div>
                </div>

                <div class="grid3">
                    <div>
                        <label for="ubahUkuranPcs">Isi / Pcs</label>
                        <input id="ubahUkuranPcs" type="number" step="0.01" min="0" name="ukuran_pcs"
                               value="{{ old('_mode') === 'ubah' ? old('ukuran_pcs') : '' }}">
                    </div>
                    <div>
                        <label for="ubahStok">Stok *</label>
                        <input id="ubahStok" type="number" min="0" name="stok" required
                               value="{{ old('_mode') === 'ubah' ? old('stok') : '0' }}">
                    </div>
                    <div>
                        <label for="ubahMinimum">Minimum *</label>
                        <input id="ubahMinimum" type="number" min="0" name="minimum" required
                               value="{{ old('_mode') === 'ubah' ? old('minimum') : '0' }}">
                    </div>
                </div>

                <label for="ubahLab">Laboratorium *</label>
                <input id="ubahLab" type="text" name="lab" maxlength="100" required
                       value="{{ old('_mode') === 'ubah' ? old('lab') : \App\Support\UiHelper::DEFAULT_LAB }}">

                <label for="ubahSpesifikasi">Spesifikasi</label>
                <input id="ubahSpesifikasi" type="text" name="spesifikasi" maxlength="255"
                       value="{{ old('_mode') === 'ubah' ? old('spesifikasi') : '' }}">

                <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:6px">
                    <button type="button" class="btn sec" id="btnBatalModalUbah">Batal</button>
                    <button type="submit" class="btn">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const modal = document.getElementById('modalUbahBarang');
    const formUbah = document.getElementById('formUbahBarang');
    const tombolTutup = document.getElementById('btnTutupModalUbah');
    const tombolBatal = document.getElementById('btnBatalModalUbah');

    function bukaModalDariTombol(tombol) {
        formUbah.action = tombol.dataset.action;
        document.getElementById('ubahKodeTersembunyi').value = tombol.dataset.kode;
        document.getElementById('ubahKodeTampil').value = tombol.dataset.kode;
        document.getElementById('ubahKategori').value = tombol.dataset.kategori;
        document.getElementById('ubahNama').value = tombol.dataset.nama;
        document.getElementById('ubahUkuran').value = tombol.dataset.ukuran;
        document.getElementById('ubahSpesifikasi').value = tombol.dataset.spesifikasi || '';
        document.getElementById('ubahSatuan').value = tombol.dataset.satuan;
        document.getElementById('ubahUkuranPcs').value = tombol.dataset.ukuranPcs || '';
        document.getElementById('ubahStok').value = tombol.dataset.stok;
        document.getElementById('ubahMinimum').value = tombol.dataset.minimum;
        document.getElementById('ubahLab').value = tombol.dataset.lab;

        modal.classList.add('open');
        modal.setAttribute('aria-hidden', 'false');
    }

    function tutupModal() {
        modal.classList.remove('open');
        modal.setAttribute('aria-hidden', 'true');
    }

    document.querySelectorAll('.btn-ubah-barang').forEach(function (tombol) {
        tombol.addEventListener('click', function () {
            bukaModalDariTombol(tombol);
        });
    });

    if (tombolTutup) tombolTutup.addEventListener('click', tutupModal);
    if (tombolBatal) tombolBatal.addEventListener('click', tutupModal);
    if (modal) {
        modal.addEventListener('click', function (event) {
            if (event.target === modal) tutupModal();
        });
    }
})();
</script>
@endpush
