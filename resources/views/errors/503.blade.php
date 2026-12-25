<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#edf4fc">
    <title>Sedang Pemeliharaan | {{ config('smartcity.name') }}</title>
    <link rel="icon" href="{{ asset('img/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;700&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
    <style>
        :root {
            --mt-blue: #2b6da7;
            --mt-deep: #1f4e79;
            --mt-ink: #173c5e;
            --mt-text: #44566c;
            --mt-line: #b9d2ea;
            --mt-red: #e0161b;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            min-height: 100svh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
            font-family: "Lato", "Segoe UI", Roboto, Arial, sans-serif;
            color: var(--mt-text);
            background: linear-gradient(180deg, #ffffff 0%, #edf4fc 55%, #d5e6f6 100%);
        }

        .mt-wrap {
            width: 100%;
            max-width: 1160px;
            margin: 0 auto;
            padding: 0 24px;
        }

        .mt-head {
            padding-top: 28px;
        }

        .mt-logo {
            display: block;
            width: auto;
            height: 56px;
        }

        .mt-main {
            flex: 1 0 auto;
            display: flex;
            align-items: center;
            padding-top: 40px;
            padding-bottom: 40px;
        }

        .mt-copy {
            max-width: 640px;
        }

        .mt-title {
            margin: 0 0 18px;
            font-family: "Plus Jakarta Sans", "Segoe UI", sans-serif;
            font-size: clamp(32px, 5.4vw, 58px);
            font-weight: 800;
            line-height: 1.1;
            letter-spacing: -0.02em;
            color: var(--mt-ink);
            text-wrap: balance;
        }

        .mt-text {
            max-width: 54ch;
            margin: 0 0 28px;
            font-size: 17px;
            line-height: 1.65;
        }

        .mt-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .mt-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            min-height: 48px;
            padding: 0 22px;
            border: 1.5px solid var(--mt-blue);
            border-radius: 10px;
            font: inherit;
            font-size: 15px;
            font-weight: 700;
            color: var(--mt-blue);
            background: #ffffff;
            text-decoration: none;
            cursor: pointer;
            transition: background 0.2s, border-color 0.2s, color 0.2s;
        }

        .mt-btn:hover {
            background: #e4f0fb;
        }

        .mt-btn--primary {
            color: #ffffff;
            background: var(--mt-blue);
        }

        .mt-btn--primary:hover {
            border-color: var(--mt-deep);
            background: var(--mt-deep);
        }

        .mt-btn:focus-visible,
        .mt-mail:focus-visible {
            outline: 3px solid rgba(76, 141, 201, 0.55);
            outline-offset: 3px;
        }

        .mt-note {
            margin: 22px 0 0;
            font-size: 14px;
            line-height: 1.6;
        }

        .mt-mail {
            color: #28669d;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .mt-city {
            flex: 0 0 auto;
            height: clamp(210px, 34vh, 380px);
            overflow-x: clip;
            pointer-events: none;
        }

        .mt-city svg {
            display: block;
            width: 100%;
            height: 100%;
            overflow: visible;
        }

        .mt-back {
            fill: var(--mt-line);
        }

        .mt-front {
            fill: var(--mt-deep);
        }

        .mt-window rect {
            fill: #ffd98a;
            opacity: 0.16;
            animation: mt-light 12s ease-in-out infinite;
        }

        .mt-window .w2 { animation-delay: 1.2s; }
        .mt-window .w3 { animation-delay: 2.4s; }
        .mt-window .w4 { animation-delay: 3.6s; }
        .mt-window .w5 { animation-delay: 4.8s; }
        .mt-window .w6 { animation-delay: 6s; }
        .mt-window .w7 { animation-delay: 7.2s; }
        .mt-window .w8 { animation-delay: 8.4s; }

        .mt-crane {
            fill: none;
            stroke: var(--mt-blue);
            stroke-width: 4;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .mt-crane .thin {
            stroke-width: 2;
        }

        .mt-load {
            transform-box: view-box;
            transform-origin: 742px 74px;
            animation: mt-sway 5s ease-in-out infinite alternate;
        }

        .mt-block {
            fill: #ffffff;
            stroke: var(--mt-blue);
        }

        .mt-lamp {
            fill: var(--mt-red);
            stroke: none;
            animation: mt-blink 2s steps(1, end) infinite;
        }

        @keyframes mt-light {
            0%, 100% { opacity: 0.16; }
            20%, 65% { opacity: 1; }
        }

        @keyframes mt-sway {
            from { transform: rotate(-4deg); }
            to { transform: rotate(4deg); }
        }

        @keyframes mt-blink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.25; }
        }

        @media (max-width: 575.98px) {
            .mt-wrap {
                padding-inline: 20px;
            }

            .mt-head {
                padding-top: 20px;
            }

            .mt-logo {
                height: 46px;
            }

            .mt-main {
                padding-top: 28px;
                padding-bottom: 28px;
            }

            .mt-text {
                font-size: 16px;
            }

            .mt-btn {
                flex: 1 1 100%;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .mt-window rect,
            .mt-load,
            .mt-lamp {
                animation: none;
            }

            .mt-window rect:nth-child(odd) {
                opacity: 1;
            }
        }
    </style>
</head>

<body>
    <header class="mt-wrap mt-head">
        <img src="{{ asset('img/logosc.png') }}" alt="{{ config('smartcity.name') }}" class="mt-logo">
    </header>

    <main class="mt-wrap mt-main">
        <div class="mt-copy">
            <h1 class="mt-title">Website sedang dalam pemeliharaan</h1>
            <p class="mt-text">Kami sedang memperbarui website {{ config('smartcity.short_name') }}. Halaman ini akan terbuka kembali secara otomatis setelah pemeliharaan selesai.</p>
            <div class="mt-actions">
                <button type="button" class="mt-btn mt-btn--primary" id="muat-ulang">
                    <i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Muat Ulang
                </button>
                <a href="https://wa.me/{{ config('smartcity.whatsapp') }}" class="mt-btn" target="_blank" rel="noopener noreferrer">
                    <i class="bi bi-whatsapp" aria-hidden="true"></i> Hubungi via WhatsApp
                </a>
            </div>
            <p class="mt-note">Bisa juga lewat email ke <a href="mailto:{{ config('smartcity.email') }}" class="mt-mail">{{ config('smartcity.email') }}</a></p>
        </div>
    </main>

    <div class="mt-city" aria-hidden="true">
        <svg viewBox="0 0 1440 420" preserveAspectRatio="xMidYMax slice" focusable="false">
            <g class="mt-back">
                <path d="M0 420V250H90V420Z"/>
                <path d="M100 420V190H170V420Z"/>
                <path d="M180 420V270H290V420Z"/>
                <path d="M300 420V170H380V420Z"/>
                <path d="M390 420V230H490V420Z"/>
                <path d="M500 420V140H570V420Z"/>
                <path d="M580 420V220H700V420Z"/>
                <path d="M710 420V180H790V420Z"/>
                <path d="M1010 420V160H1100V420Z"/>
                <path d="M1110 420V240H1230V420Z"/>
                <path d="M1240 420V130H1310V420Z"/>
                <path d="M1320 420V210H1440V420Z"/>
            </g>
            <g class="mt-front">
                <path d="M30 420V290H140V420Z"/>
                <path d="M160 420V230H250V420Z"/>
                <path d="M270 420V310H390V420Z"/>
                <path d="M410 420V210H500V420Z"/>
                <path d="M520 420V280H650V420Z"/>
                <path d="M670 420V250H770V420Z"/>
                <path d="M960 420V270H1070V420Z"/>
                <path d="M1090 420V220H1180V420Z"/>
                <path d="M1200 420V300H1320V420Z"/>
                <path d="M1340 420V245H1440V420Z"/>
                <path d="M452 210V172H456V210Z"/>
                <path d="M1132 220V188H1136V220Z"/>
                <path d="M800 420V250H920V420Z"/>
            </g>
            <g class="mt-window">
                <rect class="w8" x="46" y="308" width="12" height="14" rx="1.5"/>
                <rect class="w4" x="68" y="308" width="12" height="14" rx="1.5"/>
                <rect class="w8" x="90" y="308" width="12" height="14" rx="1.5"/>
                <rect class="w5" x="68" y="336" width="12" height="14" rx="1.5"/>
                <rect class="w1" x="90" y="336" width="12" height="14" rx="1.5"/>
                <rect class="w8" x="177" y="248" width="12" height="14" rx="1.5"/>
                <rect class="w1" x="177" y="276" width="12" height="14" rx="1.5"/>
                <rect class="w1" x="221" y="276" width="12" height="14" rx="1.5"/>
                <rect class="w4" x="177" y="304" width="12" height="14" rx="1.5"/>
                <rect class="w4" x="177" y="332" width="12" height="14" rx="1.5"/>
                <rect class="w5" x="221" y="360" width="12" height="14" rx="1.5"/>
                <rect class="w2" x="291" y="328" width="12" height="14" rx="1.5"/>
                <rect class="w4" x="335" y="328" width="12" height="14" rx="1.5"/>
                <rect class="w2" x="291" y="356" width="12" height="14" rx="1.5"/>
                <rect class="w5" x="313" y="356" width="12" height="14" rx="1.5"/>
                <rect class="w1" x="335" y="356" width="12" height="14" rx="1.5"/>
                <rect class="w4" x="427" y="228" width="12" height="14" rx="1.5"/>
                <rect class="w7" x="471" y="228" width="12" height="14" rx="1.5"/>
                <rect class="w2" x="449" y="256" width="12" height="14" rx="1.5"/>
                <rect class="w5" x="427" y="284" width="12" height="14" rx="1.5"/>
                <rect class="w5" x="449" y="284" width="12" height="14" rx="1.5"/>
                <rect class="w7" x="471" y="284" width="12" height="14" rx="1.5"/>
                <rect class="w4" x="449" y="312" width="12" height="14" rx="1.5"/>
                <rect class="w8" x="427" y="340" width="12" height="14" rx="1.5"/>
                <rect class="w4" x="471" y="340" width="12" height="14" rx="1.5"/>
                <rect class="w4" x="535" y="298" width="12" height="14" rx="1.5"/>
                <rect class="w7" x="601" y="298" width="12" height="14" rx="1.5"/>
                <rect class="w7" x="623" y="298" width="12" height="14" rx="1.5"/>
                <rect class="w5" x="557" y="326" width="12" height="14" rx="1.5"/>
                <rect class="w3" x="601" y="326" width="12" height="14" rx="1.5"/>
                <rect class="w2" x="623" y="326" width="12" height="14" rx="1.5"/>
                <rect class="w3" x="535" y="354" width="12" height="14" rx="1.5"/>
                <rect class="w5" x="557" y="354" width="12" height="14" rx="1.5"/>
                <rect class="w6" x="579" y="354" width="12" height="14" rx="1.5"/>
                <rect class="w2" x="623" y="354" width="12" height="14" rx="1.5"/>
                <rect class="w4" x="692" y="268" width="12" height="14" rx="1.5"/>
                <rect class="w6" x="714" y="268" width="12" height="14" rx="1.5"/>
                <rect class="w8" x="736" y="268" width="12" height="14" rx="1.5"/>
                <rect class="w8" x="692" y="296" width="12" height="14" rx="1.5"/>
                <rect class="w7" x="736" y="296" width="12" height="14" rx="1.5"/>
                <rect class="w3" x="692" y="324" width="12" height="14" rx="1.5"/>
                <rect class="w4" x="714" y="324" width="12" height="14" rx="1.5"/>
                <rect class="w4" x="692" y="352" width="12" height="14" rx="1.5"/>
                <rect class="w4" x="714" y="352" width="12" height="14" rx="1.5"/>
                <rect class="w8" x="976" y="288" width="12" height="14" rx="1.5"/>
                <rect class="w2" x="1020" y="288" width="12" height="14" rx="1.5"/>
                <rect class="w5" x="1042" y="288" width="12" height="14" rx="1.5"/>
                <rect class="w7" x="976" y="316" width="12" height="14" rx="1.5"/>
                <rect class="w8" x="998" y="316" width="12" height="14" rx="1.5"/>
                <rect class="w3" x="1020" y="316" width="12" height="14" rx="1.5"/>
                <rect class="w8" x="998" y="344" width="12" height="14" rx="1.5"/>
                <rect class="w4" x="1129" y="238" width="12" height="14" rx="1.5"/>
                <rect class="w7" x="1107" y="266" width="12" height="14" rx="1.5"/>
                <rect class="w1" x="1129" y="266" width="12" height="14" rx="1.5"/>
                <rect class="w5" x="1151" y="266" width="12" height="14" rx="1.5"/>
                <rect class="w3" x="1107" y="294" width="12" height="14" rx="1.5"/>
                <rect class="w3" x="1129" y="294" width="12" height="14" rx="1.5"/>
                <rect class="w1" x="1129" y="350" width="12" height="14" rx="1.5"/>
                <rect class="w5" x="1243" y="318" width="12" height="14" rx="1.5"/>
                <rect class="w2" x="1287" y="318" width="12" height="14" rx="1.5"/>
                <rect class="w2" x="1265" y="346" width="12" height="14" rx="1.5"/>
                <rect class="w6" x="1287" y="346" width="12" height="14" rx="1.5"/>
                <rect class="w8" x="1362" y="319" width="12" height="14" rx="1.5"/>
                <rect class="w1" x="1362" y="347" width="12" height="14" rx="1.5"/>
                <rect class="w1" x="843" y="268" width="12" height="14" rx="1.5"/>
                <rect class="w2" x="887" y="268" width="12" height="14" rx="1.5"/>
                <rect class="w8" x="887" y="296" width="12" height="14" rx="1.5"/>
                <rect class="w2" x="821" y="324" width="12" height="14" rx="1.5"/>
                <rect class="w2" x="887" y="324" width="12" height="14" rx="1.5"/>
                <rect class="w2" x="843" y="352" width="12" height="14" rx="1.5"/>
            </g>
            <g class="mt-crane">
                <path d="M850 250V40M870 250V40M850 250L870 215L850 180L870 145L850 110L870 75L850 40"/>
                <path d="M700 74H960M860 12L700 74M860 12L960 74M850 40L860 12L870 40"/>
                <path class="thin" d="M720 74L740 66L760 74L780 58L800 74L820 43L840 74"/>
                <path d="M930 74V98H958V74"/>
                <circle class="mt-lamp" cx="860" cy="9" r="6"/>
                <g class="mt-load">
                    <path class="thin" d="M742 74V150M742 150L722 172M742 150L762 172"/>
                    <rect class="mt-block" x="716" y="172" width="52" height="34" rx="3"/>
                    <path class="thin" d="M733 172V206M751 172V206"/>
                </g>
            </g>
        </svg>
    </div>

    <script>
        (function () {
            function cek() {
                fetch(window.location.href, { method: 'HEAD', cache: 'no-store' }).then(function (respons) {
                    if (respons.status < 500) {
                        window.location.reload();
                    }
                }).catch(function () {});
            }

            document.getElementById('muat-ulang').addEventListener('click', function () {
                window.location.reload();
            });

            window.setInterval(cek, 30000);
        })();
    </script>
</body>

</html>