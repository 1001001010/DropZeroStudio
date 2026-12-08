<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <style>
        @page {
            size: 90mm 125mm;
            margin: 0;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            width: 90mm;
            font-family: DejaVu Sans, sans-serif;
            color: #ffffff;
            background: #080808;
        }

        .card {
            position: relative;
            width: 90mm;
            height: 125mm;
            overflow: hidden;
            background: #080808;
            page-break-after: always;
        }

        .card:last-child {
            page-break-after: auto;
        }

        .frame {
            position: absolute;
            top: 3mm;
            right: 3mm;
            bottom: 3mm;
            left: 3mm;
            border: 0.25mm solid #333333;
        }

        .corner {
            position: absolute;
            width: 4mm;
            height: 4mm;
        }

        .corner-top-left {
            top: 3mm;
            left: 3mm;
            border-top: 0.45mm solid #aa141e;
            border-left: 0.45mm solid #aa141e;
        }

        .corner-top-right {
            top: 3mm;
            right: 3mm;
            border-top: 0.45mm solid #aa141e;
            border-right: 0.45mm solid #aa141e;
        }

        .corner-bottom-left {
            bottom: 3mm;
            left: 3mm;
            border-bottom: 0.45mm solid #aa141e;
            border-left: 0.45mm solid #aa141e;
        }

        .corner-bottom-right {
            bottom: 3mm;
            right: 3mm;
            border-bottom: 0.45mm solid #aa141e;
            border-right: 0.45mm solid #aa141e;
        }

        .brand {
            position: absolute;
            top: 7mm;
            left: 0;
            width: 100%;
            text-align: center;
            font-size: 15px;
            font-weight: bold;
            letter-spacing: 3px;
            white-space: nowrap;
        }

        .brand-accent {
            color: #aa141e;
        }

        .edition-label {
            position: absolute;
            top: 15mm;
            left: 0;
            width: 100%;
            text-align: center;
            font-size: 7px;
            letter-spacing: 1.5px;
            color: #aa141e;
        }

        .top-divider,
        .bottom-divider {
            position: absolute;
            left: 8mm;
            width: 74mm;
            border-top: 0.25mm solid #333333;
        }

        .top-divider {
            top: 21mm;
        }

        .bottom-divider {
            top: 73mm;
        }

        .divider-accent {
            position: absolute;
            top: 21mm;
            left: 39mm;
            width: 12mm;
            border-top: 0.45mm solid #aa141e;
        }

        .image-caption {
            position: absolute;
            top: 67mm;
            left: 8mm;
            width: 35mm;
            text-align: center;
            font-size: 5.5px;
            letter-spacing: 1px;
            color: #999999;
        }

        .image-area {
            position: absolute;
            top: 27mm;
            left: 8mm;
            width: 35mm;
            height: 38mm;
            text-align: center;
        }

        .character-image {
            max-width: 35mm;
            max-height: 38mm;
            width: auto;
            height: auto;
        }

        .image-placeholder {
            padding-top: 15mm;
            font-size: 8px;
            letter-spacing: 1px;
            color: #999999;
        }

        .details {
            position: absolute;
            top: 26mm;
            left: 46mm;
            width: 36mm;
            text-align: left;
        }

        .detail-label {
            font-size: 6px;
            line-height: 1.3;
            letter-spacing: 0.5px;
            color: #999999;
        }

        .character-name {
            margin-top: 1mm;
            font-size: 13px;
            line-height: 1.15;
            font-weight: bold;
            overflow-wrap: break-word;
        }

        .number {
            margin-top: 2mm;
            font-size: 19px;
            line-height: 1.1;
            font-weight: bold;
            color: #aa141e;
        }

        .number-total {
            font-size: 9px;
            font-weight: normal;
            color: #999999;
        }

        .detail-block {
            margin-top: 3mm;
        }

        .detail-value {
            margin-top: 1mm;
            font-size: 11px;
            line-height: 1.15;
            font-weight: bold;
            overflow-wrap: break-word;
        }

        .secret-value {
            font-size: 9px;
            letter-spacing: 0;
        }

        .qr-rule {
            position: absolute;
            top: 90mm;
            width: 14mm;
            border-top: 0.25mm solid #333333;
        }

        .qr-rule-left {
            left: 11mm;
        }

        .qr-rule-right {
            right: 11mm;
        }

        .qr-marker {
            position: absolute;
            top: 89.6mm;
            width: 0.8mm;
            height: 0.8mm;
            background: #aa141e;
        }

        .qr-marker-left {
            left: 25mm;
        }

        .qr-marker-right {
            right: 25mm;
        }

        .qr-code {
            position: absolute;
            top: 76mm;
            left: 31mm;
            width: 28mm;
            height: 28mm;
            background: #ffffff;
        }

        .qr-code img {
            position: absolute;
            top: 1.5mm;
            left: 1.5mm;
            display: block;
            width: 25mm;
            height: 25mm;
        }

        .bottom-info {
            position: absolute;
            top: 106mm;
            left: 8mm;
            width: 74mm;
            text-align: center;
        }

        .website-label {
            font-size: 6px;
            font-weight: bold;
            letter-spacing: 0.5px;
            color: #dd2934;
        }

        .website-url {
            margin-top: 1mm;
            font-size: 8px;
            font-weight: bold;
        }

        .warning {
            margin-top: 1.5mm;
            font-size: 5px;
            line-height: 1.4;
            color: #999999;
        }
    </style>
</head>

<body>
    @foreach ($toys as $toy)
        <div class="card">
            <div class="frame"></div>
            <div class="corner corner-top-left"></div>
            <div class="corner corner-top-right"></div>
            <div class="corner corner-bottom-left"></div>
            <div class="corner corner-bottom-right"></div>
            <div class="brand">DROPZERO<span class="brand-accent">STUDIO</span></div>
            <div class="edition-label">КАРТА ПОДЛИННОСТИ</div>
            <div class="top-divider"></div>
            <div class="divider-accent"></div>

            <div class="image-area">
                @if ($imagePath && file_exists($imagePath))
                    <img class="character-image" src="{{ $imagePath }}"
                        alt="{{ $characterName ?? 'Коллекционный персонаж' }}">
                @else
                    <div class="image-placeholder">DROPZERO STUDIO</div>
                @endif
            </div>

            <div class="image-caption">ЛИМИТИРОВАННАЯ СЕРИЯ</div>

            <div class="details">
                <div class="detail-label">ПЕРСОНАЖ</div>
                <div class="character-name">{{ $characterName ?? 'КОЛЛЕКЦИОННЫЙ ПЕРСОНАЖ' }}</div>

                <div class="number">
                    {{ str_pad($toy['number'], 3, '0', STR_PAD_LEFT) }}
                    <span class="number-total">/ {{ str_pad($editionSize, 3, '0', STR_PAD_LEFT) }}</span>
                </div>

                <div class="detail-block">
                    <div class="detail-label">КОД ИГРУШКИ</div>
                    <div class="detail-value">{{ $toy['code'] }}</div>
                </div>

                <div class="detail-block">
                    <div class="detail-label">СЕКРЕТНЫЙ КЛЮЧ АКТИВАЦИИ</div>
                    <div class="detail-value secret-value">{{ $toy['secret'] }}</div>
                </div>
            </div>

            <div class="bottom-divider"></div>
            <div class="qr-rule qr-rule-left"></div>
            <div class="qr-rule qr-rule-right"></div>
            <div class="qr-marker qr-marker-left"></div>
            <div class="qr-marker qr-marker-right"></div>
            <div class="qr-code">
                <img src="{{ $qrCodePath }}" alt="QR-код DropZeroStudio">
            </div>
            <div class="bottom-info">
                <div class="website-label">ОФИЦИАЛЬНЫЙ САЙТ</div>
                <div class="website-url">DROPZEROSTUDIO.RU</div>
                <div class="warning">ХРАНИТЕ КАРТУ В БЕЗОПАСНОМ МЕСТЕ.<br>НЕ ПЕРЕДАВАЙТЕ СЕКРЕТНЫЙ КЛЮЧ.</div>
            </div>
        </div>
    @endforeach
</body>

</html>
