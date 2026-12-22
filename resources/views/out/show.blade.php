@extends('layouts.master')

@section('tittle')
    OUT Barang
@endsection

@php
    $draft = $out->status === 'draft' && !$out->voided_at;
    $batal = (bool) $out->voided_at;
@endphp

@section('breadcrumb')
    <li class="breadcrumb-item"> <a href="{{ url('/') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Gudang</li>
    <li class="breadcrumb-item"><a href="{{ route('out.index') }}">OUT</a></li>
    <li class="breadcrumb-item active">DO {{ $nomorDo }}</li>
@endsection

@section('content')
    <div class="container-fluid">

        <div class="row">

            <section class="col-lg-12 connectedSortable">

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <h3 class="card-title">
                            OUT - DO {{ $nomorDo }}
                            @if ($batal)
                                <span class="badge badge-secondary ml-1">Dibatalkan</span>
                            @elseif ($draft)
                                <span class="badge badge-warning ml-1">Draft</span>
                            @else
                                <span class="badge badge-success ml-1">Posted</span>
                            @endif
                        </h3>
                        <div>
                            <a href="{{ route('export.out', $out->id) }}" class="btn btn-success btn-sm">
                                <i class="fa fa-file-excel"></i> Excel
                            </a>
                            @if ($draft && $bolehInput)
                                <button type="button" id="btn-edit" class="btn btn-warning btn-sm" data-toggle="modal"
                                    data-target="#modal-edit">
                                    <i class="fa fa-pen"></i> Ubah
                                </button>
                                <button type="button" id="btn-hapus-draft" class="btn btn-danger btn-sm">
                                    <i class="fa fa-trash"></i> Hapus Draft
                                </button>
                            @endif
                            @if (!$draft && !$batal)
                                <a href="{{ route('sisa.show', $out->id) }}" class="btn btn-info btn-sm">
                                    <i class="fa fa-rotate-left"></i> IN Sisa
                                </a>
                            @endif
                            @if (!$draft && !$batal && $bolehKoreksi)
                                <button type="button" id="btn-batalkan" class="btn btn-danger btn-sm">
                                    <i class="fa fa-ban"></i> Batalkan OUT
                                </button>
                            @endif
                            <a href="{{ route('out.index') }}" class="btn btn-secondary btn-sm">
                                <i class="fa fa-list"></i> Daftar OUT
                            </a>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="row">
                            <div class="col-6 col-md-3 mb-2">
                                <small class="text-muted d-block">Tanggal</small>
                                <span id="info-tanggal">{{ $out->trx_date->format('d-m-Y') }}</span>
                            </div>
                            <div class="col-6 col-md-3 mb-2">
                                <small class="text-muted d-block">Nomor DO</small>
                                <span id="info-do">{{ $nomorDo }}</span>
                            </div>
                            <div class="col-12 col-md-3 mb-2">
                                <small class="text-muted d-block">Tujuan</small>
                                <span id="info-tujuan">{{ $out->tujuan->name ?? '-' }}</span>
                            </div>
                            <div class="col-12 col-md-3 mb-2">
                                <small class="text-muted d-block">Catatan</small>
                                <span id="info-notes">{{ $out->notes ?: '-' }}</span>
                            </div>
                        </div>

                        @if (!$draft && !$batal && $out->posted_at)
                            <small class="text-muted">
                                Diposting {{ $out->posted_at->format('d-m-Y H:i') }}.
                            </small>
                        @endif
                        @if ($batal)
                            <div class="alert alert-secondary mt-2 mb-0">
                                OUT ini sudah dibatalkan. Nomor seri di bawah dikembalikan ke gudang.
                            </div>
                        @endif
                    </div>
                </div>

                @if ($draft && $bolehInput)
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Tambah Nomor Seri</h3>
                        </div>
                        <div class="card-body">
                            <form id="form-scan" action="{{ route('out.addSerial', $out->id) }}" method="post"
                                autocomplete="off">
                                @csrf
                                <div class="input-group" style="max-width: 480px;">
                                    <input type="text" name="serial_no" id="serial_no" class="form-control"
                                        list="daftar-serial"
                                        placeholder="Ketik atau scan nomor seri, PID, atau kode produksi, lalu Enter"
                                        autofocus required>
                                    <datalist id="daftar-serial"></datalist>
                                    <div class="input-group-append">
                                        <button type="submit" id="btn-tambah" class="btn btn-primary">
                                            <i class="fa fa-plus"></i> Tambah
                                        </button>
                                    </div>
                                </div>
                                <small class="text-muted d-block mt-2">
                                    Cari dengan nomor seri, PID, atau kode produksi. Kalau satu PID atau kode produksi
                                    berisi lebih dari satu nomor seri, pilih nomor seri dari saran. Hanya nomor seri yang
                                    ada di gudang. Seluruh karung nomor seri ikut keluar.
                                </small>
                            </form>
                        </div>
                    </div>
                @endif

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <h3 class="card-title">
                            Nomor Seri
                            <span class="badge badge-primary ml-1"><span id="jumlah">0</span> nomor seri</span>
                            <span class="badge badge-info"><span id="total-karung">0</span>
                                karung{{ $draft ? '' : ' dimuat' }}</span>
                            @if (!$draft)
                                <span class="badge badge-light border" id="rincian-karung" style="display: none;">
                                    keluar <span id="total-keluar">0</span>, sisa <span id="total-kembali">0</span>
                                </span>
                                <span class="badge badge-warning" id="info-menunggu" style="display: none;">
                                    <span id="n-menunggu">0</span> belum dicek sisanya
                                </span>
                            @endif
                        </h3>
                        @if ($draft && $bolehInput)
                            <button type="button" id="btn-posting" class="btn btn-success btn-sm" disabled>
                                <i class="fa fa-paper-plane"></i> Posting
                            </button>
                        @endif
                    </div>
                    <div class="card-body table-responsive">
                        <table id="tabel-serial" class="table text-center table-bordered">
                            <thead>
                                <th style="width: 20px;">No</th>
                                <th>Item</th>
                                <th>Kode Produksi</th>
                                <th>No Seri</th>
                                <th>CS</th>
                                <th>PID</th>
                                <th>{{ $draft ? 'Karung' : 'Karung Keluar' }}</th>
                                <th>Sisa Kembali</th>
                                <th>Karung Dimuat</th>
                                <th>Status Sisa</th>
                                <th style="width: 60px;">Aksi</th>
                            </thead>
                            <tbody>

                            </tbody>
                        </table>
                        @if ($draft)
                            <small class="text-muted">
                                CS, PID, dan karung di atas adalah kondisi sekarang. Nilai yang keluar dikunci saat posting.
                            </small>
                        @else
                            <small class="text-muted">
                                CS, PID, dan karung keluar adalah kondisi saat barang keluar. Karung dimuat = karung
                                keluar dikurangi sisa yang di-IN kembali. Nomor seri yang sisanya belum dicek tampil
                                sementara sebesar karung keluar.
                            </small>
                        @endif
                    </div>
                </div>

            </section>
        </div>

        @if ($draft && $bolehInput)
            <div class="modal fade" id="modal-edit" role="dialog" aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <form id="form-edit" action="{{ route('out.update', $out->id) }}" method="post"
                        autocomplete="off">
                        @csrf
                        @method('put')

                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Ubah Draft OUT</h5>
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                            <div class="modal-body">
                                <div class="form-group">
                                    <label for="edit_trx_date">Tanggal</label>
                                    <input type="date" name="trx_date" id="edit_trx_date" class="form-control"
                                        value="{{ $out->trx_date->toDateString() }}" required>
                                    <span class="help-block with-errors" data-error-for="trx_date"></span>
                                </div>
                                <div class="form-group">
                                    <label>Nomor DO</label>
                                    <input type="text" class="form-control" value="{{ $nomorDo }}" readonly>
                                    <small class="text-muted">Dibuat otomatis, tidak bisa diubah.</small>
                                </div>
                                <div class="form-group">
                                    <label for="edit_tujuan_id">Tujuan</label>
                                    <select name="tujuan_id" id="edit_tujuan_id" class="form-control" required>
                                        @if ($out->tujuan)
                                            <option value="{{ $out->tujuan_id }}" selected>{{ $out->tujuan->name }}
                                            </option>
                                        @endif
                                    </select>
                                    <span class="help-block with-errors" data-error-for="tujuan_id"></span>
                                </div>
                                <div class="form-group">
                                    <label for="edit_notes">Catatan (opsional)</label>
                                    <input type="text" name="notes" id="edit_notes" class="form-control"
                                        value="{{ $out->notes }}" maxlength="500">
                                    <span class="help-block with-errors" data-error-for="notes"></span>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">
                                    <i class="fa fa-xmark"></i> Batal
                                </button>
                                <button type="submit" id="btn-simpan-edit" class="btn btn-sm btn-primary">
                                    <i class="fa fa-save"></i> Simpan
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endsection

    @push('js')
        {{-- Hapus dua baris ini kalau Select2 sudah dimuat di layouts.master --}}
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

        <script>
            const adaDraft = {{ $draft ? 'true' : 'false' }};
            let table;
            let jumlahSerial = 0;
            let totalKarung = 0;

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

            $(function() {
                $('#edit_tujuan_id').select2({
                    placeholder: 'Pilih tujuan',
                    width: '100%',
                    dropdownParent: $('#modal-edit'),
                    language: {
                        noResults: () => 'Tujuan tidak ditemukan',
                        searching: () => 'Mencari...'
                    },
                    ajax: {
                        url: '{{ route('tujuan.cari') }}',
                        dataType: 'json',
                        delay: 250,
                        data: (params) => ({
                            q: params.term || '',
                            page: params.page || 1
                        }),
                        processResults: (data) => ({
                            results: data.results,
                            pagination: data.pagination
                        })
                    }
                });

                // fokus ke kolom pencarian saat dropdown Select2 dibuka
                $(document).on('select2:open', () => {
                    setTimeout(() => {
                        const kolom = document.querySelector(
                            '.select2-container--open .select2-search__field');
                        if (kolom) kolom.focus();
                    }, 0);
                });

                table = $('#tabel-serial').DataTable({
                    processing: true,
                    serverSide: true,
                    deferRender: true,
                    autoWidth: false,
                    responsive: true,
                    "language": {
                        "sProcessing": "Sedang memproses...",
                        "sLengthMenu": "Tampilkan _MENU_ entri",
                        "sZeroRecords": "Belum ada nomor seri",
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
                        url: '{{ route('out.serialData', $out->id) }}',
                    },
                    order: [], // urutan dari server: terbaru di atas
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
                            data: 'kode_produksi',
                            name: 'serials.kode_produksi',
                            defaultContent: '-'
                        },
                        {
                            data: 'serial_no',
                            name: 'serials.serial_no'
                        },
                        {
                            data: 'cs',
                            name: '{{ $draft ? 'serials.cs' : 'transaction_items.cs' }}'
                        },
                        {
                            data: 'pid',
                            name: '{{ $draft ? 'serials.pid' : 'transaction_items.pid' }}'
                        },
                        {
                            data: 'karung',
                            name: '{{ $draft ? 'serials.karung' : 'transaction_items.karung' }}'
                        },
                        {
                            data: 'kembali_txt',
                            searchable: false,
                            orderable: false,
                            visible: !adaDraft
                        },
                        {
                            data: 'dimuat',
                            searchable: false,
                            orderable: false,
                            visible: !adaDraft
                        },
                        {
                            data: 'status_sisa',
                            searchable: false,
                            orderable: false,
                            visible: !adaDraft
                        },
                        {
                            data: 'aksi',
                            searchable: false,
                            orderable: false,
                            visible: adaDraft
                        },
                    ]
                });

                table.on('xhr.dt', function(e, settings, json) {
                    if (json) {
                        jumlahSerial = json.recordsTotal;
                        totalKarung = json.total_karung ?? 0;
                        $('#jumlah').text(jumlahSerial);
                        $('#total-karung').text(totalKarung);

                        if (!adaDraft) {
                            $('#total-keluar').text(json.total_keluar ?? 0);
                            $('#total-kembali').text(json.total_kembali ?? 0);
                            $('#rincian-karung').toggle((json.total_kembali ?? 0) > 0);
                            $('#n-menunggu').text(json.menunggu ?? 0);
                            $('#info-menunggu').toggle((json.menunggu ?? 0) > 0);
                        }

                        $('#btn-posting').prop('disabled', jumlahSerial === 0);
                    }
                });

                // ---- Tambah nomor seri (ketik atau scan, Enter) ----
                let timerSaran = null;

                $('#serial_no').on('input', function() {
                    const q = $(this).val().trim();
                    clearTimeout(timerSaran);

                    if (q.length < 2) {
                        $('#daftar-serial').empty();
                        return;
                    }

                    timerSaran = setTimeout(() => {
                        $.get('{{ route('out.cari', $out->id) }}', {
                            q: q
                        }).done((daftar) => {
                            const opsi = daftar.map((s) => $('<option>').val(s.serial_no).text(s
                                .label));
                            $('#daftar-serial').empty().append(opsi);
                        });
                    }, 250);
                });

                $('#form-scan').on('submit', function(e) {
                    e.preventDefault();

                    const form = $(this);
                    const nomor = $('#serial_no').val().trim();

                    if (nomor === '') {
                        return;
                    }

                    const tombol = $('#btn-tambah').prop('disabled', true);

                    $.ajax({
                            url: form.attr('action'),
                            type: 'POST',
                            data: form.serialize()
                        })
                        .done((res) => {
                            table.ajax.reload(null, false);
                            toast(res.serial ? 'Ditambahkan: ' + res.serial : 'Ditambahkan');
                            $('#serial_no').val('').focus();
                            $('#daftar-serial').empty();
                        })
                        .fail((xhr) => {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Oops...',
                                html: pesanError(xhr, 'Nomor seri gagal ditambahkan')
                            }).then(() => {
                                $('#serial_no').trigger('focus').select();
                            });
                        })
                        .always(() => {
                            tombol.prop('disabled', false);
                        });
                });

                // ---- Keluarkan satu nomor seri dari draft ----
                $(document).on('click', '.btn-hapus-baris', function() {
                    const url = $(this).data('url');
                    const serial = esc(String($(this).data('serial')));

                    Swal.fire({
                        icon: 'warning',
                        title: 'Keluarkan ' + serial + ' dari draft?',
                        text: 'Nomor seri tetap ada di gudang.',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        confirmButtonText: 'Keluarkan',
                        cancelButtonText: 'Batal'
                    }).then((hasil) => {
                        if (!hasil.isConfirmed) {
                            return;
                        }

                        $.post(url, {
                                '_token': '{{ csrf_token() }}',
                                '_method': 'delete'
                            })
                            .done(() => {
                                table.ajax.reload(null, false);
                                toast('Dikeluarkan dari draft');
                            })
                            .fail((xhr) => {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Oops...',
                                    html: pesanError(xhr, 'Gagal menghapus')
                                });
                            });
                    });
                });

                // ---- Posting ----
                $('#btn-posting').on('click', function() {
                    Swal.fire({
                        icon: 'question',
                        title: 'Posting OUT DO {{ $nomorDo }}?',
                        html: jumlahSerial + ' nomor seri (' + totalKarung +
                            ' karung) akan keluar.<br>' +
                            'CS dan PID dikosongkan. Setelah diposting, hanya admin atau master yang bisa membatalkan.',
                        showCancelButton: true,
                        confirmButtonColor: '#28a745',
                        confirmButtonText: 'Posting',
                        cancelButtonText: 'Batal'
                    }).then((hasil) => {
                        if (!hasil.isConfirmed) {
                            return;
                        }

                        const tombol = $('#btn-posting').prop('disabled', true);

                        $.post('{{ route('out.post', $out->id) }}', {
                                '_token': '{{ csrf_token() }}'
                            })
                            .done(() => window.location.reload())
                            .fail((xhr) => {
                                tombol.prop('disabled', false);
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Posting gagal',
                                    html: pesanError(xhr, 'Posting gagal')
                                });
                            });
                    });
                });

                // ---- Ubah header draft ----
                $('#form-edit input').on('input', function() {
                    $('#form-edit [data-error-for="' + this.name + '"]').text('');
                });

                $('#edit_tujuan_id').on('change', function() {
                    $('#form-edit [data-error-for="tujuan_id"]').text('');
                });

                $('#form-edit').on('submit', function(e) {
                    e.preventDefault();

                    const form = $(this);
                    const tombol = $('#btn-simpan-edit').prop('disabled', true);
                    form.find('.with-errors').text('');

                    $.ajax({
                            url: form.attr('action'),
                            type: 'POST',
                            data: form.serialize()
                        })
                        .done(() => window.location.reload())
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
                                    html: pesanError(xhr, 'Draft gagal diubah')
                                });
                            }

                            tombol.prop('disabled', false);
                        });
                });

                $('#modal-edit').on('shown.bs.modal', function() {
                    $(this).find('[name=trx_date]').trigger('focus');
                });

                // ---- Hapus draft ----
                $('#btn-hapus-draft').on('click', function() {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Hapus draft ini?',
                        text: 'Draft dihapus dan tidak bisa dikembalikan. Stok tidak terpengaruh.',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        confirmButtonText: 'Hapus',
                        cancelButtonText: 'Batal'
                    }).then((hasil) => {
                        if (!hasil.isConfirmed) {
                            return;
                        }

                        $.post('{{ route('out.destroy', $out->id) }}', {
                                '_token': '{{ csrf_token() }}',
                                '_method': 'delete'
                            })
                            .done(() => {
                                window.location.href = '{{ route('out.index') }}';
                            })
                            .fail((xhr) => {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Oops...',
                                    html: pesanError(xhr, 'Draft gagal dihapus')
                                });
                            });
                    });
                });

                // ---- Batalkan OUT yang sudah diposting (admin) ----
                $('#btn-batalkan').on('click', function() {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Batalkan OUT ini?',
                        html: 'Semua nomor seri dikembalikan ke CS dan PID semula. ' +
                            'Hanya bisa kalau belum ada kejadian lain sesudahnya pada nomor seri itu.',
                        input: 'text',
                        inputPlaceholder: 'Alasan pembatalan (wajib)',
                        inputValidator: (nilai) => !nilai.trim() ? 'Alasan wajib diisi' : undefined,
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        confirmButtonText: 'Batalkan OUT',
                        cancelButtonText: 'Kembali'
                    }).then((hasil) => {
                        if (!hasil.isConfirmed) {
                            return;
                        }

                        $.post('{{ route('koreksi.voidTransaction', $out->id) }}', {
                                '_token': '{{ csrf_token() }}',
                                'alasan': hasil.value
                            })
                            .done(() => window.location.reload())
                            .fail((xhr) => {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Oops...',
                                    html: pesanError(xhr, 'OUT gagal dibatalkan')
                                });
                            });
                    });
                });
            });
        </script>
    @endpush
