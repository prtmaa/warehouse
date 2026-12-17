@extends('layouts.master')

@section('tittle')
    Outbound
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"> <a href="{{ url('/') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Warehouse</li>
    <li class="breadcrumb-item active">OUT</li>
@endsection

@section('content')
    <div class="container-fluid">

        <div class="row">

            <section class="col-lg-12 connectedSortable">

                @if ($bolehInput)
                    <div class="card">

                        <div class="card-body">
                            <form id="form-out" action="{{ route('out.store') }}" method="post" autocomplete="off">
                                @csrf

                                <div class="form-row">
                                    <div class="form-group col-12 col-md-3">
                                        <label for="trx_date">Tanggal</label>
                                        <input type="date" name="trx_date" id="trx_date" class="form-control"
                                            value="{{ now()->toDateString() }}" required>
                                        <span class="help-block with-errors" data-error-for="trx_date"></span>
                                    </div>

                                    <div class="form-group col-12 col-md-5">
                                        <label for="tujuan_id">Tujuan</label>
                                        <select name="tujuan_id" id="tujuan_id" class="form-control" required>
                                            <option></option>
                                        </select>
                                        <span class="help-block with-errors" data-error-for="tujuan_id"></span>
                                        <small><a href="{{ route('tujuan.index') }}">Kelola tujuan</a></small>
                                    </div>

                                    <div class="form-group col-12 col-md-4">
                                        <label for="notes">Catatan (opsional)</label>
                                        <input type="text" name="notes" id="notes" class="form-control"
                                            maxlength="500">
                                        <span class="help-block with-errors" data-error-for="notes"></span>
                                    </div>
                                </div>

                                <button type="submit" id="btn-buat" class="btn btn-primary">
                                    <i class="fa fa-plus"></i> Buat Draft
                                </button>
                                <small class="text-muted ml-2">
                                    Nomor DO dibuat otomatis. Draft belum mengubah stok, barang baru keluar setelah
                                    diposting.
                                </small>
                            </form>
                        </div>
                    </div>
                @endif

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <h3 class="card-title">Daftar OUT</h3>
                        <select id="filter-status" class="form-control form-control-sm" style="width: auto;">
                            <option value="">Semua</option>
                            <option value="draft">Draft</option>
                            <option value="posted">Posted</option>
                            <option value="batal">Dibatalkan</option>
                        </select>
                    </div>
                    <div class="card-body table-responsive">
                        <table id="tabel-out" class="table text-center table-bordered">
                            <thead>
                                <th style="width: 20px;">No</th>
                                <th>Tanggal</th>
                                <th>Nomor DO</th>
                                <th>Tujuan</th>
                                <th>Nomor Seri</th>
                                <th>Karung</th>
                                <th>Status</th>
                                <th>Dibuat Oleh</th>
                                <th style="width: 130px;">Aksi</th>
                            </thead>
                            <tbody>

                            </tbody>
                        </table>
                        <small class="text-muted">
                            Karung pada OUT yang sudah diposting adalah yang dimuat (keluar dikurangi sisa yang di-IN
                            kembali). Selama sisanya belum dicatat, angkanya masih sama dengan karung keluar.
                        </small>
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
                $('#tujuan_id').select2({
                    placeholder: 'Pilih tujuan',
                    width: '100%',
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

                const tabelOut = $('#tabel-out').DataTable({
                    processing: true,
                    serverSide: true,
                    deferRender: true,
                    autoWidth: false,
                    responsive: true,
                    "language": {
                        "sProcessing": "Sedang memproses...",
                        "sLengthMenu": "Tampilkan _MENU_ entri",
                        "sZeroRecords": "Belum ada OUT",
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
                        url: '{{ route('out.data') }}',
                        data: function(d) {
                            d.status = $('#filter-status').val();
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
                            data: 'karung_txt',
                            searchable: false,
                            orderable: false
                        },
                        {
                            data: 'status_label',
                            searchable: false,
                            orderable: false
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

                $('#filter-status').on('change', () => tabelOut.ajax.reload());

                // pesan error milik kolom tampil di bawah input; error lain lewat pop-up
                $('#form-out input').on('input', function() {
                    $('#form-out [data-error-for="' + this.name + '"]').text('');
                });

                $('#tujuan_id').on('change', function() {
                    $('#form-out [data-error-for="tujuan_id"]').text('');
                });

                $('#form-out').on('submit', function(e) {
                    e.preventDefault();

                    const form = $(this);
                    const tombol = $('#btn-buat').prop('disabled', true);
                    form.find('.with-errors').text('');

                    $.ajax({
                            url: form.attr('action'),
                            type: 'POST',
                            data: form.serialize()
                        })
                        .done((res) => {
                            window.location.href = res.url;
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
                                    html: pesanError(xhr, 'Draft gagal dibuat')
                                });
                            }

                            tombol.prop('disabled', false);
                        });
                });

                // Hapus draft
                $(document).on('click', '.btn-hapus-draft', function() {
                    const url = $(this).data('url');
                    const nomorDo = esc(String($(this).data('do')));

                    Swal.fire({
                        icon: 'warning',
                        title: 'Hapus draft DO ' + nomorDo + '?',
                        text: 'Draft dihapus dan tidak bisa dikembalikan. Stok tidak terpengaruh.',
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
                            .done(() => tabelOut.ajax.reload(null, false))
                            .fail((xhr) => {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Oops...',
                                    html: pesanError(xhr, 'Draft gagal dihapus')
                                });
                            });
                    });
                });
            });
        </script>
    @endpush
