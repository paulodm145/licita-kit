<?php

namespace App\Modules\Notifications\Notifications;

/**
 * Conteúdo de um alerta, independente do canal. Cada canal monta o próprio
 * formato a partir daqui.
 */
final readonly class AlertContent
{
    /**
     * @param  string[]  $lines  Linhas de texto simples, sem HTML.
     * @param  string[]  $tags  Tags do ntfy.
     */
    public function __construct(
        public string $title,
        public array $lines,
        public ?string $actionText = null,
        public ?string $actionUrl = null,
        public int $priority = 3,
        public array $tags = [],
    ) {}
}
