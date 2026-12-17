@extends('layouts.master')

@section('tittle')
    Data Item
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"> <a href="{{ url('/') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Data</li>
    <li class="breadcrumb-item active">Item</li>
@endsection

@section('content')
    <div class="container-fluid">

        <div class="row">

            <section class="col-lg-12 connectedSortable">

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <h3 class="card-title">Master Item</h3>
                        <button type="button" onclick="addForm('{{ route('item.store') }}')"
                            class="btn btn-primary btn-sm">
                            <i class="fa fa-plus"></i> Tambah
                        </button>
                    </div>
                    <div class="card-body table-responsive">
                        <table id="tabel-item" class="table text-center table-bordered">
                            <thead>
                                <th style="width: 20px;">No</th>
                                <th>Item</th>
                                <th style="width: 220px;">Aksi</th>
                            </thead>
                            <tbody>

                            </tbody>
                        </table>
                        <small class="text-muted">
                            Item dipilih di form IN. Item yang sudah dipakai tidak bisa dihapus.
                        </small>
                    </div>
                </div>

            </section>
        </div>

        @include('item.form')
    @endsection

    @push('js')
        <script>
            let table;
            $(function() {
                table = $('.table').DataTable({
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
                        url: '{{ route('item.data') }}',
                    },
                    columns: [{
                            data: 'DT_RowIndex',
                            searchable: false
                        },
                        {
                            data: 'name'
                        },
                        {
                            data: 'aksi',
                            "searchable": false,
                            "orderable": false
                        },
                    ]
                });



                $('#modal-form').validator().on('submit', function(e) {
                    if (e.isDefaultPrevented()) {
                        return; // validasi form gagal, pesan tampil di bawah input
                    }
                    e.preventDefault();

                    $.ajax({
                            url: $('#modal-form form').attr('action'),
                            type: $('#modal-form form').attr('method'),
                            data: new FormData($('#modal-form form')[0]),
                            processData: false,
                            contentType: false
                        })
                        .done((response) => {
                            $('#modal-form').modal('hide');
                            table.ajax.reload(null, false);

                            Swal.fire({
                                icon: 'success',
                                title: 'Data berhasil disimpan',
                                showConfirmButton: false,
                                timer: 1500
                            })
                        })
                        .fail((xhr) => {
                            const errName = xhr.responseJSON?.errors?.name;

                            // error milik kolom nama: tampil di bawah input, modal tetap terbuka
                            if (xhr.status === 422 && errName) {
                                $('#modal-form .with-errors').text(errName[0]);
                                return;
                            }

                            Swal.fire({
                                icon: 'warning',
                                title: 'Oops...',
                                html: pesanError(xhr, 'Data gagal disimpan')
                            });
                        });
                });

            });

            function pesanError(xhr, bawaan) {
                const res = xhr.responseJSON;
                if (xhr.status === 422 && res) {
                    return res.errors ? Object.values(res.errors).flat().join('<br>') : res.message;
                }
                return bawaan;
            }

            $('#modal-form [name=name]').on('input', function() {
                $('#modal-form .with-errors').text('');
            });

            function addForm(url) {
                $('#modal-form .with-errors').text('');
                $('#modal-form').modal({
                    backdrop: 'static',
                    keyboard: false
                }).modal('show');
                $('#modal-form .modal-title').text('Tambah Data');

                $('#modal-form form')[0].reset();
                $('#modal-form form').attr('action', url);
                $('#modal-form [name=_method]').val('post');
                $('#modal-form [name=name]').focus();
            }

            function editForm(url) {
                $('#modal-form .with-errors').text('');
                $('#modal-form').modal({
                    backdrop: 'static',
                    keyboard: false
                }).modal('show');
                $('#modal-form .modal-title').text('Edit Data');
                $('#modal-form form')[0].reset();
                $('#modal-form form').attr('action', url);
                $('#modal-form [name=_method]').val('put');
                $('#modal-form [name=name]').focus();

                $.get(url)
                    .done((response) => {
                        $('#modal-form [name=name]').val(response.name);
                    })
                    .fail((xhr) => {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Oops...',
                            html: pesanError(xhr, 'Data gagal ditampilkan')
                        });
                    });
            }

            function deleteData(url) {
                Swal.fire({
                    title: 'Yakin?',
                    text: "Data akan dihapus",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    cancelButtonText: 'Batal',
                    confirmButtonText: 'Ya'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.post(url, {
                                '_token': $('[name=csrf-token]').attr('content'),
                                '_method': 'delete'
                            })
                            .done((response) => {
                                table.ajax.reload();
                                $('.alertdelete').fadeIn();

                                setTimeout(() => {
                                    $('.alertdelete').fadeOut();
                                }, 3000);
                            })
                            .fail((xhr) => {
                                Swal.fire({
                                    icon: 'warning',
                                    title: 'Oops...',
                                    html: pesanError(xhr, 'Data gagal dihapus')
                                });
                            });
                    }
                })
            }
        </script>
    @endpush
