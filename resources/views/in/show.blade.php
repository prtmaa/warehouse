@extends('layouts.master')

@section('tittle')
    IN Blast Out
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"> <a href="{{ url('/') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Gudang</li>
    <li class="breadcrumb-item"><a href="{{ route('in.index') }}">IN</a></li>
    <li class="breadcrumb-item active">{{ $in->trx_date->format('d-m-Y') }}</li>
@endsection

@section('content')
    <div class="container-fluid">

        <div class="row">

            <section class="col-lg-12 connectedSortable">

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <h3 class="card-title">
                            {{ $in->trx_date->format('d-m-Y') }}
                            <span class="badge badge-primary ml-1"><span id="jumlah">0</span> nomor seri</span>
                        </h3>
                        <div>
                            <span id="aksi-tanggal" class="{{ $punyaIsi ? 'd-none' : '' }}">
                                <button type="button" id="btn-ubah-tanggal" class="btn btn-warning btn-sm">
                                    <i class="fa fa-pen"></i> Ubah Tanggal
                                </button>
                                <button type="button" id="btn-hapus-tanggal" class="btn btn-danger btn-sm">
                                    <i class="fa fa-trash"></i> Hapus Tanggal
                                </button>
                            </span>
                            <a href="{{ route('export.in', $in->id) }}" class="btn btn-success btn-sm">
                                <i class="fa fa-file-excel"></i> Excel
                            </a>
                            <a href="{{ route('in.index') }}" class="btn btn-secondary btn-sm">
                                <i class="fa fa-list"></i> Daftar Tanggal
                            </a>
                        </div>
                    </div>

                    <div class="card-body">

                        @if ($items->isEmpty())
                            <div class="alert alert-warning">
                                Belum ada item. <a href="{{ route('item.index') }}">Tambah item dulu</a>.
                            </div>
                        @endif

                        <form id="form-serial" action="{{ route('in.addSerial', $in->id) }}" method="post"
                            autocomplete="off">
                            @csrf

                            <div class="form-row">
                                <div class="form-group col-12 col-md-3">
                                    <label for="item_id">Item</label>
                                    <select name="item_id" id="item_id" class="form-control" required>
                                        <option value=""></option>
                                        @foreach ($items as $item)
                                            <option value="{{ $item->id }}">{{ $item->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="form-group col-12 col-md-3">
                                    <label for="serial_no">No Seri</label>
                                    <input type="text" name="serial_no" id="serial_no" class="form-control" required>
                                </div>

                                <div class="form-group col-6 col-md-2">
                                    <label for="cs">CS</label>
                                    <select name="cs" id="cs" class="form-control" required>
                                        <option value="" disabled selected>Pilih CS</option>
                                        <option value="1">1</option>
                                        <option value="2">2</option>
                                        <option value="5">5</option>
                                    </select>
                                </div>

                                <div class="form-group col-6 col-md-2">
                                    <label for="pid">PID / Rak</label>
                                    {{-- <input type="text" name="pid" id="pid" class="form-control"> --}}
                                    <select name="pid" id="pid" class="form-control" required>
                                        <option value=""></option>
                                        @foreach ($pallets as $pallet)
                                            <option value="{{ $pallet->pallet }}">{{ $pallet->pallet }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="form-group col-6 col-md-2">
                                    <label for="karung">Karung</label>
                                    <input type="number" name="karung" id="karung" class="form-control" min="1"
                                        inputmode="numeric" required>
                                </div>
                            </div>

                            <button type="submit" id="btn-simpan" class="btn btn-primary">
                                <i class="fa fa-save"></i> Simpan
                            </button>
                            <small class="text-muted ml-2">Setelah simpan, hanya No Seri yang dikosongkan.</small>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Nomor Seri Masuk</h3>
                    </div>
                    <div class="card-body table-responsive">
                        <table id="tabel-serial" class="table text-center table-bordered">
                            <thead>
                                <th style="width: 20px;">No</th>
                                <th>Item</th>
                                <th>No Seri</th>
                                <th>CS</th>
                                <th>PID</th>
                                <th>Karung</th>
                                <th style="width: 170px;">Aksi</th>
                            </thead>
                            <tbody>

                            </tbody>
                        </table>
                    </div>
                </div>

            </section>
        </div>
    @endsection

    @push('js')
        {{-- Hapus dua baris ini kalau Select2 sudah dimuat di layouts.master --}}
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

        <script>
            let table;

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


            $(function() {
                $('#item_id').select2({
                    placeholder: 'Pilih item',
                    width: '100%',
                    language: {
                        noResults: () => 'Item tidak ditemukan'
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

                // setelah item dipilih, langsung ke No Seri
                $('#item_id').on('select2:select', function() {
                    $('#serial_no').focus();
                });

                $('#cs').select2({
                    placeholder: 'Pilih CS',
                    width: '100%',
                    language: {
                        noResults: () => 'CS tidak ditemukan'
                    }
                });

                $('#cs').on('select2:select', function() {
                    $('#pid').focus();
                });

                $('#pid').select2({
                    placeholder: 'Pilih PID',
                    width: '100%',
                    language: {
                        noResults: () => 'PID tidak ditemukan'
                    }
                });

                $('#pid').on('select2:select', function() {
                    $('#karung').focus();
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
                        url: '{{ route('in.serialData', $in->id) }}',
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
                            data: 'serial_no',
                            name: 'serials.serial_no'
                        },
                        {
                            data: 'cs',
                            name: 'transaction_items.cs'
                        },
                        {
                            data: 'pid',
                            name: 'transaction_items.pid'
                        },
                        {
                            data: 'karung',
                            name: 'transaction_items.karung'
                        },
                        {
                            data: 'aksi',
                            searchable: false,
                            orderable: false
                        },
                    ]
                });

                // jumlah nomor seri pada badge
                table.on('xhr.dt', function(e, settings, json) {
                    if (json) {
                        $('#jumlah').text(json.recordsTotal);
                        $('#aksi-tanggal').toggleClass('d-none', json.recordsTotal > 0);
                    }
                });

                $('#form-serial').on('submit', function(e) {
                    e.preventDefault();

                    const form = $(this);
                    const tombol = $('#btn-simpan').prop('disabled', true);

                    $.ajax({
                            url: form.attr('action'),
                            type: 'POST',
                            data: form.serialize()
                        })
                        .done(() => {
                            table.ajax.reload(null, false);

                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'success',
                                title: 'Tersimpan',
                                showConfirmButton: false,
                                timer: 1200
                            });

                            // hanya nomor seri yang dikosongkan
                            $('#serial_no').val('').focus();
                        })
                        .fail((xhr) => {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Oops...',
                                html: pesanError(xhr, 'Data gagal disimpan')
                            }).then(() => {
                                $('#serial_no').trigger('focus').select();
                            });
                        })
                        .always(() => {
                            tombol.prop('disabled', false);
                        });
                });

                // Isi PID yang masih kosong / "-"
                $(document).on('click', '.btn-edit-pid', function() {
                    const url = $(this).data('url');
                    const serial = esc(String($(this).data('serial')));

                    Swal.fire({
                        title: 'Isi PID ' + serial,
                        input: 'text',
                        inputLabel: 'PID / Rak',
                        inputAttributes: {
                            maxlength: 100,
                            autocomplete: 'off'
                        },
                        inputValidator: (nilai) => {
                            const v = (nilai || '').trim();
                            return (v === '' || v === '-') ? 'PID wajib diisi' : undefined;
                        },
                        showCancelButton: true,
                        confirmButtonText: 'Simpan',
                        cancelButtonText: 'Batal'
                    }).then((hasil) => {
                        if (!hasil.isConfirmed) {
                            return;
                        }

                        $.post(url, {
                                '_token': '{{ csrf_token() }}',
                                '_method': 'put',
                                'pid': hasil.value
                            })
                            .done(() => {
                                table.ajax.reload(null, false);

                                Swal.fire({
                                    toast: true,
                                    position: 'top-end',
                                    icon: 'success',
                                    title: 'PID tersimpan',
                                    showConfirmButton: false,
                                    timer: 1500
                                });
                            })
                            .fail((xhr) => {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Oops...',
                                    html: pesanError(xhr, 'PID gagal diubah')
                                });
                            });
                    });
                });

                // Hapus satu nomor seri yang salah ketik (belum diproses)
                $(document).on('click', '.btn-hapus-in', function() {
                    const url = $(this).data('url');
                    const serial = esc(String($(this).data('serial')));

                    Swal.fire({
                        icon: 'warning',
                        title: 'Hapus ' + serial + '?',
                        text: 'Data IN nomor seri ini dihapus dan tidak bisa dikembalikan.',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        confirmButtonText: 'Hapus',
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

                                Swal.fire({
                                    toast: true,
                                    position: 'top-end',
                                    icon: 'success',
                                    title: 'Dihapus',
                                    showConfirmButton: false,
                                    timer: 1500
                                });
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

                // Ubah tanggal (hanya selama belum ada nomor seri)
                $('#btn-ubah-tanggal').on('click', function() {
                    Swal.fire({
                        title: 'Ubah tanggal',
                        input: 'date',
                        inputValue: '{{ $in->trx_date->toDateString() }}',
                        inputValidator: (nilai) => !nilai ? 'Tanggal wajib diisi' : undefined,
                        showCancelButton: true,
                        confirmButtonText: 'Simpan',
                        cancelButtonText: 'Batal'
                    }).then((hasil) => {
                        if (!hasil.isConfirmed) {
                            return;
                        }

                        $.post('{{ route('in.ubahTanggal', $in->id) }}', {
                                '_token': '{{ csrf_token() }}',
                                'trx_date': hasil.value
                            })
                            .done(() => window.location.reload())
                            .fail((xhr) => {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Oops...',
                                    html: pesanError(xhr, 'Tanggal gagal diubah')
                                });
                            });
                    });
                });

                // Hapus tanggal kosong
                $('#btn-hapus-tanggal').on('click', function() {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Hapus tanggal ini?',
                        text: 'Tanggal yang kosong dihapus dan tidak bisa dikembalikan.',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        confirmButtonText: 'Hapus',
                        cancelButtonText: 'Batal'
                    }).then((hasil) => {
                        if (!hasil.isConfirmed) {
                            return;
                        }

                        $.post('{{ route('in.destroy', $in->id) }}', {
                                '_token': '{{ csrf_token() }}',
                                '_method': 'delete'
                            })
                            .done(() => {
                                window.location.href = '{{ route('in.index') }}';
                            })
                            .fail((xhr) => {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Oops...',
                                    html: pesanError(xhr, 'Tanggal gagal dihapus')
                                });
                            });
                    });
                });
            });
        </script>
    @endpush
