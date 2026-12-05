<?php

namespace App\Modules\Radar\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Radar\Http\Requests\RadarSearchRequest;
use App\Modules\Radar\Jobs\RunRadarSearchJob;
use App\Modules\Radar\Models\RadarSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RadarSearchController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $skip = max(0, (int) $request->query('skip', 0));
        $take = min(100, max(1, (int) $request->query('take', 20)));

        $query = RadarSearch::withCount('matches')->latest();

        return response()->json([
            'total' => (clone $query)->count(),
            'data' => $query->skip($skip)->take($take)->get(),
        ]);
    }

    public function store(RadarSearchRequest $request): JsonResponse
    {
        $search = RadarSearch::create([...$request->payload(), 'user_id' => $request->user()->id]);

        return response()->json($search, 201);
    }

    public function show(RadarSearch $search): JsonResponse
    {
        return response()->json($search->loadCount('matches'));
    }

    public function update(RadarSearchRequest $request, RadarSearch $search): JsonResponse
    {
        $search->update($request->payload());

        return response()->json($search);
    }

    public function destroy(RadarSearch $search): JsonResponse
    {
        $search->delete();

        return response()->json(status: 204);
    }

    public function run(RadarSearch $search): JsonResponse
    {
        RunRadarSearchJob::dispatch($search->id);

        return response()->json(['message' => 'Busca enviada para a fila.'], 202);
    }
}
