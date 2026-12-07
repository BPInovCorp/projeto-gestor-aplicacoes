<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Encomenda #{{ $order->number }}</title>
    <style>
        @page {
            margin: 25mm 15mm 20mm 15mm;
        }
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 11px;
            line-height: 1.4;
            color: #333333;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .header-table td {
            vertical-align: top;
        }
        .logo {
            max-height: 60px;
            max-width: 200px;
            margin-bottom: 10px;
        }
        .company-name {
            font-size: 14px;
            font-weight: bold;
            color: #111111;
        }
        .doc-title {
            font-size: 20px;
            font-weight: bold;
            text-transform: uppercase;
            color: #111111;
            text-align: right;
            margin-bottom: 8px;
        }
        .doc-meta {
            text-align: right;
            font-size: 11px;
        }
        .client-box {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }
        .client-card {
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 12px;
            background-color: #f8fafc;
            width: 48%;
        }
        .client-title {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 6px;
        }
        .client-name {
            font-size: 13px;
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 4px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .items-table th {
            background-color: #f1f5f9;
            color: #475569;
            font-weight: bold;
            font-size: 10px;
            text-transform: uppercase;
            padding: 8px 6px;
            border-bottom: 1px solid #cbd5e1;
        }
        .items-table td {
            padding: 8px 6px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 10px;
        }
        .text-left { text-align: left; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .summary-container {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .summary-container td {
            vertical-align: top;
        }
        .vat-table {
            width: 90%;
            border-collapse: collapse;
        }
        .vat-table th {
            font-size: 9px;
            text-transform: uppercase;
            color: #64748b;
            padding: 4px;
            border-bottom: 1px solid #cbd5e1;
        }
        .vat-table td {
            font-size: 9px;
            padding: 4px;
            border-bottom: 1px solid #e2e8f0;
        }
        .totals-table {
            width: 100%;
            border-collapse: collapse;
        }
        .totals-table td {
            padding: 4px 8px;
            font-size: 10px;
        }
        .total-highlight {
            font-size: 13px;
            font-weight: bold;
            color: #0f172a;
            background-color: #f1f5f9;
            border-top: 2px solid #0f172a;
        }
        .notes-box {
            margin-top: 25px;
            padding: 10px;
            border-left: 3px solid #cbd5e1;
            background-color: #f8fafc;
            font-size: 10px;
        }
        .notes-title {
            font-weight: bold;
            color: #475569;
            margin-bottom: 4px;
        }
        .footer {
            position: fixed;
            bottom: -10mm;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 8px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 4px;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td style="width: 55%;">
                @if($logoBase64)
                    <img src="{{ $logoBase64 }}" class="logo" alt="Logótipo">
                @endif
                <div class="company-name">{{ $company->name ?? config('app.name') }}</div>
                @if($company?->address)
                    <div>{{ $company->address }}</div>
                @endif
                @if($company?->postal_code || $company?->city)
                    <div>{{ $company->postal_code }} {{ $company->city }}</div>
                @endif
                @if($company?->vat_number)
                    <div>NIF: {{ $company->vat_number }}</div>
                @endif
            </td>
            <td style="width: 45%;">
                <div class="doc-title">Encomenda</div>
                <div class="doc-meta">
                    <div><strong>Número:</strong> #{{ $order->number }}</div>
                    @if($order->proposal)
                        <div><strong>Origem:</strong> Proposta #{{ $order->proposal->number }}</div>
                    @endif
                    <div><strong>Data:</strong> {{ $order->order_date ? date('d/m/Y', strtotime($order->order_date)) : date('d/m/Y', strtotime($order->created_at)) }}</div>
                    @if($order->valid_until)
                        <div><strong>Validade:</strong> {{ date('d/m/Y', strtotime($order->valid_until)) }}</div>
                    @endif
                    <div><strong>Estado:</strong> {{ ucfirst($order->status) }}</div>
                </div>
            </td>
        </tr>
    </table>

    <table class="client-box">
        <tr>
            <td style="width: 50%;"></td>
            <td class="client-card">
                <div class="client-title">Exmo.(s) Senhor(es)</div>
                <div class="client-name">{{ $order->client->name }}</div>
                @if($order->client->address)
                    <div>{{ $order->client->address }}</div>
                @endif
                @if($order->client->postal_code || $order->client->city)
                    <div>{{ $order->client->postal_code }} {{ $order->client->city }}</div>
                @endif
                @if($order->client->country)
                    <div>{{ $order->client->country->name }}</div>
                @endif
                @if($order->client->nif)
                    <div>NIF: {{ $order->client->nif }}</div>
                @endif
            </td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th class="text-left" style="width: 15%;">Ref.</th>
                <th class="text-left" style="width: 40%;">Descrição</th>
                <th class="text-center" style="width: 10%;">Qtd</th>
                <th class="text-right" style="width: 12%;">Preço Unit.</th>
                <th class="text-center" style="width: 8%;">IVA</th>
                <th class="text-right" style="width: 15%;">Total Líquido</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td class="text-left font-mono">{{ $item->article->reference ?? '-' }}</td>
                    <td class="text-left">{{ $item->article->name ?? '-' }}</td>
                    <td class="text-center">{{ number_format($item->quantity, 0, ',', '.') }}</td>
                    <td class="text-right">{{ number_format($item->unit_price, 2, ',', '.') }} €</td>
                    <td class="text-center">{{ number_format($item->vat_percentage, 0) }}%</td>
                    <td class="text-right font-medium">{{ number_format($item->subtotal, 2, ',', '.') }} €</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary-container">
        <tr>
            <td style="width: 55%;">
                <div style="font-weight: bold; font-size: 10px; margin-bottom: 6px; color: #475569;">Discriminação de IVA</div>
                <table class="vat-table">
                    <thead>
                        <tr>
                            <th class="text-left">Taxa</th>
                            <th class="text-right">Incidência</th>
                            <th class="text-right">Valor IVA</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($resumoIva as $iva)
                            <tr>
                                <td class="text-left">{{ number_format((float)$iva['taxa'], 0) }}%</td>
                                <td class="text-right">{{ number_format($iva['base'], 2, ',', '.') }} €</td>
                                <td class="text-right">{{ number_format($iva['valor'], 2, ',', '.') }} €</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </td>
            <td style="width: 45%;">
                <table class="totals-table">
                    <tr>
                        <td class="text-left text-muted">Total Sem IVA:</td>
                        <td class="text-right font-medium">{{ number_format($order->total_net, 2, ',', '.') }} €</td>
                    </tr>
                    <tr>
                        <td class="text-left text-muted">Total de IVA:</td>
                        <td class="text-right font-medium">{{ number_format($order->total_vat, 2, ',', '.') }} €</td>
                    </tr>
                    <tr class="total-highlight">
                        <td class="text-left">TOTAL DA ENCOMENDA:</td>
                        <td class="text-right">{{ number_format($order->total_amount, 2, ',', '.') }} €</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @if($order->notes)
        <div class="notes-box">
            <div class="notes-title">Observações / Condições:</div>
            <div>{{ $order->notes }}</div>
        </div>
    @endif

    <div class="footer">
        Documento gerado informaticamente por {{ config('app.name') }} | Encomenda de Cliente
    </div>
</body>
</html>