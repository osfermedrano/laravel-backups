<?php

namespace Osfermedrano\Backups\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Osfermedrano\Backups\Drive\ConexionDrive;
use Osfermedrano\Backups\Drive\DestinoDrive;
use Osfermedrano\Backups\Drive\RetencionDrive;
use Osfermedrano\Backups\Drive\SubidaDrive;

/**
 * Aplica en Drive la retención configurada, según las fechas de lo que hay en Drive
 * (nunca según el disco local). Solo ve los backups que subió esta instalación.
 */
class LimpiarDrive extends Command
{
    protected $signature = 'backups:limpiar-drive';

    protected $description = 'Borra de Google Drive los backups vencidos de esta instalación';

    public function handle(ConexionDrive $conexion, RetencionDrive $retencion): int
    {
        if (! $conexion->conectado()) {
            $this->info('Google Drive no conectado: nada que limpiar.');

            return self::SUCCESS;
        }

        try {
            $destino = app(DestinoDrive::class);
            $borrar = $retencion->vencidos($destino->listar());

            foreach ($borrar as $nombre) {
                $destino->borrar($nombre);
                $this->line("Borrado en Drive: {$nombre}");
            }

            $this->info(count($borrar).' backup(s) borrados en Drive.');
        } catch (\Throwable $e) {
            $motivo = app(SubidaDrive::class)->motivo($e);
            Log::error("Backup: falló la limpieza en Google Drive: {$motivo}");
            $this->error("No se pudo limpiar Drive: {$motivo}");
        }

        return self::SUCCESS;
    }
}
