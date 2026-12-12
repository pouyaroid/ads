<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class TelegramService
{
    protected string $token;
    protected string $apiUrl;

    public function __construct()
    {
        $this->token = config('services.telegram.bot_token');

        if (!$this->token) {
            throw new RuntimeException('Telegram bot token is not configured.');
        }

        $this->apiUrl = "https://api.telegram.org/bot{$this->token}";
    }

    public function call(string $method, array $data = []): array
    {
        $response = Http::timeout(20)
            ->post($this->apiUrl . '/' . $method, $data);

        $result = $response->json();

        if (!$response->successful() || !($result['ok'] ?? false)) {
            \Log::error('Telegram API Error Details', [
                'method' => $method,
                'status' => $response->status(),
                'response' => $result,
            ]);

            throw new RuntimeException(
                'Telegram API Error: ' . json_encode(
                    $result,
                    JSON_UNESCAPED_UNICODE
                )
            );
        }

        return $result;
    }
    
public function getChat(string $chatId): array
{
    return $this->call('getChat', [
        'chat_id' => $chatId,
    ]);
}

public function getChatMemberCount(string $chatId): int
{
    $result = $this->call('getChatMemberCount', [
        'chat_id' => $chatId,
    ]);

    return (int) ($result['result'] ?? 0);
}


    public function sendMessage(
        int|string $chatId,
        string $text,
        ?array $replyMarkup = null
    ): array {
        $data = [
            'chat_id' => $chatId,
            'text' => $text,
        ];

        if ($replyMarkup !== null) {
            $data['reply_markup'] = json_encode(
                $replyMarkup,
                JSON_UNESCAPED_UNICODE
            );
        }

        return $this->call('sendMessage', $data);
    }

    public function sendPhoto(
        int|string $chatId,
        string $photo,
        ?string $caption = null,
        ?array $replyMarkup = null
    ): array {
        $data = [
            'chat_id' => $chatId,
            'photo' => $photo,
        ];

        if ($caption !== null) {
            $data['caption'] = $caption;
        }

        if ($replyMarkup !== null) {
            $data['reply_markup'] = json_encode(
                $replyMarkup,
                JSON_UNESCAPED_UNICODE
            );
        }

        return $this->call('sendPhoto', $data);
    }
    
public function sendPhotoFile(
    int|string $chatId,
    string $photoPath,
    ?string $caption = null,
    ?array $replyMarkup = null
): array {
    if (!is_file($photoPath) || !is_readable($photoPath)) {
        throw new RuntimeException('Photo file does not exist or is not readable.');
    }

    $data = [
        'chat_id' => $chatId,
    ];

    if ($caption !== null) {
        $data['caption'] = $caption;
    }

    if ($replyMarkup !== null) {
        $data['reply_markup'] = json_encode(
            $replyMarkup,
            JSON_UNESCAPED_UNICODE
        );
    }

    $response = Http::timeout(30)
        ->attach(
            'photo',
            file_get_contents($photoPath),
            basename($photoPath)
        )
        ->post($this->apiUrl . '/sendPhoto', $data);

    $result = $response->json();

    if (!$response->successful() || !($result['ok'] ?? false)) {
        \Log::error('Telegram Photo Upload Error', [
            'status' => $response->status(),
            'response' => $result,
        ]);

        throw new RuntimeException(
            'Telegram Photo Upload Error: ' .
            json_encode($result, JSON_UNESCAPED_UNICODE)
        );
    }

    return $result;
}


    public function answerCallbackQuery(
        string $callbackQueryId,
        ?string $text = null
    ): array {
        $data = [
            'callback_query_id' => $callbackQueryId,
        ];

        if ($text !== null) {
            $data['text'] = $text;
        }

        return $this->call('answerCallbackQuery', $data);
    }

    public function setWebhook(
        string $url,
        ?string $secretToken = null
    ): array {
        $data = [
            'url' => $url,
        ];

        if ($secretToken) {
            $data['secret_token'] = $secretToken;
        }

        return $this->call('setWebhook', $data);
    }

    public function deleteWebhook(): array
    {
        return $this->call('deleteWebhook');
    }

    public function getWebhookInfo(): array
    {
        return $this->call('getWebhookInfo');
    }
        public function setChatMenuButton(
        int|string $chatId,
        string $text,
        string $url
    ): array {
        return $this->call('setChatMenuButton', [
            'chat_id' => $chatId,
            'menu_button' => json_encode([
                'type' => 'web_app',
                'text' => $text,
                'web_app' => [
                    'url' => $url,
                ],
            ], JSON_UNESCAPED_UNICODE),
        ]);
    }
        /**
     * دانلود تصویر از تلگرام و ذخیره در فضای عمومی
     */
    public function downloadPhoto(string $fileId): string
    {
        $file = $this->call('getFile', [
            'file_id' => $fileId,
        ]);

        $filePath = $file['result']['file_path'] ?? null;

        if (!$filePath) {
            throw new RuntimeException('Telegram file path not found.');
        }

        $url = "https://api.telegram.org/file/bot{$this->token}/{$filePath}";

        $response = Http::timeout(60)->get($url);

        if (!$response->successful()) {
            throw new RuntimeException('Failed to download Telegram photo.');
        }

        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            throw new RuntimeException('Unsupported story image format.');
        }

        $filename = 'stories/' . \Illuminate\Support\Str::uuid() . '.' . $extension;

        \Illuminate\Support\Facades\Storage::disk('public')->put(
            $filename,
            $response->body()
        );

        return $filename;
    }
}