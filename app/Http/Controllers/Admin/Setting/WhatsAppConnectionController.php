<?php

namespace App\Http\Controllers\Admin\Setting;

use App\Http\Controllers\Controller;
use App\Services\Common\WhatsAppService;
use Illuminate\Http\JsonResponse;

class WhatsAppConnectionController extends Controller
{
    /** Polled by the Settings page while it waits for the QR code to be scanned. */
    public function __invoke(WhatsAppService $whatsApp): JsonResponse
    {
        return response()->json($whatsApp->connection());
    }

    public function restart(WhatsAppService $whatsApp): JsonResponse
    {
        return $this->answer($whatsApp->restart());
    }

    public function logout(WhatsAppService $whatsApp): JsonResponse
    {
        return $this->answer($whatsApp->logout());
    }

    private function answer(?string $error): JsonResponse
    {
        return response()->json(['message' => $error], $error === null ? 200 : 502);
    }
}
