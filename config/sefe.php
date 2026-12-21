<?php

return [
    // Tabla del padrón de figuras en SQL Server (conexión "sasa" de config/database.php)
    'tabla_figuras' => env('SASA_TABLA', 'dbo.figurasOperativas_MOR'),
    'sasa_habilitado' => (bool) env('SASA_HOST'),
];
