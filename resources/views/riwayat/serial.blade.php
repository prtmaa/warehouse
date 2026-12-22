@extends('layouts.master')

@section('tittle')
    Riwayat {{ $serial->serial_no }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"> <a href="{{ url('/') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Gudang</li>
    <li class="breadcrumb-item"><a href="{{ route('riwayat.index') }}">Riwayat</a></li>
    <li class="breadcrumb-item active">{{ $serial->serial_no }}</li>
@endsection

@section('content')
    <div class="container-fluid">

        <div class="row">

            <section class="col-lg-12 connectedSortable">

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <h3 class="card-title">
                            {{ $serial->serial_no }}
                            @if ($serial->status === 'in')
                                <span class="badge badge-success ml-1">Di gudang</span>
                            @else
                                <span class="badge badge-danger ml-1">OUT</span>
                            @endif
                        </h3>
                        <div>
                            <a href="{{ route('riwayat.serial', [$serial->id, 'urut' => $terbaru ? null : 'terbaru']) }}"
                                class="btn btn-outline-secondary btn-sm">
                                <i class="fa fa-arrow-down-wide-short"></i>
                                {{ $terbaru ? 'Urut dari yang pertama' : 'Terbaru di atas' }}
                            </a>
                            <a href="{{ route('riwayat.index') }}" class="btn btn-secondary btn-sm">
                                <i class="fa fa-list"></i> Semua riwayat
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-12 col-md-3 mb-2">
                                <small class="text-muted d-block">Item</small>
                                {{ $serial->item->name }}
                            </div>
                            <div class="col-6 col-md-3 mb-2">
                                <small class="text-muted d-block">Posisi sekarang (CS / PID)</small>
                                @if ($serial->status === 'in')
                                    {{ $serial->cs }} / {{ $serial->pid }}
                                @else
                                    <span class="text-muted">sedang OUT</span>
                                @endif
                            </div>
                            <div class="col-6 col-md-2 mb-2">
                                <small class="text-muted d-block">Kode produksi</small>
                                {{ $serial->kode_produksi ?: '-' }}
                            </div>
                            <div class="col-6 col-md-2 mb-2">
                                <small class="text-muted d-block">Karung</small>
                                {{ $serial->karung }}
                            </div>
                            <div class="col-6 col-md-2 mb-2">
                                <small class="text-muted d-block">Jumlah kejadian</small>
                                {{ $baris->count() }}
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Timeline</h3>
                    </div>
                    <div class="card-body table-responsive">
                        <table class="table text-center table-bordered">
                            <thead>
                                <th style="width: 20px;">No</th>
                                <th>Waktu Input</th>
                                <th>Tanggal</th>
                                <th>Kejadian</th>
                                <th>Dari (CS / PID)</th>
                                <th>Ke (CS / PID)</th>
                                <th>Karung</th>
                                <th>Dokumen</th>
                                <th>Oleh</th>
                                <th>Catatan</th>
                            </thead>
                            <tbody>
                                @forelse ($baris as $b)
                                    <tr class="{{ $b['batal'] ? 'text-muted' : '' }}">
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $b['waktu'] }}</td>
                                        <td>{{ $b['tanggal'] }}</td>
                                        <td>{!! $b['aksi'] !!}</td>
                                        <td>{!! $b['dari'] !!}</td>
                                        <td>{!! $b['ke'] !!}</td>
                                        <td>{!! $b['karung'] !!}</td>
                                        <td>{!! $b['dokumen'] !!}</td>
                                        <td>{{ $b['oleh'] }}</td>
                                        <td>{{ $b['catatan'] }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10" class="text-muted">Belum ada riwayat.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                        <small class="text-muted">
                            Urutan mengikuti waktu input. Baris yang sudah dibatalkan ditampilkan redup, dan pembatalannya
                            tercatat sebagai baris Batal berikut alasannya.
                        </small>
                    </div>
                </div>

            </section>
        </div>
    @endsection
