<?php

use App\Ai\Agents\WriterAgent;
use App\Models\Post;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Converse\Approval;
use Laravel\Converse\BotEvents\Action;
use Laravel\Converse\BotEvents\Message;
use Laravel\Converse\Facades\Converse;
use Laravel\Converse\Testing\ConverseFake;
use Laravel\Converse\Thread;
use Laravel\Converse\User;

function sendToWriter(string $text): void
{
    Converse::incoming('writer', Message::make(
        new Thread('terminal', 'writer-test'),
        $text,
        new User('U0000001', name: 'Jane'),
        now()->toDateTimeImmutable(),
    )->withMention());
}

function clickApprovalButton(ConverseFake $converse, string $actionId): void
{
    Converse::incoming('writer', new Action(
        new Thread('terminal', 'writer-test'),
        $actionId,
        new User('U0000001', name: 'Jane'),
        $converse->approvals()->last()['approval']->token(),
    ));
}

it('reads its instructions from the Blade view', function () {
    expect((string) (new WriterAgent)->instructions())
        ->toBe(view('agents.writer')->render())
        ->toContain('280 characters maximum');
});

it('answers messages sent to the writer bot', function () {
    WriterAgent::fake(['A finished post.'])->preventStrayPrompts();
    $converse = Converse::fake();

    sendToWriter('some messy thoughts');

    $converse->assertSent('A finished post.');
});

it('shows the exact text and saves it only after approval', function () {
    $content = "First line.\n\nSecond line.";
    WriterAgent::fake([
        new ToolCall('call_1', 'SavePostTool', ['content' => $content]),
        'Saved.',
    ])->preventStrayPrompts();
    $converse = Converse::fake();

    sendToWriter('save it');

    $converse->assertApprovalRequested('SavePostTool');
    expect($converse->approvals()->sole()['approval']->tools()->sole()->arguments())->toBe(['content' => $content]);
    $this->assertDatabaseEmpty(Post::class);

    clickApprovalButton($converse, Approval::APPROVE_ACTION);

    $converse->assertApprovalResolved(approved: true);
    $converse->assertSent('Saved.');
    $this->assertDatabaseCount(Post::class, 1);
    $this->assertDatabaseHas(Post::class, ['content' => $content]);
});

it('does not save a rejected post', function () {
    WriterAgent::fake([
        new ToolCall('call_1', 'SavePostTool', ['content' => 'A finished post.']),
    ])->preventStrayPrompts();
    $converse = Converse::fake();

    sendToWriter('save it');
    clickApprovalButton($converse, Approval::REJECT_ACTION);

    $converse->assertApprovalResolved(approved: false);
    $this->assertDatabaseEmpty(Post::class);
});

it('asks to approve only the shortened version of a post that is too long', function () {
    WriterAgent::fake([
        new ToolCall('call_1', 'SavePostTool', ['content' => str_repeat('a', 281)]),
        new ToolCall('call_2', 'SavePostTool', ['content' => 'A shorter post.']),
    ])->preventStrayPrompts();
    $converse = Converse::fake();

    sendToWriter('save it');

    expect($converse->approvals()->sole()['approval']->tools()->sole()->arguments())->toBe(['content' => 'A shorter post.']);
    $this->assertDatabaseEmpty(Post::class);
});
