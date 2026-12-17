@extends('layouts.master')

@section('tittle')
    Dokumen MOVE
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"> <a href="{{ url('/') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Gudang</li>
    <li class="breadcrumb-item"><a href="{{ route('move.index') }}">Movement</a></li>
    <li class="breadcrumb-item active">#{{ $move->id }}</li>
@endsection

@section('content')
    <div class="container-fluid">

        <div class="row">

            <section class="col-lg-12 connectedSortable">

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <h3 class="card-title">
                            Dokumen Movement #{{ $move->id }}
                            @if ($move->voided_at)
                                <span class="badge badge-secondary ml-1">Dibatalkan</span>
                            @endif
                        </h3>
                        <div>
                            <a href="{{ route('riwayat.index') }}" class="btn btn-outline-secondary btn-sm">
                                <i class="fa fa-clock-rotate-left"></i> Riwayat
                            </a>
                            <a href="{{ route('move.index') }}" class="btn btn-secondary btn-sm">
                                <i class="fa fa-list"></i> Daftar MOVE
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-6 col-md-3 mb-2">
                                <small class="text-muted d-block">Tanggal</small>
                                {{ $move->trx_date->format('d-m-Y') }}
                            </div>
                            <div class="col-6 col-md-3 mb-2">
                                <small class="text-muted d-block">Waktu input</small>
                                {{ $move->created_at ? $move->created_at->format('d-m-Y H:i') : '-' }}
                            </div>
                            <div class="col-6 col-md-3 mb-2">
                                <small class="text-muted d-block">Diinput oleh</small>
                                {{ $move->creator->name ?? '-' }}
                            </div>
                            <div class="col-6 col-md-3 mb-2">
                                <small class="text-muted d-block">Nomor seri</small>
                                {{ $jumlah }}
                            </div>
                        </div>
                        @if ($move->notes)
                            <small class="text-muted d-block">Catatan: {{ $move->notes }}</small>
                        @endif
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Nomor Seri yang Dipindah</h3>
                    </div>
                    <div class="card-body table-responsive">
                        <table id="tabel-move" class="table text-center table-bordered">
                            <thead>
                                <th style="width: 20px;">No</th>
                                <th>Item</th>
                                <th>No Seri</th>
                                <th>Dari (CS / PID)</th>
                                <th>Ke (CS / PID)</th>
                                <th>Karung</th>
                                <th>Status</th>
                            </thead>
                            <tbody>

                            </tbody>
                        </table>
                        <small class="text-muted">
                            Dokumen ini hanya untuk dilihat. Klik nomor seri untuk melihat timeline-nya.
                        </small>
                    </div>
                </div>

            </section>
        </div>
    @endsection

    @push('js')
        <script>
            $(function() {
                $('#tabel-move').DataTable({
                    processing: true,
                    serverSide: true,
                    deferRender: true,
                    autoWidth: false,
                    responsive: true,
                    "language": {
                        "sProcessing": "Sedang memproses...",
                        "sLengthMenu": "Tampilkan _MENU_ entri",
                        "sZeroRecords": "Tidak ada data",
                        "sInfo": "Menampilkan _START_ sampai _END_ dari _TOTAL_ entri",
                        "sInfoFiltered": "(disaring dari _MAX_ entri keseluruhan)",
                        "sInfoEmpty": "Menampilkan 0 sampai 0 dari 0 entri",
                        "sSearch": "Pencarian:",
                        "oPaginate": {
                            "sFirst": "Pertama",
                            "sPrevious": "Sebelumnya",
                            "sNext": "Selanjutnya",
                            "sLast": "Terakhir"
                        },
                    },
                    ajax: '{{ route('move.rows', $move->id) }}',
                    order: [], // urutan dari server: sesuai urutan input
                    columns: [{
                            data: 'DT_RowIndex',
                            searchable: false,
                            orderable: false
                        },
                        {
                            data: 'item_name',
                            name: 'i.name'
                        },
                        {
                            data: 'serial_link',
                            name: 's.serial_no'
                        },
                        {
                            data: 'dari',
                            searchable: false,
                            orderable: false
                        },
                        {
                            data: 'ke',
                            searchable: false,
                            orderable: false
                        },
                        {
                            data: 'karung',
                            searchable: false,
                            orderable: false
                        },
                        {
                            data: 'status_label',
                            searchable: false,
                            orderable: false
                        },
                    ]
                });
            });
        </script>
    @endpush
