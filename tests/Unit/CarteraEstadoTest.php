<?php

use App\Models\CarteraCliente;
use App\Models\CarteraProveedor;

test('cartera de cliente de contado (saldo 0, sin abonos) se muestra como Pagado', function () {
    $cartera = new CarteraCliente([
        'monto_total' => 108000,
        'saldo_pendiente' => 0,
    ]);

    expect($cartera->estadoTexto())->toBe('Pagado');
});

test('cartera de cliente a crédito sin abonos se muestra como Pendiente', function () {
    $cartera = new CarteraCliente([
        'monto_total' => 108000,
        'saldo_pendiente' => 108000,
    ]);

    expect($cartera->estadoTexto())->toBe('Pendiente');
});

test('cartera de cliente con abono parcial se muestra como Parcial', function () {
    $cartera = new CarteraCliente([
        'monto_total' => 111065.08,
        'saldo_pendiente' => 51065.08,
    ]);

    expect($cartera->estadoTexto())->toBe('Parcial');
});

test('cartera de proveedor de contado (saldo 0, sin abonos) se muestra como Pagado', function () {
    $cartera = new CarteraProveedor([
        'monto_total' => 30000,
        'saldo_pendiente' => 0,
    ]);

    expect($cartera->estadoTexto())->toBe('Pagado');
});

test('cartera de proveedor a crédito sin abonos se muestra como Pendiente', function () {
    $cartera = new CarteraProveedor([
        'monto_total' => 102000,
        'saldo_pendiente' => 102000,
    ]);

    expect($cartera->estadoTexto())->toBe('Pendiente');
});

test('cartera de proveedor con abono parcial se muestra como Parcial', function () {
    $cartera = new CarteraProveedor([
        'monto_total' => 1000,
        'saldo_pendiente' => 400,
    ]);

    expect($cartera->estadoTexto())->toBe('Parcial');
});
