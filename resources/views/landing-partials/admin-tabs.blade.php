@php
    $mode = $mode ?? 'settings';
@endphp

<nav class="mb-5" aria-label="Pilih halaman produk landing page">
    <div class="flex gap-2 overflow-x-auto pb-1">
        @foreach ($productMenu as $item)
            <a
                href="{{ $item['url'] }}"
                @class([
                    'inline-flex flex-shrink-0 items-center whitespace-nowrap rounded-full border px-3.5 py-2 text-xs font-semibold transition',
                    'border-sky-600 bg-sky-600 text-white shadow-sm shadow-sky-600/20' => $item['active'],
                    'border-slate-300 bg-white text-slate-600 hover:border-slate-400 hover:bg-slate-50' => ! $item['active'],
                ])
                @if ($item['active']) aria-current="page" @endif
            >
                {{ $item['label'] }}
            </a>
        @endforeach
    </div>
</nav>
