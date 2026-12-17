@extends('layouts.master')

@section('tittle')
    Dashboard
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"> <a href="{{ url('/') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Gudang</li>
    <li class="breadcrumb-item active">Stok Terkini</li>
@endsection

@section('content')
    <div class="container-fluid">

        <div class="row">

            <section class="col-lg-12 connectedSortable">

                <div class="row">
                    <div class="col-6 col-md">
                        <div class="info-box">
                            <span class="info-box-icon bg-info"><i class="fa fa-barcode"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Nomor seri</span>
                                <span class="info-box-number" id="r-serial">-</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md">
                        <div class="info-box">
                            <span class="info-box-icon bg-success"><i class="fa fa-boxes-stacked"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Karung</span>
                                <span class="info-box-number" id="r-karung">-</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md">
                        <div class="info-box">
                            <span class="info-box-icon bg-primary"><i class="fa fa-layer-group"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">CS</span>
                                <span class="info-box-number" id="r-cs">-</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-6 col-md">
                        <div class="info-box">
                            <span class="info-box-icon bg-secondary"><i class="fa fa-location-dot"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">PID / Rak</span>
                                <span class="info-box-number" id="r-lokasi">-</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md">
                        <div class="info-box">
                            <span class="info-box-icon bg-danger"><i class="fa fa-arrow-right-from-bracket"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">OUT</span>
                                <span class="info-box-number" id="r-out">-</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <h3 class="card-title">Stok Terkini</h3>
                        <select id="f-item" class="form-control form-control-sm" style="width: auto; max-width: 100%;">
                            <option value="">Semua item</option>
                            @foreach ($items as $item)
                                <option value="{{ $item->id }}">{{ $item->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="card-body">

                        <ul class="nav nav-tabs" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" data-toggle="tab" href="#pane-cs" role="tab">CS</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" id="tab-serial" data-toggle="tab" href="#pane-serial"
                                    role="tab">Nomor Seri</a>
                            </li>
                        </ul>

                        <div class="tab-content pt-3">

                            <div class="tab-pane fade show active" id="pane-cs" role="tabpanel">
                                <div class="table-responsive">
                                    <table id="tabel-cs" class="table text-center table-bordered">
                                        <thead>
                                            <th style="width: 20px;">No</th>
                                            <th>CS</th>
                                            <th>Jumlah PID</th>
                                            <th>Nomor Seri</th>
                                            <th>Total Karung</th>
                                            <th style="width: 130px;">Aksi</th>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>


                            <div class="tab-pane fade" id="pane-serial" role="tabpanel">
                                <div class="form-row mb-2">
                                    <div class="col-6 col-md-3 mb-2">
                                        <input type="text" id="f-cs" class="form-control" placeholder="Filter CS">
                                    </div>
                                    <div class="col-6 col-md-3 mb-2">
                                        <input type="text" id="f-serial" class="form-control"
                                            placeholder="Filter No Seri">
                                    </div>

                                    <div class="col-8 col-md-3 mb-2">
                                        <select id="f-status" class="form-control">
                                            <option value="in">Di gudang</option>
                                            <option value="out">Sedang OUT</option>
                                            <option value="semua">Semua</option>
                                        </select>
                                    </div>
                                    <div class="col-4 col-md-3 mb-2">
                                        <button type="button" id="btn-reset" class="btn btn-secondary btn-block">
                                            <i class="fa fa-rotate-left"></i> Reset
                                        </button>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <span class="badge badge-primary"><span id="s-jumlah">0</span> nomor seri</span>
                                    <span class="badge badge-info"><span id="s-karung">0</span> karung</span>
                                </div>
                                <div class="table-responsive">
                                    <table id="tabel-serial" class="table text-center table-bordered">
                                        <thead>
                                            <th style="width: 20px;">No</th>
                                            <th>Item</th>
                                            <th>No Seri</th>
                                            <th>CS</th>
                                            <th>PID / Rak</th>
                                            <th>Karung</th>
                                            <th>Status</th>
                                            <th>Diperbarui</th>
                                            <th style="width: 90px;">Aksi</th>
                                        </thead>
                                        <tbody></tbody>
                                    </table>
                                </div>
                            </div>

                        </div>

                        <small class="text-muted d-block mt-2">
                            Angka diambil dari kondisi terakhir tiap nomor seri, jadi ikut berubah setiap ada IN, OUT,
                            IN sisa, atau MOVE.
                        </small>
                    </div>
                </div>

            </section>
        </div>
    @endsection

    @push('js')
        <script>
            let tabelCs, tabelSerial;

            const bahasa = {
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
            };

            const angka = (n) => Number(n || 0).toLocaleString('id-ID');

            function muatRingkasan() {
                $.get('{{ route('/.ringkasan') }}', {
                    item_id: $('#f-item').val()
                }).done((r) => {
                    $('#r-serial').text(angka(r.serial));
                    $('#r-karung').text(angka(r.karung));
                    $('#r-cs').text(angka(r.cs));
                    $('#r-lokasi').text(angka(r.lokasi));
                    $('#r-out').text(angka(r.out));
                });
            }

            function muatSemua() {
                muatRingkasan();
                tabelCs.ajax.reload(null, false);
                tabelSerial.ajax.reload(null, false);
            }

            // dari tab Per CS / Per Lokasi: tampilkan nomor seri di CS (dan PID) itu
            function lihatNomorSeri(cs) {
                $('#f-cs').val(cs);
                $('#f-serial').val('');
                $('#f-status').val('in');
                $('#tab-serial').tab('show');
                tabelSerial.ajax.reload();
            }

            $(function() {
                const dasar = function(d) {
                    d.item_id = $('#f-item').val();
                };

                tabelCs = $('#tabel-cs').DataTable({
                    processing: true,
                    serverSide: true,
                    deferRender: true,
                    autoWidth: false,
                    responsive: true,
                    searching: false,
                    language: bahasa,
                    ajax: {
                        url: '{{ route('/.cs') }}',
                        data: dasar
                    },
                    order: [
                        [1, 'asc']
                    ],
                    columns: [{
                            data: 'DT_RowIndex',
                            searchable: false,
                            orderable: false
                        },
                        {
                            data: 'cs',
                            name: 'cs'
                        },
                        {
                            data: 'jumlah_pid',
                            name: 'jumlah_pid',
                            searchable: false
                        },
                        {
                            data: 'jumlah_serial',
                            name: 'jumlah_serial',
                            searchable: false
                        },
                        {
                            data: 'total_karung',
                            name: 'total_karung',
                            searchable: false
                        },
                        {
                            data: 'aksi',
                            searchable: false,
                            orderable: false
                        },
                    ]
                });


                tabelSerial = $('#tabel-serial').DataTable({
                    processing: true,
                    serverSide: true,
                    deferRender: true,
                    autoWidth: false,
                    responsive: true,
                    searching: false,
                    language: bahasa,
                    ajax: {
                        url: '{{ route('/.serial') }}',
                        data: function(d) {
                            d.item_id = $('#f-item').val();
                            d.cs = $('#f-cs').val();
                            d.serial_no = $('#f-serial').val();
                            d.status = $('#f-status').val();
                        }
                    },
                    order: [
                        [7, 'desc']
                    ], // terakhir diperbarui di atas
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
                            name: 'serials.serial_no'
                        },
                        {
                            data: 'cs',
                            name: 'serials.cs',
                            defaultContent: '-'
                        },
                        {
                            data: 'pid',
                            name: 'serials.pid',
                            defaultContent: '-'
                        },
                        {
                            data: 'karung',
                            name: 'serials.karung',
                            searchable: false
                        },
                        {
                            data: 'status_label',
                            name: 'serials.status',
                            searchable: false
                        },
                        {
                            data: 'diperbarui',
                            name: 'serials.updated_at',
                            searchable: false
                        },
                        {
                            data: 'aksi',
                            searchable: false,
                            orderable: false
                        },
                    ]
                });

                tabelSerial.on('xhr.dt', function(e, settings, json) {
                    if (json) {
                        $('#s-jumlah').text(angka(json.recordsTotal));
                        $('#s-karung').text(angka(json.total_karung));
                    }
                });

                // tabel yang dibuat saat tersembunyi perlu dihitung ulang lebarnya
                $('a[data-toggle="tab"]').on('shown.bs.tab', function() {
                    $.fn.dataTable.tables({
                        visible: true,
                        api: true
                    }).columns.adjust().responsive.recalc();
                });

                muatRingkasan();

                $('#f-item').on('change', muatSemua);
                $('#f-status').on('change', () => tabelSerial.ajax.reload());

                let timer = null;
                $('#f-cs, #f-serial').on('input', function() {
                    clearTimeout(timer);
                    timer = setTimeout(() => tabelSerial.ajax.reload(), 300);
                });

                $('#btn-reset').on('click', function() {
                    $('#f-cs, #f-serial').val('');
                    $('#f-status').val('in');
                    tabelSerial.ajax.reload();
                });

                $(document).on('click', '.btn-lihat', function() {
                    lihatNomorSeri(String($(this).data('cs') ?? ''));
                });


            });
        </script>
    @endpush
