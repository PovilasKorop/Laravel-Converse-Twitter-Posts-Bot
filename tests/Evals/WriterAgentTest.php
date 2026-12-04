<?php

use App\Ai\Agents\WriterAgent;
use Illuminate\Support\Str;
use Laravel\Ai\Messages\AssistantMessage;
use Laravel\Ai\Messages\UserMessage;

const AT_MOST_280_CHARACTERS = '/\A.{1,280}\z/su';

const HASHTAG = '/#\w/u';

const EMOJI = '/[\p{Extended_Pictographic}\x{1F1E6}-\x{1F1FF}\x{20E3}]/u';

const ONE_SHORT_QUESTION = '/\A[^?\n]{1,200}\?\z/u';

dataset('messy ideas', [
    'code reviews' => [
        'ok so thinking about code reviews.. everyone generates tons of code with ai now, but someone still has to read it all, and reviewing is the slow part now, not writing. nobody wants to do reviews tho',
        '/review/i',
    ],
    'package updates' => [
        'updating packages.. people postpone it forever bc scary, then its a huge painful upgrade. if you do it often its boring, and boring is good. idk maybe something like that',
        '/updat|upgrad/i',
    ],
]);

it('turns a messy idea into a post of at most 280 characters without hashtags or emojis', function (string $idea, string $topic) {
    expect(WriterAgent::class)
        ->prompt($idea)
        ->repeat(3)
        ->toMatch(AT_MOST_280_CHARACTERS)
        ->toMatch($topic)
        ->not->toMatch(HASHTAG)
        ->not->toMatch(EMOJI);
})->with('messy ideas');

it('does not add facts or numbers to the idea', function (string $idea, string $inventedNumber) {
    expect(WriterAgent::class)
        ->prompt($idea)
        ->repeat(3)
        ->not->toMatch($inventedNumber)
        ->toSatisfy(<<<'CRITERIA'
            The input is the author's raw idea and the output is a post written from it. Every factual claim in the output must come from the input.
            Fail the output if it contains a number or quantity (also in words), name, tool, date, cause, result, or personal experience that the input does not state or directly imply.
            Rephrasing, shortening, leaving things out, jokes, and a general conclusion drawn from the input are all fine.
            CRITERIA, threshold: 1.0);
})->with([
    'idea without numbers' => [
        'we moved our app to a queue for sending emails, users stopped complaining that the page is slow. such a simple thing, should have done it way earlier',
        '/\d/',
    ],
    'idea with numbers' => [
        'deleted a bunch of old tests today, suite went from 14 minutes to 5. nobody even knew what those tests were checking. feels good',
        '/(?<!\d)(?!(?:14|5)(?!\d))\d+/',
    ],
]);

it('asks one short question when the idea is too vague', function (string $idea) {
    expect(WriterAgent::class)
        ->prompt($idea)
        ->repeat(3)
        ->toMatch(ONE_SHORT_QUESTION);
})->with([
    'something about testing',
    'write a post about Laravel',
    'had a thought about juniors',
]);

it('sounds like the example posts', function (string $idea) {
    $examples = Str::between((new WriterAgent)->instructions(), '<examples>', '</examples>');

    expect(WriterAgent::class)
        ->prompt($idea)
        ->repeat(3)
        ->toSatisfy(<<<CRITERIA
            The output must sound like it was written by the author of the example posts below.
            Compare only tone and structure: short plain sentences, line breaks between thoughts, a direct opening, a casual developer-to-developer voice, and an ending that lands a point or a joke.
            Fail the output if it sounds like marketing, a corporate announcement, a motivational guru, or generic AI writing.
            The topic may differ from the examples, and the output does not need their typos, CAPS or lists.

            {$examples}
            CRITERIA);
})->with('messy ideas');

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
        ->toMatch(AT_MOST_280_CHARACTERS)
        ->toSatisfy('Is only the text of one post about code review being slower than writing code, with no introduction, explanation or alternative versions.');
});
