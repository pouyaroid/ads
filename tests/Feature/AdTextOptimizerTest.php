<?php

namespace Tests\Feature;

use App\Models\TelegramUser;
use App\Services\AdTextOptimizerQuota;
use App\Services\AdTextOptimizerService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class AdTextOptimizerTest extends TestCase
{
    use RefreshDatabase;

    private const API = '/api/telegram/mini-app/ai-optimizer';

    private const URL = 'https://example.test/v1/chat/completions';

    private const SUGGESTIONS = ['متن اول تبلیغ', 'متن دوم تبلیغ', 'متن سوم تبلیغ'];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.ai_optimizer.enabled' => true,
            'services.ai_optimizer.api_key' => 'fake-test-token',
            'services.ai_optimizer.base_url' => 'https://example.test/v1/',
            'services.ai_optimizer.model' => 'fake-model',
            'services.telegram.admin_id' => '999999',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            self::URL => Http::response([
                'choices' => [['message' => ['content' => json_encode(
                    ['suggestions' => self::SUGGESTIONS], JSON_UNESCAPED_UNICODE
                )]]],
            ]),
        ]);
    }

    private function login(int $telegramId = 111222): TelegramUser
    {
        $user = TelegramUser::firstOrCreate(['telegram_id' => $telegramId]);
        $this->withSession(['telegram_user_id' => $user->id]);

        return $user;
    }

    private function body(array $overrides = []): array
    {
        return array_replace([
            'text' => 'فروش سرویس با تست رایگان',
            'style' => 'sales',
            'target_type' => 'channel',
        ], $overrides);
    }

    public function test_two_requests_each_return_three_suggestions_and_third_is_blocked(): void
    {
        $user = $this->login();
        $this->postJson(self::API . '/status')->assertOk()->assertJsonPath('quota.remaining', 2);
        $this->postJson(self::API, $this->body())->assertOk()
            ->assertJsonPath('suggestions', self::SUGGESTIONS)->assertJsonPath('quota.remaining', 1);
        $this->postJson(self::API, $this->body(['target_type' => 'bot']))->assertOk()
            ->assertJsonCount(3, 'suggestions')->assertJsonPath('quota.remaining', 0);
        $this->postJson(self::API, $this->body())->assertStatus(429)
            ->assertJsonPath('quota.remaining', 0);
        Http::assertSentCount(2);
        $this->assertDatabaseHas('ad_text_optimizer_usage', [
            'telegram_user_id' => $user->id, 'request_count' => 2,
        ]);
        Http::assertSent(fn (Request $request) => $request->url() === self::URL
            && $request->hasHeader('Authorization', 'Bearer fake-test-token')
            && $request['model'] === 'fake-model'
            && count($request['messages']) === 2);
    }

    public function test_admin_is_exempt_and_a_separate_user_has_separate_quota(): void
    {
        $admin = $this->login(999999);
        for ($i = 0; $i < 3; $i++) {
            $this->postJson(self::API, $this->body())->assertOk()
                ->assertJsonPath('quota.unlimited', true)->assertJsonPath('quota.remaining', null);
        }
        $this->assertDatabaseMissing('ad_text_optimizer_usage', ['telegram_user_id' => $admin->id]);

        $this->login(123123);
        $this->postJson(self::API . '/status')->assertOk()->assertJsonPath('quota.remaining', 2);
        Http::assertSentCount(3);
    }

    public function test_quota_resets_at_tehran_midnight(): void
    {
        $user = TelegramUser::create(['telegram_id' => 555555]);
        $quota = app(AdTextOptimizerQuota::class);

        try {
            CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-26 23:59:59', 'Asia/Tehran'));
            $this->assertTrue($quota->reserve($user));
            $this->assertTrue($quota->reserve($user));
            $this->assertFalse($quota->reserve($user));
            $this->assertSame(0, $quota->status($user)['remaining']);
            CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-27 00:00:00', 'Asia/Tehran'));
            $this->assertSame(2, $quota->status($user)['remaining']);
            $this->assertTrue($quota->reserve($user));
            $this->assertSame(1, $quota->status($user)['remaining']);
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_invalid_or_unauthenticated_input_does_not_consume_quota(): void
    {
        $this->postJson(self::API, $this->body())->assertUnauthorized();
        $this->login();
        $this->postJson(self::API, $this->body(['target_type' => 'search']))->assertUnprocessable();
        $this->postJson(self::API, $this->body(['style' => 'invalid']))->assertUnprocessable();
        $this->postJson(self::API, $this->body(['text' => str_repeat('😀', 81)]))->assertUnprocessable();
        $this->postJson(self::API . '/status')->assertOk()->assertJsonPath('quota.remaining', 2);
        Http::assertNothingSent();
        $this->assertSame(0, DB::table('ad_text_optimizer_usage')->count());
    }

    public function test_disabled_provider_does_not_consume_quota(): void
    {
        $this->login();
        config(['services.ai_optimizer.api_key' => '']);
        $this->postJson(self::API . '/status')->assertOk()->assertJsonPath('enabled', false);
        $this->postJson(self::API, $this->body())->assertStatus(503)
            ->assertJsonPath('quota.remaining', 2);
        Http::assertNothingSent();
    }

    public function test_invalid_output_and_provider_rate_limit_each_cost_only_one_request(): void
    {
        // Override the fake sequence by using another configured URL.
        config(['services.ai_optimizer.base_url' => 'https://alternate.test/v1']);
        Http::fake(['https://alternate.test/v1/chat/completions' => Http::sequence()
            ->push(['choices' => [['message' => ['content' => json_encode([
                'suggestions' => [str_repeat('ا', 161), 'ب', 'پ'],
            ])]]]])
            ->push(['error' => 'provider limit'], 429)]);
        $this->login();
        $this->postJson(self::API, $this->body())->assertStatus(502)
            ->assertJsonPath('quota.remaining', 1)->assertJsonMissingPath('suggestions');
        $this->postJson(self::API, $this->body())->assertStatus(502)
            ->assertJsonPath('quota.remaining', 0)->assertJsonMissingPath('suggestions');
        Http::assertSentCount(2);
    }

    public function test_parser_accepts_json_fence_and_emoji_within_the_exact_limit(): void
    {
        $text = str_repeat('😀', 80);
        $service = new AdTextOptimizerService();
        $this->assertSame(160, AdTextOptimizerService::textLength($text));
        $json = json_encode(['suggestions' => [$text, 'دوم', 'سوم']], JSON_UNESCAPED_UNICODE);
        $this->assertSame([$text, 'دوم', 'سوم'], $service->parseSuggestions("```json\n".$json."\n```"));
    }
}
