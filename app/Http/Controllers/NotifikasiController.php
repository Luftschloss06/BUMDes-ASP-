<?php

namespace App\Http\Controllers;

use App\Services\NotifikasiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    /**
     * Data notifikasi terbaru untuk dropdown lonceng.
     */
    public function index(Request $request, NotifikasiService $service): JsonResponse
    {
        $user = $request->user();
        $items = $service->items($user);

        return response()->json([
            'unread' => $service->unreadCount($user, $items),
            'html' => view('partials.notifikasi-items', ['notifikasiItems' => $items])->render(),
        ]);
    }

    /**
     * Tandai seluruh notifikasi saat ini sebagai sudah dibaca.
     */
    public function baca(Request $request, NotifikasiService $service): JsonResponse
    {
        $service->tandaiDibaca($request->user());

        return response()->json(['unread' => 0]);
    }
}
