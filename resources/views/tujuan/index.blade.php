@extends('layouts.master')

@section('tittle')
    Tujuan
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"> <a href="{{ url('/') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Data</li>
    <li class="breadcrumb-item active">Tujuan</li>
@endsection

@section('content')
    <div class="container-fluid">

        <div class="row">

            <section class="col-lg-12 connectedSortable">

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <h3 class="card-title">Master Tujuan OUT</h3>
                        @if ($bolehInput)
                            <button type="button" id="btn-tambah" class="btn btn-primary btn-sm">
                                <i class="fa fa-plus"></i> Tambah
                            </button>
                        @endif
                    </div>
                    <div class="card-body table-responsive">
                        <table id="tabel-tujuan" class="table text-center table-bordered">
                            <thead>
                                <th style="width: 20px;">No</th>
                                <th>Tujuan</th>
                                <th>Dipakai di OUT</th>
                                <th style="width: 100px;">Aksi</th>
                            </thead>
                            <tbody>

                            </tbody>
                        </table>
                        <small class="text-muted">
                            Tujuan dipilih di form OUT. Tujuan yang sudah dipakai OUT tidak bisa dihapus.
                        </small>
                    </div>
                </div>

            </section>
        </div>

        @if ($bolehInput)
            <div class="modal fade" id="modal-form" role="dialog" aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <form id="form-tujuan" method="post" autocomplete="off">
                        @csrf

                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="judul-modal"></h5>
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                            <div class="modal-body">
                                <div class="form-group">
                                    <label for="name">Nama tujuan</label>
                                    <input type="text" name="name" id="name" class="form-control" maxlength="255" required>
                                    <span class="help-block with-errors" data-error-for="name"></span>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">
                                    <i class="fa fa-xmark"></i> Batal
                                </button>
                                <button type="submit" id="btn-simpan" class="btn btn-sm btn-primary">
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
        <script>
            let tabel;
            let metode = 'post';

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

            function bukaForm(judul, url, nama, method) {
                metode = method;
                $('#judul-modal').text(judul);
                $('#form-tujuan').attr('action', url)[0].reset();
                $('#form-tujuan .with-errors').text('');
                $('#name').val(nama);
                $('#modal-form').modal('show');
            }

            $(function() {
                tabel = $('#tabel-tujuan').DataTable({
                    processing: true,
                    serverSide: true,
                    deferRender: true,
                    autoWidth: false,
                    responsive: true,
                    "language": {
                        "sProcessing": "Sedang memproses...",
                        "sLengthMenu": "Tampilkan _MENU_ entri",
                        "sZeroRecords": "Belum ada tujuan",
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
                    ajax: '{{ route('tujuan.data') }}',
                    order: [
                        [1, 'asc']
                    ],
                    columns: [{
                            data: 'DT_RowIndex',
                            searchable: false,
                            orderable: false
                        },
                        {
                            data: 'name',
                            name: 'name'
                        },
                        {
                            data: 'transactions_count',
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

                $('#btn-tambah').on('click', () => bukaForm('Tambah Tujuan', '{{ route('tujuan.store') }}', '', 'post'));

                $(document).on('click', '.btn-edit', function() {
                    bukaForm('Ubah Tujuan', $(this).data('url'), String($(this).data('nama')), 'put');
                });

                $('#modal-form').on('shown.bs.modal', () => $('#name').trigger('focus'));

                $('#name').on('input', () => $('#form-tujuan .with-errors').text(''));

                $('#form-tujuan').on('submit', function(e) {
                    e.preventDefault();

                    const form = $(this);
                    const tombol = $('#btn-simpan').prop('disabled', true);
                    form.find('.with-errors').text('');

                    $.ajax({
                            url: form.attr('action'),
                            type: 'POST',
                            data: form.serialize() + (metode === 'put' ? '&_method=put' : '')
                        })
                        .done(() => {
                            $('#modal-form').modal('hide');
                            tabel.ajax.reload(null, false);
                            Swal.fire({
                                toast: true,
                                position: 'top-end',
                                icon: 'success',
                                title: 'Tersimpan',
                                showConfirmButton: false,
                                timer: 1500
                            });
                        })
                        .fail((xhr) => {
                            const err = xhr.responseJSON?.errors?.name;

                            if (xhr.status === 422 && err) {
                                form.find('[data-error-for="name"]').text(err[0]);
                                return;
                            }

                            Swal.fire({
                                icon: 'warning',
                                title: 'Oops...',
                                html: pesanError(xhr, 'Data gagal disimpan')
                            });
                        })
                        .always(() => tombol.prop('disabled', false));
                });

                $(document).on('click', '.btn-hapus', function() {
                    const url = $(this).data('url');
                    const nama = esc(String($(this).data('nama')));

                    Swal.fire({
                        icon: 'warning',
                        title: 'Hapus tujuan ' + nama + '?',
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
                            .done(() => tabel.ajax.reload(null, false))
                            .fail((xhr) => {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Oops...',
                                    html: pesanError(xhr, 'Data gagal dihapus')
                                });
                            });
                    });
                });
            });
        </script>
    @endpush
