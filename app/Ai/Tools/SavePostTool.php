<?php

namespace App\Ai\Tools;

use App\Models\Post;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Ai\Concerns\InteractsWithApprovals;
use Laravel\Ai\Contracts\Approvable;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class SavePostTool implements Approvable, Tool
{
    use InteractsWithApprovals;

    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'Save a finished post to the database. The user approves the exact text before it is saved. A post over '.Post::MAX_LENGTH.' characters is refused without asking the user: shorten it and call this tool again.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $content = $this->content($request);

        if (($problem = $this->problemWith($content)) !== null) {
            return $problem;
        }

        Post::create(['content' => $content]);

        return 'The post was saved.';
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'content' => $schema->string()
                ->description('The exact final text of the post, at most '.Post::MAX_LENGTH.' characters, including spaces and line breaks.')
                ->required(),
        ];
    }

    /**
     * Determine whether the tool needs approval for the given request.
     *
     * A post that can't be saved skips the approval, so that `handle` refuses it and the agent can fix it.
     */
    protected function needsApproval(Request $request): bool
    {
        return $this->problemWith($this->content($request)) === null;
    }

    /**
     * Get the reason the content can't be saved, or null when it can.
     */
    private function problemWith(string $content): ?string
    {
        if (blank($content)) {
            return 'The post was not saved, because it is empty.';
        }

        $length = Str::length($content);

        if ($length > Post::MAX_LENGTH) {
            return "The post was not saved, because it has {$length} characters and the maximum is ".Post::MAX_LENGTH.'. Shorten it by at least '.($length - Post::MAX_LENGTH).' characters and call this tool again.';
        }

        return null;
    }

    private function content(Request $request): string
    {
        return $request->string('content')->value();
    }
}
