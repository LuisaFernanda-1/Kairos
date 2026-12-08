<?php

return [
    'nit' => env('KAIROS_NIT', 'En trámite'),
    'nombre' => env('KAIROS_NOMBRE', 'Kairos Performance & Nutrition'),
    'regimen' => env('KAIROS_REGIMEN', 'Responsable de IVA'),

    // Tarifa general de IVA en porcentaje. Solo afecta las facturas y compras que se
    // registren después del cambio: cada factura guarda la tarifa con la que se emitió.
    'iva_tarifa' => (float) env('KAIROS_IVA_TARIFA', 19),
    'ciudad' => env('KAIROS_CIUDAD', 'Ocaña, Norte de Santander, Colombia'),
    'direccion' => env('KAIROS_DIRECCION', 'Kra 9 con Cra 48, Barrio Los Cristales, Kdx 390-290, Ocaña, Norte de Santander'),
    'telefono' => env('KAIROS_TELEFONO', '—'),
    'email' => env('KAIROS_EMAIL', 'kairos@gmail.com'),
    // Número de resolución de facturación. Vacío = no configurada: el PDF no imprime esa línea.
    'resolucion_dian' => env('KAIROS_RESOLUCION_DIAN'),

    // Ruta de mysqldump para kairos:exportar-sql-limpio. Vacío = la del PATH o la de XAMPP.
    'mysqldump' => env('KAIROS_MYSQLDUMP'),

    // Días que se conservan los registros de auditoría (comando auditoria:depurar).
    'auditoria_retencion_dias' => (int) env('KAIROS_AUDITORIA_RETENCION_DIAS', 730),
];
