<?php

use App\Ai\Agents\WriterAgent;
use Laravel\Converse\BotEvents\Message;
use Laravel\Converse\Facades\Converse;
use Laravel\Converse\Thread;
use Laravel\Converse\User;

it('reads its instructions from the Blade view', function () {
    expect((string) (new WriterAgent)->instructions())
        ->toBe(view('agents.writer')->render())
        ->toContain('280 characters maximum');
});

it('answers messages sent to the writer bot', function () {
    WriterAgent::fake(['A finished post.'])->preventStrayPrompts();
    $converse = Converse::fake();

    Converse::incoming('writer', Message::make(
        new Thread('terminal', 'writer-test'),
        'some messy thoughts',
        new User('U0000001', name: 'Jane'),
        now()->toDateTimeImmutable(),
    )->withMention());

    $converse->assertSent('A finished post.');
});
