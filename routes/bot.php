<?php

use App\Ai\Agents\WriterAgent;
use Laravel\Converse\Facades\Converse;

Converse::agent('writer', WriterAgent::class)
    ->connections([
        // 'slack', 'telegram', 'github',
    ]);
