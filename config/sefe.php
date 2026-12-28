<?php

return [
    // Tabla del padrón de figuras en SQL Server (conexión "sasa" de config/database.php)
    'tabla_figuras' => env('SASA_TABLA', 'dbo.figurasOperativas_MOR'),
    'sasa_habilitado' => (bool) env('SASA_HOST'),
    // Como aparece la entidad en los formatos de la Dirección Nacional
    'estado' => env('SEFE_ESTADO', 'MORELOS'),
    // Días que se conservan los movimientos de la bitácora (se depuran con php artisan model:prune)
    'bitacora_dias' => (int) env('SEFE_BITACORA_DIAS', 730),

    /** Despachar la cola (correos a figuras) desde el cron cada minuto. Apágalo si el servidor ya corre «php artisan queue:work» con supervisor. */
    'cola_por_cron' => (bool) env('SEFE_COLA_POR_CRON', true),
];
