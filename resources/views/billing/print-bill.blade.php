<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Factura #{{ $billNum }}</title>
    <style>
        @media print {
            @page { margin: 0; }
            body { margin: 1.6cm; }
            .no-print { display: none !important; }
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
            color: #000;
            margin: 20px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
            border-bottom: 2px solid #25221F;
            padding-bottom: 10px;
        }
        .header-table td { padding: 4px 8px; vertical-align: top; }
        .text-right { text-align: right; }
        h2 { margin: 0 0 4px 0; font-size: 18px; }
        .meta-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            font-size: 12px;
        }
        .customer-box {
            border: 1px solid #ccc;
            padding: 8px 12px;
            margin-bottom: 14px;
            border-radius: 4px;
        }
        .customer-box table { width: 100%; }
        .customer-box td { padding: 2px 6px; }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .items-table th {
            background-color: #f2f2f2;
            border: 1px solid #000;
            font-size: 13px;
            padding: 6px 8px;
            text-align: left;
        }
        .items-table td {
            border: 1px solid #ccc;
            padding: 5px 8px;
        }
        .items-table tfoot td {
            padding: 5px 8px;
            font-weight: bold;
        }
        .total-section {
            text-align: right;
            margin-top: 6px;
        }
        .total-section table {
            margin-left: auto;
            border-collapse: collapse;
        }
        .total-section td { padding: 3px 8px; }
        .grand-total { font-size: 16px; font-weight: bold; }
        hr { margin: 12px 0; }
        .btn-print {
            display: inline-block;
            margin-bottom: 12px;
            padding: 8px 20px;
            background-color: #1a56db;
            color: #fff;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }
    </style>
</head>
<body>

<div class="no-print">
    <button class="btn-print" onclick="window.print()">🖨️ Imprimir</button>
</div>

{{-- Header --}}
<table class="header-table">
    <tr>
        <td>
            <h2>{{ $config->site_name ?? config('app.name') }}</h2>
            <div>{{ $config->organization ?? '' }}</div>
        </td>
        <td class="text-right">
            <div>📍 {{ $config->address ?? '' }}</div>
            <div>📞 {{ $config->phone ?? '' }}</div>
            <div>✉️ {{ $config->email ?? '' }}</div>
        </td>
    </tr>
</table>

{{-- Date & Bill Number --}}
<div class="meta-row">
    <span><strong>Fecha:</strong> {{ $date }}</span>
    <span><strong>N° Factura:</strong> <span style="color:#c00">{{ $billNum }}</span></span>
</div>

{{-- Customer Details --}}
<div class="customer-box">
    <strong>Datos del Cliente</strong>
    <table>
        <tr>
            <td><strong>Médico:</strong> {{ $docName ?? '—' }}</td>
            <td><strong>ID Cliente:</strong> {{ $cusId ?? '—' }}</td>
        </tr>
        <tr>
            <td><strong>Nombre:</strong> {{ $cusName ?? '—' }}</td>
            <td><strong>Contacto:</strong> {{ $cusPhone ?? '—' }}</td>
        </tr>
    </table>
</div>

{{-- Items Table --}}
<table class="items-table">
    <thead>
        <tr>
            <th>#</th>
            <th>Medicamento</th>
            <th>Cantidad</th>
            <th>Precio Unit.</th>
            <th>Desc.%</th>
            <th>Tax%</th>
            <th>Total</th>
        </tr>
    </thead>
    <tbody>
        @php $subtotal = 0; $totalQty = 0; @endphp
        @foreach ($items as $k => $item)
            @php
                $subtotal  += (float) $item->actualprice;
                $totalQty  += (int) $item->quantity;
                $finaldiscount = $item->finaldiscount;
                $finaltax      = $item->finaltax;
                $cashback      = $item->cashback;
            @endphp
            <tr>
                <td>{{ $k + 1 }}</td>
                <td>{{ $item->medicine_name }}</td>
                <td style="text-align:center">{{ $item->quantity }}</td>
                <td>S/. {{ number_format((float)$item->price, 2) }}</td>
                <td style="text-align:center">{{ $item->discount ?? 0 }}%</td>
                <td style="text-align:center">{{ $item->tax ?? 0 }}%</td>
                <td>S/. {{ number_format((float)$item->actualprice, 2) }}</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td colspan="2" style="text-align:right">Cantidad Total:</td>
            <td style="text-align:center">{{ $totalQty }}</td>
            <td colspan="4"></td>
        </tr>
    </tfoot>
</table>

{{-- Totals --}}
<div class="total-section">
    <table>
        <tr>
            <td>Subtotal:</td>
            <td>S/. {{ number_format($subtotal, 2) }}</td>
        </tr>
        @if ($finaldiscount)
            <tr>
                <td>Descuento ({{ $finaldiscount }}%):</td>
                <td>- S/. {{ number_format($subtotal * $finaldiscount / 100, 2) }}</td>
            </tr>
        @endif
        @if ($cashback)
            <tr>
                <td>Monedero usado:</td>
                <td>- S/. {{ number_format((float)$cashback, 2) }}</td>
            </tr>
        @endif
        @if ($finaltax)
            <tr>
                <td>Impuesto ({{ $finaltax }}%):</td>
                <td>+ S/. {{ number_format($subtotal * $finaltax / 100, 2) }}</td>
            </tr>
        @endif
        <tr class="grand-total">
            <td style="border-top:2px solid #000; padding-top:6px">TOTAL PAGADO:</td>
            <td style="border-top:2px solid #000; padding-top:6px">S/. {{ number_format((float)$finalTotal, 2) }}</td>
        </tr>
    </table>
</div>

<hr>
<p style="text-align:center; font-size:11px; color:#666">
    Gracias por su compra &mdash; {{ $config->site_name ?? config('app.name') }}
</p>

<script>
    setTimeout(function () {
        if (typeof window.print !== 'undefined') {
            window.print();
        }
    }, 800);
</script>

</body>
</html>
