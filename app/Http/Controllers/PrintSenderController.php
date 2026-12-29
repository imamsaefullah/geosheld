<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePrintSenderRequest;
use App\Http\Requests\UpdatePrintSenderRequest;
use App\Models\PrintSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PrintSenderController extends Controller
{
    public function index(): View
    {
        $senders = PrintSender::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('print-senders.index', [
            'senders' => $senders,
            'templateSender' => $senders->first(),
        ]);
    }

    public function store(StorePrintSenderRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $sender = PrintSender::query()->create([
            'company_name' => $validated['company_name'],
            'address' => $validated['address'],
            'attention' => $validated['attention'] ?? null,
            'sort_order' => (int) PrintSender::query()->max('sort_order') + 1,
        ]);

        return redirect()
            ->route('print-senders.index')
            ->with('success', "Pengirim {$sender->company_name} berhasil ditambahkan.");
    }

    public function update(UpdatePrintSenderRequest $request, PrintSender $printSender): RedirectResponse
    {
        $validated = $request->validated();

        $printSender->update([
            'company_name' => $validated['company_name'],
            'address' => $validated['address'],
            'attention' => $validated['attention'] ?? null,
        ]);

        return redirect()
            ->route('print-senders.index')
            ->with('success', "Pengirim {$printSender->company_name} berhasil diperbarui.");
    }

    public function destroy(PrintSender $printSender): RedirectResponse
    {
        if (PrintSender::query()->count() <= 1) {
            return redirect()
                ->route('print-senders.index')
                ->with('error', 'Minimal harus ada satu pengirim agar label dapat dicetak.');
        }

        $label = $printSender->company_name;
        $printSender->delete();

        return redirect()
            ->route('print-senders.index')
            ->with('success', "Pengirim {$label} berhasil dihapus.");
    }
}
