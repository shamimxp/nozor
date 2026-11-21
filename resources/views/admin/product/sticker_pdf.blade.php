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
            height: {{ $cellHeight - 2 }}mm;
            vertical-align: top;
            padding: 1.0mm 1.2mm;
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
            height: 6.5mm;
            background-color: transparent;
            border: 0.15mm solid #444444;
            border-radius: 0.8mm;
            border-collapse: collapse;
        }

        /* Tiger BD Brand Styling */
        .brand-tiger {
            background-color: #dcd98f;
            border: 0.15mm solid #c2bf75;
        }
        .name-box-tiger {
            width: 100%;
            height: 6.5mm;
            background-color: transparent;
            border: 0.15mm solid #444444;
            border-radius: 0.8mm;
            border-collapse: collapse;
        }

        .tool-col {
            width: {{ $toolWidth }}mm;
            height: 29.8mm;
            vertical-align: middle;
            text-align: center;
        }

        .main-col {
            width: {{ $mainWidth }}mm;
            height: 29.8mm;
            vertical-align: top;
            padding-left: 0.8mm;
        }

        .name-content {
            vertical-align: middle;
            text-align: center;
            font-size: {{ $fontSize }}pt;
            font-weight: bold;
            color: #000000;
            line-height: {{ $lineHeight }}pt;
            padding: 0.2mm 0.5mm;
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
                            <table style="width: 100%; height: 29.8mm; border-collapse: collapse;">
                                <tr>
                                    <!-- Full Height Tool Image (Centered Vertically) -->
                                    <td class="tool-col">
                                        <img src="{{ $toolImage }}" style="max-width: {{ $toolWidth }}mm; max-height: {{ $toolMaxH }}mm; height: {{ $toolMaxH }}mm; display: block; margin: 0 auto;">
                                    </td>
                                    <!-- Right Content Column -->
                                    <td class="main-col">
                                        <table style="width: 100%; height: 29.8mm; border-collapse: collapse;">
                                            <tr>
                                                <td style="height: 20mm; vertical-align: middle; text-align: center;">
                                                    <img src="{{ $tigerShark }}" style="max-width: {{ $logoMaxW }}mm; max-height: {{ $logoMaxH }}mm; display: block; margin: 0 auto;">
                                                    <div style="font-size: {{ $brandFontSize }}pt; font-weight: bold; font-style: italic; color: #008568; margin-top: 0.3mm; letter-spacing: 0.2px;">
                                                        TIGER-BD
                                                    </div>
                                                </td>
                                                <td style="width: {{ $qrSize + 0.5 }}mm; height: 20mm; vertical-align: top; text-align: right; padding-top: 0.2mm;">
                                                    <img src="{{ $qrSvg }}" style="width: {{ $qrSize }}mm; height: {{ $qrSize }}mm; display: block; margin-left: auto;">
                                                </td>
                                            </tr>
                                            <tr>
                                                <td colspan="2" style="height: 7mm; vertical-align: bottom;">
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
                            <table style="width: 100%; height: 29.8mm; border-collapse: collapse;">
                                <tr>
                                    <!-- Full Height Tool Image (Centered Vertically) -->
                                    <td class="tool-col">
                                        <img src="{{ $toolImage }}" style="max-width: {{ $toolWidth }}mm; max-height: {{ $toolMaxH }}mm; height: {{ $toolMaxH }}mm; display: block; margin: 0 auto;">
                                    </td>
                                    <!-- Right Content Column -->
                                    <td class="main-col">
                                        <table style="width: 100%; height: 29.8mm; border-collapse: collapse;">
                                            <tr>
                                                <td style="height: 20mm; vertical-align: middle; text-align: center;">
                                                    <img src="{{ $rctLogo }}" style="max-width: {{ $logoMaxW }}mm; max-height: {{ $logoMaxH }}mm; display: block; margin: 0 auto;">
                                                </td>
                                                <td style="width: {{ $qrSize + 0.5 }}mm; height: 20mm; vertical-align: top; text-align: right; padding-top: 0.2mm;">
                                                    <img src="{{ $qrSvg }}" style="width: {{ $qrSize }}mm; height: {{ $qrSize }}mm; display: block; margin-left: auto;">
                                                </td>
                                            </tr>
                                            <tr>
                                                <td colspan="2" style="height: 7mm; vertical-align: bottom;">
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
