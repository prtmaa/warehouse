@extends('layouts.master')

@section('tittle', 'Asisten Gudang')
@section('info', 'Tanyakan stok, transaksi, atau tracking nomor seri')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ url('/') }}">Home</a></li>
    <li class="breadcrumb-item active">Asisten Gudang</li>
@endsection

@push('css')
    <style>
        #chat-card {
            height: calc(100vh - 170px);
            min-height: 460px;
            display: flex;
            flex-direction: column;
            margin-bottom: 0;
        }

        #chat-card .card-body {
            flex: 1;
            min-height: 0;
            padding: 0;
            overflow: hidden;
        }

        #chat-card .card-footer {
            background: #fff;
        }

        #chat-log {
            height: 100%;
            overflow-y: auto;
            padding: 18px 16px;
            background: #f4f6f9;
            scroll-behavior: smooth;
        }

        .chat-row {
            display: flex;
            align-items: flex-end;
            gap: 8px;
            margin-bottom: 14px;
        }

        .chat-row.user {
            flex-direction: row-reverse;
        }

        .chat-avatar {
            flex: 0 0 32px;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            color: #fff;
        }

        .chat-row.bot .chat-avatar {
            background: #343a40;
        }

        .chat-row.user .chat-avatar {
            background: #007bff;
        }

        .chat-content {
            display: flex;
            flex-direction: column;
            max-width: 78%;
            min-width: 0;
        }

        .chat-row.user .chat-content {
            align-items: flex-end;
        }

        .chat-row.bot .chat-content {
            align-items: flex-start;
        }

        .chat-bubble {
            display: block;
            width: fit-content;
            max-width: 100%;
            padding: 10px 14px;
            border-radius: 16px;
            font-size: 14px;
            line-height: 1.55;
            white-space: pre-wrap;
            word-break: break-word;
            /* kunci perataan teks supaya tidak terpengaruh CSS global */
            text-align: left !important;
            text-align-last: left !important;
            text-indent: 0 !important;
        }

        .chat-row.user .chat-bubble {
            background: #007bff;
            color: #fff;
            border-bottom-right-radius: 4px;
        }

        .chat-row.bot .chat-bubble {
            background: #fff;
            color: #212529;
            border: 1px solid #dee2e6;
            border-bottom-left-radius: 4px;
        }

        .chat-time {
            font-size: 11px;
            color: #8a9199;
            margin-top: 3px;
            padding: 0 4px;
        }

        /* animasi mengetik */
        .typing {
            display: inline-flex;
            gap: 4px;
            align-items: center;
            height: 20px;
        }

        .typing span {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #adb5bd;
            animation: chat-blink 1.2s infinite ease-in-out;
        }

        .typing span:nth-child(2) {
            animation-delay: .2s;
        }

        .typing span:nth-child(3) {
            animation-delay: .4s;
        }

        @keyframes chat-blink {

            0%,
            80%,
            100% {
                opacity: .3;
                transform: scale(.8);
            }

            40% {
                opacity: 1;
                transform: scale(1);
            }
        }

        #chat-input {
            border-radius: 20px 0 0 20px;
            padding-left: 16px;
        }

        #chat-send {
            border-radius: 0 20px 20px 0;
            padding: 0 18px;
        }
    </style>
@endpush

@section('content')
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card card-primary card-outline" id="chat-card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-robot mr-1"></i> Asisten Gudang
                        </h3>
                        <div class="card-tools">
                            <button type="button" class="btn btn-tool" id="chat-reset" title="Mulai ulang percakapan">
                                <i class="fas fa-redo"></i>
                            </button>
                        </div>
                    </div>

                    <div class="card-body">
                        <div id="chat-log"></div>
                    </div>

                    <div class="card-footer">
                        <form id="chat-form" autocomplete="off">
                            <div class="input-group">
                                <input type="text" id="chat-input" class="form-control" placeholder="Tulis pertanyaan..."
                                    maxlength="300" required>
                                <div class="input-group-append">
                                    <button type="submit" id="chat-send" class="btn btn-primary" title="Kirim">
                                        <i class="fas fa-paper-plane"></i>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script>
        $(function() {
            const $log = $('#chat-log'),
                $input = $('#chat-input'),
                $send = $('#chat-send');

            function now() {
                return new Date().toLocaleTimeString('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit'
                });
            }

            function scrollBottom() {
                $log.scrollTop($log[0].scrollHeight);
            }

            function addMsg(text, who, typing) {
                const $bubble = $('<div class="chat-bubble"></div>');
                if (typing) {
                    $bubble.html('<span class="typing"><span></span><span></span><span></span></span>');
                } else {
                    $bubble.text(text); // .text() = aman dari XSS
                }

                const $avatar = $('<div class="chat-avatar"></div>')
                    .append('<i class="fas ' + (who === 'bot' ? 'fa-robot' : 'fa-user') + '"></i>');
                const $time = $('<div class="chat-time"></div>').text(now());
                const $content = $('<div class="chat-content"></div>').append($bubble, $time);

                $('<div class="chat-row"></div>').addClass(who).append($avatar, $content).appendTo($log);
                scrollBottom();
                return $bubble;
            }

            function setText($bubble, text) {
                $bubble.text(text);
                scrollBottom();
            }

            function ask(text) {
                addMsg(text, 'user');
                $input.val('');
                $send.prop('disabled', true);
                const $loading = addMsg('', 'bot', true);

                $.ajax({
                        url: '{{ url('/chat') }}',
                        method: 'POST',
                        data: {
                            message: text
                        },
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        timeout: 60000
                    })
                    .done(res => setText($loading, res.reply))
                    .fail(xhr => {
                        if (xhr.status === 429) setText($loading,
                            'Terlalu banyak pertanyaan, coba lagi sebentar.');
                        else if (xhr.status === 419) setText($loading, 'Sesi habis, muat ulang halaman.');
                        else setText($loading, 'Terjadi kesalahan. Coba lagi.');
                    })
                    .always(() => {
                        $send.prop('disabled', false);
                        $input.focus();
                    });
            }

            $('#chat-form').on('submit', function(e) {
                e.preventDefault();
                const text = $input.val().trim();
                if (text) ask(text);
            });

            $('#chat-reset').on('click', function() {
                window.location.href = '{{ route('chat') }}';
            });

            // pesan sambutan
            addMsg('Halo! Tanyakan apa saja soal stok, transaksi, atau nomor seri. Contoh: "tracking serial 0012".',
                'bot');
            $input.focus();
        });
    </script>
@endpush
