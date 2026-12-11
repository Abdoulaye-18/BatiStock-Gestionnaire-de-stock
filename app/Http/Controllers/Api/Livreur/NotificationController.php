<?php

namespace App\Http\Controllers\Api\Livreur;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'non_lues' => $user->unreadNotifications()->count(),
            'data' => $user->notifications()->latest()->take(30)->get()->map(fn ($n) => [
                'id' => $n->id,
                'titre' => $n->data['titre'] ?? '',
                'message' => $n->data['message'] ?? '',
                'livraison_id' => $n->data['livraison_id'] ?? null,
                'lu' => $n->read_at !== null,
                'date' => $n->created_at->toIso8601String(),
            ]),
        ]);
    }

    public function toutLire(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json(['message' => 'Notifications lues.']);
    }
}
