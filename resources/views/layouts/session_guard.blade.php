{{-- Penjaga sesi sisi klien: kalau sesi kedaluwarsa, request fetch/XHR yang
     menjawab 401 otomatis membawa pengguna ke portal login perannya
     (staf -> /admin/auth, siswa -> /login) lewat meta[name="auth-redirect"].
     Server ikut mengirim `redirect` pada body JSON 401; nilai itu dipakai
     lebih dulu, meta jadi cadangan bila body bukan JSON. --}}
<meta name="auth-redirect" content="{{ $authRedirect ?? route('login') }}">
<script>
    (function () {
        'use strict';

        var meta = document.querySelector('meta[name="auth-redirect"]');
        var fallback = meta ? meta.getAttribute('content') : '{{ $authRedirect ?? route('login') }}';
        var redirecting = false;

        function loginUrl(fromBody) {
            if (fromBody && typeof fromBody === 'string') {
                return fromBody;
            }

            return fallback;
        }

        function goToLogin(fromBody) {
            if (redirecting) {
                return;
            }

            redirecting = true;
            window.location.href = loginUrl(fromBody);
        }

        function on401Body(text) {
            var body = null;

            try {
                body = text ? JSON.parse(text) : null;
            } catch (e) {
                body = null;
            }

            goToLogin(body && body.redirect ? body.redirect : null);
        }

        if (window.fetch) {
            var _fetch = window.fetch.bind(window);

            window.fetch = function () {
                return _fetch.apply(this, arguments).then(function (res) {
                    if (res && res.status === 401) {
                        res.clone().text().then(on401Body, function () {
                            goToLogin(null);
                        });
                    }

                    return res;
                });
            };
        }

        // Cadangan untuk klien lama (mis. $.ajax / XMLHttpRequest polos).
        if (window.XMLHttpRequest) {
            var _send = XMLHttpRequest.prototype.send;

            XMLHttpRequest.prototype.send = function () {
                var xhr = this;

                xhr.addEventListener('load', function () {
                    if (xhr.status === 401) {
                        on401Body(xhr.responseText || '');
                    }
                });

                return _send.apply(this, arguments);
            };
        }
    })();
</script>
