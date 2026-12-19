@extends('layouts.master')

@section('tittle')
    IN Blast Out
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"> <a href="{{ url('/') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Gudang</li>
    <li class="breadcrumb-item active">IN</li>
@endsection

@section('content')
    <div class="container-fluid">

        <div class="row">

            <section class="col-lg-12 connectedSortable">

                <div class="card">
                    <div class="card-body">
                        <form action="{{ route('in.open') }}" method="post">
                            @csrf
                            <label for="trx_date">Pilih tanggal</label>
                            <div class="input-group" style="max-width: 320px;">
                                <input type="date" name="trx_date" id="trx_date" class="form-control"
                                    value="{{ old('trx_date', now()->toDateString()) }}" required>
                                <div class="input-group-append">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa fa-folder-open"></i> Buka
                                    </button>
                                </div>
                            </div>
                            @error('trx_date')
                                <span class="help-block with-errors">{{ $message }}</span>
                            @enderror
                            <small class="text-muted d-block mt-2">
                                Tanggal yang sudah pernah dibuat akan dilanjutkan, bukan dibuat ulang.
                            </small>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Export Excel IN per Hari</h3>
                    </div>
                    <div class="card-body">
                        <form id="form-export-in" autocomplete="off">
                            <label for="tgl_export">Pilih tanggal</label>
                            <div class="input-group" style="max-width: 320px;">
                                <input type="date" id="tgl_export" class="form-control"
                                    value="{{ now()->toDateString() }}" required>
                                <div class="input-group-append">
                                    <button type="submit" class="btn btn-success">
                                        <i class="fa fa-file-excel"></i> Unduh
                                    </button>
                                </div>
                            </div>
                            <small class="text-muted d-block mt-2">
                                Satu sheet per user yang menginput pada hari itu. Sisa OUT yang di-IN kembali pada hari yang
                                sama ada di sheet "IN Sisa".
                            </small>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Daftar Tanggal</h3>
                    </div>
                    <div class="card-body table-responsive">
                        <table id="tabel-in" class="table text-center table-bordered">
                            <thead>
                                <th style="width: 20px;">No</th>
                                <th>Tanggal</th>
                                <th>Jumlah Nomor Seri</th>
                                <th>Dibuat Oleh</th>
                                <th style="width: 160px;">Aksi</th>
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
        <script>
            $(function() {
                $('#form-export-in').on('submit', function(e) {
                    e.preventDefault();

                    $.get('{{ route('export.in.cek') }}', {
                            tanggal: $('#tgl_export').val()
                        })
                        .done((res) => {
                            window.location.href = res.url;
                        })
                        .fail((xhr) => {
                            const pesan = xhr.responseJSON?.errors?.tanggal?.[0] ?? 'Export gagal';

                            Swal.fire({
                                icon: 'warning',
                                title: 'Oops...',
                                text: pesan
                            });
                        });
                });
            });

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
                const tabelIn = $('#tabel-in').DataTable({
                    processing: true,
                    serverSide: true,
                    deferRender: true,
                    autoWidth: false,
                    responsive: true,
                    "language": {
                        "sProcessing": "Sedang memproses...",
                        "sLengthMenu": "Tampilkan _MENU_ entri",
                        "sZeroRecords": "Tidak ditemukan data yang sesuai",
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
                        url: '{{ route('in.data') }}',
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
                            data: 'trx_date'
                        },
                        {
                            data: 'items_count',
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

                // Hapus tanggal yang masih kosong
                $(document).on('click', '.btn-hapus-tanggal', function() {
                    const url = $(this).data('url');
                    const tanggal = esc(String($(this).data('tanggal')));

                    Swal.fire({
                        icon: 'warning',
                        title: 'Hapus tanggal ' + tanggal + '?',
                        text: 'Tanggal yang kosong dihapus dan tidak bisa dikembalikan.',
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
                            .done(() => tabelIn.ajax.reload(null, false))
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
