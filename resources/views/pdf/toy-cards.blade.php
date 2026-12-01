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
            width: 90mm;
            height: 125mm;
            padding: 7mm 8mm;
            background: #080808;
            page-break-after: always;
            text-align: center;
        }

        .card:last-child {
            page-break-after: auto;
        }

        .header {
            text-align: center;
        }

        .brand {
            font-size: 15px;
            font-weight: bold;
            letter-spacing: 3px;
            color: #ffffff;
        }

        .brand-accent {
            color: #AA141E;
        }

        .edition-label {
            margin-top: 2mm;
            font-size: 7px;
            letter-spacing: 2px;
            color: #AA141E;
        }

        .image-area {
            width: 100%;
            height: 46mm;
            margin-top: 5mm;
            text-align: center;
        }

        .character-image {
            max-width: 100%;
            max-height: 46mm;
        }

        .image-placeholder {
            padding-top: 17mm;
            font-size: 9px;
            letter-spacing: 2px;
            color: #555555;
        }

        .character-label {
            margin-top: 1mm;
            font-size: 7px;
            letter-spacing: 2px;
            color: #888888;
        }

        .character-name {
            margin-top: 2mm;
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 2px;
            color: #ffffff;
        }

        .number {
            margin-top: 2mm;
            font-size: 23px;
            font-weight: bold;
            color: #AA141E;
        }

        .number-total {
            font-size: 12px;
            font-weight: normal;
            color: #777777;
        }

        .divider {
            width: 35mm;
            margin: 4mm auto;
            border-top: 0.3mm solid #333333;
        }

        .credential {
            margin-bottom: 4mm;
            text-align: center;
        }

        .credential-label {
            margin-bottom: 2mm;
            font-size: 6px;
            letter-spacing: 1.5px;
            color: #777777;
        }

        .credential-value {
            font-size: 13px;
            font-weight: bold;
            letter-spacing: 1px;
            color: #ffffff;
        }

        .secret-value {
            font-size: 11px;
            letter-spacing: 1px;
        }

        .warning {
            margin-top: 5mm;
            font-size: 6px;
            line-height: 1.5;
            letter-spacing: 0.5px;
            color: #777777;
        }

        .warning-accent {
            color: #AA141E;
        }
    </style>
</head>

<body>

    @foreach ($toys as $toy)
        <div class="card">
            <div class="frame">

                <div class="header">
                    <div class="brand">
                        DROPZERO<span class="brand-accent">STUDIO</span>
                    </div>

                    <div class="edition-label">
                        AUTHENTICITY CARD
                    </div>
                </div>

                <div class="image-area">
                    @if ($imagePath && file_exists($imagePath))
                        <img class="character-image" src="{{ $imagePath }}" alt="{{ $characterName }}">
                    @else
                        <div class="image-placeholder">
                            DROPZERO STUDIO
                        </div>
                    @endif
                </div>

                <div class="character-label">
                    LIMITED EDITION CHARACTER
                </div>

                <div class="character-name">
                    {{ $characterName ?? 'COLLECTIBLE' }}
                </div>

                <div class="number">
                    {{ str_pad($toy['number'], 3, '0', STR_PAD_LEFT) }}

                    <span class="number-total">
                        / {{ str_pad($editionSize, 3, '0', STR_PAD_LEFT) }}
                    </span>
                </div>

                <div class="divider"></div>

                <div class="credential">
                    <div class="credential-label">
                        TOY IDENTIFICATION CODE
                    </div>

                    <div class="credential-value">
                        {{ $toy['code'] }}
                    </div>
                </div>

                <div class="credential">
                    <div class="credential-label">
                        SECRET ACTIVATION KEY
                    </div>

                    <div class="credential-value secret-value">
                        {{ $toy['secret'] }}
                    </div>
                </div>

                <div class="warning">
                    <span class="warning-accent">KEEP THIS CARD SAFE.</span>
                    <br>
                    DO NOT SHARE YOUR SECRET KEY.
                </div>

            </div>
        </div>
    @endforeach

</body>

</html>
