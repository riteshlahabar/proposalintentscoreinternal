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
}
