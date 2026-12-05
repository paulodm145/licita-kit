<?php

namespace Tests\Feature\Notifications;

use App\Models\User;
use App\Modules\Notifications\Actions\LinkNotificationChannel;
use App\Modules\Notifications\Channels\NtfyChannel;
use App\Modules\Notifications\Channels\TelegramChannel;
use App\Modules\Notifications\Enums\NotificationChannel;
use App\Modules\Notifications\Models\NotificationRoute;
use App\Modules\Notifications\NotificationRouter;
use App\Modules\Notifications\Notifications\TestAlert;
use App\Modules\Tenancy\CurrentTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.telegram.bot_token' => '123:abc',
            'services.telegram.bot_username' => 'licitakit_bot',
            'services.telegram.webhook_secret' => 'segredo',
            'services.ntfy.url' => 'https://ntfy.example',
        ]);
    }

    private function link(User $user, NotificationChannel $channel): array
    {
        return app(CurrentTenant::class)->run($user->tenant, fn () => app(LinkNotificationChannel::class)->handle($user, $channel));
    }

    private function telegramUpdate(string $text, int $chatId = 555): array
    {
        return ['update_id' => 1, 'message' => ['chat' => ['id' => $chatId], 'text' => $text]];
    }

    public function test_without_routes_alerts_go_to_the_account_email(): void
    {
        $user = User::factory()->create();

        $via = app(CurrentTenant::class)->run($user->tenant, fn () => app(NotificationRouter::class)->viaFor($user));

        $this->assertSame(['mail'], $via);
    }

    public function test_ntfy_route_is_ready_right_away_and_sends_push(): void
    {
        Http::fake(['ntfy.example/*' => Http::response(['id' => 'x'])]);
        $user = User::factory()->create();

        $result = $this->link($user, NotificationChannel::Ntfy);
        $topic = $result['route']->target;

        $this->assertStringStartsWith('lk-', $topic);
        $this->assertSame("https://ntfy.example/{$topic}", $result['url']);

        app(CurrentTenant::class)->run($user->tenant, fn () => $user->notifyNow(new TestAlert));

        Http::assertSent(fn (Request $request) => $request->url() === "https://ntfy.example/{$topic}"
            && str_contains($request->body(), 'pronto para os alertas')
            && $request->hasHeader('Title'));
    }

    public function test_telegram_link_is_completed_by_the_webhook(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
        $user = User::factory()->create();

        $result = $this->link($user, NotificationChannel::Telegram);
        $code = str($result['url'])->after('?start=')->toString();
        $this->assertStringStartsWith('https://t.me/licitakit_bot?start=', $result['url']);

        $this->postJson('/webhooks/telegram', $this->telegramUpdate("/start {$code}"), [
            'X-Telegram-Bot-Api-Secret-Token' => 'segredo',
        ])->assertOk();

        $route = NotificationRoute::withoutGlobalScopes()->where('user_id', $user->id)->first();
        $this->assertSame('555', $route->target);
        $this->assertNotNull($route->verified_at);
        $this->assertNull($route->link_code, 'o código é de uso único');

        app(CurrentTenant::class)->run($user->tenant, fn () => $user->notifyNow(new TestAlert));

        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/sendMessage')
            && $request['chat_id'] === '555'
            && str_contains($request['text'], '<b>Teste de alerta do licita-kit</b>'));
    }

    public function test_webhook_rejects_requests_without_the_secret(): void
    {
        $this->postJson('/webhooks/telegram', $this->telegramUpdate('/start x'))->assertForbidden();
    }

    public function test_expired_or_unknown_codes_do_not_link(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
        $user = User::factory()->create();
        $result = $this->link($user, NotificationChannel::Telegram);
        $code = str($result['url'])->after('?start=')->toString();

        $this->travel(25)->hours();

        $this->postJson('/webhooks/telegram', $this->telegramUpdate("/start {$code}"), [
            'X-Telegram-Bot-Api-Secret-Token' => 'segredo',
        ])->assertOk();

        $this->assertNull(NotificationRoute::withoutGlobalScopes()->first()->verified_at);
        Http::assertSent(fn (Request $request) => str_contains($request['text'], 'inválido ou expirado'));
    }

    public function test_alerts_use_every_active_channel(): void
    {
        $user = User::factory()->create();
        $this->link($user, NotificationChannel::Mail);
        $this->link($user, NotificationChannel::Ntfy);

        $via = app(CurrentTenant::class)->run($user->tenant, fn () => app(NotificationRouter::class)->viaFor($user));

        $this->assertEqualsCanonicalizing(['mail', NtfyChannel::class], $via);
        $this->assertNotContains(TelegramChannel::class, $via);
    }

    public function test_routes_api_lists_only_the_logged_users_channels(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->link($other, NotificationChannel::Ntfy);

        $this->actingAs($user)->postJson('/notification-routes/ntfy')
            ->assertCreated()
            ->assertJsonPath('verified', true);

        $this->actingAs($user)->getJson('/notification-routes')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.channel', 'ntfy');
    }

    public function test_test_endpoint_queues_the_alert(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/notification-routes/test')->assertAccepted();

        Notification::assertSentTo($user, TestAlert::class);
    }
}
