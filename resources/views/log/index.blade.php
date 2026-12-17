@extends('layouts.master')

@section('tittle')
    Log Aktivitas
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"> <a href="{{ url('/') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Gudang</li>
    <li class="breadcrumb-item active">Log Aktivitas</li>
@endsection

@section('content')
    <div class="container-fluid">

        <div class="row">

            <section class="col-lg-12 connectedSortable">

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Log Aktivitas</h3>
                    </div>

                    <div class="card-body">
                        <small class="text-muted d-block mb-3">
                            Mencatat aksi yang menghapus atau menimpa data. Aksi stok (IN, OUT, MOVE, koreksi, void)
                            sudah tercatat di Riwayat.
                        </small>

                        <div class="form-row">
                            <div class="form-group col-6 col-md-2">
                                <label for="f-dari">Dari</label>
                                <input type="date" id="f-dari" class="form-control">
                            </div>
                            <div class="form-group col-6 col-md-2">
                                <label for="f-sampai">Sampai</label>
                                <input type="date" id="f-sampai" class="form-control">
                            </div>
                            <div class="form-group col-12 col-md-3">
                                <label for="f-user">Pelaku</label>
                                <select id="f-user" class="form-control">
                                    <option value="">Semua</option>
                                    @foreach ($users as $u)
                                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-12 col-md-3">
                                <label for="f-aksi">Aksi</label>
                                <select id="f-aksi" class="form-control">
                                    <option value="">Semua</option>
                                    @foreach ($aksi as $kode => $label)
                                        <option value="{{ $kode }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-12 col-md-2 d-flex align-items-end">
                                <button type="button" id="btn-reset" class="btn btn-secondary btn-block">
                                    <i class="fa fa-rotate-left"></i> Reset
                                </button>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table id="tabel-log" class="table text-center table-bordered">
                                <thead>
                                    <th style="width: 150px;">Waktu</th>
                                    <th>Pelaku</th>
                                    <th>Aksi</th>
                                    <th>Ringkasan</th>
                                    <th style="width: 60px;">Detail</th>
                                </thead>
                                <tbody>

                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </section>
        </div>

        <div class="modal fade" id="modal-detail" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Detail Aktivitas</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <dl class="row mb-2">
                            <dt class="col-sm-3">Waktu</dt>
                            <dd class="col-sm-9" id="d-waktu"></dd>
                            <dt class="col-sm-3">Pelaku</dt>
                            <dd class="col-sm-9" id="d-pelaku"></dd>
                            <dt class="col-sm-3">Aksi</dt>
                            <dd class="col-sm-9" id="d-aksi"></dd>
                            <dt class="col-sm-3">Ringkasan</dt>
                            <dd class="col-sm-9" id="d-ringkasan"></dd>
                            <dt class="col-sm-3">Alamat IP</dt>
                            <dd class="col-sm-9" id="d-ip"></dd>
                        </dl>
                        <label class="mb-1">Data</label>
                        <pre id="d-json" class="bg-light p-2 border rounded"
                            style="max-height: 320px; overflow: auto; white-space: pre-wrap;"></pre>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endsection

    @push('js')
        <script>
            let tabel;

            $(function() {
                tabel = $('#tabel-log').DataTable({
                    processing: true,
                    serverSide: true,
                    deferRender: true,
                    autoWidth: false,
                    responsive: true,
                    "language": {
                        "sProcessing": "Sedang memproses...",
                        "sLengthMenu": "Tampilkan _MENU_ entri",
                        "sZeroRecords": "Belum ada aktivitas tercatat",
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
                        url: '{{ route('log.data') }}',
                        data: function(d) {
                            d.dari = $('#f-dari').val();
                            d.sampai = $('#f-sampai').val();
                            d.user_id = $('#f-user').val();
                            d.aksi = $('#f-aksi').val();
                        }
                    },
                    order: [
                        [0, 'desc']
                    ],
                    columns: [{
                            data: 'waktu',
                            name: 'created_at'
                        },
                        {
                            data: 'pelaku',
                            searchable: false,
                            orderable: false
                        },
                        {
                            data: 'aksi_label',
                            name: 'aksi'
                        },
                        {
                            data: 'ringkasan',
                            name: 'ringkasan'
                        },
                        {
                            data: 'detail',
                            searchable: false,
                            orderable: false
                        },
                    ]
                });

                $('#f-dari, #f-sampai, #f-user, #f-aksi').on('change', function() {
                    tabel.ajax.reload();
                });

                $('#btn-reset').on('click', function() {
                    $('#f-dari, #f-sampai, #f-user, #f-aksi').val('');
                    tabel.ajax.reload();
                });

                $(document).on('click', '.btn-detail', function() {
                    const el = $(this);

                    $('#d-waktu').text(el.attr('data-waktu'));
                    $('#d-pelaku').text(el.attr('data-pelaku'));
                    $('#d-aksi').text(el.attr('data-aksi'));
                    $('#d-ringkasan').text(el.attr('data-ringkasan'));
                    $('#d-ip').text(el.attr('data-ip'));

                    let data = {};
                    try {
                        data = JSON.parse(el.attr('data-detail') || '{}');
                    } catch (e) {}

                    $('#d-json').text(JSON.stringify(data, null, 2));
                    $('#modal-detail').modal('show');
                });
            });
        </script>
    @endpush
