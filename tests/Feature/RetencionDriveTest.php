<?php

namespace Osfermedrano\Backups\Tests\Feature;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Osfermedrano\Backups\Drive\ConexionDrive;
use Osfermedrano\Backups\Drive\DestinoDrive;
use Osfermedrano\Backups\Tests\TestCase;

/** Spec 2026-12-23-drive-no-borra-copias-necesarias: A1 y A2. */
class RetencionDriveTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-23 03:40:00');
        app(ConexionDrive::class)->guardar('rt-1', 'yo@gmail.com');
        config(['backups.adjuntos.conservar' => 2, 'backup.cleanup.default_strategy' => [
            'keep_all_backups_for_days' => 7, 'keep_daily_backups_for_days' => 0, 'keep_weekly_backups_for_weeks' => 4,
            'keep_monthly_backups_for_months' => 6, 'keep_yearly_backups_for_years' => 1,
            'delete_oldest_backups_when_using_more_megabytes_than' => 5000,
        ]]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Corre la limpieza con esos archivos en Drive.
     *
     * @param  string[]  $enDrive
     * @return string[] lo que quedó en Drive
     */
    private function limpiar(array $enDrive): array
    {
        $drive = new class($enDrive) implements DestinoDrive
        {
            public function __construct(public array $archivos) {}

            public function subir(string $rutaLocal, string $nombre): void {}

            public function listar(): array
            {
                return $this->archivos;
            }

            public function borrar(string $nombre): void
            {
                $this->archivos = array_values(array_diff($this->archivos, [$nombre]));
            }
        };
        $this->app->instance(DestinoDrive::class, $drive);

        $this->assertSame(0, Artisan::call('backups:limpiar-drive'));

        return $drive->archivos;
    }

    // A1
    public function test_con_el_disco_local_vacio_no_borra_las_copias_de_drive()
    {
        $enDrive = ['2026-12-22-03-00-00.zip', '2026-12-21-03-00-00.zip', 'adjuntos-2026-12-20-04-00-00.zip'];

        $this->assertSame($enDrive, $this->limpiar($enDrive));
    }

    public function test_conserva_en_drive_un_backup_reciente_que_se_borro_en_local()
    {
        $this->backupFalso('2026-12-22-03-00-00');

        $this->assertContains('2026-12-20-03-00-00.zip', $this->limpiar(['2026-12-22-03-00-00.zip', '2026-12-20-03-00-00.zip']));
    }

    public function test_aplica_la_retencion_por_fecha_aunque_el_archivo_siga_en_local()
    {
        $this->backupFalso('2024-01-01-03-00-00');

        $this->assertSame(['2026-12-22-03-00-00.zip'], $this->limpiar(['2026-12-22-03-00-00.zip', '2024-01-01-03-00-00.zip']));
    }

    public function test_deja_uno_por_semana_y_uno_por_mes_pasados_los_dias_completos()
    {
        $quedan = $this->limpiar([
            '2026-12-22-03-00-00.zip',
            '2026-12-10-03-00-00.zip', '2026-12-09-03-00-00.zip', // misma semana: queda el más nuevo
            '2026-10-20-03-00-00.zip', '2026-10-05-03-00-00.zip', // mismo mes: queda el más nuevo
        ]);

        $this->assertSame(['2026-12-22-03-00-00.zip', '2026-12-10-03-00-00.zip', '2026-10-20-03-00-00.zip'], $quedan);
    }

    public function test_conserva_la_cantidad_configurada_de_adjuntos()
    {
        $quedan = $this->limpiar(['adjuntos-2026-12-06-04-00-00.zip', 'adjuntos-2026-12-20-04-00-00.zip', 'adjuntos-2026-12-13-04-00-00.zip']);

        $this->assertEqualsCanonicalizing(['adjuntos-2026-12-20-04-00-00.zip', 'adjuntos-2026-12-13-04-00-00.zip'], $quedan);
    }

    public function test_nunca_toca_archivos_que_no_son_backups()
    {
        $this->assertContains('notas-mias.txt', $this->limpiar(['notas-mias.txt', '2026-12-22-03-00-00.zip', '2020-01-01-03-00-00.zip']));
    }

    public function test_sin_retencion_configurada_no_borra_backups_de_base()
    {
        config(['backup.cleanup.default_strategy' => null]);
        $enDrive = ['2026-12-22-03-00-00.zip', '2020-01-01-03-00-00.zip'];

        $this->assertSame($enDrive, $this->limpiar($enDrive));
    }

    // A2
    public function test_nunca_borra_el_mas_reciente_por_viejo_que_sea()
    {
        config(['backups.adjuntos.conservar' => 0]);

        $quedan = $this->limpiar([
            '2020-01-02-03-00-00.zip', '2020-01-01-03-00-00.zip',
            'adjuntos-2020-01-02-04-00-00.zip', 'adjuntos-2020-01-01-04-00-00.zip',
        ]);

        $this->assertSame(['2020-01-02-03-00-00.zip', 'adjuntos-2020-01-02-04-00-00.zip'], $quedan);
    }
}
