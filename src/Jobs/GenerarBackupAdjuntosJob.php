<?php

namespace Osfermedrano\Backups\Jobs;

use Osfermedrano\Backups\Backup\EmpaquetadorAdjuntos;
use Osfermedrano\Backups\Backup\EstadoBackup;
use Osfermedrano\Backups\Backup\NotificadorBackup;
use Osfermedrano\Backups\Backup\ResultadoBackup;

/**
 * Backup de la carpeta de adjuntos en cola. Mismo flujo que el de BD:
 * contraseña obligatoria, copia a Drive, aviso y marca "en proceso" propia.
 */
class GenerarBackupAdjuntosJob extends GenerarBackupJob
{
    public function handle(NotificadorBackup $notificador, EstadoBackup $estado): void
    {
        // Automático en una instalación que todavía no tiene adjuntos: no es una falla.
        if ($this->solicitanteId === null && app(EmpaquetadorAdjuntos::class)->sinUso()) {
            return;
        }

        parent::handle($notificador, $estado);
    }

    protected function tipo(): string
    {
        return 'adjuntos';
    }

    protected function generar(): ResultadoBackup
    {
        return app(EmpaquetadorAdjuntos::class)->ejecutar();
    }
}
