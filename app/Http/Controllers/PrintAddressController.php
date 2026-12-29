<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePrintAddressRequest;
use App\Http\Requests\UpdatePrintAddressRequest;
use App\Models\PrintAddress;
use App\Models\PrintSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PrintAddressController extends Controller
{
    /**
     * Pilihan tata letak label per halaman A4.
     *
     * @var array<string, array{label: string, columns: int, rows: int}>
     */
    private const LAYOUTS = [
        '2x5' => [
            'label' => '2 kolom × 5 baris (10 alamat per A4)',
            'columns' => 2,
            'rows' => 5,
        ],
        '3x4' => [
            'label' => '3 kolom × 4 baris (12 alamat per A4)',
            'columns' => 3,
            'rows' => 4,
        ],
    ];

    public function index(): View
    {
        $addresses = PrintAddress::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $senders = PrintSender::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('print-addresses.index', [
            'addresses' => $addresses,
            'layouts' => self::LAYOUTS,
            'senders' => $senders,
            'selectedSenderId' => $senders->first()?->id,
        ]);
    }

    public function store(StorePrintAddressRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $address = PrintAddress::query()->create([
            'company_name' => $validated['company_name'],
            'address' => $validated['address'],
            'recipient' => $validated['recipient'] ?? null,
            'sort_order' => (int) PrintAddress::query()->max('sort_order') + 1,
        ]);

        return redirect()
            ->route('print-addresses.index')
            ->with('success', "Alamat {$address->company_name} berhasil ditambahkan.");
    }

    public function update(UpdatePrintAddressRequest $request, PrintAddress $printAddress): RedirectResponse
    {
        $validated = $request->validated();

        $printAddress->update([
            'company_name' => $validated['company_name'],
            'address' => $validated['address'],
            'recipient' => $validated['recipient'] ?? null,
        ]);

        return redirect()
            ->route('print-addresses.index')
            ->with('success', "Alamat {$printAddress->company_name} berhasil diperbarui.");
    }

    public function destroy(PrintAddress $printAddress): RedirectResponse
    {
        $name = $printAddress->company_name;
        $printAddress->delete();

        return redirect()
            ->route('print-addresses.index')
            ->with('success', "Alamat {$name} berhasil dihapus.");
    }

    public function print(Request $request): View
    {
        $validated = $request->validate([
            'ids' => ['nullable', 'array'],
            'ids.*' => ['integer', 'exists:print_addresses,id'],
            'layout' => ['nullable', 'string', Rule::in(array_keys(self::LAYOUTS))],
            'sender_id' => ['nullable', 'integer', 'exists:print_senders,id'],
        ], [
            'ids.*.integer' => 'Pilihan alamat tidak valid.',
            'ids.*.exists' => 'Ada alamat yang tidak ditemukan.',
            'layout.in' => 'Tata letak cetak tidak dikenali.',
            'sender_id.integer' => 'Pilihan pengirim tidak valid.',
            'sender_id.exists' => 'Pengirim yang dipilih tidak ditemukan.',
        ]);

        $layoutKey = $validated['layout'] ?? '2x5';
        $layout = self::LAYOUTS[$layoutKey];

        $ids = array_values(array_unique(array_map('intval', $validated['ids'] ?? [])));

        $query = PrintAddress::query()
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($ids !== []) {
            $query->whereIn('id', $ids);
        }

        $addresses = $query->get();
        $perPage = $layout['columns'] * $layout['rows'];
        $pages = $addresses->chunk($perPage)->values();

        $sender = isset($validated['sender_id'])
            ? PrintSender::query()->find($validated['sender_id'])
            : PrintSender::query()->orderBy('sort_order')->orderBy('id')->first();

        return view('print-addresses.print', [
            'addresses' => $addresses,
            'pages' => $pages,
            'layout' => $layout,
            'layoutKey' => $layoutKey,
            'sender' => $sender,
        ]);
    }
}
