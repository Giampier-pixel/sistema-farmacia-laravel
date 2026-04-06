<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8"/>
    <style>
        body { font-family: Arial, sans-serif; font-size: 14px; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #ef4444; color: #fff; padding: 16px 20px; border-radius: 6px 6px 0 0; }
        .body { background: #fff; border: 1px solid #e5e7eb; padding: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th { background: #f3f4f6; padding: 8px; text-align: left; font-size: 12px; border: 1px solid #e5e7eb; }
        td { padding: 7px 8px; border: 1px solid #e5e7eb; font-size: 13px; }
        .footer { font-size: 12px; color: #9ca3af; text-align: center; padding: 12px 0; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h2 style="margin:0;">Alerta: Productos con Stock Bajo</h2>
    </div>
    <div class="body">
        <p>Los siguientes productos tienen stock bajo (10 unidades o menos):</p>

        <table>
            <thead>
                <tr>
                    <th>Medicamento</th>
                    <th>Lote</th>
                    <th>Stock Actual</th>
                    <th>Proveedor</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($products as $product)
                    <tr>
                        <td>{{ $product->name }}</td>
                        <td>{{ $product->batch_no ?? '—' }}</td>
                        <td style="color:#ef4444; font-weight:bold;">{{ $product->qty }}</td>
                        <td>{{ $product->supplier?->name ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p style="margin-top:16px;">Se recomienda realizar un pedido a los proveedores correspondientes.</p>
    </div>
    <div class="footer">{{ config('app.name') }} &mdash; Sistema de Farmacia</div>
</div>
</body>
</html>
