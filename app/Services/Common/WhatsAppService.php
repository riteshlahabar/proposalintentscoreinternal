<?php

namespace App\Services\Common;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/** Client for the WhatsApp scan service on the VPS (status, QR code, restart, logout and sending). */
class WhatsAppService
{
    /** Seconds; the service itself waits up to 7 for WhatsApp to confirm a logout, then starts again. */
    private const COMMAND_TIMEOUT = 30;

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
                : ['message' => $this->waitingMessage($status['state'] ?? null)] + $result;
        } catch (Throwable $e) {
            report($e);

            return ['message' => 'The WhatsApp service is not answering.'] + $result;
        }
    }

    /** Reconnects and keeps the login. Returns null, or the message to show when it failed. */
    public function restart(): ?string
    {
        return $this->command('restart', 'Could not restart WhatsApp. Please try again.');
    }

    /** Removes the login, so a new QR code is made. Returns null, or the message to show when it failed. */
    public function logout(): ?string
    {
        return $this->command('logout', 'Could not log out WhatsApp. Please try again.');
    }

    public function send(string $phone, string $message): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('WhatsApp service is not configured.');
        }

        $this->client()->post('send', ['phone' => $phone, 'message' => $message])->throw();
    }

    private function command(string $path, string $error): ?string
    {
        if (! $this->isConfigured()) {
            return 'WhatsApp service is not configured.';
        }

        try {
            $response = $this->client()->timeout(self::COMMAND_TIMEOUT)->post($path);

            if ($response->status() === 409) {
                return 'A logout is already running. Wait a few seconds, then press Refresh.';
            }

            return $response->throw()->json('success') === true ? null : $error;
        } catch (Throwable $e) {
            report($e);

            return $error;
        }
    }

    private function waitingMessage(?string $state): string
    {
        return in_array($state, ['starting', 'reconnecting'], true) ? 'Connecting to WhatsApp...' : 'Waiting for the QR code...';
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
