<?php

namespace App\Modules\Radar\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Radar\Models\RadarMatch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RadarMatchController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'search_id' => ['sometimes', 'integer'],
            'unseen' => ['sometimes', 'boolean'],
            'open' => ['sometimes', 'boolean'],
            'skip' => ['sometimes', 'integer', 'min:0'],
            'take' => ['sometimes', 'integer', 'between:1,100'],
        ]);

        $query = RadarMatch::query()
            ->when($request->filled('search_id'), fn ($q) => $q->where('radar_search_id', $request->integer('search_id')))
            ->when($request->boolean('unseen'), fn ($q) => $q->whereNull('seen_at'))
            ->when($request->boolean('open'), fn ($q) => $q->where('proposals_close_at', '>=', now()))
            ->orderBy('proposals_close_at');

        return response()->json([
            'total' => (clone $query)->count(),
            'data' => $query->skip($request->integer('skip'))->take($request->integer('take', 20))->get(),
        ]);
    }

    public function markSeen(RadarMatch $match): JsonResponse
    {
        $match->update(['seen_at' => now()]);

        return response()->json($match);
    }
}
