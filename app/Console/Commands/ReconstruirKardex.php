<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\KardexReconstruccionService;

class ReconstruirKardex extends Command
{
    protected $signature = 'kardex:reconstruir
                            {--ejecutar : Aplicar los cambios en la base de datos}';

    protected $description = 'Reconstruye los costos y saldos históricos del Kardex';

    public function handle(
        KardexReconstruccionService $service
    ): int {

        $ejecutar = $this->option('ejecutar');

        $this->newLine();

        if ($ejecutar) {
            $this->warn('MODO EJECUCIÓN: se modificarán los registros.');

            if (!$this->confirm(
                '¿Realizaste un respaldo de la base de datos y deseas continuar?'
            )) {
                $this->info('Operación cancelada.');
                return self::SUCCESS;
            }
        } else {
            $this->info('MODO SIMULACIÓN: no se modificarán registros.');
        }

        $this->newLine();

        try {

            $this->info('Iniciando reconstrucción del Kardex...');

            $resultado = $service->reconstruir($ejecutar);

            $this->newLine();

            $this->table(
                ['Concepto', 'Resultado'],
                [
                    ['Modo', $ejecutar ? 'EJECUTADO' : 'SIMULACIÓN'],
                    ['Movimientos procesados', $resultado['procesados']],
                    ['Registros que requieren cambios', $resultado['cambios']],
                    ['Errores', count($resultado['errores'])],
                ]
            );

            if (!empty($resultado['detalle_cambios'])) {

                $this->newLine();

                $this->info('Detalle de cambios:');

                $this->table(
                    [
                        'Kardex ID',
                        'Módulo',
                        'Registro ID',
                        'Precio anterior',
                        'Precio nuevo',
                        'CU anterior',
                        'CU nuevo',
                    ],
                    array_map(function ($item) {

                        return [
                            $item['id'],
                            $item['modulo'],
                            $item['registro_id'],
                            $item['precio_anterior'],
                            $item['precio_nuevo'],
                            $item['cu_anterior'],
                            $item['cu_nuevo'],
                        ];
                    }, $resultado['detalle_cambios'])
                );
            }

            $this->newLine();

            if ($ejecutar) {
                $this->info('¡Kardex reconstruido correctamente!');
            } else {
                $this->warn(
                    'Simulación finalizada. No se modificó la base de datos.'
                );

                $this->info(
                    'Para aplicar los cambios utiliza: php artisan kardex:reconstruir --ejecutar'
                );
            }

            return self::SUCCESS;
        } catch (\Throwable $e) {

            $this->newLine();

            $this->error('No se pudo completar la reconstrucción.');

            $this->error($e->getMessage());

            $this->warn(
                'Si hubo un error durante la ejecución, la transacción ' .
                    'revertirá los cambios realizados.'
            );

            return self::FAILURE;
        }
    }
}
