# Drive: no borrar copias necesarias ni ajenas; adjuntos diarios

- Fecha: 2026-12-23
- Estado: implementada (v1.6.0)
- Pedido original: "arregla que el nuevo drive podria eliminar los datos del drive de otros proyectos"

## Problema
`backups:limpiar-drive` borra de Drive, en forma definitiva, todo backup que no esté en el disco local:
- Si se pierde el disco y se reinstala con Drive conectado, borra las copias externas (reproducido).
- Si dos instalaciones comparten carpeta (una base copiada a otro proyecto o a staging trae el mismo token y la misma carpeta), cada una borra los backups de la otra, porque no están en su disco.

## Criterios de aceptación
- [x] A1 — La retención en Drive se calcula con las fechas de los archivos de Drive, sin mirar el disco local. Base: `backup.cleanup.default_strategy`. Adjuntos: `adjuntos.conservar`.
- [x] A2 — Nunca se borra el backup más reciente de la base ni el más reciente de adjuntos.
- [x] A3 — `programacion.adjuntos_dia = null` programa adjuntos todos los días. Por defecto sigue siendo semanal.
- [x] A4 — `adjuntos.excluir` deja carpetas afuera del zip.
- [x] A5 — Backup automático de adjuntos sin archivos: no avisa falla, salvo que ya haya habido un backup de adjuntos (la carpeta pudo perderse). Pedido a mano: avisa como hoy.
- [x] A6 — Un backup cortado por tiempo límite avisa la falla.
- [x] A7 — Cada archivo subido lleva la marca de su instalación (nombre del backup + `APP_URL`). Listar y borrar solo alcanzan archivos con la marca propia, aunque compartan carpeta y nombre.

## Casos borde
- Backups subidos por versiones anteriores: no tienen marca, así que **no se borran nunca solos**. Se borran a mano en Drive cuando ya no hagan falta.
- Cambia el dominio (`APP_URL`): los backups anteriores dejan de limpiarse solos. Se prefiere que sobre una copia a borrar de más.
- Sin configuración de retención: no se borra nada.

## Fuera de alcance
- Protegerse de quien controla el servidor: tiene el permiso de Drive y puede borrar.
