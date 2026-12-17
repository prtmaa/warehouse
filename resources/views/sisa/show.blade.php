@extends('layouts.master')

@section('tittle')
    IN Sisa
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"> <a href="{{ url('/') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Gudang</li>
    <li class="breadcrumb-item"><a href="{{ route('sisa.index') }}">IN Sisa</a></li>
    <li class="breadcrumb-item active">DO {{ preg_replace('/~batal\d+$/', '', (string) $out->do_no) }}</li>
@endsection

@section('content')
    <div class="container-fluid">

        <div class="row">

            <section class="col-lg-12 connectedSortable">

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <h3 class="card-title">IN Sisa - DO {{ preg_replace('/~batal\d+$/', '', (string) $out->do_no) }}
                        </h3>
                        <div>
                            @if ($bolehInput)
                                <button type="button" id="btn-tuntas-semua" class="btn btn-secondary btn-sm d-none">
                                    <i class="fa fa-check-double"></i> Tuntas semua yang menunggu
                                </button>
                            @endif
                            <a href="{{ route('out.show', $out->id) }}" class="btn btn-info btn-sm">
                                <i class="fa fa-file-lines"></i> Lihat OUT
                            </a>
                            <a href="{{ route('sisa.index') }}" class="btn btn-secondary btn-sm">
                                <i class="fa fa-list"></i> Daftar DO
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-6 col-md-3 mb-2">
                                <small class="text-muted d-block">Tanggal OUT</small>
                                {{ $out->trx_date->format('d-m-Y') }}
                            </div>
                            <div class="col-6 col-md-3 mb-2">
                                <small class="text-muted d-block">Tujuan</small>
                                {{ $out->tujuan->name ?? '-' }}
                            </div>
                            <div class="col-12 col-md-6 mb-2">
                                <small class="text-muted d-block">Status nomor seri</small>
                                <span class="badge badge-warning">Menunggu <span id="n-menunggu">0</span></span>
                                <span class="badge badge-success">IN sisa <span id="n-kembali">0</span></span>
                                <span class="badge badge-secondary">Tuntas <span id="n-tuntas">0</span></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Nomor Seri pada DO Ini</h3>
                    </div>
                    <div class="card-body table-responsive">
                        <table id="tabel-sisa" class="table text-center table-bordered">
                            <thead>
                                <th style="width: 20px;">No</th>
                                <th>Item</th>
                                <th>No Seri</th>
                                <th>Karung Keluar</th>
                                <th>Lokasi Sebelum OUT</th>
                                <th>Status</th>
                                <th style="width: 190px;">Aksi</th>
                            </thead>
                            <tbody>

                            </tbody>
                        </table>
                        <small class="text-muted">
                            Sisa hanya bisa dicatat satu kali per nomor seri. Selisih karung dianggap terpakai.
                        </small>
                    </div>
                </div>

            </section>
        </div>

        <div class="modal fade" id="modal-sisa" role="dialog" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <form id="form-sisa" method="post" autocomplete="off">
                    @csrf

                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">IN Sisa</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div class="alert alert-light border py-2" id="info-sisa"></div>

                            <div class="form-group">
                                <label for="karung">Karung sisa yang kembali</label>
                                <input type="number" name="karung" id="karung" class="form-control" min="1"
                                    inputmode="numeric" required>
                                <span class="help-block with-errors" data-error-for="karung"></span>
                                <small id="ringkasan" class="d-block mt-1"></small>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-6">
                                    <label for="cs">CS baru</label>
                                    <input type="text" name="cs" id="cs" class="form-control"
                                        list="daftar-cs" required>
                                    <datalist id="daftar-cs">
                                        @foreach ($daftarCs as $nilai)
                                            <option value="{{ $nilai }}">
                                        @endforeach
                                    </datalist>
                                    <span class="help-block with-errors" data-error-for="cs"></span>
                                </div>
                                <div class="form-group col-6">
                                    <label for="pid">PID / Rak baru</label>
                                    <input type="text" name="pid" id="pid" class="form-control"
                                        list="daftar-pid" required>
                                    <datalist id="daftar-pid">
                                        @foreach ($daftarPid as $nilai)
                                            <option value="{{ $nilai }}">
                                        @endforeach
                                    </datalist>
                                    <span class="help-block with-errors" data-error-for="pid"></span>
                                </div>
                            </div>
                            <small class="text-muted">
                                CS dan PID tidak otomatis ke lokasi lama, isi sesuai tempat barang diletakkan sekarang.
                            </small>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">
                                <i class="fa fa-xmark"></i> Batal
                            </button>
                            <button type="submit" id="btn-simpan-sisa" class="btn btn-sm btn-primary">
                                <i class="fa fa-save"></i> Simpan
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endsection

    @push('js')
        <script>
            let karungKeluar = 0;
            let jumlahMenunggu = 0;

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

            function toast(judul) {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: judul,
                    showConfirmButton: false,
                    timer: 1500
                });
            }

            function ringkasan() {
                const sisa = parseInt($('#karung').val(), 10);
                const el = $('#ringkasan');

                if (isNaN(sisa)) {
                    el.text('').removeClass('text-danger text-muted');
                    return;
                }

                if (sisa < 1 || sisa > karungKeluar) {
                    el.removeClass('text-muted').addClass('text-danger')
                        .text('Sisa harus 1 sampai ' + karungKeluar + ' karung.');
                    return;
                }

                el.removeClass('text-danger').addClass('text-muted')
                    .text('OUT ' + karungKeluar + ' karung, sisa ' + sisa + ', terpakai ' + (karungKeluar - sisa) + '.');
            }

            $(function() {
                const tabel = $('#tabel-sisa').DataTable({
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
                    ajax: {
                        url: '{{ route('sisa.rows', $out->id) }}',
                    },
                    order: [], // urutan dari server: sesuai urutan input OUT
                    columns: [{
                            data: 'DT_RowIndex',
                            searchable: false,
                            orderable: false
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
                            data: 'karung',
                            name: 'transaction_items.karung',
                            searchable: false
                        },
                        {
                            data: 'lokasi_lama',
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

                // hitungan status di header ikut diperbarui setiap tabel dimuat
                tabel.on('xhr.dt', function(e, settings, json) {
                    if (json) {
                        jumlahMenunggu = json.menunggu ?? 0;
                        $('#n-menunggu').text(jumlahMenunggu);
                        $('#n-kembali').text(json.kembali ?? 0);
                        $('#n-tuntas').text(json.tuntas ?? 0);
                        $('#btn-tuntas-semua').toggleClass('d-none', jumlahMenunggu === 0);
                    }
                });

                // ---- Tuntas semua yang menunggu pada DO ini ----
                $('#btn-tuntas-semua').on('click', function() {
                    Swal.fire({
                        icon: 'question',
                        title: 'Tandai semua tuntas?',
                        html: jumlahMenunggu + ' nomor seri yang masih menunggu ditandai tuntas ' +
                            '(seluruh karung terpakai, tidak ada sisa). Yang sudah di-IN sisa tidak berubah. ' +
                            'Hanya admin atau master yang bisa membatalkan tanda ini.',
                        showCancelButton: true,
                        confirmButtonText: 'Tandai tuntas',
                        cancelButtonText: 'Batal'
                    }).then((hasil) => {
                        if (!hasil.isConfirmed) {
                            return;
                        }

                        $.post('{{ route('sisa.tuntasSemua', $out->id) }}', {
                                '_token': '{{ csrf_token() }}'
                            })
                            .done((res) => {
                                tabel.ajax.reload(null, false);
                                toast(res);
                            })
                            .fail((xhr) => {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Oops...',
                                    html: pesanError(xhr, 'Gagal menandai tuntas')
                                });
                            });
                    });
                });

                // ---- IN sisa ----
                $(document).on('click', '.btn-in-sisa', function() {
                    const b = $(this);
                    karungKeluar = parseInt(b.data('karung'), 10);

                    $('#form-sisa').attr('action', b.data('url'))[0].reset();
                    $('#form-sisa .with-errors').text('');
                    $('#ringkasan').text('');
                    $('#karung').attr('max', karungKeluar);

                    $('#info-sisa').html(
                        '<b>' + esc(String(b.data('serial'))) + '</b> (' + esc(String(b.data('item'))) +
                        ')<br>' +
                        'DO ' + esc(String(b.data('do'))) + ' &middot; tujuan ' + esc(String(b.data(
                            'tujuan'))) + '<br>' +
                        'Keluar ' + karungKeluar + ' karung dari CS ' + esc(String(b.data('cs') || '-')) +
                        ' / PID ' + esc(String(b.data('pid') || '-'))
                    );

                    $('#modal-sisa').modal('show');
                });

                $('#modal-sisa').on('shown.bs.modal', () => $('#karung').trigger('focus'));

                $('#karung').on('input', ringkasan);

                $('#form-sisa input').on('input', function() {
                    $('#form-sisa [data-error-for="' + this.name + '"]').text('');
                });

                $('#form-sisa').on('submit', function(e) {
                    e.preventDefault();

                    const form = $(this);
                    const tombol = $('#btn-simpan-sisa').prop('disabled', true);
                    form.find('.with-errors').text('');

                    $.ajax({
                            url: form.attr('action'),
                            type: 'POST',
                            data: form.serialize()
                        })
                        .done(() => {
                            $('#modal-sisa').modal('hide');
                            tabel.ajax.reload(null, false);
                            toast('Sisa berhasil di-IN');
                        })
                        .fail((xhr) => {
                            const errs = xhr.responseJSON?.errors;
                            let tampilDiForm = false;

                            if (xhr.status === 422 && errs) {
                                Object.keys(errs).forEach((kolom) => {
                                    const span = form.find('[data-error-for="' + kolom + '"]');
                                    if (span.length) {
                                        span.text(errs[kolom][0]);
                                        tampilDiForm = true;
                                    }
                                });
                            }

                            if (!tampilDiForm) {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Oops...',
                                    html: pesanError(xhr, 'Sisa gagal di-IN')
                                });
                            }
                        })
                        .always(() => tombol.prop('disabled', false));
                });

                // ---- Tuntas (tidak ada sisa) ----
                $(document).on('click', '.btn-tuntas', function() {
                    const url = $(this).data('url');
                    const serial = esc(String($(this).data('serial')));
                    const karung = esc(String($(this).data('karung')));

                    Swal.fire({
                        icon: 'question',
                        title: 'Tandai ' + serial + ' tuntas?',
                        html: 'Artinya seluruh ' + karung +
                            ' karung terpakai, tidak ada sisa yang kembali. ' +
                            'Hanya admin atau master yang bisa membatalkan tanda ini.',
                        showCancelButton: true,
                        confirmButtonText: 'Tandai tuntas',
                        cancelButtonText: 'Batal'
                    }).then((hasil) => {
                        if (!hasil.isConfirmed) {
                            return;
                        }

                        $.post(url, {
                                '_token': '{{ csrf_token() }}'
                            })
                            .done(() => {
                                tabel.ajax.reload(null, false);
                                toast('Ditandai tuntas');
                            })
                            .fail((xhr) => {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Oops...',
                                    html: pesanError(xhr, 'Gagal menandai tuntas')
                                });
                            });
                    });
                });

                // ---- Batal tuntas (admin) ----
                $(document).on('click', '.btn-batal-tuntas', function() {
                    const url = $(this).data('url');
                    const serial = esc(String($(this).data('serial')));

                    Swal.fire({
                        icon: 'warning',
                        title: 'Batalkan tuntas ' + serial + '?',
                        text: 'Nomor seri kembali ke daftar Menunggu dan sisanya bisa di-IN.',
                        showCancelButton: true,
                        confirmButtonText: 'Batalkan tuntas',
                        cancelButtonText: 'Kembali'
                    }).then((hasil) => {
                        if (!hasil.isConfirmed) {
                            return;
                        }

                        $.post(url, {
                                '_token': '{{ csrf_token() }}'
                            })
                            .done(() => {
                                tabel.ajax.reload(null, false);
                                toast('Tuntas dibatalkan');
                            })
                            .fail((xhr) => {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Oops...',
                                    html: pesanError(xhr, 'Gagal membatalkan tuntas')
                                });
                            });
                    });
                });

                // ---- Batalkan IN sisa (admin, jejak tetap di riwayat) ----
                $(document).on('click', '.btn-batal-sisa', function() {
                    const url = $(this).data('url');
                    const serial = esc(String($(this).data('serial')));

                    Swal.fire({
                        icon: 'warning',
                        title: 'Batalkan IN sisa ' + serial + '?',
                        html: 'Nomor seri kembali berstatus OUT dan bisa di-IN sisa lagi. ' +
                            'Hanya bisa kalau belum ada kejadian lain sesudahnya.',
                        input: 'text',
                        inputPlaceholder: 'Alasan pembatalan (wajib)',
                        inputValidator: (nilai) => !nilai.trim() ? 'Alasan wajib diisi' : undefined,
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        confirmButtonText: 'Batalkan',
                        cancelButtonText: 'Kembali'
                    }).then((hasil) => {
                        if (!hasil.isConfirmed) {
                            return;
                        }

                        $.post(url, {
                                '_token': '{{ csrf_token() }}',
                                'alasan': hasil.value
                            })
                            .done(() => {
                                tabel.ajax.reload(null, false);
                                toast('IN sisa dibatalkan');
                            })
                            .fail((xhr) => {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Oops...',
                                    html: pesanError(xhr, 'IN sisa gagal dibatalkan')
                                });
                            });
                    });
                });
            });
        </script>
    @endpush
