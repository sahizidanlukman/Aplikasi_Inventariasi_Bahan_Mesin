@extends('layouts.app')

@section('content')
    <div class="box">
        <h3>{{ $title ?? 'Halaman Modul' }}</h3>
        <p class="muted" style="margin:0 0 12px">
            {{ $description ?? 'Kerangka halaman (Tahap 0) sudah siap dengan layout, tema warna role, dan koneksi database 30 tabel PDM.' }}
        </p>
        <p style="margin:0;font-size:13.5px">
            <strong>Penanggung Jawab Branch:</strong>
            <span class="chip ok">{{ $owner ?? 'Tim Pengembang' }}</span>
        </p>
    </div>
@endsection
