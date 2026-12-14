@extends('layouts.app')

@section('content')
    {{-- IMPORT & EXPORT EXCEL KATEGORI BARANG --}}
    <div class="box" style="background:var(--theme-soft);border-color:var(--theme-border)">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:14px">
            <div style="max-width:540px">
                <h3 style="margin:0 0 4px">Import &amp; Export Kategori Barang via Excel (.xlsx)</h3>
                <p class="muted" style="font-size:13px;margin:0 0 12px">
                    Unduh template Excel kategori barang, isi daftar kategori baru, lalu unggah untuk menyimpannya sekaligus.
                </p>
                <div style="display:flex;gap:8px;flex-wrap:wrap">
                    <a class="btn sec" href="{{ route('admin.kategori.template') }}">Download Template Kategori (.xlsx)</a>
                    <a class="btn sec" href="{{ route('admin.kategori.export') }}">Export Data Kategori (.xlsx)</a>
                </div>
            </div>
            <form method="post" action="{{ route('admin.kategori.import') }}" enctype="multipart/form-data"
                  style="display:flex;align-items:flex-end;gap:10px;flex-wrap:wrap;background:#FFFFFF;padding:12px 14px;border:1px solid var(--theme-border);border-radius:12px">
                @csrf
                <div>
                    <label for="file_excel_kat" style="margin-bottom:4px">Unggah File Excel (.xlsx / .csv) *</label>
                    <input id="file_excel_kat" name="file_excel" type="file" accept=".xlsx,.csv" required
                           style="margin:0;padding:6px 8px;border:1px solid #CBD5E1;border-radius:8px;background:#F8FAFC;font-size:13px">
                </div>
                <button class="btn" type="submit">Import Excel</button>
            </form>
        </div>
    </div>

    <div class="grid2">
        {{-- FORM TAMBAH KATEGORI BARANG --}}
        <div class="box form">
            <h3>Tambah Kategori Barang Baru</h3>
            <p class="muted" style="font-size:12.5px;margin:0 0 12px">
                Tambahkan kategori untuk mengelompokkan jenis bahan habis pakai agar pencarian dan pengelolaan stok laboratorium lebih rapi.
            </p>
            <form method="post" action="{{ route('admin.kategori.store') }}">
                @csrf
                <div class="grid2">
                    <div>
                        <label for="kat_kode">Kode Kategori (maks. 10 karakter) *</label>
                        <input id="kat_kode" name="kode_kategori" value="{{ old('kode_kategori') }}" maxlength="10" placeholder="mis. KAT-LAS" required>
                    </div>
                    <div>
                        <label for="kat_nama">Nama Kategori *</label>
                        <input id="kat_nama" name="nama_kategori" value="{{ old('nama_kategori') }}" placeholder="mis. Bahan Pengelasan" required>
                    </div>
                </div>

                <label for="kat_desk">Deskripsi (Opsional)</label>
                <textarea id="kat_desk" name="deskripsi" rows="3" placeholder="Keterangan singkat jenis bahan dalam kategori ini">{{ old('deskripsi') }}</textarea>

                <button class="btn" type="submit">+ Tambah Kategori</button>
            </form>
        </div>

        {{-- TABEL DAFTAR KATEGORI --}}
        <div class="box">
            <h3>Daftar Kategori Barang ({{ $kategoris->count() }} Kategori)</h3>
            <div class="tablewrap">
                <table>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Kategori &amp; Deskripsi</th>
                        <th>Jumlah Barang</th>
                        <th>Aksi</th>
                    </tr>
                    @forelse($kategoris as $kat)
                        <tr>
                            <td><strong>{{ $kat->kode_kategori }}</strong></td>
                            <td>
                                <strong>{{ $kat->nama_kategori }}</strong>
                                @if($kat->deskripsi)
                                    <br><small class="muted">{{ $kat->deskripsi }}</small>
                                @endif
                            </td>
                            <td><span class="chip ok">{{ $kat->barangs_count }} barang</span></td>
                            <td>
                                <form method="post" action="{{ route('admin.kategori.destroy', $kat->kode_kategori) }}"
                                      onsubmit="return confirm('Hapus kategori {{ $kat->nama_kategori }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn sec" type="submit" style="padding:6px 12px;font-size:12px">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="muted">Belum ada kategori barang.</td></tr>
                    @endforelse
                </table>
            </div>
        </div>
    </div>
@endsection