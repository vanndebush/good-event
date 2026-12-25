<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Http\Requests\ScanTicketRequest;
use App\Services\TicketScanService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class ScanController extends Controller
{
    public function index(): View
    {
        return view('staff.scanner');
    }

    public function scan(ScanTicketRequest $request, TicketScanService $ticketScanService): JsonResponse
    {
        return response()->json(
            $ticketScanService->scan($request->validated('qr_token'), auth()->user())
        );
    }
}
