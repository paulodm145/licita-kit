<?php

namespace App\Modules\Notifications\Messages;

final readonly class TelegramMessage
{
    /**
     * @param  string  $text  Texto em HTML simples (<b>, <i>, <a>), como aceita a API do Telegram.
     */
    public function __construct(
        public string $text,
        public ?string $buttonText = null,
        public ?string $buttonUrl = null,
    ) {}
}
