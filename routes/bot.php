<?php

use App\Ai\Agents\WriterAgent;
use App\Bots\Middleware\OnlyOwner;
use Laravel\Converse\Facades\Converse;

Converse::agent('writer', WriterAgent::class)
    ->connections(['telegram'])
    ->middleware(OnlyOwner::class);
