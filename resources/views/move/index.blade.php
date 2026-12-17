@extends('layouts.master')

@section('tittle')
    Stock Movement
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"> <a href="{{ url('/') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Warehouse</li>
    <li class="breadcrumb-item active">Stock Movement</li>
@endsection

@section('content')
    <div class="container-fluid">

        <div class="row">

            <section class="col-lg-12 connectedSortable">

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Pindah / Gabung ke CS dan PID yang Sama</h3>
                    </div>
                    <div class="card-body">
                        <form id="form-move" action="{{ route('move.store') }}" method="post" autocomplete="off">
                            @csrf

                            <div class="form-row">
                                <div class="form-group col-12 col-md-3">
                                    <label for="cs">CS tujuan</label>
                                    <input type="text" name="cs" id="cs" class="form-control"
                                        list="daftar-cs" style="text-transform: uppercase;" required>
                                    <datalist id="daftar-cs">
                                        @foreach ($daftarCs as $nilai)
                                            <option value="{{ $nilai }}">
                                        @endforeach
                                    </datalist>
                                </div>

                                <div class="form-group col-12 col-md-3">
                                    <label for="pid">PID / Rak tujuan</label>
                                    <input type="text" name="pid" id="pid" class="form-control"
                                        list="daftar-pid" style="text-transform: uppercase;" required>
                                    <datalist id="daftar-pid">
                                        @foreach ($daftarPid as $nilai)
                                            <option value="{{ $nilai }}">
                                        @endforeach
                                    </datalist>
                                </div>

                                <div class="form-group col-12 col-md-6 d-flex align-items-end">
                                    <button type="submit" id="btn-pindah" class="btn btn-primary" disabled>
                                        <i class="fa fa-right-left"></i> Pindahkan
                                        <span class="badge badge-light ml-1" id="jumlah-dipilih">0</span>
                                    </button>
                                    <button type="button" id="btn-kosongkan" class="btn btn-secondary ml-2">
                                        Kosongkan Pilihan
                                    </button>
                                </div>
                            </div>

                            <small class="text-muted">
                                Centang nomor seri di tabel (boleh lintas halaman), isi CS dan PID tujuan sekali, lalu
                                Pindahkan. Nomor seri yang sudah berada di lokasi itu dilewati. Jumlah karung tidak berubah.
                            </small>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Nomor Seri di Gudang</h3>
                    </div>
                    <div class="card-body table-responsive">
                        <table id="tabel-stok" class="table text-center table-bordered">
                            <thead>
                                <th style="width: 30px;"><input type="checkbox" id="pilih-halaman"
                                        title="Pilih semua di halaman ini"></th>
                                <th>Item</th>
                                <th>No Seri</th>
                                <th>CS</th>
                                <th>PID</th>
                                <th>Karung</th>
                            </thead>
                            <tbody>

                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Dokumen MOVE</h3>
                    </div>
                    <div class="card-body table-responsive">
                        <table id="tabel-dokumen" class="table text-center table-bordered">
                            <thead>
                                <th style="width: 20px;">No</th>
                                <th>Tanggal</th>
                                <th>Waktu Input</th>
                                <th>Nomor Seri</th>
                                <th>CS Tujuan</th>
                                <th>PID Tujuan</th>
                                <th>Oleh</th>
                                <th style="width: 80px;">Aksi</th>
                            </thead>
                            <tbody>

                            </tbody>
                        </table>
                        <small class="text-muted">Dokumen hanya untuk dilihat. Setiap Pindahkan membuat satu
                            dokumen.</small>
                    </div>
                </div>

            </section>
        </div>
    @endsection

    @push('js')
        <script>
            const dipilih = new Set();
            let table;
            let tabelDokumen;

            function esc(teks) {
                return $('<div>').text(teks).html();
            }

            function pesanError(xhr, bawaan) {
                const res = xhr.responseJSON;
                if ((xhr.status === 422 || xhr.status === 403) && res) {
                    return res.errors ?
                        Object.values(res.errors).flat().map(esc).join('<br>') :
                        esc(res.message);
                }
                return esc(bawaan);
            }

            function perbaruiJumlah() {
                $('#jumlah-dipilih').text(dipilih.size);
                $('#btn-pindah').prop('disabled', dipilih.size === 0);
            }

            function sinkronkanCentangHalaman() {
                const kotak = $('#tabel-stok .pilih');
                $('#pilih-halaman').prop('checked', kotak.length > 0 && kotak.filter(':not(:checked)').length === 0);
            }

            $(function() {
                tabelDokumen = $('#tabel-dokumen').DataTable({
                    processing: true,
                    serverSide: true,
                    deferRender: true,
                    autoWidth: false,
                    responsive: true,
                    "language": {
                        "sProcessing": "Sedang memproses...",
                        "sLengthMenu": "Tampilkan _MENU_ entri",
                        "sZeroRecords": "Belum ada dokumen MOVE",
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
                    ajax: '{{ route('move.dokumen') }}',
                    order: [
                        [2, 'desc']
                    ],
                    columns: [{
                            data: 'DT_RowIndex',
                            searchable: false,
                            orderable: false
                        },
                        {
                            data: 'tgl',
                            name: 'trx_date',
                            searchable: false
                        },
                        {
                            data: 'waktu',
                            name: 'created_at',
                            searchable: false
                        },
                        {
                            data: 'items_count',
                            searchable: false,
                            orderable: false
                        },
                        {
                            data: 'cs_tujuan',
                            searchable: false,
                            orderable: false,
                            defaultContent: '-'
                        },
                        {
                            data: 'pid_tujuan',
                            searchable: false,
                            orderable: false,
                            defaultContent: '-'
                        },
                        {
                            data: 'oleh',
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

                table = $('#tabel-stok').DataTable({
                    processing: true,
                    serverSide: true,
                    deferRender: true,
                    autoWidth: false,
                    responsive: true,
                    "language": {
                        "sProcessing": "Sedang memproses...",
                        "sLengthMenu": "Tampilkan _MENU_ entri",
                        "sZeroRecords": "Tidak ada nomor seri di gudang",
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
                        url: '{{ route('move.data') }}',
                    },
                    order: [], // urutan dari server: yang terbaru berubah di atas
                    columns: [{
                            data: 'id',
                            searchable: false,
                            orderable: false,
                            render: function(id) {
                                return '<input type="checkbox" class="pilih" value="' + id + '"' +
                                    (dipilih.has(String(id)) ? ' checked' : '') + '>';
                            }
                        },
                        {
                            data: 'item_name',
                            name: 'items.name'
                        },
                        {
                            data: 'serial_no',
                            name: 'serials.serial_no'
                        },
                        {
                            data: 'cs',
                            name: 'serials.cs'
                        },
                        {
                            data: 'pid',
                            name: 'serials.pid'
                        },
                        {
                            data: 'karung',
                            name: 'serials.karung'
                        },
                    ],
                    drawCallback: sinkronkanCentangHalaman
                });

                // pilihan tersimpan di Set, jadi tetap ada saat pindah halaman atau mencari
                $('#tabel-stok').on('change', '.pilih', function() {
                    if (this.checked) {
                        dipilih.add(this.value);
                    } else {
                        dipilih.delete(this.value);
                    }
                    perbaruiJumlah();
                    sinkronkanCentangHalaman();
                });

                $('#pilih-halaman').on('change', function() {
                    const centang = this.checked;
                    $('#tabel-stok .pilih').each(function() {
                        this.checked = centang;
                        if (centang) {
                            dipilih.add(this.value);
                        } else {
                            dipilih.delete(this.value);
                        }
                    });
                    perbaruiJumlah();
                });

                $('#btn-kosongkan').on('click', function() {
                    dipilih.clear();
                    $('#tabel-stok .pilih, #pilih-halaman').prop('checked', false);
                    perbaruiJumlah();
                });

                $('#form-move').on('submit', function(e) {
                    e.preventDefault();

                    if (dipilih.size === 0) {
                        Swal.fire({
                            icon: 'info',
                            title: 'Pilih nomor seri dulu'
                        });
                        return;
                    }

                    const form = $(this);
                    const cs = esc($('#cs').val().trim().toUpperCase());
                    const pid = esc($('#pid').val().trim().toUpperCase());

                    Swal.fire({
                        icon: 'question',
                        title: 'Pindahkan ' + dipilih.size + ' nomor seri?',
                        html: 'Tujuan: CS <b>' + cs + '</b> / PID <b>' + pid + '</b>',
                        showCancelButton: true,
                        confirmButtonText: 'Pindahkan',
                        cancelButtonText: 'Batal'
                    }).then((hasil) => {
                        if (!hasil.isConfirmed) {
                            return;
                        }

                        const tombol = $('#btn-pindah').prop('disabled', true);

                        $.post(form.attr('action'), {
                                '_token': '{{ csrf_token() }}',
                                'cs': $('#cs').val(),
                                'pid': $('#pid').val(),
                                'serial_ids': Array.from(dipilih)
                            })
                            .done((res) => {
                                dipilih.clear();
                                table.ajax.reload(null, false);
                                tabelDokumen.ajax.reload(null, false);

                                const lewat = (res.dilewati || []).length ?
                                    'Dilewati (sudah di lokasi itu): ' + res.dilewati.map(esc).join(
                                        ', ') :
                                    '';

                                Swal.fire({
                                    icon: 'success',
                                    title: esc(res.pesan),
                                    html: lewat
                                });
                            })
                            .fail((xhr) => {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Oops...',
                                    html: pesanError(xhr, 'Gagal memindahkan')
                                });
                            })
                            .always(() => {
                                perbaruiJumlah();
                            });
                    });
                });
            });
        </script>
    @endpush
