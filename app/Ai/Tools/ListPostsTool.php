<?php

namespace App\Ai\Tools;

use App\Models\Post;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class ListPostsTool implements Tool
{
    private const int DEFAULT_LIMIT = 10;

    private const int MAX_LIMIT = 50;

    /**
     * Get the description of the tool's purpose.
     */
    public function description(): Stringable|string
    {
        return 'List the posts the user has saved, newest first, with the total number of saved posts.';
    }

    /**
     * Execute the tool.
     */
    public function handle(Request $request): Stringable|string
    {
        $limit = min(max($request->integer('limit') ?: self::DEFAULT_LIMIT, 1), self::MAX_LIMIT);

        $posts = Post::query()
            ->latest()
            ->latest('id')
            ->limit($limit)
            ->get();

        if ($posts->isEmpty()) {
            return 'There are no saved posts yet.';
        }

        return json_encode([
            'total' => Post::count(),
            'posts' => $posts->map(fn (Post $post): array => [
                'content' => $post->content,
                'saved_at' => $post->created_at->toDateTimeString(),
            ])->all(),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Get the tool's schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'limit' => $schema->integer()
                ->min(1)
                ->max(self::MAX_LIMIT)
                ->description('How many posts to return. Pass null for the default of '.self::DEFAULT_LIMIT.', at most '.self::MAX_LIMIT.'.')
                ->nullable()
                ->required(),
        ];
    }
}
