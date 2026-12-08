<?php

use App\Models\Factura;

test('desglosarLinea con descuento porcentual reduce el total con IVA incluido', function () {
    $d = Factura::desglosarLinea(20000.0, 1.0, 'porcentaje', 10);

    // bruto 20000, 10% = 2000 → neto 18000 (con IVA incluido después del descuento)
    expect($d['descuento'])->toBe(2000.0)
        ->and($d['total'])->toBe(18000.0)
        ->and($d['base'])->toBe(15126.05)
        ->and($d['iva'])->toBe(2873.95)
        ->and($d['base'] + $d['iva'])->toBe($d['total']);
});

test('desglosarLinea con descuento fijo reduce el total con IVA incluido', function () {
    $d = Factura::desglosarLinea(1500.0, 3.0, 'fijo', 500);

    // bruto 4500 − 500 fijo = 4000 neto
    expect($d['descuento'])->toBe(500.0)
        ->and($d['total'])->toBe(4000.0)
        ->and($d['base'])->toBe(3361.34)
        ->and($d['iva'])->toBe(638.65)          // iva = base × 19 % (regla DIAN)
        ->and($d['redondeo'])->toBe(0.01)       // ajuste al peso para conservar el precio
        ->and(round($d['base'] + $d['iva'] + $d['redondeo'], 2))->toBe($d['total']);
});

test('desglosarLinea sin descuento mantiene el comportamiento original', function () {
    $d = Factura::desglosarLinea(20000.0, 1.0);

    expect($d['descuento'])->toBe(0.0)
        ->and($d['total'])->toBe(20000.0)
        ->and($d['base'])->toBe(16806.72)
        ->and($d['iva'])->toBe(3193.28)
        ->and($d['base'] + $d['iva'])->toBe($d['total']);
});

test('desglosarFactura con descuento general sobre la base agregada cuadra exacto', function () {
    $lineas = [
        ['precio_unitario' => 20000, 'cantidad' => 1],
        ['precio_unitario' => 1500, 'cantidad' => 3],
    ];

    $res = Factura::desglosarFactura($lineas, 'porcentaje', 10);

    // bruto agregado = 20000 + 4500 = 24500; 10% general = 2450 → total 22050
    expect($res['totalBruto'])->toBe(24500.0)
        ->and($res['descuentoGeneral'])->toBe(2450.0)
        ->and($res['total'])->toBe(22050.0)
        ->and($res['base'])->toBe(18529.41)
        ->and($res['iva'])->toBe(3520.59)
        ->and($res['base'] + $res['iva'])->toBe($res['total'])
        ->and(count($res['lineas']))->toBe(2);
});

test('desglosarFactura con descuento de línea y general combinados cuadra exacto', function () {
    $lineas = [
        ['precio_unitario' => 20000, 'cantidad' => 1, 'descuento_tipo' => 'porcentaje', 'descuento_valor' => 10],
        ['precio_unitario' => 1500, 'cantidad' => 3],
    ];

    $res = Factura::desglosarFactura($lineas, 'fijo', 2500);

    // Línea 1: bruto 20000 − 10% = 18000; Línea 2: 4500 → bruto agregado 22500
    // descuento general fijo 2500 → total 20000
    expect($res['totalBruto'])->toBe(22500.0)
        ->and($res['descuentoGeneral'])->toBe(2500.0)
        ->and($res['total'])->toBe(20000.0)
        ->and($res['base'])->toBe(16806.72)
        ->and($res['iva'])->toBe(3193.27)
        ->and($res['redondeo'])->toBe(0.01)
        ->and(round($res['base'] + $res['iva'] + $res['redondeo'], 2))->toBe($res['total'])
        ->and($res['lineas'][0]['descuento'])->toBe(2000.0)
        // El descuento general (2500) se reparte proporcionalmente:
        // L1 = 18000/22500 * 2500 = 2000 → total línea 16000
        // L2 recibe el remanente 500 → total línea 4000
        ->and($res['lineas'][0]['total'])->toBe(16000.0)
        ->and($res['lineas'][1]['total'])->toBe(4000.0)
        // La suma de base/iva por línea coincide EXACTAMENTE con la factura
        ->and(round(array_sum(array_column($res['lineas'], 'base')), 2))->toBe($res['base'])
        ->and(round(array_sum(array_column($res['lineas'], 'iva')), 2))->toBe($res['iva']);
});

test('desglosarFactura con descuento general % reparte proporcional por línea', function () {
    $lineas = [
        ['precio_unitario' => 100000, 'cantidad' => 1],
        ['precio_unitario' => 50000, 'cantidad' => 1],
        ['precio_unitario' => 25000, 'cantidad' => 2],
    ];

    // Brutos con IVA incluido: 100000 + 50000 + 50000 = 200000
    $res = Factura::desglosarFactura($lineas, 'porcentaje', 10);

    // 10% general sobre 200000 = 20000 → total 180000
    expect($res['totalBruto'])->toBe(200000.0)
        ->and($res['descuentoGeneral'])->toBe(20000.0)
        ->and($res['total'])->toBe(180000.0)
        // Proporcional: L1 100000→10000, L2 50000→5000, L3 (última) recibe remanente 5000
        ->and($res['lineas'][0]['total'])->toBe(90000.0)
        ->and($res['lineas'][1]['total'])->toBe(45000.0)
        ->and($res['lineas'][2]['total'])->toBe(45000.0)
        // Suma por línea = base/iva de la factura exacta
        ->and(round(array_sum(array_column($res['lineas'], 'base')), 2))->toBe($res['base'])
        ->and(round(array_sum(array_column($res['lineas'], 'iva')), 2))->toBe($res['iva'])
        ->and($res['base'] + $res['iva'])->toBe($res['total']);
});

test('desglosarFactura sin descuentos cuadra igual que la implementación original', function () {
    $lineas = [
        ['precio_unitario' => 20000, 'cantidad' => 1],
        ['precio_unitario' => 1500, 'cantidad' => 3],
    ];

    $res = Factura::desglosarFactura($lineas);

    // total = 20000 + 4500 = 24500.
    // base/iva se derivan de la suma por línea (cada total/1.19 redondeado):
    // L1 20000 → 16806.72 + 3193.28 ; L2 4500 → 3781.51 + 718.49
    // base = 20588.23 ; iva = 3911.77 ; suma = 24500 exacto y consistente por línea.
    expect($res['total'])->toBe(24500.0)
        ->and($res['base'])->toBe(20588.23)
        ->and($res['iva'])->toBe(3911.77)
        ->and($res['base'] + $res['iva'])->toBe($res['total'])
        ->and(round(array_sum(array_column($res['lineas'], 'base')), 2))->toBe($res['base'])
        ->and(round(array_sum(array_column($res['lineas'], 'iva')), 2))->toBe($res['iva'])
        ->and($res['descuentoGeneral'])->toBe(0.0);
});
