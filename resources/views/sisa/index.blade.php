@extends('layouts.master')

@section('tittle')
    IN Sisa
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"> <a href="{{ url('/') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Gudang</li>
    <li class="breadcrumb-item active">IN Sisa</li>
@endsection

@section('content')
    <div class="container-fluid">

        <div class="row">

            <section class="col-lg-12 connectedSortable">

                <div class="card">
                    <div class="card-body d-flex flex-wrap align-items-center">
                        <div class="mr-4 mb-2">
                            <small class="text-muted d-block">DO yang masih ada sisanya</small>
                            <span class="h4 mb-0">{{ $jumlahDo }}</span> DO
                            <span class="text-muted">({{ $jumlahSerial }} nomor seri)</span>
                        </div>
                        <div class="mb-2">
                            <small class="text-muted d-block">OUT tertua yang belum dicek sisanya</small>
                            @if ($tertua)
                                {{ $tertua->format('d-m-Y') }}
                                <span class="badge badge-warning">{{ $umurTertua }} hari</span>
                            @else
                                -
                            @endif
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <h3 class="card-title">Daftar DO</h3>
                        <select id="filter-status" class="form-control form-control-sm" style="width: auto;">
                            <option value="menunggu">Masih ada yang menunggu</option>
                            <option value="selesai">Selesai</option>
                            <option value="semua">Semua</option>
                        </select>
                    </div>
                    <div class="card-body table-responsive">
                        <table id="tabel-do" class="table text-center table-bordered">
                            <thead>
                                <th style="width: 20px;">No</th>
                                <th>Tanggal OUT</th>
                                <th>Nomor DO</th>
                                <th>Tujuan</th>
                                <th>Nomor Seri</th>
                                <th>Menunggu</th>
                                <th>Sudah IN Sisa</th>
                                <th>Tuntas</th>
                                <th>Umur (hari)</th>
                                <th>Status</th>
                                <th style="width: 90px;">Aksi</th>
                            </thead>
                            <tbody>

                            </tbody>
                        </table>
                        <small class="text-muted">
                            Buka satu DO untuk mencatat sisa per nomor seri. Umur dihitung dari tanggal OUT.
                        </small>
                    </div>
                </div>

            </section>
        </div>
    @endsection

    @push('js')
        <script>
            $(function() {
                const tabel = $('#tabel-do').DataTable({
                    processing: true,
                    serverSide: true,
                    deferRender: true,
                    autoWidth: false,
                    responsive: true,
                    "language": {
                        "sProcessing": "Sedang memproses...",
                        "sLengthMenu": "Tampilkan _MENU_ entri",
                        "sZeroRecords": "Tidak ada DO",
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
                    ajax: {
                        url: '{{ route('sisa.data') }}',
                        data: function(d) {
                            d.status = $('#filter-status').val();
                        }
                    },
                    order: [
                        [1, 'asc']
                    ], // OUT paling lama di atas
                    columns: [{
                            data: 'DT_RowIndex',
                            searchable: false,
                            orderable: false
                        },
                        {
                            data: 'trx_date',
                            name: 'trx_date'
                        },
                        {
                            data: 'do_no',
                            name: 'do_no'
                        },
                        {
                            data: 'tujuan_nama',
                            name: 'tj.name'
                        },
                        {
                            data: 'items_count',
                            searchable: false,
                            orderable: false
                        },
                        {
                            data: 'menunggu_count',
                            searchable: false,
                            orderable: false
                        },
                        {
                            data: 'kembali_count',
                            searchable: false,
                            orderable: false
                        },
                        {
                            data: 'tuntas_count',
                            searchable: false,
                            orderable: false
                        },
                        {
                            data: 'umur',
                            searchable: false,
                            orderable: false
                        },
                        {
                            data: 'status_label',
                            searchable: false,
                            orderable: false
                        },
                        {
                            data: 'aksi',
                            searchable: false,
                            orderable: false
                        },
                    ]
                });

                $('#filter-status').on('change', () => tabel.ajax.reload());
            });
        </script>
    @endpush
