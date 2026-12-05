<?php

namespace App\Modules\Ai\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Ai\Enums\AiDriver;
use App\Modules\Ai\Models\AiCredential;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AiCredentialController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => AiCredential::orderBy('provider')->get()]);
    }

    public function update(Request $request, AiDriver $provider): JsonResponse
    {
        $data = $request->validate([
            'api_key' => ['required', 'string', 'min:20', 'max:300'],
            'chat_model' => ['nullable', 'string', 'max:80'],
            // Só modelos com a dimensão da coluna vector(1536).
            'embedding_model' => ['sometimes', 'string', Rule::in(['text-embedding-3-small'])],
        ]);

        $credential = AiCredential::updateOrCreate(['provider' => $provider], [...$data, 'active' => true]);

        return response()->json($credential);
    }

    public function destroy(AiDriver $provider): JsonResponse
    {
        AiCredential::where('provider', $provider)->delete();

        return response()->json(status: 204);
    }
}
