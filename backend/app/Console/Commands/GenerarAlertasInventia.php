<?php

namespace App\Console\Commands;

use App\Services\AlertasService;
use Illuminate\Console\Command;

class GenerarAlertasInventia extends Command
{
    protected $signature = 'inventia:generar-alertas';

    protected $description = 'Genera alertas de stock mínimo y baja rotación.';

    public function handle(AlertasService $alertas): int
    {
        $resumen = $alertas->generar();
        $this->info(sprintf(
            'Alertas creadas: %d; actualizadas: %d; atendidas: %d.',
            $resumen['creadas'],
            $resumen['actualizadas'],
            $resumen['atendidas'],
        ));

        return self::SUCCESS;
    }
}
