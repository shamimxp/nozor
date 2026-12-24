<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page {
            size: A4 {{ $orientation ?? 'portrait' }};
            margin: 0;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, Arial, sans-serif; color: #000; }
        table.sheet {
            border-collapse: collapse;
            margin: 0 auto;
        }
        td.sticker-cell {
            width: {{ $cellWidth }}mm;
            height: {{ $cellHeight }}mm;
            max-height: {{ $cellHeight }}mm;
            vertical-align: top;
            padding: 0.5mm 1.0mm;
            box-sizing: border-box;
            page-break-inside: avoid;
        }

        /* RCT Brand Styling */
        .brand-rct {
            background-color: #f7c120;
            border: 0.15mm solid #d4a017;
        }
        .name-box-rct {
            width: 100%;
            height: {{ $nameBoxH }}mm;
            background-color: transparent;
            border: 0.18mm solid #333333;
            border-radius: 1.0mm;
            border-collapse: collapse;
        }

        /* Tiger BD Brand Styling */
        .brand-tiger {
            background-color: #dcd98f;
            border: 0.15mm solid #c2bf75;
        }
        .name-box-tiger {
            width: 100%;
            height: {{ $nameBoxH }}mm;
            background-color: transparent;
            border: 0.18mm solid #333333;
            border-radius: 1.0mm;
            border-collapse: collapse;
        }

        .tool-col {
            width: {{ $toolWidth }}mm;
            height: 30.8mm;
            vertical-align: middle;
            text-align: center;
            background-color: transparent;
            padding: 0;
        }

        .main-col {
            width: {{ $mainWidth }}mm;
            height: 30.8mm;
            vertical-align: top;
            padding: 0.6mm 0 0.6mm 1.2mm;
        }

        .name-content {
            vertical-align: middle;
            text-align: center;
            font-size: {{ $fontSize }}pt;
            font-weight: bold;
            color: #000000;
            line-height: {{ $lineHeight }}pt;
            padding: 0.3mm 0.7mm;
            text-transform: uppercase;
        }
    </style>
</head>
<body>
    <table class="sheet">
        @for ($line = 0; $line < $column; $line++)
            <tr>
                @for ($cell = 0; $cell < $row; $cell++)
                    @if ($brand === 'tiger')
                        <td class="sticker-cell brand-tiger">
                            <table style="width: 100%; height: 29.6mm; border-collapse: collapse;">
                                <tr>
                                    <!-- Full-Height Clean Product Image (No White Box) -->
                                    <td class="tool-col">
                                        <img src="{{ $toolImage }}" style="max-width: {{ $toolWidth }}mm; max-height: {{ $toolMaxH }}mm; height: {{ $toolMaxH }}mm; width: auto; display: block; margin: 0 auto;">
                                    </td>
                                    <!-- Right Content Column -->
                                    <td class="main-col">
                                        <table style="width: 100%; height: 29.6mm; border-collapse: collapse;">
                                            <tr>
                                                <td style="height: {{ $headerH }}mm; vertical-align: top; text-align: center; padding-top: 1.8mm; padding-right: 0.6mm;">
                                                    @if ((int) $product->id === 68)
                                                        <img src="{{ public_path('images/stickers/tiger_bd_logo.png') }}" alt="TIGER-BD" style="width: 17.3mm; height: auto; display: block; margin: 0.97mm auto 0;">
                                                    @else
                                                        <img src="{{ $tigerShark }}" style="max-width: {{ $logoMaxW }}mm; max-height: {{ $logoMaxH }}mm; width: auto; height: auto; display: block; margin: 0 auto;">
                                                        <div style="font-size: {{ $brandFontSize }}pt; font-weight: bold; font-style: italic; color: #008568; margin-top: 0.5mm; letter-spacing: 0.25px;">
                                                            TIGER-BD
                                                        </div>
                                                    @endif
                                                </td>
                                                <td style="width: {{ $qrSize + 0.4 }}mm; height: {{ $headerH }}mm; vertical-align: top; padding-top: 0.5mm; text-align: right;">
                                                    <img src="{{ $qrSvg }}" style="width: {{ $qrSize }}mm; height: {{ $qrSize }}mm; display: block; margin-left: auto; background: transparent;">
                                                </td>
                                            </tr>
                                            <tr>
                                                <td colspan="2" style="height: {{ $nameRowH }}mm; vertical-align: bottom; padding-bottom: 1.6mm;">
                                                    <table class="name-box-tiger">
                                                        <tr>
                                                            <td class="name-content">
                                                                {{ $productName }}
                                                            </td>
                                                        </tr>
                                                    </table>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    @else
                        <td class="sticker-cell brand-rct">
                            <table style="width: 100%; height: 29.6mm; border-collapse: collapse;">
                                <tr>
                                    <!-- Full-Height Clean Product Image (No White Box) -->
                                    <td class="tool-col">
                                        <img src="{{ $toolImage }}" style="max-width: {{ $toolWidth }}mm; max-height: {{ $toolMaxH }}mm; height: {{ $toolMaxH }}mm; width: auto; display: block; margin: 0 auto;">
                                    </td>
                                    <!-- Right Content Column -->
                                    <td class="main-col">
                                        <table style="width: 100%; height: 29.6mm; border-collapse: collapse;">
                                            <tr>
                                                <td style="height: {{ $headerH }}mm; vertical-align: top; text-align: center; padding-top: 1.8mm; padding-right: 0.6mm;">
                                                    <img src="{{ $rctLogo }}" style="max-width: {{ $logoMaxW }}mm; max-height: {{ $logoMaxH }}mm; width: {{ $logoMaxW }}mm; height: auto; display: block; margin: 0 auto;">
                                                </td>
                                                <td style="width: {{ $qrSize + 0.4 }}mm; height: {{ $headerH }}mm; vertical-align: top; padding-top: 0.5mm; text-align: right;">
                                                    <img src="{{ $qrSvg }}" style="width: {{ $qrSize }}mm; height: {{ $qrSize }}mm; display: block; margin-left: auto; background: transparent;">
                                                </td>
                                            </tr>
                                            <tr>
                                                <td colspan="2" style="height: {{ $nameRowH }}mm; vertical-align: bottom; padding-bottom: 1.6mm;">
                                                    <table class="name-box-rct">
                                                        <tr>
                                                            <td class="name-content">
                                                                {{ $productName }}
                                                            </td>
                                                        </tr>
                                                    </table>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    @endif
                @endfor
            </tr>
        @endfor
    </table>
</body>
</html>
