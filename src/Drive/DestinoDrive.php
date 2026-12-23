<?php

namespace Osfermedrano\Backups\Drive;

/** Destino remoto de backups (carpeta única de la app en Google Drive). */
interface DestinoDrive
{
    public function subir(string $rutaLocal, string $nombre): void;

    /** @return string[] nombres de los archivos que subió esta instalación */
    public function listar(): array;

    /** Solo borra archivos que subió esta instalación. */
    public function borrar(string $nombre): void;
}
