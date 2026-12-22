# El panel se actualiza solo cuando termina el backup

- Fecha: 2026-12-22
- Estado: implementada
- Pedido original: "no se refresca cuando se hace el backup. debo actualizar la pagina para saber que ya se hizo" (kiosko)

## Problema / Objetivo
Mientras hay un backup en proceso, el panel recarga la página a ciegas una sola vez, a los 15 s
(`setTimeout(location.reload, 15000)`). En kiosko el backup tarda unos 2 s (log 15:08:00 → 15:08:02), pero el usuario ve "En proceso"
13 s de más y, como no sabe que la página va a recargar, termina actualizando a mano.
Objetivo: la página se actualiza sola apenas termina el backup, sin que el usuario toque nada.

## Criterios de aceptación
- [x] CA1: Dado un usuario con el gate, cuando pide `GET backups.estado`, recibe JSON `{"en_proceso": true}` si hay un backup marcado y `{"en_proceso": false}` si no.
- [x] CA2: Dado un usuario sin el gate, `GET backups.estado` responde 403 (mismo middleware que el resto de las rutas).
- [x] CA3: Dado un backup en proceso, el panel incluye un script que consulta `route('backups.estado')` cada 3 s y recarga la página cuando la respuesta trae `en_proceso: false`.
- [x] CA4: El panel ya no tiene la recarga fija de 15 s.
- [x] CA5: Sin backup en proceso, el panel no incluye el script de consulta.
- [x] CA6: El script no se duplica si la página se abre con `wire:navigate` (Livewire): un solo intervalo activo, que se corta al salir de la página.

## Casos borde y errores
- Falla de red o respuesta no-JSON (sesión vencida → redirect a login): el script sigue intentando; no recarga en bucle.
- La marca vence sola a los 15 min (`EstadoBackup::MINUTOS`): pasado ese tiempo el estado da `false` y la página recarga; muestra lo que haya.
- Backup que falla: el job libera la marca en el `finally` → estado `false` → recarga y se ve el error / la notificación.
- Pestaña en segundo plano: el navegador espacia los intervalos; al volver, la siguiente consulta recarga. Aceptable.

## Fuera de alcance
- Websockets / Reverb / Livewire polling.
- Barra de progreso o porcentaje.
- Campana de notificaciones en kiosko.

## Diseño propuesto
- `routes/web.php`: `Route::get('/estado', [BackupsController::class, 'estado'])->name('estado');` (antes de `/{archivo}/descargar`; no choca porque esa tiene dos segmentos).
- `BackupsController::estado(EstadoBackup $estado)`: `response()->json(['en_proceso' => $estado->enProceso()])`.
- `panel.blade.php`: reemplazar el `setTimeout` por un script con `fetch(url, {headers: {Accept: 'application/json'}, credentials: 'same-origin'})` cada 3 s; recarga si `en_proceso === false`. Guarda el intervalo en `window.__backupsEstado` (si ya existe lo limpia antes) y lo corta en `livewire:navigating`.
- README: mencionar la ruta `backups.estado`.
- Versión: v1.5.0 (feature compatible). En kiosko: `composer update osfermedrano/laravel-backups`.

## Supuestos
- 3 s de intervalo: consulta barata (un `Cache::has`), un solo admin mirando.
- Publicar la versión requiere push del paquete + tag `v1.5.0` a GitHub (kiosko lo instala por vcs).

## Riesgos / Preguntas abiertas
- El comportamiento del JS en el navegador no se puede testear en PHPUnit: se testea que el script esté con la URL correcta, y se verifica a mano en kiosko.

## Plan de tests
- `tests/Feature/PanelTest.php`:
  - CA1 `test_estado_informa_si_hay_backup_en_proceso`
  - CA2 `test_estado_requiere_el_gate`
  - CA3/CA4 `test_panel_en_proceso_consulta_el_estado_en_vez_de_recargar_a_ciegas`
  - CA5 `test_panel_sin_backup_en_proceso_no_consulta_el_estado`
- CA6: verificación manual en kiosko (entrar a Backups desde el menú, generar, ver que recarga sola una vez).

## Notas de implementación
- Ruta en `routes/backups.php` (no `web.php`). Suite del paquete: 94 tests verdes.
- El script no consulta de nuevo mientras una consulta sigue pendiente (`consultando`), y si la sesión venció (respuesta HTML) el `json()` falla y sigue intentando sin recargar.
- El paquete no tiene Pint ni PHPStan instalados.
- CA6 (wire:navigate) y el comportamiento real del JS: verificación manual en kiosko.
