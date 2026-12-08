<?php

use App\Models\Factura;

test('desglosarLinea calcula base e IVA incluidos para una línea', function () {
    $d = Factura::desglosarLinea(20000.0, 1.0);

    expect($d['total'])->toBe(20000.0)
        ->and($d['base'])->toBe(16806.72)
        ->and($d['iva'])->toBe(3193.28)
        ->and($d['base'] + $d['iva'])->toBe($d['total']);
});

test('desglosarLinea con cantidad múltiple respeta la exactitud', function () {
    $d = Factura::desglosarLinea(1500.0, 3.0);

    expect($d['total'])->toBe(4500.0)
        ->and($d['base'] + $d['iva'])->toBe($d['total']);
});

test('desglosarFactura agrega líneas y cuadra base + IVA = total', function () {
    $lineas = [
        ['precio_unitario' => 20000, 'cantidad' => 1],
        ['precio_unitario' => 1500, 'cantidad' => 3],
    ];

    $res = Factura::desglosarFactura($lineas);

    // total = 20000 + 4500 = 24500
    // base/iva se derivan de la suma por línea (cada total/1.19 redondeado):
    // L1 20000 → 16806.72 + 3193.28 ; L2 4500 → 3781.51 + 718.49
    // base = 20588.23 ; iva = 3911.77 ; suma = 24500 exacto y consistente por línea.
    expect($res['total'])->toBe(24500.0)
        ->and($res['base'])->toBe(20588.23)
        ->and($res['iva'])->toBe(3911.77)
        ->and($res['base'] + $res['iva'])->toBe($res['total'])
        ->and(round(array_sum(array_column($res['lineas'], 'base')), 2))->toBe($res['base'])
        ->and(round(array_sum(array_column($res['lineas'], 'iva')), 2))->toBe($res['iva']);
});
