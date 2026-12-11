<?php
require __DIR__ . '/includes/app.php';

http_response_code(404);
$appBasePath = app_base_path();
$assetPath = $appBasePath . 'assets/';
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 | <?= e(APP_NAME) ?></title>
    <base href="<?= e($appBasePath) ?>">
    <link rel="stylesheet" href="<?= $assetPath ?>style.css">
    <link rel="stylesheet" href="<?= $assetPath ?>public.css">
    <link rel="stylesheet" href="<?= $assetPath ?>modern.css">
    <link rel="icon" type="image/png" href="<?= $assetPath ?>img/logo_bakesbangpol_2026.png">
    <style>
        .not-found-page{
            min-height:100vh;
            display:flex;
            flex-direction:column;
            background:
                radial-gradient(circle at 82% 18%, rgba(72,149,239,.14), transparent 22rem),
                radial-gradient(circle at 12% 82%, rgba(13,139,131,.10), transparent 24rem),
                linear-gradient(145deg,#f7faff 0%,#edf4fb 100%);
            overflow:hidden;
        }
        .not-found-page:before{
            position:absolute;
            inset:76px 0 0;
            z-index:-1;
            content:"";
            opacity:.5;
            background-image:
                linear-gradient(rgba(23,100,189,.045) 1px,transparent 1px),
                linear-gradient(90deg,rgba(23,100,189,.045) 1px,transparent 1px);
            background-size:42px 42px;
            mask-image:linear-gradient(to bottom,transparent,#000 20%,#000 80%,transparent);
        }
        .not-found-page .topbar{
            position:relative;
            z-index:10;
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:20px;
            padding:14px 28px;
            background:rgba(255,255,255,.86);
            border-bottom:1px solid rgba(190,206,224,.75);
            box-shadow:0 10px 35px rgba(37,72,112,.06);
            backdrop-filter:blur(18px);
        }
        .not-found-brand{display:inline-flex;align-items:center;gap:12px;text-decoration:none}
        .not-found-brand img{
            width:44px;
            height:44px;
            object-fit:contain;
            padding:5px;
            border:1px solid #e1eaf4;
            border-radius:14px;
            background:#fff;
            box-shadow:0 8px 20px rgba(30,78,126,.10);
        }
        .not-found-brand strong,.not-found-brand small{display:block}
        .not-found-brand strong{color:#163a67;font-size:1rem;letter-spacing:.08em}
        .not-found-brand small{margin-top:2px;color:#71849a;font-size:.78rem}
        .not-found-content{
            position:relative;
            width:min(100% - 32px,860px);
            margin:auto;
            padding:42px 0;
            text-align:center;
        }
        .not-found-card{
            position:relative;
            overflow:hidden;
            min-height:540px;
            display:flex;
            flex-direction:column;
            align-items:center;
            justify-content:center;
            padding:clamp(32px,6vw,64px);
            border:1px solid rgba(185,204,226,.72);
            border-radius:32px;
            background:rgba(255,255,255,.82);
            box-shadow:0 30px 80px rgba(31,68,111,.14);
            backdrop-filter:blur(18px);
        }
        .not-found-card:before{
            position:absolute;
            top:-180px;
            right:-150px;
            width:400px;
            height:400px;
            border-radius:50%;
            background:radial-gradient(circle,rgba(47,128,237,.18),transparent 68%);
            content:"";
            pointer-events:none;
        }
        .not-found-card:after{
            position:absolute;
            bottom:-190px;
            left:-140px;
            width:360px;
            height:360px;
            border-radius:50%;
            background:radial-gradient(circle,rgba(13,139,131,.12),transparent 68%);
            content:"";
            pointer-events:none;
        }
        .not-found-orbit{
            position:relative;
            z-index:1;
            width:150px;
            height:150px;
            margin-bottom:4px;
        }
        .orbit-ring{
            position:absolute;
            inset:12px;
            border:1px solid #bcd3ec;
            border-radius:50%;
            animation:orbit-pulse 3s ease-in-out infinite;
        }
        .orbit-ring:before,.orbit-ring:after{
            position:absolute;
            width:9px;
            height:9px;
            border-radius:50%;
            background:#1764bd;
            box-shadow:0 0 0 5px rgba(23,100,189,.08);
            content:"";
        }
        .orbit-ring:before{top:9px;right:16px}
        .orbit-ring:after{bottom:14px;left:10px;background:#0d8b83}
        .not-found-icon{
            position:absolute;
            inset:35px;
            display:grid;
            place-items:center;
            border:1px solid #d3e3f5;
            border-radius:28px;
            background:linear-gradient(145deg,#fff,#edf5ff);
            color:#1764bd;
            box-shadow:0 14px 30px rgba(32,91,151,.12);
        }
        .not-found-icon svg{width:48px;height:48px}
        .not-found-code{
            position:relative;
            z-index:1;
            margin:-8px 0 6px;
            color:#1764bd;
            font-size:clamp(5.5rem,16vw,8.5rem);
            font-weight:800;
            letter-spacing:-.09em;
            line-height:.82;
            text-shadow:0 12px 30px rgba(23,100,189,.12);
        }
        .not-found-card h1{
            position:relative;
            z-index:1;
            margin:18px 0 10px;
            color:#163a67;
            font-size:clamp(1.65rem,4vw,2.35rem);
        }
        .not-found-card p{
            position:relative;
            z-index:1;
            max-width:520px;
            margin:0 auto;
            color:#667b91;
            line-height:1.75;
        }
        .not-found-actions{position:relative;z-index:1;display:flex;justify-content:center;flex-wrap:wrap;gap:12px;margin-top:28px}
        .not-found-actions .button{
            display:inline-flex;
            align-items:center;
            justify-content:center;
            min-height:48px;
            padding:12px 20px;
            border-radius:13px;
            font-weight:800;
            text-decoration:none;
        }
        .not-found-actions .button-primary{box-shadow:0 12px 24px rgba(23,100,189,.20)}
        .not-found-secondary{border:1px solid #ccdbea;background:#fff;color:#315473}
        .not-found-secondary:hover{border-color:#9fbad7;background:#f4f8fd}
        .not-found-footer{position:relative;z-index:2;padding:16px 20px 22px;color:#7e91a4;font-size:13px;text-align:center}
        @keyframes orbit-pulse{0%,100%{transform:rotate(0deg) scale(1)}50%{transform:rotate(8deg) scale(1.035)}}
        @media(max-width:600px){
            .not-found-page .topbar{padding:10px 16px}
            .not-found-brand img{width:40px;height:40px}
            .not-found-brand strong{font-size:.84rem}
            .not-found-brand small{font-size:.68rem}
            .not-found-content{width:min(100% - 24px,860px);padding:24px 0}
            .not-found-card{min-height:500px;border-radius:22px;padding:28px 20px}
            .not-found-orbit{width:130px;height:130px}
            .not-found-icon{inset:30px}
        }
        @media(prefers-reduced-motion:reduce){.orbit-ring{animation:none}}
        .not-found-page{
            position:relative;
            min-height:100vh;
            overflow-x:hidden;
            color:#e8f3ff;
            background:
                radial-gradient(ellipse at 82% 18%,rgba(24,111,190,.25),transparent 35rem),
                radial-gradient(ellipse at 10% 88%,rgba(13,139,131,.2),transparent 32rem),
                linear-gradient(145deg,#071525 0%,#0a1f37 55%,#08172a 100%);
        }
        .not-found-page:before{
            inset:0;
            z-index:0;
            opacity:.25;
            background-image:
                linear-gradient(rgba(141,190,236,.08) 1px,transparent 1px),
                linear-gradient(90deg,rgba(141,190,236,.08) 1px,transparent 1px);
            background-size:54px 54px;
            mask-image:linear-gradient(135deg,#000,transparent 78%);
        }
        .not-found-page .topbar{
            min-height:76px;
            padding:12px clamp(20px,5vw,72px);
            background:rgba(5,18,33,.72);
            border-bottom:1px solid rgba(152,190,227,.14);
            box-shadow:none;
        }
        .not-found-brand img{
            border-color:rgba(177,208,239,.25);
            border-radius:15px;
            background:#f7fbff;
            box-shadow:0 8px 26px rgba(0,0,0,.24);
        }
        .not-found-brand strong{color:#f1f7ff}
        .not-found-brand small{color:#91abc5}
        .not-found-content{
            z-index:1;
            width:min(calc(100% - 48px),1180px);
            padding:clamp(28px,6vh,72px) 0;
        }
        .not-found-card{
            min-height:570px;
            display:grid;
            grid-template-columns:minmax(0,1fr) minmax(320px,.92fr);
            align-items:center;
            gap:clamp(30px,6vw,76px);
            padding:clamp(32px,6vw,76px);
            border:1px solid rgba(151,192,232,.2);
            border-radius:30px;
            background:linear-gradient(135deg,rgba(14,39,66,.94),rgba(8,25,45,.96));
            box-shadow:0 38px 110px rgba(0,0,0,.38),inset 0 1px rgba(255,255,255,.05);
            text-align:left;
            backdrop-filter:blur(20px);
        }
        .not-found-card:before{
            top:-250px;
            right:-140px;
            background:radial-gradient(circle,rgba(35,137,231,.2),transparent 68%);
        }
        .not-found-card:after{
            bottom:-260px;
            left:-170px;
            background:radial-gradient(circle,rgba(13,139,131,.14),transparent 68%);
        }
        .not-found-copy{position:relative;z-index:1}
        .not-found-eyebrow{
            display:inline-flex;
            align-items:center;
            gap:10px;
            margin:0 0 24px;
            color:#80c8ff;
            font:600 11px 'DM Mono',monospace;
            letter-spacing:.16em;
        }
        .not-found-eyebrow:before{
            width:8px;
            height:8px;
            border-radius:50%;
            background:#5be0cb;
            box-shadow:0 0 16px rgba(91,224,203,.8);
            content:"";
        }
        .not-found-copy h1{
            margin:0 0 18px;
            color:#f2f7ff;
            font-size:clamp(2.2rem,5vw,4.2rem);
            font-weight:700;
            letter-spacing:-.06em;
            line-height:1.04;
        }
        .not-found-copy h1 em{color:#62d9ce;font-style:normal}
        .not-found-copy > p{
            max-width:440px;
            margin:0;
            color:#a5bad1;
            font-size:clamp(15px,1.4vw,18px);
            line-height:1.8;
        }
        .not-found-actions{justify-content:flex-start;margin-top:30px}
        .not-found-actions .button-primary{
            gap:18px;
            border:1px solid rgba(151,222,255,.32);
            background:linear-gradient(120deg,#1d78c7,#1458a3);
            box-shadow:0 14px 32px rgba(15,94,164,.3);
        }
        .not-found-actions .button-primary:hover{background:linear-gradient(120deg,#258bdc,#1767b8)}
        .not-found-actions .button-primary span{font-size:20px;line-height:1}
        .not-found-note{
            display:block;
            margin-top:24px;
            color:#718da9;
            font:11px 'DM Mono',monospace;
            letter-spacing:.05em;
        }
        .not-found-art{
            position:relative;
            z-index:1;
            min-height:410px;
            overflow:hidden;
            border:1px solid rgba(133,187,236,.2);
            border-radius:26px;
            background:
                radial-gradient(circle at 50% 46%,rgba(23,103,170,.28),transparent 48%),
                linear-gradient(145deg,rgba(12,40,69,.9),rgba(6,23,42,.94));
            box-shadow:inset 0 1px rgba(255,255,255,.05),0 25px 55px rgba(0,0,0,.18);
        }
        .not-found-art:before{
            position:absolute;
            inset:0;
            background-image:
                linear-gradient(rgba(149,194,233,.06) 1px,transparent 1px),
                linear-gradient(90deg,rgba(149,194,233,.06) 1px,transparent 1px);
            background-size:34px 34px;
            content:"";
            mask-image:radial-gradient(ellipse at center,#000 20%,transparent 82%);
        }
        .art-status{
            position:absolute;
            top:22px;
            left:23px;
            display:flex;
            align-items:center;
            gap:9px;
            color:#93b4d2;
            font:500 10px 'DM Mono',monospace;
            letter-spacing:.12em;
        }
        .art-status span{width:7px;height:7px;border-radius:50%;background:#ff8c79;box-shadow:0 0 12px rgba(255,140,121,.7)}
        .art-404{
            position:absolute;
            top:48%;
            left:50%;
            color:rgba(187,221,251,.1);
            font-size:clamp(9rem,18vw,15rem);
            font-weight:800;
            letter-spacing:-.1em;
            line-height:.8;
            transform:translate(-55%,-50%);
            user-select:none;
        }
        .art-orbit{
            position:absolute;
            top:48%;
            left:50%;
            width:min(70%,290px);
            aspect-ratio:1;
            border:1px solid rgba(91,185,231,.35);
            border-radius:50%;
            transform:translate(-50%,-50%) rotate(-24deg) scaleY(.72);
            animation:route-orbit 16s linear infinite;
        }
        .art-orbit:before,.art-orbit:after{
            position:absolute;
            border:1px solid rgba(91,185,231,.18);
            border-radius:50%;
            content:"";
        }
        .art-orbit:before{inset:18px -20px}
        .art-orbit:after{inset:38px -40px}
        .art-route{
            position:absolute;
            right:20px;
            bottom:82px;
            left:20px;
            display:flex;
            align-items:center;
            gap:10px;
            padding:12px 14px;
            border:1px solid rgba(133,187,236,.17);
            border-radius:12px;
            background:rgba(5,20,37,.72);
            color:#9cb7d1;
            font:10px 'DM Mono',monospace;
            letter-spacing:.08em;
        }
        .art-route:after{flex:1;height:1px;background:repeating-linear-gradient(90deg,rgba(91,185,231,.65) 0 4px,transparent 4px 8px);content:""}
        .art-route span{width:7px;height:7px;border:1px solid #61d9ce;border-radius:50%;box-shadow:0 0 10px rgba(97,217,206,.65)}
        .art-coordinate{
            position:absolute;
            right:22px;
            bottom:25px;
            color:#6484a3;
            font:10px 'DM Mono',monospace;
            letter-spacing:.1em;
        }
        .art-status-card{
            position:absolute;
            right:24px;
            bottom:130px;
            display:grid;
            gap:5px;
            min-width:118px;
            padding:12px 14px;
            border:1px solid rgba(255,150,129,.25);
            border-radius:12px;
            background:rgba(29,40,58,.88);
            box-shadow:0 12px 28px rgba(0,0,0,.2);
        }
        .art-status-card small{color:#8ca5be;font:9px 'DM Mono',monospace;letter-spacing:.1em}
        .art-status-card strong{color:#ff9d8b;font-size:13px;letter-spacing:.1em}
        .art-status-card i{position:absolute;top:14px;right:13px;width:6px;height:6px;border-radius:50%;background:#ff8c79;box-shadow:0 0 10px rgba(255,140,121,.7)}
        .not-found-footer{color:#7891aa}
        @keyframes route-orbit{to{transform:translate(-50%,-50%) rotate(336deg) scaleY(.72)}}
        @media(max-width:800px){
            .not-found-card{min-height:0;grid-template-columns:1fr;gap:34px}
            .not-found-copy{padding:10px 0}
            .not-found-art{min-height:350px}
        }
        @media(max-width:600px){
            .not-found-page .topbar{padding:10px 16px}
            .not-found-content{width:min(calc(100% - 24px),860px);padding:24px 0}
            .not-found-card{gap:26px;padding:26px 20px;border-radius:22px}
            .not-found-eyebrow{margin-bottom:18px}
            .not-found-art{min-height:300px;border-radius:20px}
            .art-status-card{right:14px;bottom:115px}
            .art-route{right:12px;bottom:70px;left:12px;font-size:9px}
            .art-coordinate{right:14px;bottom:20px}
            .not-found-actions .button{width:100%}
        }
        @media(prefers-reduced-motion:reduce){.art-orbit{animation:none}}
    </style>
</head>
<body class="site-shell user-portal not-found-page">
    <header class="topbar">
        <a class="not-found-brand" href="index.php">
            <img src="<?= $assetPath ?>img/logo_bakesbangpol_2026.png" alt="Logo Bakesbangpol">
            <span><strong>BAKESBANGPOL</strong><small>Layanan Pencatatan TKA</small></span>
        </a>
    </header>
    <main class="not-found-content">
        <section class="not-found-card" aria-labelledby="not-found-title">
            <div class="not-found-copy">
                <p class="not-found-eyebrow">ERROR 404</p>
                <h1 id="not-found-title">Halaman ini<br><em>tidak ditemukan.</em></h1>
                <p>Sepertinya alamat yang Anda tuju berada di luar jalur layanan. Periksa kembali alamatnya atau kembali ke portal untuk melanjutkan.</p>
                <div class="not-found-actions">
                    <a class="button button-primary" href="index.php">Kembali ke Portal <span aria-hidden="true">→</span></a>
                </div>
                <small class="not-found-note">HTTP 404 · HALAMAN TIDAK TERSEDIA</small>
            </div>
            <div class="not-found-art" aria-hidden="true">
                <div class="art-status"><span></span> ERROR NOT FOUND</div>
                <div class="art-404">404</div>
                <div class="art-orbit"></div>
                <div class="art-status-card"><small>404 ERROR</small><strong>NOT FOUND</strong><i></i></div>
                <div class="art-route"><span></span> HALAMAN TIDAK DITEMUKAN</div>
                <div class="art-coordinate">LAT 404.00 · DEST NULL</div>
            </div>
        </section>
    </main>
    <footer class="not-found-footer">&copy; 2026 IndonesianRoot - Made with ❤️</footer>
</body>
</html>
