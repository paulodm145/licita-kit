<?php

use Illuminate\Support\Facades\Schedule;

// Radar de editais: cada busca tem a própria agenda; este comando só enfileira as vencidas.
Schedule::command('radar:dispatch-due')->everyFiveMinutes()->withoutOverlapping();
