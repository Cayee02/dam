@props(['settings' => [], 'title' => '', 'copy' => false])

@php
    $presenter = app(\App\Services\PrintPresentationService::class);
    $settings = $settings === [] ? $presenter->settings() : $settings;
    $paper = (string) ($settings['paper'] ?? '80');
    $fontPx = $presenter->fontPx($settings);
    $weight = $presenter->weight($settings);
    $copies = $presenter->copies($settings);
    $auto = (bool) ($settings['auto_print'] ?? false);
    $labels = app(\App\Services\PrintTextService::class);
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>

    <style>
        @page {
            size: {{ $paper }}mm auto;
            margin: 4mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            width: {{ $paper }}mm;
            max-width: 100%;
            margin: 0 auto;
            padding: 6mm 4mm;
            color: #14110d;
            font-family: "Noto Sans KR", "Malgun Gothic", Consolas, "Courier New", monospace;
            font-size: {{ $fontPx }}px;
            font-weight: {{ $weight }};
            line-height: 1.35;
        }

        .center {
            text-align: center;
        }

        .copy-banner {
            text-align: center;
            padding: 5px;
            margin-bottom: 8px;
            border: 2px solid #14110d;
            font-weight: 800;
            letter-spacing: .08em;
        }

        .page-break {
            break-after: page;
            page-break-after: always;
            height: 0;
        }

        .no-print {
            position: sticky;
            top: 0;
            display: flex;
            justify-content: center;
            gap: 8px;
            padding: 8px;
            margin: -6mm -4mm 10mm;
            background: #faf7f0;
            border-bottom: 1px solid #ddd6ca;
        }

        .no-print button {
            min-height: 44px;
            padding: 8px 16px;
            font-weight: 700;
            color: #fff;
            background: #1f1b16;
            border: 0;
            border-radius: 10px;
            cursor: pointer;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                padding: 0;
            }
        }

        {!! $styles ?? '' !!}
    </style>
</head>

<body>
    <div class="no-print">
        <button type="button" onclick="window.print()">{{ __('common.print') }}</button>
        <button type="button" onclick="window.close()">{{ __('common.close') }}</button>
    </div>

    @if ($copy)
        <div class="copy-banner">{{ $labels->label('kitchen.labels.copy') }}</div>
    @endif

    @for ($number = 1; $number <= $copies; $number++)
        <div class="print-copy">{{ $slot }}</div>
        @if ($number < $copies)
            <div class="page-break"></div>
        @endif
    @endfor

    @if ($auto)
        <script>
            window.addEventListener('load', () => window.print());
        </script>
    @endif
</body>

</html>
