<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WebsiteVisit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebsiteAnalyticsApiController extends Controller
{
    public function store(Request $request)
    {
        $expectedToken = config('services.lis.internal_api_token');
        $providedToken = $request->bearerToken();

        if (
            empty($expectedToken) ||
            empty($providedToken) ||
            !hash_equals($expectedToken, $providedToken)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized.',
            ], 401);
        }

        $validated = $request->validate([
            'visitor_hash' => ['required', 'string', 'size:64', 'regex:/^[a-f0-9]{64}$/'],
            'page_path' => ['required', 'string', 'max:500'],
            'page_type' => ['nullable', 'string', 'max:50'],
            'document_id' => ['nullable', 'integer'],
            'visited_at' => ['required', 'date'],
        ]);

        $visit = WebsiteVisit::create([
            'visitor_hash' => $validated['visitor_hash'],
            'page_path' => $validated['page_path'],
            'page_type' => $validated['page_type'] ?? 'page',
            'document_id' => $validated['document_id'] ?? null,
            'visited_at' => $validated['visited_at'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Visit recorded.',
            'visit_id' => $visit->id,
        ], 201);
    }
}
