<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Sentry\Event;
use Sentry\State\HubInterface;
use Tests\TestCase;

class SentryTest extends TestCase
{
    use RefreshDatabase;

    // Sentry only attaches requests when the app boots with a DSN
    protected function setUp(): void
    {
        $_SERVER['SENTRY_LARAVEL_DSN'] = 'https://key@sentry.invalid/1';
        parent::setUp();
    }

    protected function tearDown(): void
    {
        $_SERVER['SENTRY_LARAVEL_DSN'] = '';
        parent::tearDown();
    }

    public function test_reports_errors_without_request_data(): void
    {
        $events = [];
        app(HubInterface::class)->getClient()->getOptions()->setBeforeSendCallback(function (Event $event) use (&$events) {
            $events[] = $event;

            return null;
        });
        Http::preventStrayRequests();
        Http::fake(['api.openai.com/*' => Http::response([], 500)]);

        $this->withHeaders(['X-Origin-Secret' => 'cf-secret', 'Nightbot-Response-Url' => 'https://nightbot.test/private'])
            ->get('/api/command?q=viewer-question')
            ->assertSee('Unexpected error occurred');

        $this->assertCount(1, $events);
        $this->assertStringContainsString('No answer from OpenAI', $events[0]->getExceptions()[0]->getValue());

        $request = $events[0]->getRequest();
        $this->assertStringEndsWith('/api/command', $request['url']);
        $this->assertSame(['url', 'method'], array_keys($request));
        $this->assertStringNotContainsString('viewer-question', serialize($events[0]->getBreadcrumbs()));
    }
}
