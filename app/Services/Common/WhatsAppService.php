<?php

namespace App\Services\Common;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/** Client for the WhatsApp scan service on the VPS (status, QR code and sending). */
class WhatsAppService
{
    public function isConfigured(): bool
    {
        return filled(config('services.whatsapp.base_url')) && filled(config('services.whatsapp.key'));
    }

    /** @return array{configured: bool, connected: bool, number: ?string, qr: ?string, message: ?string} */
    public function connection(): array
    {
        $result = ['configured' => $this->isConfigured(), 'connected' => false, 'number' => null, 'qr' => null, 'message' => null];

        if (! $result['configured']) {
            return ['message' => 'Add WHATSAPP_SCAN_BASE_URL and WHATSAPP_SCAN_API_KEY to the server .env file.'] + $result;
        }

        try {
            $status = $this->client()->get('status')->throw()->json();

            if ($status['connected'] ?? false) {
                return ['connected' => true, 'number' => $status['number'] ?? null] + $result;
            }

            $qr = $this->client()->get('qr')->json('qrImageDataUrl');

            return is_string($qr) && str_starts_with($qr, 'data:image/')
                ? ['qr' => $qr] + $result
                : ['message' => 'Waiting for the QR code...'] + $result;
        } catch (Throwable $e) {
            report($e);

            return ['message' => 'The WhatsApp service is not answering.'] + $result;
        }
    }

    public function send(string $phone, string $message): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('WhatsApp service is not configured.');
        }

        $this->client()->post('send', ['phone' => $phone, 'message' => $message])->throw();
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('services.whatsapp.base_url'), '/'))
            ->withHeaders(['x-api-key' => config('services.whatsapp.key')])
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(15);
    }
}
