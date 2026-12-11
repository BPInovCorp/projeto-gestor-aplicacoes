<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Comprovativo de Pagamento - Fatura {{ $invoice->number }}</title>
    <style>
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 14px;
            line-height: 1.6;
            color: #333333;
            margin: 0;
            padding: 20px;
            background-color: #f9fafb;
        }
        .email-container {
            max-width: 600px;
            margin: 0 auto;
            background-color: #ffffff;
            padding: 30px;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
        }
        p {
            margin: 0 0 16px 0;
        }
        .logo-container {
            margin-top: 24px;
        }
        .logo-img {
            max-height: 60px;
            max-width: 220px;
        }
        .company-fallback {
            font-weight: bold;
            font-size: 15px;
            color: #111827;
        }
    </style>
</head>
<body>
    <div class="email-container">
        <p>Estimado(a) Fornecedor,</p>

        <p>Enviamos em anexo o comprovativo de pagamento da fatura <strong>{{ $invoice->number }}</strong>.</p>

        <p>Qualquer questão, entre em contacto connosco.</p>

        <p>Cumprimentos,</p>

        <div class="logo-container">
            @if(isset($message) && $logoPath && file_exists($logoPath))
                <img src="{{ $message->embed($logoPath) }}" alt="{{ $company->name ?? config('app.name') }}" class="logo-img">
            @else
                <div class="company-fallback">{{ $company->name ?? config('app.name') }}</div>
            @endif
        </div>
    </div>
</body>
</html>