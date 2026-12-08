<?php

use App\Models\Compra;

function desglosar(array $detalles, $genTipo = null, $genValor = null)
{
    return Compra::desglosarCompra($detalles, $genTipo, $genValor);
}

test('IVA incluido: precio de compra no se le suma IVA, solo se desglosa', function () {
    $res = desglosar([
        ['cantidad' => 1, 'precio_unitario' => 34000], // ya incluye 19% de IVA
    ]);

    expect($res['total'])->toBe(34000.0)         // el total NO sube a 40.460
        ->and($res['base'])->toBe(28571.43)      // 34000 / 1.19
        ->and($res['iva'])->toBe(5428.57);       // 34000 - 28571.43
});

test('IVA incluido con cantidad mayor a 1', function () {
    $res = desglosar([
        ['cantidad' => 3, 'precio_unitario' => 34000],
    ]);

    // 34000 × 3 = 102.000 (con IVA incluido), base = 102000/1.19
    expect($res['total'])->toBe(102000.0)
        ->and($res['base'])->toBe(85714.29)       // 102000 / 1.19 = 85714.2857...
        ->and($res['iva'])->toBe(16285.72)        // iva = base × 19 % (regla DIAN)
        ->and($res['redondeo'])->toBe(-0.01)      // ajuste al peso para conservar el precio
        ->and(round($res['base'] + $res['iva'] + $res['redondeo'], 2))->toBe($res['total']);
});

test('IVA con iva_tasa 0% (exento) y otra línea al 19%', function () {
    $res = desglosar([
        ['cantidad' => 1, 'precio_unitario' => 50000, 'iva_tasa' => 0],
        ['cantidad' => 2, 'precio_unitario' => 100000, 'iva_tasa' => 0.19],
    ]);

    // L1: 50000 (exento, base 50000, iva 0)   L2: 200000 con iva → base 168067.23, iva 31932.77
    expect($res['total'])->toBe(250000.0)
        ->and($res['base'])->toBe(218067.23)
        ->and($res['iva'])->toBe(31932.77)
        ->and($res['base'] + $res['iva'])->toBe($res['total']);
});

test('descuento por línea (porcentaje y fijo) se aplica antes de desglosar el IVA', function () {
    $res = desglosar([
        ['cantidad' => 2, 'precio_unitario' => 100000, 'descuento_tipo' => 'porcentaje', 'descuento_valor' => 10],
        ['cantidad' => 1, 'precio_unitario' => 50000, 'descuento_tipo' => 'fijo', 'descuento_valor' => 5000],
    ]);

    // L1: 200000 - 10% = 180000 (con IVA)   L2: 50000 - 5000 = 45000 (con IVA)
    expect($res['total'])->toBe(225000.0)
        ->and($res['base'])->toBe(189075.63)   // 180000/1.19 + 45000/1.19
        ->and($res['iva'])->toBe(35924.37)
        ->and($res['base'] + $res['iva'])->toBe($res['total']);
});

test('descuento general se aplica proporcionalmente sobre el total con IVA incluido', function () {
    $res = desglosar([
        ['cantidad' => 2, 'precio_unitario' => 100000],
        ['cantidad' => 1, 'precio_unitario' => 50000],
    ], 'porcentaje', 10); // 10% sobre 250000 (con IVA) = 25000

    // Reparto proporcional: L1 -20000 (queda 180000), L2 -5000 (queda 45000)
    expect($res['descuentoGeneral'])->toBe(25000.0)
        ->and($res['total'])->toBe(225000.0)
        ->and($res['base'])->toBe(189075.63)
        ->and($res['iva'])->toBe(35924.37)
        ->and($res['base'] + $res['iva'])->toBe($res['total']);
});

test('descuento de línea y general combinados', function () {
    $res = desglosar([
        ['cantidad' => 2, 'precio_unitario' => 100000, 'descuento_tipo' => 'porcentaje', 'descuento_valor' => 10],
        ['cantidad' => 1, 'precio_unitario' => 50000, 'descuento_tipo' => 'fijo', 'descuento_valor' => 5000],
    ], 'fijo', 10000);

    // Pre-generales: L1 180000, L2 45000 (suma 225000 con IVA)
    // Descuento general 10000 proporcional: L1 -8000 → 172000 (base 144537.82, iva 27462.18),
    //                                        L2 -2000 → 43000 (base 36134.45, iva 6865.55)
    expect($res['descuentoGeneral'])->toBe(10000.0)
        ->and($res['total'])->toBe(215000.0)
        ->and($res['base'])->toBe(180672.27)
        ->and($res['iva'])->toBe(34327.74)      // suma del iva por línea (base × 19 %)
        ->and($res['redondeo'])->toBe(-0.01)
        ->and(round($res['base'] + $res['iva'] + $res['redondeo'], 2))->toBe($res['total']);
});
