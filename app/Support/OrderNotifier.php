<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Http;

class OrderNotifier
{
    public static function send(string $subject, string $title, array $details): void
    {
        $lines = [$title, str_repeat('-', 40)];
        foreach ($details as $label => $value) {
            $lines[] = $label.': '.(($value === null || $value === '') ? '-' : $value);
        }
        $body = implode("\n", $lines)."\n";

        $recipients = config('services.order_notifications.emails', []);
        if ($recipients !== []) {
            try {
                Mail::raw($body, function ($message) use ($subject, $recipients) {
                    $message->to($recipients)->subject($subject);
                });
            } catch (\Throwable $e) {
                Log::error('Order notification failed: '.$e->getMessage());
            }
        }

        $token = config('services.telegram.token');
        $chatIds = config('services.telegram.chat_ids');

        if (empty($token) || empty($chatIds)) {
            return;
        }

        foreach ($chatIds as $chatId) {
            $chatId = trim($chatId);
            if (empty($chatId)) {
                continue;
            }

            try {
                Http::post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $body,
                    'parse_mode' => 'HTML', // Mendukung format cetak tebal/miring
                ]);
            } catch (\Exception $e) {
                // Catat error di log agar tidak menggagalkan proses checkout user
                Log::error("Gagal kirim notif Telegram ke {$chatId}: " . $e->getMessage());
            }
        }
    }
}
