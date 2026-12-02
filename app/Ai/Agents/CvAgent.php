<?php

namespace App\Ai\Agents;

use App\Models\Conversation;
use App\Services\SystemPromptService;
use Laravel\Ai\Attributes\MaxTokens;
use Laravel\Ai\Attributes\UseCheapestModel;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;
use Stringable;

#[UseCheapestModel]
#[MaxTokens(4096)]
class CvAgent implements Agent, Conversational, HasProviderOptions
{
    use Promptable;

    public function __construct(
        protected Conversation $conversation,
        protected SystemPromptService $promptService,
    ) {
        // ...
    }

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return $this->promptService->getPrompt();
    }

    /**
     * Keep reasoning light for conversational replies to reduce latency and cost.
     *
     * @return array<string, mixed>
     */
    public function providerOptions(Lab|string $provider): array
    {
        return match ($provider instanceof Lab ? $provider->value : $provider) {
            Lab::OpenAI->value => ['reasoning' => ['effort' => 'low']],
            Lab::Anthropic->value => ['output_config' => ['effort' => 'low']],
            default => [],
        };
    }

    /**
     * Get the list of messages comprising the conversation so far.
     *
     * @return Message[]
     */
    public function messages(): iterable
    {
        return $this->conversation->messages()
            ->oldest()
            ->get()
            ->map(fn ($message) => new Message($message->role->value, $message->content))
            ->all();
    }
}
