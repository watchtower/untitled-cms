<?php

namespace Tests\Fixtures\Ai;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Concerns\InteractsWithApprovals;
use Laravel\Ai\Contracts\Approvable;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;

/**
 * Stand-in for Agent Mode's planned create_page_draft tool: it needs approval
 * before it runs and only records what it was called with.
 */
class CreateDraftPageTool implements Approvable, Tool
{
    use InteractsWithApprovals;

    /** @var list<array<string, mixed>> */
    public static array $calls = [];

    public function name(): string
    {
        return 'create_page_draft';
    }

    public function description(): string
    {
        return 'Create a draft page with a title and HTML content.';
    }

    public function handle(Request $request): string
    {
        static::$calls[] = $request->all();

        return 'Draft page created.';
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->required(),
            'content' => $schema->string()->required(),
        ];
    }
}
