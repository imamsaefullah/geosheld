<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Masuk — Sanchuan</title>
        <meta name="description" content="Masuk ke portal Sanchuan untuk mengelola permintaan penawaran dan pesanan kemasan Anda.">

        <link rel="stylesheet" href="{{ asset('css/auth.css') }}?v={{ filemtime(public_path('css/auth.css')) }}">
        @include('partials.vercel-analytics')
    </head>
    <body>
        <div class="auth-shell">
            <aside class="auth-side">
                <a href="{{ route('home') }}" class="auth-brand">
                    <span class="brand-mark">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 8 12 3 3 8v8l9 5 9-5V8Z" />
                            <path d="m3 8 9 5 9-5M12 13v8" />
                        </svg>
                    </span>
                    <span class="brand-name">Sanchuan</span>
                </a>

                <div class="auth-side-copy">
                    <h2>Portal mitra kemasan Sanchuan</h2>
                    <p>Kelola permintaan penawaran, pantau status pesanan, dan akses dokumen produksi Anda dalam satu tempat.</p>
                    <ul class="auth-side-points">
                        <li>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m5 12 4 4 10-10" />
                            </svg>
                            Pantau status pesanan secara real-time
                        </li>
                        <li>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m5 12 4 4 10-10" />
                            </svg>
                            Riwayat penawaran &amp; faktur tersimpan rapi
                        </li>
                        <li>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m5 12 4 4 10-10" />
                            </svg>
                            Komunikasi langsung dengan tim produksi
                        </li>
                    </ul>
                </div>

                <p class="auth-side-foot">&copy; {{ date('Y') }} Sanchuan. Manufaktur kemasan untuk merek yang tumbuh.</p>
            </aside>

            <main class="auth-main">
                <div class="auth-card">
                    <div class="auth-top">
                        <a href="{{ route('home') }}" class="auth-brand-mobile">
                            <span class="brand-mark">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 8 12 3 3 8v8l9 5 9-5V8Z" />
                                    <path d="m3 8 9 5 9-5M12 13v8" />
                                </svg>
                            </span>
                            <span class="brand-name">Sanchuan</span>
                        </a>

                        <a href="{{ route('home') }}" class="auth-back">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M19 12H5M11 18l-6-6 6-6" />
                            </svg>
                            Kembali ke beranda
                        </a>
                    </div>

                    <h1>Selamat datang kembali</h1>
                    <p>Masuk ke akun Anda untuk melanjutkan.</p>

                    <form method="POST" action="{{ route('login.attempt') }}" class="auth-form">
                        @csrf

                        @if (session('status'))
                            <div class="auth-alert auth-alert-success" role="status">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m5 12 4 4 10-10" />
                                </svg>
                                <span>{{ session('status') }}</span>
                            </div>
                        @endif

                        @error('email')
                            <div class="auth-alert auth-alert-error" role="alert">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9" />
                                    <path d="M12 8v5M12 16h.01" />
                                </svg>
                                <span>{{ $message }}</span>
                            </div>
                        @enderror

                        <div class="auth-field @error('email') has-error @enderror">
                            <label for="email">Email</label>
                            <div class="auth-input-wrap">
                                <svg class="field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M4 6h16v12H4z" />
                                    <path d="m4 7 8 6 8-6" />
                                </svg>
                                <input
                                    id="email"
                                    name="email"
                                    type="email"
                                    value="{{ old('email') }}"
                                    required
                                    autofocus
                                    autocomplete="username"
                                    placeholder="nama@perusahaan.com"
                                >
                            </div>
                        </div>

                        <div class="auth-field @error('password') has-error @enderror">
                            <label for="password">Kata sandi</label>
                            <div class="auth-input-wrap">
                                <svg class="field-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="5" y="11" width="14" height="9" rx="2" />
                                    <path d="M8 11V8a4 4 0 0 1 8 0v3" />
                                </svg>
                                <input
                                    id="password"
                                    name="password"
                                    type="password"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Masukkan kata sandi"
                                >
                            </div>
                            @error('password')
                                <p class="auth-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="auth-row">
                            <label class="auth-check" for="remember">
                                <input type="checkbox" id="remember" name="remember" value="1" @checked(old('remember'))>
                                Ingat saya
                            </label>
                            <span class="auth-hint">Butuh bantuan? <a href="mailto:sales@sanchuan.co.id">Hubungi kami</a></span>
                        </div>

                        <button type="submit" class="auth-btn">
                            Masuk
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 12h14M13 6l6 6-6 6" />
                            </svg>
                        </button>
                    </form>

                    <p class="auth-footnote">Akses portal ini khusus untuk klien dan mitra terdaftar Sanchuan.</p>
                </div>
            </main>
        </div>
    </body>
</html>
