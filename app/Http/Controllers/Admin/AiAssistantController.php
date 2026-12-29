<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Ai\AdminAiAssistantService;
use Illuminate\Http\Request;

class AiAssistantController extends Controller
{
    public function index(AdminAiAssistantService $ai)
    {
        return view('admin.ai.index', ['aiEnabled' => $ai->isEnabled()]);
    }

    public function scanner(AdminAiAssistantService $ai)
    {
        return view('admin.ai.scanner', ['aiEnabled' => $ai->isEnabled()]);
    }

    public function identify(Request $request, AdminAiAssistantService $ai)
    {
        $validated = $request->validate([
            'image' => 'required|string|max:12000000',
            'mime_type' => 'nullable|string|in:image/jpeg,image/png,image/webp',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $result = $ai->identifyProductFromImage(
                $validated['image'],
                $validated['mime_type'] ?? 'image/jpeg',
                trim((string) ($validated['notes'] ?? ''))
            );

            return response()->json([
                'success' => true,
                'item' => $result,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function toggle(Request $request, AdminAiAssistantService $ai)
    {
        $validated = $request->validate([
            'enabled' => 'required|boolean',
        ]);

        $enabled = $ai->setEnabled((bool) $validated['enabled']);

        return response()->json([
            'success' => true,
            'enabled' => $enabled,
            'message' => $enabled ? 'AI Assistant enabled.' : 'AI Assistant disabled.',
        ]);
    }

    public function chat(Request $request, AdminAiAssistantService $ai)
    {
        $validated = $request->validate([
            'message' => 'required|string|max:2000',
            'history' => 'nullable|array|max:20',
            'history.*.role' => 'nullable|string|in:user,model',
            'history.*.text' => 'nullable|string|max:2000',
        ]);

        try {
            $result = $ai->chat($validated['message'], $validated['history'] ?? []);

            return response()->json([
                'success' => true,
                'reply' => $result['reply'],
                'pending_action' => $result['pending_action'],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function confirm(Request $request, AdminAiAssistantService $ai)
    {
        $validated = $request->validate([
            'action_token' => 'required|string|max:100',
        ]);

        try {
            $res = $ai->confirmAction($validated['action_token']);

            return response()->json($res);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
