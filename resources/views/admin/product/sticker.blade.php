@extends('layouts.admin')
@section('page-title', 'Print Sticker (32x55mm)')
@section('title', 'Print Sticker (32x55mm)')

@section('content')
<div class="card">
    <div class="card-header border-bottom p-1 d-flex justify-content-between align-items-center">
        <div>
            <h4 class="card-title mb-25">Product Sticker (32x55mm)</h4>
            <span class="text-muted">{{ $product->name }}</span>
        </div>
        <div>
            <a href="{{ route('admin.product.barcode', $product->id) }}" class="btn btn-outline-secondary btn-sm mr-50">
                <i data-feather="grid" class="mr-25"></i> Barcode
            </a>
            <a href="{{ route('admin.product.index') }}" class="btn btn-outline-primary btn-sm">
                <i data-feather="arrow-left" class="mr-25"></i> Back to Products
            </a>
        </div>
    </div>
    <div class="card-body pt-2">
        <div class="sticker-controls">
            <div class="row align-items-end">
                <!-- Brand Selection -->
                <div class="col-md-3 mb-1">
                    <label class="form-label font-weight-bold">Select Brand <span class="text-danger">*</span></label>
                    <select id="stickerBrand" class="form-control">
                        <option value="rct" selected>RCT (Yellow / Gold Design)</option>
                        <option value="tiger">Tiger BD (Khaki / Shark Design)</option>
                    </select>
                </div>

                <!-- Product Name Override -->
                <div class="col-md-3 mb-1">
                    <label for="stickerName" class="form-label font-weight-bold">Product Name on Sticker</label>
                    <input type="text" id="stickerName" class="form-control" value="{{ $product->name }}" placeholder="Product name...">
                    <small class="text-muted">Compact bottom title space.</small>
                </div>

                <!-- Orientation -->
                <div class="col-md-2 mb-1">
                    <label for="stickerOrientation" class="form-label font-weight-bold">Page Layout</label>
                    <select id="stickerOrientation" class="form-control">
                        <option value="auto" selected>Auto Detect</option>
                        <option value="landscape">Landscape (5 across)</option>
                        <option value="portrait">Portrait (3 across)</option>
                    </select>
                    <small class="text-muted">A4 Sheet Orientation</small>
                </div>

                <!-- Row -->
                <div class="col-md-2 mb-1">
                    <label for="codeRow" class="form-label font-weight-bold">Row (Across)</label>
                    <input type="number" min="1" max="10" id="codeRow" class="form-control" value="5">
                    <small class="text-muted">Labels per line (5 Landscape)</small>
                </div>

                <!-- Column -->
                <div class="col-md-2 mb-1">
                    <label for="codeColumn" class="form-label font-weight-bold">Column (Down)</label>
                    <input type="number" min="1" max="30" id="codeColumn" class="form-control" value="6">
                    <small class="text-muted">Lines on page (6 Landscape)</small>
                </div>
            </div>

            <!-- Quick Presets & Actions -->
            <div class="d-flex flex-wrap justify-content-between align-items-center mt-1 pt-50 border-top">
                <div class="btn-group btn-group-sm mb-1 mb-md-0" role="group">
                    <button type="button" class="btn btn-outline-secondary preset-btn active" data-row="5" data-col="6" data-orient="landscape">Landscape A4 (5 × 6 = 30) - Full Sheet (No Empty Space)</button>
                    <button type="button" class="btn btn-outline-secondary preset-btn" data-row="3" data-col="9" data-orient="portrait">Portrait A4 (3 × 9 = 27) - Full Height</button>
                    <button type="button" class="btn btn-outline-secondary preset-btn" data-row="3" data-col="8" data-orient="portrait">Standard A4 (3 × 8 = 24)</button>
                    <button type="button" class="btn btn-outline-secondary preset-btn" data-row="1" data-col="1" data-orient="portrait">Single (1 × 1)</button>
                </div>

                <div class="sticker-actions d-flex">
                    <button type="button" class="btn btn-primary mr-1" id="viewStickers">
                        <i data-feather="eye" class="mr-50"></i> View
                    </button>
                    <button type="button" class="btn btn-success mr-1" id="printStickers">
                        <i data-feather="printer" class="mr-50"></i> Print (No Space)
                    </button>
                    <button type="button" class="btn btn-danger" id="pdfStickers">
                        <i data-feather="download" class="mr-50"></i> PDF
                    </button>
                </div>
            </div>
        </div>

        <div class="sticker-preview mt-2">
            <div id="printableArea"></div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .sticker-preview {
        padding: 20px;
        background: #eef1f4;
        border-radius: 8px;
        min-height: 200px;
        display: flex;
        justify-content: center;
        align-items: flex-start;
        overflow-x: auto;
    }
    .sticker-preview:empty {
        display: none;
    }

    /* Grid Sheet for Web Preview & Print */
    .sticker-sheet {
        display: grid;
        grid-template-columns: repeat(var(--cols, 3), var(--cell-w, 55mm));
        grid-template-rows: repeat(var(--rows, 8), var(--cell-h, 32mm));
        gap: 0;
        justify-content: center;
        align-content: center;
        margin: 0 auto;
        width: var(--total-w, 165mm);
        height: var(--total-h, 256mm);
        page-break-inside: avoid;
        break-inside: avoid;
        background: #fff;
        box-shadow: 0 4px 15px rgba(0,0,0,0.08);
    }

    /* Sticker Base Box */
    .sticker-label {
        width: var(--cell-w, 55mm);
        height: var(--cell-h, 32mm);
        min-width: var(--cell-w, 55mm);
        max-width: var(--cell-w, 55mm);
        min-height: var(--cell-h, 32mm);
        max-height: var(--cell-h, 32mm);
        flex: 0 0 auto;
        box-sizing: border-box;
        padding: var(--pad-v, 1.2mm) var(--pad-h, 1.3mm);
        position: relative;
        display: flex;
        flex-direction: row;
        align-items: stretch;
        justify-content: space-between;
        gap: var(--col-gap, 1.4mm);
        break-inside: avoid;
        page-break-inside: avoid;
        overflow: hidden;
    }

    /* RCT Brand Design */
    .sticker-label.brand-rct {
        background: linear-gradient(135deg, #fdec44 0%, #f7c120 60%, #e89c1a 100%);
        border: 0.5px solid #d4a017;
    }
    .sticker-label.brand-rct .sticker-name-box {
        background: transparent !important;
        border: 0.65px solid rgba(0, 0, 0, 0.68) !important;
        border-radius: 1.2mm;
        height: var(--name-box-h, 8mm);
        min-height: var(--name-box-h, 8mm);
        max-height: var(--name-box-h, 8mm);
        flex: 0 0 var(--name-box-h, 8mm);
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 0.2mm 0.8mm 0.6mm;
        margin-bottom: 1.6mm;
        box-sizing: border-box;
        overflow: hidden;
    }

    /* Tiger BD Brand Design */
    .sticker-label.brand-tiger {
        background-color: #dcd98f;
        border: 0.5px solid #c2bf75;
    }
    .sticker-label.brand-tiger .sticker-name-box {
        background: transparent !important;
        border: 0.65px solid rgba(0, 0, 0, 0.68) !important;
        border-radius: 1.2mm;
        height: var(--name-box-h, 8mm);
        min-height: var(--name-box-h, 8mm);
        max-height: var(--name-box-h, 8mm);
        flex: 0 0 var(--name-box-h, 8mm);
        display: flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 0.2mm 0.8mm 0.6mm;
        margin-bottom: 1.6mm;
        box-sizing: border-box;
        overflow: hidden;
    }

    /* Left Full-Height Product Image Column (Transparent bg, full-height crisp product) */
    .sticker-tool-col {
        width: var(--tool-w, 16.5mm);
        height: 100%;
        background: transparent !important;
        padding: 0;
        box-sizing: border-box;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        overflow: hidden;
    }
    .sticker-tool-img {
        max-width: 100%;
        max-height: 100%;
        width: auto;
        height: 100%;
        object-fit: contain;
        display: block;
        background: transparent !important;
    }

    /* Right Content Column */
    .sticker-main-col {
        width: var(--main-w, 34.3mm);
        height: 100%;
        padding: 0.7mm 0;
        box-sizing: border-box;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 1.0mm;
        min-width: 0;
        flex: 1;
    }

    /* Top Elements Row: Prominent Logo (shifted slightly up) + Large Transparent QR */
    .sticker-header-row {
        flex: 1;
        min-height: 0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.8mm;
        position: relative;
    }
    .sticker-brand-center {
        flex: 1;
        min-width: 0;
        height: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: flex-start;
        padding-top: 1.8mm;
        text-align: center;
    }
    .sticker-brand-logo {
        max-width: var(--logo-w, 20.5mm);
        max-height: var(--logo-h, 14mm);
        width: 100%;
        height: auto;
        object-fit: contain;
        display: block;
    }
    .sticker-tiger-shark {
        max-width: var(--tiger-logo-w, 18.5mm);
        max-height: var(--logo-h, 12mm);
        width: auto;
        height: auto;
        object-fit: contain;
        display: block;
    }
    .sticker-tiger-shark.tiger-combined-logo {
        width: 17.3mm;
        height: 15mm;
        max-width: 100%;
        max-height: none;
    }
    .tiger-brand-text {
        font-family: Arial, sans-serif;
        font-size: var(--brand-font-size, 7pt);
        font-weight: 900;
        font-style: italic;
        color: #008568;
        letter-spacing: 0.25px;
        line-height: 1;
        margin-top: 0.5mm;
    }
    .sticker-qr-anchor {
        width: var(--qr-size, 13mm);
        height: var(--qr-size, 13mm);
        align-self: flex-start;
        margin-top: 0.5mm;
        flex-shrink: 0;
        background: transparent !important;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .sticker-qr-img {
        width: var(--qr-size, 13mm);
        height: var(--qr-size, 13mm);
        display: block;
        background: transparent !important;
        image-rendering: pixelated;
        image-rendering: -webkit-optimize-contrast;
        image-rendering: crisp-edges;
    }

    /* Product Name Text: Crisp, balanced, centered */
    .sticker-name-text {
        font-family: Arial, 'DejaVu Sans', sans-serif;
        font-size: var(--font-size, 7pt);
        font-weight: 800;
        color: #000000;
        line-height: var(--line-height, 1.15);
        text-transform: uppercase;
        word-break: break-word;
        letter-spacing: 0.15px;
        display: block;
        overflow: hidden;
    }

    @page {
        size: A4 portrait;
        margin: 0;
    }

    @media print {
        *, *::before, *::after {
            overflow: visible !important;
        }
        html, body {
            margin: 0 !important;
            padding: 0 !important;
            background: #fff !important;
            overflow: hidden !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        ::-webkit-scrollbar {
            display: none !important;
            width: 0 !important;
            height: 0 !important;
        }
        .header-navbar,
        .main-menu,
        .footer,
        .content-header,
        .header-navbar-shadow,
        .sidenav-overlay,
        .drag-target,
        .sticker-controls,
        .card-header,
        .phpdebugbar {
            display: none !important;
        }
        .app-content,
        .content-wrapper,
        .content-body,
        .card,
        .card-body,
        .sticker-preview {
            margin: 0 !important;
            padding: 0 !important;
            background: transparent !important;
            box-shadow: none !important;
            border: none !important;
            width: 100% !important;
            max-width: none !important;
            min-height: 0 !important;
            overflow: visible !important;
        }
        .vertical-layout .app-content {
            margin-left: 0 !important;
        }
        #printableArea {
            display: block !important;
            margin: 0 auto !important;
            padding: 0 !important;
            width: var(--total-w, 275mm) !important;
            max-width: 100% !important;
            overflow: visible !important;
            page-break-inside: avoid !important;
            break-inside: avoid !important;
            page-break-after: avoid !important;
            break-after: avoid !important;
        }
        .sticker-sheet {
            display: grid !important;
            grid-template-columns: repeat(var(--cols, 5), var(--cell-w, 55mm)) !important;
            grid-template-rows: repeat(var(--rows, 6), var(--cell-h, 32mm)) !important;
            gap: 0 !important;
            margin: 0 auto !important;
            padding: 0 !important;
            width: var(--total-w, 275mm) !important;
            box-shadow: none !important;
            border: none !important;
            overflow: visible !important;
            page-break-inside: avoid !important;
            break-inside: avoid !important;
            page-break-after: avoid !important;
            break-after: avoid !important;
        }
        .sticker-name-box,
        .sticker-name-text {
            overflow: hidden !important;
        }
        .sticker-name-text {
            display: block !important;
            -webkit-line-clamp: unset !important;
            line-clamp: unset !important;
        }
        .sticker-name-box {
            height: var(--name-box-h, 8mm) !important;
            min-height: var(--name-box-h, 8mm) !important;
            max-height: var(--name-box-h, 8mm) !important;
            margin-bottom: 1.6mm !important;
        }
        .sticker-label {
            width: 55mm !important;
            height: 32mm !important;
            min-width: 55mm !important;
            max-width: 55mm !important;
            min-height: 32mm !important;
            max-height: 32mm !important;
            box-shadow: none !important;
            margin: 0 !important;
            overflow: hidden !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            page-break-inside: avoid !important;
            break-inside: avoid !important;
            page-break-after: avoid !important;
            break-after: avoid !important;
        }
        .sticker-qr-img {
            image-rendering: pixelated !important;
            image-rendering: crisp-edges !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
    }
</style>
@endpush

@push('scripts')
<script>
    const qrSvgDataUri = @json($qrSvg);
    const rctLogoSrc = "{{ asset('images/stickers/rct_logo.png') }}";
    const useCombinedTigerLogo = @json((int) $product->id === 68);
    const tigerSharkSrc = "{{ asset((int) $product->id === 68 ? 'images/stickers/tiger_bd_logo.png' : 'images/stickers/tiger_shark.png') }}";
    const toolImageSrc = "{{ $toolImage }}";
    const stickerPdfUrl = @json(route('admin.product.sticker.pdf', $product->id));

    // Preset handlers
    $('.preset-btn').on('click', function() {
        $('.preset-btn').removeClass('active');
        $(this).addClass('active');
        $('#codeRow').val($(this).data('row'));
        $('#codeColumn').val($(this).data('col'));
        if ($(this).data('orient')) {
            $('#stickerOrientation').val($(this).data('orient'));
        }
        renderStickers();
    });

    function readConfig() {
        const row = parseInt($('#codeRow').val(), 10) || 0;
        const column = parseInt($('#codeColumn').val(), 10) || 0;
        const brand = $('#stickerBrand').val() || 'rct';
        const name = $('#stickerName').val().trim() || @json($product->name);
        const orientation = $('#stickerOrientation').val() || 'auto';

        if (row < 1 || column < 1) {
            toastr.error('Enter a row and column of at least 1.');
            return null;
        }
        return { row, column, brand, name, orientation };
    }

    function renderStickers() {
        const config = readConfig();
        if (!config) return false;

        const row = config.row;
        const col = config.column;
        const brand = config.brand;
        const name = config.name;

        // ORIGINAL sticker dimensions strictly 55mm x 32mm (32x55mm)
        const cellWidth = 55.0;
        const cellHeight = 32.0;

        let orient = config.orientation;
        if (orient === 'auto') {
            orient = row > 3 ? 'landscape' : 'portrait';
        }

        const pageW = orient === 'landscape' ? 297.0 : 210.0;
        const pageH = orient === 'landscape' ? 210.0 : 297.0;
        const maxRowsPerPage = orient === 'landscape' ? 6 : 9;

        const totalW = (row * cellWidth).toFixed(1);
        const totalH = (col * cellHeight).toFixed(1);

        const marginH = Math.max(4.0, Math.floor(((pageW - totalW) / 2) * 10) / 10);
        const marginV = Math.max(4.0, Math.floor(((pageH - (Math.min(maxRowsPerPage, col) * cellHeight)) / 2) * 10) / 10);

        const toolWidth = '17.5mm';
        const toolMaxH = '30.8mm';
        const mainWidth = '34.3mm';
        const nameBoxH = '8.0mm';
        const headerH = '20.4mm';

        const logoMaxW = (brand === 'tiger' ? 18.5 : 20.5) + 'mm';
        const logoMaxH = (brand === 'tiger' ? 12.0 : 14.0) + 'mm';
        const tigerLogoMaxW = '18.5mm';

        const qrSize = '13.0mm';
        const fontSize = '7.0pt';
        const lineHeight = '8.2pt';
        const brandFontSize = '7.0pt';

        const padV = '0.5mm';
        const padH = '1.0mm';
        const colGap = '1.2mm';

        const area = document.getElementById('printableArea');
        area.style.setProperty('--cols', row);
        area.style.setProperty('--rows', col);
        area.style.setProperty('--cell-w', cellWidth + 'mm');
        area.style.setProperty('--cell-h', cellHeight + 'mm');
        area.style.setProperty('--total-w', totalW + 'mm');
        area.style.setProperty('--total-h', totalH + 'mm');
        area.style.setProperty('--tool-w', toolWidth);
        area.style.setProperty('--tool-max-h', toolMaxH);
        area.style.setProperty('--main-w', mainWidth);
        area.style.setProperty('--header-h', headerH);
        area.style.setProperty('--name-box-h', nameBoxH);
        area.style.setProperty('--logo-w', logoMaxW);
        area.style.setProperty('--logo-h', logoMaxH);
        area.style.setProperty('--tiger-logo-w', tigerLogoMaxW);
        area.style.setProperty('--qr-size', qrSize);
        area.style.setProperty('--font-size', fontSize);
        area.style.setProperty('--line-height', lineHeight);
        area.style.setProperty('--brand-font-size', brandFontSize);
        area.style.setProperty('--pad-v', padV);
        area.style.setProperty('--pad-h', padH);
        area.style.setProperty('--col-gap', colGap);

        // Dynamic @page style for browser print
        let printStyle = document.getElementById('dynamicPrintStyle');
        if (!printStyle) {
            printStyle = document.createElement('style');
            printStyle.id = 'dynamicPrintStyle';
            document.head.appendChild(printStyle);
        }
        printStyle.innerHTML = `@page { size: A4 ${orient}; margin: 0; }`;

        let html = '<div class="sticker-sheet" style="--cols:' + row + '; --rows:' + col + ';">';
        const totalCells = row * col;
        for (let i = 0; i < totalCells; i++) {
            if (brand === 'tiger') {
                html += `
                    <div class="sticker-label brand-tiger">
                        <div class="sticker-tool-col">
                            <img src="${toolImageSrc}" class="sticker-tool-img" alt="Tool">
                        </div>
                        <div class="sticker-main-col">
                            <div class="sticker-header-row">
                                <div class="sticker-brand-center">
                                    <img src="${tigerSharkSrc}" class="sticker-tiger-shark${useCombinedTigerLogo ? ' tiger-combined-logo' : ''}" alt="${useCombinedTigerLogo ? 'TIGER-BD' : 'Tiger Shark'}">
                                    ${useCombinedTigerLogo ? '' : '<div class="tiger-brand-text">TIGER-BD</div>'}
                                </div>
                                <div class="sticker-qr-anchor">
                                    <img src="${qrSvgDataUri}" class="sticker-qr-img" alt="QR Code">
                                </div>
                            </div>
                            <div class="sticker-name-box">
                                <div class="sticker-name-text">${escapeHtml(name)}</div>
                            </div>
                        </div>
                    </div>
                `;
            } else {
                html += `
                    <div class="sticker-label brand-rct">
                        <div class="sticker-tool-col">
                            <img src="${toolImageSrc}" class="sticker-tool-img" alt="Tool">
                        </div>
                        <div class="sticker-main-col">
                            <div class="sticker-header-row">
                                <div class="sticker-brand-center">
                                    <img src="${rctLogoSrc}" class="sticker-brand-logo" alt="RCT">
                                </div>
                                <div class="sticker-qr-anchor">
                                    <img src="${qrSvgDataUri}" class="sticker-qr-img" alt="QR Code">
                                </div>
                            </div>
                            <div class="sticker-name-box">
                                <div class="sticker-name-text">${escapeHtml(name)}</div>
                            </div>
                        </div>
                    </div>
                `;
            }
        }
        html += '</div>';

        area.innerHTML = html;
        fitStickerNames();
        return true;
    }

    function fitStickerNames() {
        const boxes = document.querySelectorAll('#printableArea .sticker-name-box');
        if (!boxes.length) return;

        let size = 7;
        boxes.forEach(function (box) {
            const text = box.querySelector('.sticker-name-text');
            box.style.height = '';
            box.style.maxHeight = '';
            box.style.minHeight = '';
            box.style.overflow = 'hidden';
            text.style.fontSize = size + 'pt';
            text.style.lineHeight = '1.15';
            text.style.display = 'block';
            text.style.webkitLineClamp = 'unset';
            text.style.overflow = 'hidden';
        });

        const sample = boxes[0];
        const sampleText = sample.querySelector('.sticker-name-text');
        while (size > 4.6 && sampleText.scrollHeight > sample.clientHeight + 1) {
            size = Math.round((size - 0.2) * 10) / 10;
            boxes.forEach(function (box) {
                box.querySelector('.sticker-name-text').style.fontSize = size + 'pt';
            });
        }
    }

    function escapeHtml(text) {
        return $('<div>').text(text).html();
    }

    // Auto-update on changes
    $('#stickerBrand').on('change', renderStickers);
    $('#stickerName').on('input', renderStickers);
    $('#stickerOrientation').on('change', renderStickers);
    $('#codeRow, #codeColumn').on('change', renderStickers);

    // Initial render
    $(document).ready(function() {
        renderStickers();
    });

    $('#viewStickers').on('click', renderStickers);

    $('#printStickers').on('click', function () {
        if (renderStickers()) {
            window.print();
        }
    });

    $('#pdfStickers').on('click', function () {
        const config = readConfig();
        if (!config) return;
        let orient = config.orientation;
        if (orient === 'auto') {
            orient = config.row > 3 ? 'landscape' : 'portrait';
        }
        const url = stickerPdfUrl + '?brand=' + encodeURIComponent(config.brand)
            + '&row=' + config.row
            + '&column=' + config.column
            + '&name=' + encodeURIComponent(config.name)
            + '&orientation=' + orient;
        window.location = url;
    });
</script>
@endpush
