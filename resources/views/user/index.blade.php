@extends('layouts.master')

@section('tittle')
    Kelola User
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"> <a href="{{ url('/') }}">Dashboard</a></li>
    <li class="breadcrumb-item active">Pengaturan</li>
    <li class="breadcrumb-item active">User</li>
@endsection

@section('content')
    <div class="container-fluid">

        <div class="row">

            <section class="col-lg-12 connectedSortable">

                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
                        <h3 class="card-title">Daftar User</h3>
                        <button type="button" id="btn-tambah" class="btn btn-primary btn-sm">
                            <i class="fa fa-plus"></i> Tambah User
                        </button>
                    </div>
                    <div class="card-body table-responsive">
                        <table id="tabel-user" class="table text-center table-bordered">
                            <thead>
                                <th style="width: 20px;">No</th>
                                <th>Nama</th>
                                <th>Email</th>
                                <th>Peran</th>
                                <th>Status</th>
                                <th>Login Terakhir</th>
                                <th style="width: 110px;">Aksi</th>
                            </thead>
                            <tbody>

                            </tbody>
                        </table>
                        <small class="text-muted d-block">
                            <b>Master</b>: semua fitur dan kelola user.
                            <b>Admin</b>: semua fitur termasuk koreksi dan pembatalan, tanpa kelola user.
                            <b>Staff</b>: input IN, OUT, IN sisa, dan MOVE.
                            <b>Viewer</b>: hanya melihat.
                        </small>
                        <small class="text-muted d-block mt-1">
                            User tidak dihapus karena riwayat gudang mencatat pelakunya. Akun yang tidak dipakai lagi
                            dinonaktifkan, dan langsung dikeluarkan dari aplikasi.
                        </small>
                    </div>
                </div>

            </section>
        </div>

        <div class="modal fade" id="modal-form" role="dialog" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <form id="form-user" method="post" autocomplete="off">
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
                                <label for="name">Nama</label>
                                <input type="text" name="name" id="name" class="form-control" maxlength="255"
                                    required>
                                <span class="help-block with-errors" data-error-for="name"></span>
                            </div>

                            <div class="form-group">
                                <label for="email">Email (untuk login)</label>
                                <input type="email" name="email" id="email" class="form-control" maxlength="255"
                                    required>
                                <span class="help-block with-errors" data-error-for="email"></span>
                            </div>

                            <div class="form-row">
                                <div class="form-group col-6">
                                    <label for="role">Peran</label>
                                    <select name="role" id="role" class="form-control" required>
                                        <option value="staff">Staff</option>
                                        <option value="admin">Admin</option>
                                        <option value="master">Master</option>
                                        <option value="viewer">Viewer</option>
                                    </select>
                                    <span class="help-block with-errors" data-error-for="role"></span>
                                </div>
                                <div class="form-group col-6">
                                    <label for="is_active">Status</label>
                                    <select name="is_active" id="is_active" class="form-control" required>
                                        <option value="1">Aktif</option>
                                        <option value="0">Nonaktif</option>
                                    </select>
                                    <span class="help-block with-errors" data-error-for="is_active"></span>
                                </div>
                            </div>
                            <small id="info-saya" class="text-muted d-none mb-2">
                                Peran dan status akun sendiri tidak bisa diubah.
                            </small>

                            <div class="form-group">
                                <label for="password">Password <span id="ket-password" class="text-muted"></span></label>
                                <input type="password" name="password" id="password" class="form-control"
                                    autocomplete="new-password">
                                <span class="help-block with-errors" data-error-for="password"></span>
                            </div>

                            <div class="form-group">
                                <label for="password_confirmation">Ulangi password</label>
                                <input type="password" name="password_confirmation" id="password_confirmation"
                                    class="form-control" autocomplete="new-password">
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

            function bukaForm(judul, url, method, nilai) {
                metode = method;

                const form = $('#form-user');
                form.attr('action', url)[0].reset();
                form.find('.with-errors').text('');

                $('#judul-modal').text(judul);
                $('#name').val(nilai.nama);
                $('#email').val(nilai.email);
                $('#role').val(nilai.peran);
                $('#is_active').val(String(nilai.aktif));

                // akun sendiri: peran dan status dikunci
                $('#role, #is_active').prop('disabled', !!nilai.saya);
                $('#info-saya').toggleClass('d-none', !nilai.saya);

                const baru = method === 'post';
                $('#password').prop('required', baru);
                $('#ket-password').text(baru ? '(minimal 8 karakter)' : '(kosongkan kalau tidak diganti)');

                $('#modal-form').modal('show');
            }

            $(function() {
                tabel = $('#tabel-user').DataTable({
                    processing: true,
                    serverSide: true,
                    deferRender: true,
                    autoWidth: false,
                    responsive: true,
                    "language": {
                        "sProcessing": "Sedang memproses...",
                        "sLengthMenu": "Tampilkan _MENU_ entri",
                        "sZeroRecords": "Belum ada user",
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
                    ajax: '{{ route('user.data') }}',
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
                            data: 'email',
                            name: 'email'
                        },
                        {
                            data: 'peran_label',
                            name: 'role',
                            searchable: false
                        },
                        {
                            data: 'status_label',
                            name: 'is_active',
                            searchable: false
                        },
                        {
                            data: 'login_terakhir',
                            name: 'last_login_at',
                            searchable: false
                        },
                        {
                            data: 'aksi',
                            searchable: false,
                            orderable: false
                        },
                    ]
                });

                $('#btn-tambah').on('click', function() {
                    bukaForm('Tambah User', '{{ route('user.store') }}', 'post', {
                        nama: '',
                        email: '',
                        peran: 'staff',
                        aktif: 1,
                        saya: 0
                    });
                });

                $(document).on('click', '.btn-edit', function() {
                    const b = $(this);

                    bukaForm('Ubah User', b.data('url'), 'put', {
                        nama: String(b.data('nama')),
                        email: String(b.data('email')),
                        peran: String(b.data('peran')),
                        aktif: parseInt(b.data('aktif'), 10),
                        saya: parseInt(b.data('saya'), 10)
                    });
                });

                $('#modal-form').on('shown.bs.modal', () => $('#name').trigger('focus'));

                $('#form-user input, #form-user select').on('input change', function() {
                    $('#form-user [data-error-for="' + this.name + '"]').text('');
                });

                $('#form-user').on('submit', function(e) {
                    e.preventDefault();

                    const form = $(this);
                    const tombol = $('#btn-simpan').prop('disabled', true);
                    form.find('.with-errors').text('');

                    // select yang dikunci (akun sendiri) tidak ikut terkirim, jadi kirim nilainya lewat serialize khusus
                    let data = form.serialize();
                    if ($('#role').prop('disabled')) {
                        data += '&role=' + encodeURIComponent($('#role').val()) +
                            '&is_active=' + encodeURIComponent($('#is_active').val());
                    }
                    if (metode === 'put') {
                        data += '&_method=put';
                    }

                    $.ajax({
                            url: form.attr('action'),
                            type: 'POST',
                            data: data
                        })
                        .done((res) => {
                            $('#modal-form').modal('hide');
                            tabel.ajax.reload(null, false);
                            toast(res);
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
                                    html: pesanError(xhr, 'Data gagal disimpan')
                                });
                            }
                        })
                        .always(() => tombol.prop('disabled', false));
                });

                // ---- Aktifkan / nonaktifkan cepat ----
                $(document).on('click', '.btn-aktif', function() {
                    const url = $(this).data('url');
                    const nama = esc(String($(this).data('nama')));
                    const sedangAktif = parseInt($(this).data('aktif'), 10) === 1;

                    Swal.fire({
                        icon: 'question',
                        title: (sedangAktif ? 'Nonaktifkan ' : 'Aktifkan ') + nama + '?',
                        text: sedangAktif ?
                            'User tidak bisa masuk lagi dan sesi yang sedang berjalan diakhiri. Riwayatnya tetap utuh.' :
                            'User bisa masuk kembali.',
                        showCancelButton: true,
                        confirmButtonText: sedangAktif ? 'Nonaktifkan' : 'Aktifkan',
                        cancelButtonText: 'Batal'
                    }).then((hasil) => {
                        if (!hasil.isConfirmed) {
                            return;
                        }

                        $.post(url, {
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
                                    html: pesanError(xhr, 'Status gagal diubah')
                                });
                            });
                    });
                });
            });
        </script>
    @endpush
