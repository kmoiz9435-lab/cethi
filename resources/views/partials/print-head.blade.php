<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Print') · {{ setting('company_name', 'Sethi Brothers') }}</title>
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v=1">
    <style>body { background: #fff; padding: 22px; }</style>
</head>
<body>
<div class="no-print" style="max-width:900px; margin:0 auto 12px; display:flex; justify-content:space-between; gap:10px">
    <a href="javascript:history.back()" class="btn btn-outline btn-sm">← Back</a>
    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Print / Save as PDF</button>
</div>
<div class="print-sheet">
    <div class="print-head">
        <div>
            <h1>{{ setting('company_name', 'Sethi Brothers') }}</h1>
            <p>{{ setting('company_address', '') }}</p>
            <p>
                @if(setting('company_phone')) Phone: {{ setting('company_phone') }} @endif
                @if(setting('company_email')) · Email: {{ setting('company_email') }} @endif
            </p>
        </div>
        <div class="doc">
            @yield('doc-title')
        </div>
    </div>
    @yield('doc-body')
</div>
</body>
</html>
