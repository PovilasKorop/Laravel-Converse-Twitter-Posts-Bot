<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Telegram
    |--------------------------------------------------------------------------
    |
    | The ID of the only Telegram user who may use the writer bot. When it is
    | not set, the bot ignores everyone on Telegram. The credentials of the
    | Telegram bot itself are in the "connections" of config/converse.php.
    |
    */

    'telegram' => [
        'user_id' => env('TELEGRAM_USER_ID'),
    ],

];
