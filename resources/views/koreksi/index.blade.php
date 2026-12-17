@extends('layouts.master')

@section('tittle')
    Koreksi Stok
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"> <a href="{{ url('/') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Gudang</li>
    <li class="breadcrumb-item active">Koreksi</li>
@endsection

@section('content')
    <div class="container-fluid">

        <div class="row">

            <section class="col-lg-12 connectedSortable">

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Koreksi Nomor Seri</h3>
                    </div>
                    <div class="card-body">
                        <form id="form-cari" autocomplete="off">
                            <label for="serial_no">Nomor seri</label>
                            <div class="input-group" style="max-width: 480px;">
                                <input type="text" id="serial_no" class="form-control" list="daftar-serial"
                                    placeholder="Ketik atau scan nomor seri, lalu Enter" autofocus>
                                <datalist id="daftar-serial"></datalist>
                                <div class="input-group-append">
                                    <button type="submit" id="btn-cari" class="btn btn-primary">
                                        <i class="fa fa-magnifying-glass"></i> Cari
                                    </button>
                                </div>
                            </div>
                            <small class="text-muted d-block mt-2">
                                Untuk menyamakan stok sistem dengan hitungan fisik. Memindah rak biasa
                                lewat MOVE.
                            </small>
                        </form>
                    </div>
                </div>

                <div class="card d-none" id="kartu-koreksi">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h3 class="card-title">Isi Hasil Hitung Fisik</h3>
                        <button type="button" id="btn-batal-form" class="btn btn-outline-secondary btn-sm">
                            <i class="fa fa-xmark"></i> Tutup
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-light border py-2" id="info-serial"></div>

                        <form id="form-koreksi" method="post" autocomplete="off">
                            @csrf

                            <div class="form-row">
                                <div class="form-group col-12 col-md-3">
                                    <label for="k-karung">Karung (fisik)</label>
                                    <input type="number" name="karung" id="k-karung" class="form-control" min="1"
                                        inputmode="numeric" required>
                                    <span class="help-block with-errors" data-error-for="karung"></span>
                                    <small id="selisih" class="d-block mt-1"></small>
                                </div>
                                <div class="form-group col-6 col-md-3">
                                    <label for="k-cs">CS</label>
                                    <input type="text" name="cs" id="k-cs" class="form-control"
                                        list="daftar-cs" required>
                                    <datalist id="daftar-cs">
                                        @foreach ($daftarCs as $nilai)
                                            <option value="{{ $nilai }}">
                                        @endforeach
                                    </datalist>
                                    <span class="help-block with-errors" data-error-for="cs"></span>
                                </div>
                                <div class="form-group col-6 col-md-3">
                                    <label for="k-pid">PID / Rak</label>
                                    <input type="text" name="pid" id="k-pid" class="form-control"
                                        list="daftar-pid" required>
                                    <datalist id="daftar-pid">
                                        @foreach ($daftarPid as $nilai)
                                            <option value="{{ $nilai }}">
                                        @endforeach
                                    </datalist>
                                    <span class="help-block with-errors" data-error-for="pid"></span>
                                </div>
                                <div class="form-group col-12 col-md-3">
                                    <label for="k-alasan">Alasan (wajib)</label>
                                    <input type="text" name="alasan" id="k-alasan" class="form-control" maxlength="255"
                                        required>
                                    <span class="help-block with-errors" data-error-for="alasan"></span>
                                </div>
                            </div>

                            <button type="submit" id="btn-simpan" class="btn btn-primary btn-sm">
                                <i class="fa fa-save"></i> Simpan Koreksi
                            </button>
                            <small id="info-sama" class="text-muted ml-2 d-none">Sama dengan data sistem, tidak ada yang
                                berubah.</small>
                            <small class="text-muted d-block mt-2">
                                Alasan tetap terisi untuk nomor seri berikutnya. Tersimpan di riwayat sebagai Koreksi,
                                lengkap dengan nilai sebelum dan sesudahnya. Kalau barang sudah habis, lakukan OUT, bukan
                                koreksi.
                            </small>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <h3 class="card-title">Riwayat Koreksi</h3>
                        <div class="form-inline">
                            <input type="date" id="f-dari" class="form-control form-control-sm mr-1"
                                title="Tanggal dari">
                            <input type="date" id="f-sampai" class="form-control form-control-sm mr-1"
                                title="Sampai">
                            <button type="button" id="btn-filter" class="btn btn-outline-secondary btn-sm">
                                <i class="fa fa-filter"></i>
                            </button>
                        </div>
                    </div>
                    <div class="card-body table-responsive">
                        <table id="tabel-koreksi" class="table text-center table-bordered">
                            <thead>
                                <th style="width: 20px;">No</th>
                                <th>Waktu Input</th>
                                <th>Tanggal</th>
                                <th>Item</th>
                                <th>No Seri</th>
                                <th>Sebelum</th>
                                <th>Sesudah</th>
                                <th>Selisih Karung</th>
                                <th>Alasan</th>
                                <th>Oleh</th>
                                <th>Status</th>
                            </thead>
                            <tbody>

                            </tbody>
                        </table>
                        <small class="text-muted">
                            -
                        </small>
                    </div>
                </div>

            </section>
        </div>
    @endsection

    @push('js')
        <script>
            let serialAktif = null;
            let tabel;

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
                    timer: 2500
                });
            }

            // bandingkan isian dengan data sistem: tampilkan selisih, matikan Simpan kalau tidak ada yang berubah
            function hitung() {
                if (!serialAktif) {
                    return;
                }

                const karung = parseInt($('#k-karung').val(), 10);
                const el = $('#selisih');

                if (isNaN(karung)) {
                    el.text('').removeClass('text-danger text-success text-muted');
                } else if (karung < 1) {
                    el.removeClass('text-success text-muted').addClass('text-danger')
                        .text('Minimal 1. Kalau sudah habis, lakukan OUT.');
                } else {
                    const d = karung - serialAktif.karung;
                    el.removeClass('text-danger text-success text-muted')
                        .addClass(d === 0 ? 'text-muted' : (d > 0 ? 'text-success' : 'text-danger'))
                        .text('Sistem ' + serialAktif.karung + ', fisik ' + karung + ', selisih ' + (d > 0 ? '+' : '') + d);
                }

                const norm = (v) => String(v || '').trim().replace(/\s+/g, ' ').toUpperCase();
                const sama = karung === serialAktif.karung &&
                    norm($('#k-cs').val()) === norm(serialAktif.cs) &&
                    norm($('#k-pid').val()) === norm(serialAktif.pid);

                $('#btn-simpan').prop('disabled', sama || isNaN(karung) || karung < 1);
                $('#info-sama').toggleClass('d-none', !sama);
            }

            function tutupForm() {
                serialAktif = null;
                $('#kartu-koreksi').addClass('d-none');
                $('#serial_no').val('').trigger('focus');
                $('#daftar-serial').empty();
            }

            function tampilkanForm(s) {
                serialAktif = s;

                $('#form-koreksi').attr('action', s.url);
                $('#form-koreksi .with-errors').text('');
                $('#k-karung').val(s.karung);
                $('#k-cs').val(s.cs);
                $('#k-pid').val(s.pid);

                $('#info-serial').html(
                    '<b>' + esc(s.serial_no) + '</b> (' + esc(s.item) + ')<br>' +
                    'Di sistem: ' + s.karung + ' karung, CS ' + esc(String(s.cs)) + ' / PID ' + esc(String(s.pid))
                );

                $('#kartu-koreksi').removeClass('d-none');
                hitung();
                $('#k-karung').trigger('focus').select();
            }

            $(function() {
                tabel = $('#tabel-koreksi').DataTable({
                    processing: true,
                    serverSide: true,
                    deferRender: true,
                    autoWidth: false,
                    responsive: true,
                    "language": {
                        "sProcessing": "Sedang memproses...",
                        "sLengthMenu": "Tampilkan _MENU_ entri",
                        "sZeroRecords": "Belum ada koreksi",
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
                        url: '{{ route('koreksi.data') }}',
                        data: function(d) {
                            d.dari = $('#f-dari').val();
                            d.sampai = $('#f-sampai').val();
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
                            data: 'sebelum',
                            searchable: false,
                            orderable: false
                        },
                        {
                            data: 'sesudah',
                            searchable: false,
                            orderable: false
                        },
                        {
                            data: 'selisih',
                            searchable: false,
                            orderable: false
                        },
                        {
                            data: 'notes',
                            name: 'h.notes',
                            defaultContent: '',
                            orderable: false
                        },
                        {
                            data: 'oleh',
                            name: 'u.name',
                            defaultContent: '-'
                        },
                        {
                            data: 'status_label',
                            searchable: false,
                            orderable: false
                        },
                    ]
                });

                $('#btn-filter').on('click', function() {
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

                    tabel.ajax.reload();
                });

                // ---- saran nomor seri saat mengetik ----
                let timerSaran = null;

                $('#serial_no').on('input', function() {
                    const q = $(this).val().trim();
                    clearTimeout(timerSaran);

                    if (q.length < 2) {
                        $('#daftar-serial').empty();
                        return;
                    }

                    timerSaran = setTimeout(() => {
                        $.get('{{ route('koreksi.saran') }}', {
                            q: q
                        }).done((daftar) => {
                            const opsi = daftar.map((s) => $('<option>').val(s.serial_no).text(s
                                .label));
                            $('#daftar-serial').empty().append(opsi);
                        });
                    }, 250);
                });

                // ---- cari nomor seri (Enter atau scan) ----
                $('#form-cari').on('submit', function(e) {
                    e.preventDefault();

                    const no = $('#serial_no').val().trim();

                    if (no === '') {
                        return;
                    }

                    const tombol = $('#btn-cari').prop('disabled', true);

                    $.get('{{ route('koreksi.cari') }}', {
                            q: no
                        })
                        .done(tampilkanForm)
                        .fail((xhr) => {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Oops...',
                                html: pesanError(xhr, 'Nomor seri gagal dicari')
                            }).then(() => $('#serial_no').trigger('focus').select());
                        })
                        .always(() => tombol.prop('disabled', false));
                });

                $('#btn-batal-form').on('click', tutupForm);

                $('#k-karung, #k-cs, #k-pid').on('input', hitung);

                $('#form-koreksi input').on('input', function() {
                    $('#form-koreksi [data-error-for="' + this.name + '"]').text('');
                });

                // ---- simpan koreksi (memakai endpoint koreksi.adjust) ----
                $('#form-koreksi').on('submit', function(e) {
                    e.preventDefault();

                    if (!serialAktif) {
                        return;
                    }

                    const form = $(this);
                    const ringkas = serialAktif.serial_no + ': ' + serialAktif.karung + ' &rarr; ' + $(
                        '#k-karung').val() + ' karung';
                    const tombol = $('#btn-simpan').prop('disabled', true);
                    form.find('.with-errors').text('');

                    $.ajax({
                            url: form.attr('action'),
                            type: 'POST',
                            data: form.serialize()
                        })
                        .done(() => {
                            toast('Koreksi tersimpan: ' + ringkas);
                            tutupForm();
                            tabel.ajax.reload(null, false);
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
                                    html: pesanError(xhr, 'Koreksi gagal disimpan')
                                });
                            }

                            hitung();
                        });
                });
            });
        </script>
    @endpush
