<?php

namespace App\Modules\Notifications\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Notifications\Actions\LinkNotificationChannel;
use App\Modules\Notifications\Enums\NotificationChannel;
use App\Modules\Notifications\Models\NotificationRoute;
use App\Modules\Notifications\Notifications\TestAlert;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationRouteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $routes = NotificationRoute::where('user_id', $request->user()->id)->get()
            ->map(fn (NotificationRoute $route) => [
                'channel' => $route->channel->value,
                'label' => $route->channel->label(),
                'enabled' => $route->enabled,
                'verified' => $route->verified_at !== null,
                'target' => $route->channel === NotificationChannel::Telegram ? null : $route->target,
            ]);

        return response()->json(['data' => $routes]);
    }

    public function store(Request $request, NotificationChannel $channel, LinkNotificationChannel $link): JsonResponse
    {
        $result = $link->handle($request->user(), $channel);

        return response()->json([
            'channel' => $channel->value,
            'verified' => $result['route']->verified_at !== null,
            'instructions' => $result['instructions'],
            'url' => $result['url'],
        ], 201);
    }

    public function destroy(Request $request, NotificationChannel $channel): JsonResponse
    {
        NotificationRoute::where('user_id', $request->user()->id)->where('channel', $channel)->delete();

        return response()->json(status: 204);
    }

    public function test(Request $request): JsonResponse
    {
        $request->user()->notify(new TestAlert);

        return response()->json(['message' => 'Alerta de teste enviado para os canais ativos.'], 202);
    }
}
