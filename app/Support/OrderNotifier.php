<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OrderNotifier
{
    public static function send(string $subject, string $title, array $details, bool $telegramPlainText = false): void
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

            $payload = ['chat_id' => $chatId, 'text' => $body];
            if (!$telegramPlainText) {
                $payload['parse_mode'] = 'HTML';
            }

            try {
                $response = Http::timeout(10)->post("https://api.telegram.org/bot{$token}/sendMessage", $payload);
                if (!$response->successful() || $response->json('ok') !== true) {
                    Log::error('Telegram notification failed.', ['status' => $response->status()]);
                }
            } catch (ConnectionException $e) {
                Log::error('Telegram notification connection failed.', ['exception' => get_class($e)]);
            }
        }
    }
}
