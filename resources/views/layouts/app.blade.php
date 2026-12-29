<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>@yield('title', 'Dashboard') — Geosheld Stock</title>
        <meta name="description" content="Aplikasi tracking stok keluar-masuk Geosheld.">

        <meta name="theme-color" content="#0f172a">

        <script src="https://cdn.tailwindcss.com"></script>

        <style>
            /* Cegah iOS Safari melakukan zoom otomatis saat input difokuskan di layar kecil. */
            @media (max-width: 639px) {
                input:not([type="checkbox"]):not([type="radio"]),
                select,
                textarea {
                    font-size: 16px !important;
                }
            }
        </style>
        @include('partials.vercel-analytics')
    </head>
    <body class="min-h-full bg-slate-50 font-sans text-slate-700 antialiased">
        <div class="min-h-screen lg:flex">
            {{-- Sidebar desktop --}}
            <aside class="fixed inset-y-0 left-0 z-40 hidden w-64 flex-col bg-slate-900 text-slate-300 lg:flex">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 px-6 py-5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-sky-500 to-teal-400 text-white">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 8 12 3 3 8v8l9 5 9-5V8Z" />
                            <path d="m3 8 9 5 9-5M12 13v8" />
                        </svg>
                    </span>
                    <span class="text-lg font-semibold tracking-tight text-white">Geosheld <span class="font-normal text-slate-400">Stock</span></span>
                </a>

                <nav class="mt-2 flex flex-1 flex-col gap-1 px-3" aria-label="Navigasi aplikasi">
                    <p class="px-3 pb-2 pt-3 text-[11px] font-semibold uppercase tracking-widest text-slate-500">Menu Utama</p>

                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 13h6V4H4v9Zm10 7h6v-9h-6v9ZM4 20h6v-4H4v4Zm10-11h6V4h-6v5Z" />
                        </svg>
                        Dashboard
                    </a>

                    @if (auth()->user()->canAccessFeature('items.view'))
                        <a href="{{ route('items.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('items.*') ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 8 12 3 3 8v8l9 5 9-5V8Z" />
                                <path d="m3 8 9 5 9-5M12 13v8" />
                            </svg>
                            Master Barang
                        </a>
                    @endif

                    @if (auth()->user()->canAccessFeature('customers.view'))
                        <a href="{{ route('customers.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('customers.*') ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 21V5a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v16M15 9h4a1 1 0 0 1 1 1v11M4 21h16M8 8h3M8 12h3M8 16h3" />
                            </svg>
                            Master Customer
                        </a>
                    @endif

                    @if (auth()->user()->canAccessFeature('invoices.view'))
                        <a href="{{ route('invoices.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('invoices.*') ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M7 3h7l4 4v14H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" />
                                <path d="M14 3v4h4M9 12h6M9 16h4" />
                            </svg>
                            Invoice
                        </a>
                    @endif

                    @if (auth()->user()->canAccessFeature('payments.view'))
                        <a href="{{ route('payments.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('payments.*') ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="2" y="6" width="20" height="12" rx="2" />
                                <circle cx="12" cy="12" r="2.5" />
                                <path d="M6 12h.01M18 12h.01" />
                            </svg>
                            Pembayaran
                        </a>

                        <a href="{{ route('cash-entries.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('cash-entries.*') ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v1" />
                                <path d="M3 7v10a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2H5a2 2 0 0 1-2-2Z" />
                                <path d="M16.5 13.5h.01" />
                            </svg>
                            Kas In/Out
                        </a>
                    @endif

                    @if (auth()->user()->canAccessFeature('items.view') || auth()->user()->canAccessFeature('movements.view') || auth()->user()->canAccessFeature('invoices.view') || auth()->user()->canAccessFeature('payments.view'))
                        <a href="{{ route('reports.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('reports.*') ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 19V5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2Z" />
                                <path d="M8 17v-4M12 17V9M16 17v-6" />
                            </svg>
                            Laporan
                        </a>
                    @endif

                    @if (auth()->user()->canAccessFeature('productions.view'))
                        <a href="{{ route('productions.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('productions.*') ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-6h6v6" />
                            </svg>
                            Produksi
                        </a>
                    @endif

                    @if (auth()->user()->canAccessFeature('movements.view'))
                        <a href="{{ route('movements.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('movements.*') ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M7 7h11l-3-3m3 3-3 3M17 17H6l3 3m-3-3 3-3" />
                            </svg>
                            Riwayat Mutasi
                        </a>
                    @endif

                    @if (auth()->user()->isSuperAdmin())
                        <div class="mt-6 border-t border-slate-800 pt-4">
                            <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-widest text-slate-500">Superadmin</p>

                            <a href="{{ route('users.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('users.*') ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                                </svg>
                                Management User
                            </a>

                            <a href="{{ route('features.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('features.*') ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M9 11l3 3L22 4M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
                                </svg>
                                Checklist Fitur
                            </a>

                            <a href="{{ route('print-addresses.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('print-addresses.*', 'print-senders.*') ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                                    <path d="M6 14h12v7H6z" />
                                </svg>
                                Pembantu
                            </a>

                            <a href="{{ route('landing-admin.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('landing-admin.*', 'landing-settings.*', 'landing-images.*') ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="4" width="18" height="12" rx="2" />
                                    <path d="M8 20h8M12 16v4" />
                                </svg>
                                Landing Page
                            </a>
                        </div>
                    @endif

                    <div class="mt-6 border-t border-slate-800 pt-4">
                        <a href="{{ route('home') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-slate-400 transition hover:bg-slate-800 hover:text-white">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M3 11 12 4l9 7M5 10v10h14V10" />
                            </svg>
                            Lihat Website
                        </a>
                    </div>
                </nav>

                <div class="border-t border-slate-800 p-4">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 flex-shrink-0 items-center justify-center rounded-full bg-slate-700 text-sm font-semibold text-white">
                            {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-white">{{ auth()->user()->name }}</p>
                            <p class="truncate text-xs text-slate-400">{{ auth()->user()->roleLabel() }} &middot; {{ auth()->user()->email }}</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="mt-3" data-submit-guard>
                        @csrf
                        <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl border border-slate-700 px-3 py-2 text-xs font-semibold text-slate-300 transition hover:border-slate-500 hover:bg-slate-800 hover:text-white" data-loading-text="Keluar...">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 17l-5-5 5-5M5 12h11" />
                            </svg>
                            <span data-button-label>Keluar</span>
                        </button>
                    </form>
                </div>
            </aside>

            <div class="flex min-w-0 flex-1 flex-col lg:pl-64">
                {{-- Header mobile & tablet --}}
                <header class="sticky top-0 z-30 bg-slate-900 text-slate-200 lg:hidden">
                    <div class="flex items-center justify-between gap-3 px-4 py-3">
                        <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-2">
                            <span class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-sky-500 to-teal-400 text-white">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 8 12 3 3 8v8l9 5 9-5V8Z" />
                                    <path d="m3 8 9 5 9-5M12 13v8" />
                                </svg>
                            </span>
                            <span class="truncate text-base font-semibold text-white">Geosheld Stock</span>
                        </a>
                        <button
                            type="button"
                            id="mobile-nav-toggle"
                            class="inline-flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl border border-slate-700 text-slate-200 transition hover:bg-slate-800 hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-slate-400"
                            aria-controls="mobile-nav"
                            aria-expanded="false"
                            aria-label="Buka menu navigasi"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                <path d="M4 7h16M4 12h16M4 17h16" />
                            </svg>
                        </button>
                    </div>
                </header>

                {{-- Drawer navigasi mobile & tablet --}}
                <div id="mobile-nav-backdrop" class="fixed inset-0 z-40 hidden bg-slate-900/50 backdrop-blur-sm lg:hidden" data-mobile-nav-close></div>
                <aside id="mobile-nav" class="fixed inset-y-0 right-0 z-50 hidden w-80 max-w-[85vw] flex-col bg-slate-900 text-slate-300 shadow-2xl lg:hidden" aria-label="Navigasi mobile">
                    <div class="flex flex-shrink-0 items-center justify-between gap-3 border-b border-slate-800 px-4 py-3">
                        <span class="flex min-w-0 items-center gap-2.5">
                            <span class="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-sky-500 to-teal-400 text-white">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 8 12 3 3 8v8l9 5 9-5V8Z" />
                                    <path d="m3 8 9 5 9-5M12 13v8" />
                                </svg>
                            </span>
                            <span class="truncate text-base font-semibold text-white">Geosheld Stock</span>
                        </span>
                        <button type="button" class="inline-flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-xl text-slate-300 transition hover:bg-slate-800 hover:text-white" data-mobile-nav-close aria-label="Tutup menu navigasi">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                <path d="M6 6l12 12M18 6 6 18" />
                            </svg>
                        </button>
                    </div>

                    <div class="flex-shrink-0 border-b border-slate-800 px-4 py-4">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full bg-slate-700 text-sm font-semibold text-white">
                                {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-white">{{ auth()->user()->name }}</p>
                                <p class="truncate text-xs text-slate-400">{{ auth()->user()->roleLabel() }} &middot; {{ auth()->user()->email }}</p>
                            </div>
                        </div>
                    </div>

                    <nav class="flex-1 overflow-y-auto px-3 py-4" aria-label="Navigasi aplikasi mobile">
                        <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-widest text-slate-500">Menu Utama</p>

                        <a href="{{ route('dashboard') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition {{ request()->routeIs('dashboard') ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                            <svg class="h-5 w-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 13h6V4H4v9Zm10 7h6v-9h-6v9ZM4 20h6v-4H4v4Zm10-11h6V4h-6v5Z" />
                            </svg>
                            Dashboard
                        </a>

                        @if (auth()->user()->canAccessFeature('items.view'))
                            <a href="{{ route('items.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition {{ request()->routeIs('items.*') ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <svg class="h-5 w-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M21 8 12 3 3 8v8l9 5 9-5V8Z" />
                                    <path d="m3 8 9 5 9-5M12 13v8" />
                                </svg>
                                Master Barang
                            </a>
                        @endif

                        @if (auth()->user()->canAccessFeature('customers.view'))
                            <a href="{{ route('customers.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition {{ request()->routeIs('customers.*') ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <svg class="h-5 w-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M4 21V5a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v16M15 9h4a1 1 0 0 1 1 1v11M4 21h16M8 8h3M8 12h3M8 16h3" />
                                </svg>
                                Master Customer
                            </a>
                        @endif

                        @if (auth()->user()->canAccessFeature('invoices.view'))
                            <a href="{{ route('invoices.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition {{ request()->routeIs('invoices.*') ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <svg class="h-5 w-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M7 3h7l4 4v14H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z" />
                                    <path d="M14 3v4h4M9 12h6M9 16h4" />
                                </svg>
                                Invoice
                            </a>
                        @endif

                        @if (auth()->user()->canAccessFeature('payments.view'))
                            <a href="{{ route('payments.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition {{ request()->routeIs('payments.*') ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <svg class="h-5 w-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="2" y="6" width="20" height="12" rx="2" />
                                    <circle cx="12" cy="12" r="2.5" />
                                    <path d="M6 12h.01M18 12h.01" />
                                </svg>
                                Pembayaran
                            </a>

                            <a href="{{ route('cash-entries.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition {{ request()->routeIs('cash-entries.*') ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <svg class="h-5 w-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v1" />
                                    <path d="M3 7v10a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2H5a2 2 0 0 1-2-2Z" />
                                    <path d="M16.5 13.5h.01" />
                                </svg>
                                Kas In/Out
                            </a>
                        @endif

                        @if (auth()->user()->canAccessFeature('items.view') || auth()->user()->canAccessFeature('movements.view') || auth()->user()->canAccessFeature('invoices.view') || auth()->user()->canAccessFeature('payments.view'))
                            <a href="{{ route('reports.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition {{ request()->routeIs('reports.*') ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <svg class="h-5 w-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M4 19V5a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2Z" />
                                    <path d="M8 17v-4M12 17V9M16 17v-6" />
                                </svg>
                                Laporan
                            </a>
                        @endif

                        @if (auth()->user()->canAccessFeature('productions.view'))
                            <a href="{{ route('productions.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition {{ request()->routeIs('productions.*') ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <svg class="h-5 w-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-6h6v6" />
                                </svg>
                                Produksi
                            </a>
                        @endif

                        @if (auth()->user()->canAccessFeature('movements.view'))
                            <a href="{{ route('movements.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition {{ request()->routeIs('movements.*') ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <svg class="h-5 w-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M7 7h11l-3-3m3 3-3 3M17 17H6l3 3m-3-3 3-3" />
                                </svg>
                                Riwayat Mutasi
                            </a>
                        @endif

                        @if (auth()->user()->isSuperAdmin())
                            <div class="mt-6 border-t border-slate-800 pt-4">
                                <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-widest text-slate-500">Superadmin</p>

                                <a href="{{ route('users.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition {{ request()->routeIs('users.*') ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                    <svg class="h-5 w-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                                    </svg>
                                    Management User
                                </a>

                                <a href="{{ route('features.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition {{ request()->routeIs('features.*') ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                    <svg class="h-5 w-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M9 11l3 3L22 4M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11" />
                                    </svg>
                                    Checklist Fitur
                                </a>

                                <a href="{{ route('print-addresses.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition {{ request()->routeIs('print-addresses.*', 'print-senders.*') ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                    <svg class="h-5 w-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
                                        <path d="M6 14h12v7H6z" />
                                    </svg>
                                    Pembantu
                                </a>

                                <a href="{{ route('landing-admin.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium transition {{ request()->routeIs('landing-admin.*', 'landing-settings.*', 'landing-images.*') ? 'bg-sky-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                    <svg class="h-5 w-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect x="3" y="4" width="18" height="12" rx="2" />
                                        <path d="M8 20h8M12 16v4" />
                                    </svg>
                                    Landing Page
                                </a>
                            </div>
                        @endif

                        <div class="mt-6 border-t border-slate-800 pt-4">
                            <a href="{{ route('home') }}" class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-medium text-slate-400 transition hover:bg-slate-800 hover:text-white">
                                <svg class="h-5 w-5 flex-shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 11 12 4l9 7M5 10v10h14V10" />
                                </svg>
                                Lihat Website
                            </a>
                        </div>
                    </nav>

                    <div class="flex-shrink-0 border-t border-slate-800 p-4">
                        <form method="POST" action="{{ route('logout') }}" data-submit-guard>
                            @csrf
                            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl border border-slate-700 px-3 py-2.5 text-sm font-semibold text-slate-300 transition hover:border-slate-500 hover:bg-slate-800 hover:text-white" data-loading-text="Keluar...">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 17l-5-5 5-5M5 12h11" />
                                </svg>
                                <span data-button-label>Keluar</span>
                            </button>
                        </form>
                    </div>
                </aside>

                {{-- Topbar desktop --}}
                <header class="hidden items-center justify-between border-b border-slate-200 bg-white px-8 py-4 lg:flex">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-widest text-slate-400">Sistem Tracking Stok</p>
                        <p class="text-sm text-slate-500">Kelola barang, stok masuk, dan stok keluar.</p>
                    </div>
                    <div class="flex items-center gap-3 text-sm">
                        <span class="inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            Sistem Aktif
                        </span>
                        <span class="text-slate-300">|</span>
                        <span class="font-medium text-slate-600">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
                    </div>
                </header>

                <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                    @include('partials.flash')

                    @yield('content')
                </main>
            </div>
        </div>

        {{-- Dialog konfirmasi khusus (pengganti window.confirm agar tidak memblokir preview) --}}
        <dialog id="confirm-dialog" class="w-[calc(100%-2rem)] max-w-sm rounded-2xl border border-slate-200 bg-white p-0 shadow-2xl backdrop:bg-slate-900/40" aria-labelledby="confirm-dialog-title">
            <div class="p-6">
                <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-50 text-rose-600">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v5M14 11v5" />
                    </svg>
                </span>
                <h2 id="confirm-dialog-title" class="mt-4 text-center text-base font-semibold text-slate-900" data-confirm-title>Konfirmasi Hapus</h2>
                <p class="mt-1.5 text-center text-sm text-slate-500" data-confirm-message></p>
                <div class="mt-6 flex gap-3">
                    <button type="button" class="flex-1 rounded-full border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400 hover:bg-slate-50" data-confirm-cancel>Batal</button>
                    <button type="button" class="flex-1 rounded-full bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-rose-700" data-confirm-ok>Ya, Hapus</button>
                </div>
            </div>
        </dialog>

        {{-- Vanilla JS ringan: anti double-submit & konfirmasi hapus --}}
        <script>
            (function () {
                const confirmDialog = document.getElementById('confirm-dialog');
                let pendingForm = null;

                function closeConfirmDialog() {
                    pendingForm = null;

                    if (confirmDialog && confirmDialog.open) {
                        confirmDialog.close();
                    }
                }

                if (confirmDialog) {
                    confirmDialog.querySelector('[data-confirm-cancel]').addEventListener('click', closeConfirmDialog);
                    confirmDialog.querySelector('[data-confirm-ok]').addEventListener('click', function () {
                        const form = pendingForm;

                        if (confirmDialog.open) {
                            confirmDialog.close();
                        }

                        pendingForm = null;

                        if (form) {
                            form.dataset.confirmed = '1';
                            form.requestSubmit();
                        }
                    });
                    confirmDialog.addEventListener('click', function (event) {
                        if (event.target === confirmDialog) {
                            closeConfirmDialog();
                        }
                    });
                    confirmDialog.addEventListener('cancel', function () {
                        pendingForm = null;
                    });
                }

                document.addEventListener('submit', function (event) {
                    const form = event.target;

                    if (!(form instanceof HTMLFormElement)) {
                        return;
                    }

                    if (form.dataset.confirm && form.dataset.confirmed !== '1') {
                        event.preventDefault();

                        if (confirmDialog) {
                            pendingForm = form;
                            confirmDialog.querySelector('[data-confirm-title]').textContent = form.dataset.confirmTitle || 'Konfirmasi Hapus';
                            confirmDialog.querySelector('[data-confirm-message]').textContent = form.dataset.confirm;
                            confirmDialog.querySelector('[data-confirm-ok]').textContent = form.dataset.confirmOk || 'Ya, Hapus';
                            confirmDialog.showModal();
                        }

                        return;
                    }

                    delete form.dataset.confirmed;

                    if (!form.hasAttribute('data-submit-guard')) {
                        return;
                    }

                    if (form.dataset.submitting === '1') {
                        event.preventDefault();
                        return;
                    }

                    form.dataset.submitting = '1';

                    form.querySelectorAll('button[type="submit"]').forEach(function (button) {
                        const label = button.querySelector('[data-button-label]') || button;

                        button.dataset.originalLabel = label.textContent;
                        button.disabled = true;
                        button.classList.add('opacity-60', 'cursor-not-allowed');
                        label.textContent = button.dataset.loadingText || 'Menyimpan...';
                    });
                });

                window.addEventListener('pageshow', function () {
                    document.querySelectorAll('form[data-submit-guard]').forEach(function (form) {
                        form.dataset.submitting = '0';
                        delete form.dataset.confirmed;

                        form.querySelectorAll('button[type="submit"]').forEach(function (button) {
                            const label = button.querySelector('[data-button-label]') || button;

                            button.disabled = false;
                            button.classList.remove('opacity-60', 'cursor-not-allowed');

                            if (button.dataset.originalLabel) {
                                label.textContent = button.dataset.originalLabel;
                            }
                        });
                    });
                });

                // Drawer navigasi untuk mobile & tablet.
                const mobileNav = document.getElementById('mobile-nav');
                const mobileNavBackdrop = document.getElementById('mobile-nav-backdrop');
                const mobileNavToggle = document.getElementById('mobile-nav-toggle');

                function setMobileNav(open) {
                    if (!mobileNav || !mobileNavBackdrop || !mobileNavToggle) {
                        return;
                    }

                    mobileNav.classList.toggle('hidden', !open);
                    mobileNav.classList.toggle('flex', open);
                    mobileNavBackdrop.classList.toggle('hidden', !open);
                    mobileNavToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                    mobileNavToggle.setAttribute('aria-label', open ? 'Tutup menu navigasi' : 'Buka menu navigasi');
                    document.body.style.overflow = open ? 'hidden' : '';
                }

                if (mobileNav && mobileNavBackdrop && mobileNavToggle) {
                    mobileNavToggle.addEventListener('click', function () {
                        setMobileNav(mobileNav.classList.contains('hidden'));
                    });

                    mobileNavBackdrop.addEventListener('click', function () {
                        setMobileNav(false);
                    });

                    mobileNav.querySelectorAll('[data-mobile-nav-close]').forEach(function (button) {
                        button.addEventListener('click', function () {
                            setMobileNav(false);
                        });
                    });

                    document.addEventListener('keydown', function (event) {
                        if (event.key === 'Escape') {
                            setMobileNav(false);
                        }
                    });

                    window.matchMedia('(min-width: 1024px)').addEventListener('change', function (event) {
                        if (event.matches) {
                            setMobileNav(false);
                        }
                    });

                    window.addEventListener('pageshow', function () {
                        setMobileNav(false);
                    });
                }
            })();
        </script>
    </body>
</html>
