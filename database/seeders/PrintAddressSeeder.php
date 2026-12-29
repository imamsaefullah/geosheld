<?php

namespace Database\Seeders;

use App\Models\PrintAddress;
use Illuminate\Database\Seeder;
use RuntimeException;

class PrintAddressSeeder extends Seeder
{
    /**
     * Impor daftar alamat perusahaan dari database/data/customer-addresses.csv.
     */
    public function run(): void
    {
        $path = database_path('data/customer-addresses.csv');

        if (! is_file($path)) {
            throw new RuntimeException("Berkas alamat tidak ditemukan: {$path}");
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException("Berkas alamat tidak dapat dibuka: {$path}");
        }

        // Lewati baris header.
        fgetcsv($handle, 0, ',', '"', '\\');

        $sortOrder = 0;

        while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
            if ($row === [null]) {
                continue;
            }

            $fields = array_map(fn ($value): string => (string) $value, $row);

            if (count($fields) === 1 && trim($fields[0]) === '') {
                continue;
            }

            // Beberapa baris CSV membungkus seluruh baris dengan tanda kutip,
            // sehingga fgetcsv mengembalikannya sebagai satu kolom.
            if (count($fields) === 1 && substr_count($fields[0], ',') >= 2) {
                $text = $fields[0];
                $firstComma = strpos($text, ',');
                $lastComma = strrpos($text, ',');
                $fields = [
                    substr($text, 0, $firstComma),
                    substr($text, $firstComma + 1, $lastComma - $firstComma - 1),
                    substr($text, $lastComma + 1),
                ];
            } elseif (count($fields) > 3) {
                // Nama perusahaan mengandung koma tanpa tanda kutip.
                $recipient = array_pop($fields);
                $address = array_pop($fields);
                $fields = [implode(', ', $fields), $address, $recipient];
            }

            $fields = array_pad($fields, 3, '');

            $companyName = $this->cleanText($fields[0]);
            $address = $this->cleanText($fields[1]);
            $recipient = $this->cleanText($fields[2]);

            if ($companyName === '' && $address === '') {
                continue;
            }

            $sortOrder++;

            PrintAddress::query()->updateOrCreate(
                ['sort_order' => $sortOrder],
                [
                    'company_name' => $companyName,
                    'address' => $address,
                    'recipient' => $recipient !== '' ? $recipient : null,
                ],
            );
        }

        fclose($handle);
    }

    private function cleanText(string $value): string
    {
        $value = str_replace(["\r\n", "\r", "\n", "\t"], ' ', $value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return trim($value);
    }
}
