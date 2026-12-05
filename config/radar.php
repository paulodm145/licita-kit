<?php

return [
    // Fuso das expressões cron das buscas salvas.
    'timezone' => env('RADAR_TIMEZONE', 'America/Sao_Paulo'),

    // Menor intervalo permitido entre execuções de uma busca, em minutos.
    // Protege a API pública do PNCP e evita bloqueio por excesso de chamadas.
    'min_interval_minutes' => (int) env('RADAR_MIN_INTERVAL_MINUTES', 60),

    // Limite de páginas por combinação modalidade × local em cada execução.
    'max_pages' => (int) env('RADAR_MAX_PAGES', 20),

    // Quantos editais listar em cada alerta; o restante aparece como contagem.
    'alert_max_items' => 10,
];
