<?php

use App\Ai\Agents\WriterAgent;
use App\Models\Post;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Converse\Approval;
use Laravel\Converse\BotEvents\Action;
use Laravel\Converse\BotEvents\Message;
use Laravel\Converse\Facades\Converse;
use Laravel\Converse\Thread;
use Laravel\Converse\User;

function sendTelegramMessage(string $userId, bool $isPrivateChat = true): void
{
    Converse::incoming('writer', Message::make(
        new Thread('telegram', $isPrivateChat ? $userId : '-100200300'),
        '@writer_bot some messy thoughts',
        new User($userId, name: 'Jane'),
        now()->toDateTimeImmutable(),
    )->withMention()->withDirectMessage($isPrivateChat));
}

function clickTelegramApprove(string $userId, string $token): void
{
    Converse::incoming('writer', new Action(
        new Thread('telegram', '1001'),
        Approval::APPROVE_ACTION,
        new User($userId, name: 'Jane'),
        $token,
        isDirectMessage: true,
    ));
}

it('answers the owner in a private chat', function (string|int $ownerId) {
    config(['services.telegram.user_id' => $ownerId]);
    WriterAgent::fake(['A finished post.'])->preventStrayPrompts();
    $converse = Converse::fake();

    sendTelegramMessage('1001');

    $converse->assertSent('A finished post.');
})->with([
    'ID as a string' => '1001',
    'ID as an integer' => 1001,
]);

it('ignores the owner in a group', function () {
    config(['services.telegram.user_id' => '1001']);
    WriterAgent::fake()->preventStrayPrompts();
    $converse = Converse::fake();

    sendTelegramMessage('1001', isPrivateChat: false);

    $converse->assertSentCount(0);
    WriterAgent::assertNeverPrompted();
});

it('ignores everyone else in a private chat', function () {
    config(['services.telegram.user_id' => '1001']);
    WriterAgent::fake()->preventStrayPrompts();
    $converse = Converse::fake();

    sendTelegramMessage('2002');

    $converse->assertSentCount(0);
    WriterAgent::assertNeverPrompted();
});

it('ignores everyone when the owner ID is not set', function (?string $ownerId, string $userId) {
    config(['services.telegram.user_id' => $ownerId]);
    WriterAgent::fake()->preventStrayPrompts();
    $converse = Converse::fake();

    sendTelegramMessage($userId);

    $converse->assertSentCount(0);
    WriterAgent::assertNeverPrompted();
})->with([
    'missing' => [null, '1001'],
    'empty' => ['', '1001'],
    'missing, and a sender without an ID' => [null, ''],
    'empty, and a sender without an ID' => ['', ''],
]);

it('saves a post only when the owner clicks Approve', function () {
    config(['services.telegram.user_id' => '1001']);
    WriterAgent::fake([
        new ToolCall('call_1', 'SavePostTool', ['content' => 'A finished post.']),
        'Saved.',
    ])->preventStrayPrompts();
    $converse = Converse::fake();

    sendTelegramMessage('1001');
    $token = $converse->approvals()->sole()['approval']->token();
    $sentBeforeClick = $converse->sent()->count();

    clickTelegramApprove('2002', $token);

    $converse->assertSentCount($sentBeforeClick);
    $this->assertDatabaseEmpty(Post::class);

    clickTelegramApprove('1001', $token);

    $converse->assertSent('Saved.');
    $this->assertDatabaseHas(Post::class, ['content' => 'A finished post.']);
});
