@extends('layouts.app')

@section('header_cta')
    <a href="#formPermintaan" class="btn head-cta">+ Buat Permintaan</a>
    <a href="{{ route('mahasiswa.riwayat') }}" class="btn sec head-cta">Riwayat Saya</a>
@endsection

@section('content')
    <p class="sum">
        Lihat ketersediaan bahan praktikum Lab Fabrikasi, lalu ajukan permintaan pengambilan bahan secara individu.
        Permintaan akan ditinjau dan diserahkan oleh Teknisi Lab.
    </p>

    <div class="cards">
        <div>
            <span>Total Jenis Bahan</span>
            <strong>{{ $statistik['total'] }}</strong>
        </div>
        <div>
            <span>Tersedia</span>
            <strong style="color: var(--ok)">{{ $statistik['tersedia'] }}</strong>
        </div>
        <div>
            <span>Menipis</span>
            <strong style="color: var(--warn)">{{ $statistik['menipis'] }}</strong>
        </div>
        <div>
            <span>Habis</span>
            <strong style="color: var(--bad)">{{ $statistik['habis'] }}</strong>
        </div>
    </div>

    <div class="box" id="formPermintaan">
        <h3>Form Permintaan Pengambilan Bahan Praktikum</h3>

        @if ($daftarPengajuan->isEmpty())
            <div class="empty">
                Belum ada praktikum yang bahannya disetujui untuk prodi dan kelas Anda.
                Hubungi dosen pengampu atau PLP jika menurut Anda seharusnya sudah ada.
            </div>
        @else
            <form method="post" action="{{ route('mahasiswa.permintaan.simpan') }}" class="form">
                @csrf

                <label for="pilihPengajuan">Mata Kuliah Praktikum *</label>
                <select id="pilihPengajuan" name="id_pengajuan_dosen" required>
                    <option value="">-- Pilih Mata Kuliah --</option>
                    @foreach ($daftarPengajuan as $p)
                        <option value="{{ $p['id_pengajuan_dosen'] }}"
                                data-kelas="{{ $p['kelas'] }}"
                                data-sub="{{ $p['sub_praktikum'] }}"
                                data-jobsheets="{{ json_encode($p['daftar_jobsheet']) }}"
                                data-jatah="{{ $p['jatah'] }}"
                                data-sisa="{{ $p['sisa'] }}"
                                data-bahan="{{ $p['bahan']->map(fn ($b) => $b['nama'].' ('.$b['satuan'].')')->implode(', ') }}"
                                @selected(old('id_pengajuan_dosen') === $p['id_pengajuan_dosen'])>
                            {{ $p['kode_matkul'] }} — {{ $p['nama_matkul'] }}
                            @if ($p['kelas']) · Kelas {{ $p['kelas'] }} @endif
                            @if ($p['sub_praktikum']) · {{ $p['sub_praktikum'] }} @endif
                        </option>
                    @endforeach
                </select>

                <p class="muted" id="infoPengajuan" style="margin:8px 0 0;display:none"></p>

                <div class="grid2">
                    <div>
                        <label for="inputJumlah">Jumlah Kebutuhan *</label>
                        <input id="inputJumlah" type="number" name="jumlah" step="0.01" min="0.01" required
                               value="{{ old('jumlah') }}" placeholder="Contoh: 2">
                    </div>
                    <div>
                        <label for="inputSub">Jobsheet / Sub Praktikum</label>
                        <select id="inputSub" name="sub_praktikum" data-old="{{ old('sub_praktikum') }}">
                            <option value="">-- Pilih Mata Kuliah Dulu --</option>
                        </select>
                    </div>
                </div>

                <label for="inputKeperluan">Keperluan *</label>
                <textarea id="inputKeperluan" name="keperluan" rows="3" maxlength="500" required
                          placeholder="Jelaskan keperluan pengambilan bahan...">{{ old('keperluan') }}</textarea>

                <button type="submit" class="btn">Kirim Permintaan</button>
            </form>
        @endif
    </div>

    <h2>Katalog Bahan Praktikum ({{ $katalog->count() }})</h2>

    <form method="get" action="{{ route('mahasiswa.permintaan') }}" class="filter">
        <div>
            <label for="filterCari">Cari Bahan</label>
            <input id="filterCari" type="text" name="cari" value="{{ $filter['cari'] }}"
                   placeholder="Kode, nama, ukuran, atau spesifikasi...">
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
            <label for="filterKetersediaan">Ketersediaan</label>
            <select id="filterKetersediaan" name="ketersediaan">
                <option value="">Semua</option>
                <option value="tersedia" @selected($filter['ketersediaan'] === 'tersedia')>Tersedia</option>
                <option value="menipis" @selected($filter['ketersediaan'] === 'menipis')>Menipis</option>
                <option value="habis" @selected($filter['ketersediaan'] === 'habis')>Habis</option>
            </select>
        </div>
        <div style="flex:0 0 auto;display:flex;gap:8px;align-items:center">
            <button type="submit" class="btn">Terapkan</button>
            <a href="{{ route('mahasiswa.permintaan') }}" class="reset">Reset</a>
        </div>
    </form>

    @if ($katalog->isEmpty())
        <div class="empty">Tidak ada bahan yang cocok dengan filter pencarian.</div>
    @else
        <div class="tablewrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama &amp; Spesifikasi</th>
                        <th>Kategori</th>
                        <th>Satuan</th>
                        <th>Ketersediaan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($katalog as $barang)
                        <tr>
                            <td><strong>{{ $barang['kode_barang'] }}</strong></td>
                            <td>
                                <strong>{{ $barang['nama'] }}</strong><br>
                                <small class="muted">{{ $barang['ukuran'] }}</small>
                                @if ($barang['spesifikasi'])
                                    <br><small class="muted">{{ $barang['spesifikasi'] }}</small>
                                @endif
                            </td>
                            <td>{{ $barang['nama_kategori'] }}</td>
                            <td>{{ $barang['satuan'] }}</td>
                            <td>
                                <span class="chip {{ $barang['kelas_chip'] }}">{{ $barang['label_status'] }}</span>
                                <br><small class="muted">Stok: {{ $barang['stok'] }} {{ $barang['satuan'] }}</small>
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
    var pilih = document.getElementById('pilihPengajuan');
    if (!pilih) return;

    var info = document.getElementById('infoPengajuan');
    var jumlah = document.getElementById('inputJumlah');
    var sub = document.getElementById('inputSub');

    function perbarui() {
        var opt = pilih.options[pilih.selectedIndex];
        if (!opt || !opt.value) {
            info.style.display = 'none';
            jumlah.removeAttribute('max');
            return;
        }

        var teks = [];
        if (opt.dataset.bahan) teks.push('Bahan: ' + opt.dataset.bahan + '.');
        if (opt.dataset.sisa !== '') {
            teks.push('Sisa jatah Anda: ' + parseFloat(opt.dataset.sisa) + ' dari ' + parseFloat(opt.dataset.jatah) + '.');
            jumlah.max = opt.dataset.sisa;
        } else {
            teks.push('Tidak ada batas jatah per mahasiswa.');
            jumlah.removeAttribute('max');
        }

        info.textContent = teks.join(' ');
        info.style.display = 'block';

        var daftar = [];
        try {
            daftar = JSON.parse(opt.dataset.jobsheets || '[]');
        } catch (e) {
            daftar = [];
        }

        sub.innerHTML = '';
        if (daftar.length === 0) {
            var kosong = document.createElement('option');
            kosong.value = opt.dataset.sub || '';
            kosong.textContent = opt.dataset.sub || 'Tidak ada jobsheet';
            sub.appendChild(kosong);
        } else {
            var nilaiLama = sub.dataset.old || opt.dataset.sub || daftar[0];
            daftar.forEach(function (nama) {
                var o = document.createElement('option');
                o.value = nama;
                o.textContent = nama;
                if (nama === nilaiLama) o.selected = true;
                sub.appendChild(o);
            });
            sub.dataset.old = '';
        }
    }

    pilih.addEventListener('change', perbarui);
    perbarui();
})();
</script>
@endpush