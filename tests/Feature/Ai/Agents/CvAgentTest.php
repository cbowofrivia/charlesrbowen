<?php

use App\Ai\Agents\CvAgent;
use App\Models\Conversation;
use App\Services\SystemPromptService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function fakeOpenAiResponse(): void
{
    Http::fake([
        'api.openai.com/*' => Http::response([
            'id' => 'resp_test',
            'model' => 'gpt-6.1-terra',
            'status' => 'completed',
            'output' => [
                [
                    'type' => 'message',
                    'role' => 'assistant',
                    'content' => [['type' => 'output_text', 'text' => 'Charles is a product engineer.', 'annotations' => []]],
                ],
            ],
            'usage' => ['input_tokens' => 10, 'output_tokens' => 5],
        ]),
    ]);
}

beforeEach(function () {
    config([
        'ai.default' => 'openai',
        'ai.providers.openai.key' => 'test-key',
    ]);
});

it('sends requests to the configured OpenAI model with low reasoning effort and no temperature', function () {
    fakeOpenAiResponse();

    $response = (new CvAgent(Conversation::factory()->create(), app(SystemPromptService::class)))
        ->prompt('What does Charles do?');

    expect($response->text)->toBe('Charles is a product engineer.');

    Http::assertSent(function (Request $request) {
        return str_ends_with($request->url(), '/responses')
            && $request['model'] === 'gpt-6.1-terra'
            && $request['reasoning'] === ['effort' => 'low']
            && $request['max_output_tokens'] === 4096
            && ! isset($request['temperature']);
    });
});

it('uses the configured model override', function () {
    config(['ai.providers.openai.models.text.cheapest' => 'gpt-6-luna']);
    fakeOpenAiResponse();

    (new CvAgent(Conversation::factory()->create(), app(SystemPromptService::class)))
        ->prompt('What does Charles do?');

    Http::assertSent(fn (Request $request) => $request['model'] === 'gpt-6-luna');
});
