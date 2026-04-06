<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"/>
    <style>
        body { font-family: Arial, sans-serif; font-size: 14px; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #10b981; color: #fff; padding: 16px 20px; border-radius: 6px 6px 0 0; }
        .body { background: #fff; border: 1px solid #e5e7eb; padding: 20px; }
        .summary-box { background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 4px; padding: 12px 16px; margin: 12px 0; }
        .footer { font-size: 12px; color: #9ca3af; text-align: center; padding: 12px 0; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h2 style="margin:0;">Resumen de Venta - Factura #{{ $billNum }}</h2>
    </div>
    <div class="body">
        <p>Se ha procesado una nueva venta con los siguientes detalles:</p>

        <div class="summary-box">
            <p><strong>N° Factura:</strong> {{ $billNum }}</p>
            <p><strong>Cliente:</strong> {{ $customerName ?: 'Walk-in' }}</p>
            <p><strong>Total Pagado:</strong> S/. {{ $totalAmount }}</p>
            <p><strong>Fecha:</strong> {{ $saleDate }}</p>
        </div>

        <p>Puedes ver el detalle completo de la factura en el sistema.</p>
    </div>
    <div class="footer">{{ config('app.name') }} &mdash; Sistema de Farmacia</div>
</div>
</body>
</html>
