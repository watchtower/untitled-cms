<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Ai\AnonymousAgent;
use Laravel\Ai\Approvals\Decision;
use Laravel\Ai\Approvals\Decisions;
use Laravel\Ai\Messages\UserMessage;
use Tests\Fixtures\Ai\CreateDraftPageTool;
use Tests\TestCase;

/**
 * Agent Mode M0 check: the installed laravel/ai OpenRouter driver sends our tools,
 * pauses on a tool call that needs approval, and runs the tool only once approved.
 *
 * OpenRouter's replies are faked, so this proves the CMS side, not a live model.
 * Whether a given OpenRouter model actually calls tools still needs a live check.
 */
class OpenRouterToolApprovalTest extends TestCase
{
    private const MODEL = 'openai/gpt-4o';

    private const PROMPT = 'Write a draft page about our new opening hours.';

    protected function setUp(): void
    {
        parent::setUp();

        CreateDraftPageTool::$calls = [];

        // The same overrides AiService::configureActiveAi() applies for an OpenRouter hub.
        config([
            'ai.default' => 'openrouter',
            'ai.providers.openrouter.key' => 'test-key',
        ]);
    }

    private function toolCallResponse(): array
    {
        return [
            'id' => 'chatcmpl-tool-1',
            'object' => 'chat.completion',
            'model' => self::MODEL,
            'choices' => [[
                'index' => 0,
                'message' => [
                    'role' => 'assistant',
                    'content' => null,
                    'tool_calls' => [[
                        'id' => 'call_draft_1',
                        'type' => 'function',
                        'function' => [
                            'name' => 'create_page_draft',
                            'arguments' => json_encode([
                                'title' => 'Opening hours',
                                'content' => '<p>We are open 9 to 5.</p>',
                            ]),
                        ],
                    ]],
                ],
                'finish_reason' => 'tool_calls',
            ]],
            'usage' => ['prompt_tokens' => 20, 'completion_tokens' => 10],
        ];
    }

    private function textResponse(string $text): array
    {
        return [
            'id' => 'chatcmpl-text-1',
            'object' => 'chat.completion',
            'model' => self::MODEL,
            'choices' => [[
                'index' => 0,
                'message' => ['role' => 'assistant', 'content' => $text],
                'finish_reason' => 'stop',
            ]],
            'usage' => ['prompt_tokens' => 30, 'completion_tokens' => 5],
        ];
    }

    private function agent(iterable $messages = []): AnonymousAgent
    {
        return new AnonymousAgent('You edit a CMS.', $messages, [new CreateDraftPageTool]);
    }

    public function test_a_tool_call_pauses_for_approval_without_running_the_tool(): void
    {
        Http::fake(['openrouter.ai/*' => Http::response($this->toolCallResponse())]);

        $paused = $this->agent()->prompt(self::PROMPT, [], null, self::MODEL);

        $this->assertTrue($paused->hasPendingApprovals());
        $pending = $paused->pendingApprovals->first();
        $this->assertSame('call_draft_1', $pending->id);
        $this->assertSame('create_page_draft', $pending->tool);
        $this->assertSame('Opening hours', $pending->arguments['title']);
        $this->assertSame([], CreateDraftPageTool::$calls);

        Http::assertSentCount(1);
        Http::assertSent(function (Request $request): bool {
            $body = json_decode($request->body(), true);

            return str_starts_with($request->url(), 'https://openrouter.ai/api/v1/')
                && $request->hasHeader('Authorization', 'Bearer test-key')
                && $body['model'] === self::MODEL
                && $body['tool_choice'] === 'auto'
                && $body['tools'][0]['function']['name'] === 'create_page_draft';
        });
    }

    public function test_an_approved_tool_call_runs_once_and_the_model_sees_its_result(): void
    {
        Http::fake(['openrouter.ai/*' => Http::sequence()
            ->push($this->toolCallResponse())
            ->push($this->textResponse('I created the draft.')),
        ]);

        $paused = $this->agent()->prompt(self::PROMPT, [], null, self::MODEL);

        // M1 keeps this history in a conversation store; here it is passed back by hand.
        $history = [new UserMessage(self::PROMPT), ...$paused->messages->all()];
        $resumed = $this->agent($history)->prompt(Decisions::from(['call_draft_1' => true]), [], null, self::MODEL);

        $this->assertFalse($resumed->hasPendingApprovals());
        $this->assertSame('I created the draft.', $resumed->text);
        $this->assertCount(1, CreateDraftPageTool::$calls);
        $this->assertSame('Opening hours', CreateDraftPageTool::$calls[0]['title']);

        $requests = Http::recorded();
        $this->assertCount(2, $requests);
        $followUp = json_decode($requests[1][0]->body(), true);
        $toolMessage = collect($followUp['messages'])->firstWhere('role', 'tool');
        $this->assertNotNull($toolMessage);
        $this->assertSame('call_draft_1', $toolMessage['tool_call_id']);
    }

    public function test_a_rejected_tool_call_never_runs(): void
    {
        Http::fake(['openrouter.ai/*' => Http::sequence()
            ->push($this->toolCallResponse())
            ->push($this->textResponse('Okay, I left it.')),
        ]);

        $paused = $this->agent()->prompt(self::PROMPT, [], null, self::MODEL);

        $history = [new UserMessage(self::PROMPT), ...$paused->messages->all()];
        $this->agent($history)->prompt(Decisions::from(['call_draft_1' => Decision::reject()]), [], null, self::MODEL);

        $this->assertSame([], CreateDraftPageTool::$calls);
    }
}
