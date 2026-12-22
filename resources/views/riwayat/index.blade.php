@extends('layouts.master')

@section('tittle')
    Riwayat
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"> <a href="{{ url('/') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Gudang</li>
    <li class="breadcrumb-item active">Riwayat</li>
@endsection

@section('content')
    <div class="container-fluid">

        <div class="row">

            <section class="col-lg-12 connectedSortable">

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <h3 class="card-title">Filter</h3>
                        <div>
                            <button type="button" class="btn btn-outline-secondary btn-sm btn-preset" data-hari="0">Hari
                                ini</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm btn-preset" data-hari="6">7
                                hari</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm btn-preset" data-hari="29">30
                                hari</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm btn-preset" data-bulan="1">Bulan
                                ini</button>
                        </div>
                    </div>
                    <div class="card-body">
                        <form id="form-filter" autocomplete="off">
                            <div class="form-row">
                                <div class="form-group col-6 col-md-2">
                                    <label for="f-dari">Tanggal dari</label>
                                    <input type="date" id="f-dari" class="form-control">
                                </div>
                                <div class="form-group col-6 col-md-2">
                                    <label for="f-sampai">Sampai</label>
                                    <input type="date" id="f-sampai" class="form-control">
                                </div>
                                <div class="form-group col-12 col-md-3">
                                    <label for="f-serial">Nomor seri</label>
                                    <input type="text" id="f-serial" class="form-control" value="{{ $serialAwal }}"
                                        placeholder="Sebagian nomor seri juga bisa">
                                </div>
                                <div class="form-group col-12 col-md-2">
                                    <label for="f-kode">Kode produksi</label>
                                    <input type="text" id="f-kode" class="form-control" maxlength="100"
                                        placeholder="Sebagian juga bisa">
                                </div>
                                <div class="form-group col-12 col-md-3">
                                    <label for="f-item">Item</label>
                                    <select id="f-item" class="form-control">
                                        <option value="">Semua item</option>
                                        @foreach ($items as $item)
                                            <option value="{{ $item->id }}">{{ $item->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-6 col-md-2">
                                    <label for="f-cs">CS</label>
                                    <input type="text" id="f-cs" class="form-control"
                                        placeholder="asal atau tujuan">
                                </div>
                                <div class="form-group col-6 col-md-2">
                                    <label for="f-pid">PID / Rak</label>
                                    <input type="text" id="f-pid" class="form-control"
                                        placeholder="asal atau tujuan">
                                </div>
                                <div class="form-group col-6 col-md-4">
                                    <label for="f-do">Nomor DO</label>
                                    <input type="text" id="f-do" class="form-control"
                                        placeholder="termasuk IN sisa dari DO itu">
                                </div>
                                <div class="form-group col-6 col-md-4">
                                    <label for="f-user">Diinput oleh</label>
                                    <select id="f-user" class="form-control">
                                        <option value="">Semua user</option>
                                        @foreach ($users as $user)
                                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="form-group mb-2">
                                <label class="d-block">Jenis kejadian</label>
                                @foreach ($daftarAksi as $nilai => $label)
                                    <div class="custom-control custom-checkbox custom-control-inline">
                                        <input type="checkbox" class="custom-control-input f-aksi"
                                            id="aksi-{{ $nilai }}" value="{{ $nilai }}" checked>
                                        <label class="custom-control-label"
                                            for="aksi-{{ $nilai }}">{{ $label }}</label>
                                    </div>
                                @endforeach
                            </div>

                            <div class="custom-control custom-checkbox mb-3">
                                <input type="checkbox" class="custom-control-input" id="f-berlaku">
                                <label class="custom-control-label" for="f-berlaku">
                                    Sembunyikan yang dibatalkan (baris Batal dan kejadian yang sudah dibatalkan)
                                </label>
                            </div>

                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="fa fa-filter"></i> Terapkan
                            </button>
                            <button type="button" id="btn-reset" class="btn btn-secondary btn-sm">
                                <i class="fa fa-rotate-left"></i> Reset
                            </button>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Riwayat Kejadian</h3>
                    </div>
                    <div class="card-body table-responsive">
                        <table id="tabel-riwayat" class="table text-center table-bordered">
                            <thead>
                                <th style="width: 20px;">No</th>
                                <th>Waktu Input</th>
                                <th>Tanggal</th>
                                <th>Item</th>
                                <th>No Seri</th>
                                <th>Kode Produksi</th>
                                <th>Kejadian</th>
                                <th>Dari (CS / PID)</th>
                                <th>Ke (CS / PID)</th>
                                <th>Karung</th>
                                <th>Dokumen</th>
                                <th>Oleh</th>
                                <th>Catatan</th>
                            </thead>
                            <tbody>

                            </tbody>
                        </table>
                        <small class="text-muted">
                            Urutan mengikuti waktu input (terbaru di atas). Tanggal adalah tanggal dokumen, bisa berbeda
                            dari waktu input. Klik nomor seri untuk melihat timeline lengkapnya.
                        </small>
                    </div>
                </div>

            </section>
        </div>
    @endsection

    @push('js')
        <script>
            function pesanError(xhr, bawaan) {
                const res = xhr.responseJSON;
                if (xhr.status === 422 && res) {
                    return res.errors ?
                        Object.values(res.errors).flat().join('<br>') :
                        res.message;
                }
                return bawaan;
            }

            function tglLokal(d) {
                const dua = (n) => String(n).padStart(2, '0');
                return d.getFullYear() + '-' + dua(d.getMonth() + 1) + '-' + dua(d.getDate());
            }

            $(function() {
                const tabel = $('#tabel-riwayat').DataTable({
                    processing: true,
                    serverSide: true,
                    deferRender: true,
                    autoWidth: false,
                    responsive: true,
                    "language": {
                        "sProcessing": "Sedang memproses...",
                        "sLengthMenu": "Tampilkan _MENU_ entri",
                        "sZeroRecords": "Tidak ada riwayat yang cocok",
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
                        url: '{{ route('riwayat.data') }}',
                        data: function(d) {
                            d.dari = $('#f-dari').val();
                            d.sampai = $('#f-sampai').val();
                            d.serial = $('#f-serial').val();
                            d.kode = $('#f-kode').val();
                            d.item_id = $('#f-item').val();
                            d.cs = $('#f-cs').val();
                            d.pid = $('#f-pid').val();
                            d.do_no = $('#f-do').val();
                            d.user_id = $('#f-user').val();
                            d.berlaku = $('#f-berlaku').is(':checked') ? 1 : 0;

                            const aksi = $('.f-aksi:checked').map(function() {
                                return this.value;
                            }).get();

                            // semua dicentang berarti tanpa filter jenis
                            if (aksi.length && aksi.length < $('.f-aksi').length) {
                                d.aksi = aksi;
                            }
                        },
                        error: function(xhr) {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Oops...',
                                html: pesanError(xhr, 'Riwayat gagal dimuat')
                            });
                        }
                    },
                    order: [
                        [1, 'desc']
                    ],
                    columns: [{
                            data: 'DT_RowIndex',
                            searchable: false,
                            orderable: false
                        },
                        {
                            data: 'waktu',
                            name: 'h.id',
                            searchable: false
                        },
                        {
                            data: 'tgl',
                            name: 'h.trx_date',
                            searchable: false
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
                            data: 'kode_produksi',
                            name: 's.kode_produksi',
                            defaultContent: '-'
                        },
                        {
                            data: 'aksi_label',
                            name: 'h.action',
                            searchable: false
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
                            data: 'karung_txt',
                            searchable: false,
                            orderable: false
                        },
                        {
                            data: 'dokumen',
                            searchable: false,
                            orderable: false
                        },
                        {
                            data: 'oleh',
                            name: 'u.name',
                            defaultContent: '-'
                        },
                        {
                            data: 'notes',
                            name: 'h.notes',
                            orderable: false,
                            defaultContent: ''
                        },
                    ]
                });

                $('#form-filter').on('submit', function(e) {
                    e.preventDefault();

                    const dari = $('#f-dari').val();
                    const sampai = $('#f-sampai').val();

                    if (dari && sampai && dari > sampai) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Tanggal tidak valid',
                            text: 'Tanggal "dari" tidak boleh lebih besar dari "sampai".'
                        });
                        return;
                    }

                    if ($('.f-aksi:checked').length === 0) {
                        $('.f-aksi').prop('checked', true);
                    }

                    tabel.ajax.reload();
                });

                $('#btn-reset').on('click', function() {
                    $('#form-filter')[0].reset();
                    $('#f-serial').val('');
                    $('.f-aksi').prop('checked', true);
                    tabel.ajax.reload();
                });

                $('.btn-preset').on('click', function() {
                    const sekarang = new Date();
                    let awal = new Date();

                    if ($(this).data('bulan')) {
                        awal = new Date(sekarang.getFullYear(), sekarang.getMonth(), 1);
                    } else {
                        awal.setDate(sekarang.getDate() - parseInt($(this).data('hari'), 10));
                    }

                    $('#f-dari').val(tglLokal(awal));
                    $('#f-sampai').val(tglLokal(sekarang));
                    tabel.ajax.reload();
                });

                // pilihan dropdown langsung menerapkan filter
                $('#f-item, #f-user').on('change', () => tabel.ajax.reload());
            });
        </script>
    @endpush
