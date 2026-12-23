<?php

namespace Osfermedrano\Backups\Drive;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Osfermedrano\Backups\Backup\RepositorioBackups;

/**
 * Qué backups vencieron en Drive, según SUS fechas. No mira el disco local a propósito:
 * si el servidor se pierde, lo de Drive es lo único que queda.
 */
class RetencionDrive
{
    /**
     * @param  string[]  $nombres  archivos en Drive
     * @return string[] los que hay que borrar
     */
    public function vencidos(array $nombres): array
    {
        [$adjuntos, $bd] = collect($nombres)
            ->filter(fn ($nombre) => RepositorioBackups::esNombreDeBackup($nombre))
            ->unique()
            ->sortByDesc(fn ($nombre) => RepositorioBackups::fechaDe($nombre)->getTimestamp())
            ->partition(fn ($nombre) => RepositorioBackups::esNombreDeAdjuntos($nombre));

        return $this->adjuntosVencidos($adjuntos)->concat($this->bdVencidos($bd))->values()->all();
    }

    /** @param Collection<int, string> $nombres más nuevo primero */
    private function adjuntosVencidos(Collection $nombres): Collection
    {
        return $nombres->slice(max(1, (int) config('backups.adjuntos.conservar', 4)));
    }

    /**
     * Mismos períodos que la limpieza local de Spatie: todos, uno por día, por semana, por mes y por año.
     *
     * @param  Collection<int, string>  $nombres  más nuevo primero
     */
    private function bdVencidos(Collection $nombres): Collection
    {
        $retencion = config('backup.cleanup.default_strategy');

        if (! is_array($retencion)) {
            return collect(); // sin retención configurada no se borra nada
        }

        $todos = Carbon::now()->subDays((int) ($retencion['keep_all_backups_for_days'] ?? 7));
        $diarios = $todos->copy()->subDays((int) ($retencion['keep_daily_backups_for_days'] ?? 16));
        $semanales = $diarios->copy()->subWeeks((int) ($retencion['keep_weekly_backups_for_weeks'] ?? 8));
        $mensuales = $semanales->copy()->subMonths((int) ($retencion['keep_monthly_backups_for_months'] ?? 4));
        $anuales = $mensuales->copy()->subYears((int) ($retencion['keep_yearly_backups_for_years'] ?? 2));

        $conservar = $nombres
            ->groupBy(function (string $nombre) use ($todos, $diarios, $semanales, $mensuales, $anuales) {
                $fecha = RepositorioBackups::fechaDe($nombre);

                return match (true) {
                    $fecha->gte($todos) => $nombre,
                    $fecha->gte($diarios) => 'dia-'.$fecha->format('Ymd'),
                    $fecha->gte($semanales) => 'semana-'.$fecha->format('oW'),
                    $fecha->gte($mensuales) => 'mes-'.$fecha->format('Ym'),
                    $fecha->gte($anuales) => 'anio-'.$fecha->format('Y'),
                    default => 'vencido',
                };
            })
            ->except('vencido')
            ->map(fn (Collection $grupo) => $grupo->first())
            ->push($nombres->first()); // el más reciente se conserva siempre

        return $nombres->diff($conservar);
    }
}
