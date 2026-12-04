<?php

namespace App\Bots\Middleware;

use Closure;
use Laravel\Converse\Contracts\BotEvent;

class OnlyOwner
{
    /**
     * Let through only the owner's events from a private Telegram chat, and silently drop the rest.
     *
     * The terminal is always allowed, because only someone with access to the server can use it.
     */
    public function handle(BotEvent $event, Closure $next): mixed
    {
        if ($event->thread()->connection() === 'terminal' || $this->isOwnerInPrivateTelegramChat($event)) {
            return $next($event);
        }

        return null;
    }

    private function isOwnerInPrivateTelegramChat(BotEvent $event): bool
    {
        $ownerId = (string) config('services.telegram.user_id');

        return $ownerId !== ''
            && $event->thread()->connection() === 'telegram'
            && $event->isDirectMessage()
            && $event->user()->id() === $ownerId;
    }
}
