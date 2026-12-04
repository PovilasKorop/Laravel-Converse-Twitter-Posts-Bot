<?php

use App\Ai\Tools\ListPostsTool;
use App\Models\Post;
use Laravel\Ai\Tools\Request;

it('lists saved posts with the newest first', function () {
    Post::factory()->create(['content' => 'Middle', 'created_at' => '2026-01-02 10:00:00']);
    Post::factory()->create(['content' => 'Oldest', 'created_at' => '2026-01-01 10:00:00']);
    Post::factory()->create(['content' => "Newest\n\npost", 'created_at' => '2026-01-03 10:00:00']);

    $result = json_decode((new ListPostsTool)->handle(new Request(['limit' => null])), true);

    expect($result)->toBe([
        'total' => 3,
        'posts' => [
            ['content' => "Newest\n\npost", 'saved_at' => '2026-01-03 10:00:00'],
            ['content' => 'Middle', 'saved_at' => '2026-01-02 10:00:00'],
            ['content' => 'Oldest', 'saved_at' => '2026-01-01 10:00:00'],
        ],
    ]);
});

it('puts the last saved post first when posts share a timestamp', function () {
    Post::factory()->count(2)->sequence(['content' => 'First'], ['content' => 'Second'])
        ->create(['created_at' => '2026-01-01 10:00:00']);

    $result = json_decode((new ListPostsTool)->handle(new Request), true);

    expect(array_column($result['posts'], 'content'))->toBe(['Second', 'First']);
});

it('limits the posts but reports the total', function (?int $limit, int $expected) {
    Post::factory()->count(51)->create();

    $result = json_decode((new ListPostsTool)->handle(new Request(['limit' => $limit])), true);

    expect($result['total'])->toBe(51)
        ->and($result['posts'])->toHaveCount($expected);
})->with([
    'default' => [null, 10],
    'requested' => [3, 3],
    'above the maximum' => [100, 50],
]);

it('says when there are no saved posts', function () {
    expect((string) (new ListPostsTool)->handle(new Request))->toBe('There are no saved posts yet.');
});
