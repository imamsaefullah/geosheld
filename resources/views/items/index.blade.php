@extends('layouts.app')

@section('title', 'Master Barang')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <span class="text-xs font-semibold uppercase tracking-widest text-sky-600">Master Data</span>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl">Master Barang</h1>
            <p class="mt-1.5 text-sm text-slate-500">Kelola data barang, satuan, dan batas stok minimum.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a
                id="items-export-link"
                href="{{ $search !== '' ? route('items.export', ['q' => $search]) : route('items.export') }}"
                data-export-base="{{ route('items.export') }}"
                title="Unduh data barang dalam format CSV yang dapat dibuka di Excel"
                class="inline-flex items-center justify-center gap-2 rounded-full border border-emerald-300 bg-white px-4 py-2.5 text-sm font-semibold text-emerald-700 transition hover:border-emerald-400 hover:bg-emerald-50"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 3v12m0 0 4-4m-4 4-4-4M4 21h16" />
                </svg>
                Export CSV
            </a>
            @if (auth()->user()->canAccessFeature('items.manage'))
                <a href="{{ route('items.create') }}" class="inline-flex items-center justify-center gap-2 rounded-full bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition hover:bg-sky-700">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 5v14M5 12h14" />
                    </svg>
                    Tambah Barang
                </a>
            @endif
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col justify-between gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:p-6">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Daftar Barang</h2>
                <div class="mt-1 flex items-center gap-2">
                    <p id="items-count" class="text-sm text-slate-500" aria-live="polite">Total {{ $items->total() }} barang ditemukan.</p>
                    <span id="items-search-status" class="hidden text-xs font-medium text-sky-600">Memuat...</span>
                </div>
            </div>
            <form id="items-search-form" method="GET" action="{{ route('items.index') }}" class="flex w-full gap-2 sm:w-auto" role="search">
                <div class="relative flex-1 sm:w-64">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" />
                        <path d="m20 20-3.5-3.5" />
                    </svg>
                    <input
                        id="items-search-input"
                        type="search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Cari nama atau SKU..."
                        autocomplete="off"
                        aria-label="Cari nama atau SKU barang"
                        class="block w-full rounded-xl border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm text-slate-900 shadow-sm transition focus:border-sky-500 focus:outline-none focus:ring-4 focus:ring-sky-500/15"
                    >
                </div>
                <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-slate-800">Cari</button>
            </form>
        </div>

        <div id="items-results">
            @include('items._results', ['items' => $items, 'search' => $search])
        </div>
    </div>

    <script>
        (function () {
            const form = document.getElementById('items-search-form');
            const input = document.getElementById('items-search-input');
            const results = document.getElementById('items-results');
            const count = document.getElementById('items-count');
            const status = document.getElementById('items-search-status');
            const exportLink = document.getElementById('items-export-link');

            if (!form || !input || !results) {
                return;
            }

            let debounceTimer = null;
            let activeController = null;

            function setLoading(loading) {
                results.setAttribute('aria-busy', loading ? 'true' : 'false');
                results.classList.toggle('opacity-60', loading);
                results.classList.toggle('pointer-events-none', loading);

                if (status) {
                    status.classList.toggle('hidden', !loading);
                }
            }

            function buildUrl(query) {
                const url = new URL(form.action, window.location.origin);
                const trimmed = query.trim();

                if (trimmed !== '') {
                    url.searchParams.set('q', trimmed);
                } else {
                    url.searchParams.delete('q');
                }

                return url;
            }

            async function runSearch(query) {
                if (activeController) {
                    activeController.abort();
                }

                const requestController = new AbortController();
                activeController = requestController;

                const url = buildUrl(query);
                const trimmed = query.trim();

                setLoading(true);

                try {
                    const response = await fetch(url.toString(), {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        signal: requestController.signal,
                    });

                    if (!response.ok) {
                        throw new Error('Gagal memuat data barang.');
                    }

                    const data = await response.json();

                    if (typeof data.html === 'string') {
                        results.innerHTML = data.html;
                    }

                    if (count && typeof data.count_text === 'string') {
                        count.textContent = data.count_text;
                    }

                    if (exportLink) {
                        const exportUrl = new URL(exportLink.dataset.exportBase || exportLink.href, window.location.origin);

                        if (trimmed !== '') {
                            exportUrl.searchParams.set('q', trimmed);
                        }

                        exportLink.href = exportUrl.toString();
                    }

                    window.history.replaceState({}, '', trimmed === '' ? form.action : url.toString());
                } catch (error) {
                    if (error.name !== 'AbortError') {
                        console.error(error);
                    }
                } finally {
                    if (activeController === requestController) {
                        setLoading(false);
                    }
                }
            }

            input.addEventListener('input', function () {
                window.clearTimeout(debounceTimer);
                debounceTimer = window.setTimeout(function () {
                    runSearch(input.value);
                }, 250);
            });

            form.addEventListener('submit', function (event) {
                event.preventDefault();
                window.clearTimeout(debounceTimer);
                runSearch(input.value);
            });
        })();
    </script>
@endsection
