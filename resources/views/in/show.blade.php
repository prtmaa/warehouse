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
                                <div class="form-group col-12 col-md-2">
                                    <label for="item_id">Item</label>
                                    <select name="item_id" id="item_id" class="form-control" required>
                                        <option value=""></option>
                                        @foreach ($items as $item)
                                            <option value="{{ $item->id }}">{{ $item->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="form-group col-12 col-md-2">
                                    <label for="kode_produksi">Kode Produksi</label>
                                    <input type="text" name="kode_produksi" class="form-control text-uppercase"
                                        autocomplete="off">
                                </div>

                                <div class="form-group col-12 col-md-2">
                                    <label for="serial_no">No Seri</label>
                                    <input type="text" name="serial_no" id="serial_no" class="form-control" required>
                                </div>

                                <div class="form-group col-6 col-md-2">
                                    <label for="cs">CS</label>
                                    <select name="cs" id="cs" class="form-control">
                                        <option value=""></option>
                                        <option value="1">1</option>
                                        <option value="2">2</option>
                                        <option value="5">5</option>
                                    </select>
                                </div>

                                <div class="form-group col-6 col-md-2">
                                    <label for="pid">PID / Rak</label>
                                    <select name="pid" id="pid" class="form-control">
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
                            <small class="text-muted ml-2">Setelah simpan, hanya No Seri yang dikosongkan. CS dan PID
                                boleh dikosongkan dulu, diisi nanti lewat tombol di kolom Aksi.</small>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <h3 class="card-title">Nomor Seri Masuk</h3>
                        <div class="form-inline">
                            <label for="f-item" class="mr-2 mb-0">Filter item</label>
                            <select id="f-item" class="form-control form-control-sm" style="min-width: 200px;">
                                <option value="">Semua item</option>
                            </select>
                        </div>
                    </div>
                    <div class="card-body table-responsive">
                        <table id="tabel-serial" class="table text-center table-bordered">
                            <thead>
                                <th style="width: 20px;">No</th>
                                <th>Item</th>
                                <th>No Seri</th>
                                <th>CS</th>
                                <th>PID</th>
                                <th>Kode Produksi</th>
                                <th>Karung</th>
                                <th>Diinput Oleh</th>
                                <th style="width: 250px;">Aksi</th>
                            </thead>
                            <tbody>

                            </tbody>
                        </table>
                    </div>
                </div>

            </section>
        </div>
    </div>
@endsection

@push('js')
    {{-- Hapus dua baris ini kalau Select2 sudah dimuat di layouts.master --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <style>
        /* input di dalam SweetAlert (edit CS / PID) */
        .swal2-popup .swal-input-bs {
            display: block;
            width: 80%;
            max-width: 100%;
            height: calc(2.25rem + 2px);
            margin: 1em auto;
            padding: .375rem .75rem;
            font-size: 1rem;
            box-shadow: none;
        }

        .swal2-popup .swal2-input-label {
            font-size: .9rem;
            color: #6c757d;
        }
    </style>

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

        function toast(judul, timer = 1500) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: judul,
                showConfirmButton: false,
                timer: timer
            });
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

            // setelah item dipilih, ke Kode Produksi (boleh dilewati dengan Tab)
            $('#item_id').on('select2:select', function() {
                $('#kode_produksi').focus();
            });

            $('#cs').select2({
                placeholder: 'Pilih CS',
                allowClear: true,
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
                allowClear: true,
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
                    data: function(d) {
                        d.item_id = $('#f-item').val() || '';
                    }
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
                        data: 'kode_produksi',
                        name: 'serials.kode_produksi',
                        defaultContent: '-'
                    },
                    {
                        data: 'karung',
                        name: 'transaction_items.karung'
                    },
                    {
                        data: 'input_by',
                        searchable: false,
                        orderable: false,
                        defaultContent: '-'
                    },
                    {
                        data: 'aksi',
                        searchable: false,
                        orderable: false
                    },
                ]
            });

            // jumlah nomor seri pada badge + pilihan filter item
            table.on('xhr.dt', function(e, settings, json) {
                if (!json) {
                    return;
                }

                // badge dan tombol tanggal memakai jumlah seluruh tanggal (tidak terpengaruh filter)
                const total = json.total_semua ?? json.recordsTotal;
                $('#jumlah').text(total);
                $('#aksi-tanggal').toggleClass('d-none', total > 0);

                // pilihan filter: hanya item yang sudah diinput pada tanggal ini
                const dipilih = $('#f-item').val() || '';
                const opsi = [$('<option>').val('').text('Semua item')];

                (json.daftar_item || []).forEach((it) => {
                    opsi.push($('<option>').val(it.id).text(it.name));
                });

                $('#f-item').empty().append(opsi).val(dipilih);

                // item yang dipilih sudah tidak punya nomor seri lagi: kembali ke semua item
                if (dipilih !== '' && $('#f-item').val() !== dipilih) {
                    $('#f-item').val('');
                    table.ajax.reload(null, false);
                }
            });

            $('#f-item').on('change', function() {
                table.ajax.reload();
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
                        toast('Tersimpan', 1200);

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

            // Isi CS yang masih kosong / "-"
            $(document).on('click', '.btn-edit-cs', function() {
                const url = $(this).data('url');
                const serial = esc(String($(this).data('serial')));

                // pilihan CS diambil dari select CS di form, jadi selalu sama
                const opsiCs = {};
                $('#cs option').each(function() {
                    if (this.value !== '') {
                        opsiCs[this.value] = this.text;
                    }
                });

                Swal.fire({
                    title: 'Isi CS ' + serial,
                    input: 'select',
                    inputOptions: opsiCs,
                    inputPlaceholder: 'Pilih CS',
                    customClass: {
                        input: 'form-control swal-input-bs'
                    },
                    inputValidator: (nilai) => !nilai ? 'CS wajib dipilih' : undefined,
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
                            'cs': hasil.value
                        })
                        .done(() => {
                            table.ajax.reload(null, false);
                            toast('CS tersimpan');
                        })
                        .fail((xhr) => {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Oops...',
                                html: pesanError(xhr, 'CS gagal diubah')
                            });
                        });
                });
            });

            $(document).on('click', '.btn-edit-pid', function() {
                const url = $(this).data('url');
                const serial = $(this).data('serial');
                const pallets = @json($pallets->pluck('pallet'));

                Swal.fire({
                    title: 'Isi PID',
                    html: '<p class="mb-2">Nomor seri: <b id="swal-serial"></b></p>' +
                        '<select id="swal-pid" style="width:100%"><option value=""></option></select>',
                    showCancelButton: true,
                    confirmButtonText: 'Simpan',
                    cancelButtonText: 'Batal',
                    didOpen: () => {
                        $('#swal-serial').text(serial);
                        pallets.forEach(p => $('#swal-pid').append(new Option(p, p)));
                        $('#swal-pid').select2({
                            placeholder: 'Pilih PID',
                            dropdownParent: $(Swal
                                .getPopup()) // agar kotak cari bisa diketik
                        });
                    },
                    preConfirm: () => $('#swal-pid').val() || Swal.showValidationMessage(
                        'PID wajib dipilih.')
                }).then(result => {
                    if (!result.value) return;

                    $.ajax({
                        url: url,
                        type: 'POST', // samakan dengan route in.ubahPid
                        data: {
                            _token: '{{ csrf_token() }}',
                            _method: 'PUT',
                            pid: result.value
                        }
                    }).done(msg => {
                        Swal.fire('Berhasil', msg, 'success');
                        $('.dataTable').DataTable().ajax.reload(null, false);
                    }).fail(xhr => {
                        Swal.fire('Gagal', xhr.responseJSON?.message || 'Terjadi kesalahan',
                            'error');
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
                            toast('Dihapus');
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

        $(document).on('input', 'input.text-uppercase', function() {
            const start = this.selectionStart;
            const end = this.selectionEnd;

            this.value = this.value.toUpperCase();
            this.setSelectionRange(start, end); // kursor tidak loncat ke akhir
        });
    </script>
@endpush
