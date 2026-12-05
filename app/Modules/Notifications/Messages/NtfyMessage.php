<?php

namespace App\Modules\Notifications\Messages;

final readonly class NtfyMessage
{
    /**
     * @param  int  $priority  1 (mínima) a 5 (máxima), padrão 3.
     * @param  string[]  $tags  Emojis ou rótulos do ntfy, por exemplo ['memo'].
     */
    public function __construct(
        public string $title,
        public string $body,
        public ?string $clickUrl = null,
        public int $priority = 3,
        public array $tags = [],
    ) {}
}
