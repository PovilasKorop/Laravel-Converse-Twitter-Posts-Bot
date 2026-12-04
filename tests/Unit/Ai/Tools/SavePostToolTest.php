<?php

use App\Ai\Tools\SavePostTool;
use App\Models\Post;
use Laravel\Ai\Tools\Request;

it('asks for approval and saves the exact text of a post that fits', function (string $content) {
    $tool = new SavePostTool;
    $request = new Request(['content' => $content]);

    expect($tool->shouldRequestApproval($request))->not->toBeNull()
        ->and((string) $tool->handle($request))->toBe('The post was saved.');

    $this->assertDatabaseCount(Post::class, 1);
    $this->assertDatabaseHas(Post::class, ['content' => $content]);
})->with([
    'line breaks' => "First line.\n\nSecond line.",
    'exactly 280 characters' => str_repeat('a', 280),
    'exactly 280 multibyte characters' => str_repeat('ž', 280),
]);

it('refuses a post over 280 characters without asking for approval', function () {
    $tool = new SavePostTool;
    $request = new Request(['content' => str_repeat('a', 281)]);

    expect($tool->shouldRequestApproval($request))->toBeNull()
        ->and((string) $tool->handle($request))
        ->toContain('not saved', '281 characters', 'at least 1 characters');

    $this->assertDatabaseEmpty(Post::class);
});

it('refuses an empty post without asking for approval', function (array $arguments) {
    $tool = new SavePostTool;
    $request = new Request($arguments);

    expect($tool->shouldRequestApproval($request))->toBeNull()
        ->and((string) $tool->handle($request))->toContain('not saved', 'empty');

    $this->assertDatabaseEmpty(Post::class);
})->with([
    'missing content' => [[]],
    'only whitespace' => [['content' => " \n "]],
]);
