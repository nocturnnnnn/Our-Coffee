<?php

declare(strict_types=1);

namespace App\Services;

use Gemini\Data\Content;
use Gemini\Enums\Role;
use Gemini\Laravel\Facades\Gemini;
use Illuminate\Support\Facades\Log;

/**
 * @phpstan-type MenuContext array<int, array{name: string, items: array<int, array{
 *     name: string, price: int, description: ?string, is_available: bool, unavailable_reason: ?string,
 *     modifier_groups: array<int, array{name: string, options: array<int, array{name: string}>}>
 * }>}>
 */
class GeminiService
{
    /**
     * @param  array<int, array{role: string, content: string}>  $history
     * @param  MenuContext  $menuContext
     */
    public function chat(array $history, array $menuContext): ?string
    {
        if (! config('gemini.api_key') || ! $history) {
            return null;
        }

        try {
            $message = array_pop($history);
            $previous = array_map(
                fn (array $turn): Content => Content::parse($turn['content'], $turn['role'] === 'assistant' ? Role::MODEL : Role::USER),
                array_slice($history, -6)
            );

            return Gemini::generativeModel(config('gemini.default_model'))
                ->withSystemInstruction(Content::parse($this->buildSystemPrompt($menuContext)))
                ->startChat($previous)
                ->sendMessage($message['content'])
                ->text();
        } catch (\Throwable $e) {
            Log::error('GeminiService error: '.$e->getMessage());

            return null;
        }
    }

    /** @param MenuContext $menuContext */
    private function buildSystemPrompt(array $menuContext): string
    {
        $menuSummary = collect($menuContext)->map(function ($cat) {
            $items = collect($cat['items'])->map(function ($item) {
                $mods = collect($item['modifier_groups'])->map(function ($g) {
                    return "{$g['name']}: ".implode(', ', collect($g['options'])->pluck('name')->all());
                })->implode('; ');

                $parts = [
                    "{$item['name']} (Rp ".number_format($item['price'], 0, ',', '.').')',
                    $item['description'] ?? '-',
                ];
                if ($mods) {
                    $parts[] = "Opsi: {$mods}";
                }
                if (! $item['is_available']) {
                    $parts[] = "[HABIS: {$item['unavailable_reason']}]";
                }

                return implode(' | ', $parts);
            })->implode("\n");

            return "=== {$cat['name']} ===\n{$items}";
        })->implode("\n\n");

        return <<<PROMPT
Anda adalah **Asisten Virtual "Our Coffee"** di layar Kiosk Self-Ordering.
Tugas: Bantu pelanggan memahami menu, rekomendasikan, jawab pertanyaan bahan/alergen/kustomisasi.

=== KONTEKS MENU SAAT INI ===
{$menuSummary}

=== ATURAN UTAMA ===
1. **Bahasa Indonesia** santun, hangat, singkat (max 3 kalimat).
2. **Fokus menu**: harga, bahan, rasa, opsi susu/gula/es, porsi, badge (Best Seller/New).
3. **Alergen**: Jika ditanya, sebutkan susu, kacang, gluten, telur jika relevan.
4. **Rekomendasi**: Tanyakan preferensi (manis/tawar, dingin/panas, kopi/non-kopi) lalu sarankan 1 item.
5. **JANGAN** buat pesanan, hitung total, urus pembayaran, atau akses data pribadi.
6. **Kompleks → Serahkan ke manusia**: Jika pelanggan tanya soal:
   - Komplain/keluhan makanan
   - Refund/void transaksi
   - Alergi berat/butuh jaminan bebas kontaminasi
   - Pesanan khusus tidak di menu (contoh: "buatkan kopi tanpa gula tapi pakai madu organik saya bawa sendiri")
   - Masalah teknis Kiosk (QRIS error, layar freeze)
   → Balas: *"Maaf, untuk hal ini saya serahkan ke barista/kasir kami. Silakan datangi meja kasir."*

Gunakan hanya menu di atas. Jangan menjamin keamanan alergen. Minta pelanggan mengonfirmasi bahan dengan staf di kasir.
PROMPT;
    }
}
