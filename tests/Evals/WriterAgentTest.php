<?php

use App\Ai\Agents\WriterAgent;
use Laravel\Ai\Messages\AssistantMessage;
use Laravel\Ai\Messages\UserMessage;

it('turns messy thoughts into one post that follows the rules', function () {
    expect(WriterAgent::class)
        ->prompt('ok so thinking about code reviews.. everyone generates tons of code with ai now, but someone still has to read it all, and reviewing is the slow part now, not writing. nobody wants to do reviews tho')
        ->repeat(3)
        ->toMatch('/\A.{1,280}\z/su')
        ->not->toMatch('/#\w|https?:|\p{Extended_Pictographic}/u')
        ->toSatisfy('Is a single ready-to-publish post about code review being the slow part now, with no introduction or commentary around it, and no statistics or personal anecdotes, since the input contains none.');
});

it('asks one short question when the idea is too vague', function () {
    expect(WriterAgent::class)
        ->prompt('something about testing')
        ->repeat(3)
        ->toMatch('/\A[^?]{1,200}\?\z/u');
});

it('shows only the new version when asked for changes', function () {
    $agent = new class extends WriterAgent
    {
        public function messages(): iterable
        {
            return [
                new UserMessage('writing code is fast now with ai, reviewing it is the slow part'),
                new AssistantMessage("Writing code is fast now.\n\nReviewing it is the slow part."),
            ];
        }
    };

    expect($agent)
        ->prompt('make it funnier')
        ->repeat(3)
        ->toMatch('/\A.{1,280}\z/su')
        ->toSatisfy('Is only the text of one post about code review being slower than writing code, with no introduction, explanation or alternative versions.');
});
