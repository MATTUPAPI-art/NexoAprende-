<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    @include('partials.color-mode')
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Lúmina: plataforma de apoyo educativo para niños, acompañada por sus familias y profesionales. Atención, memoria y lectura en un entorno seguro.">
    <title>Lúmina | Apoyo educativo con amor</title>

    <style>
        :root {
            --pine:         #176B5B;
            --pine-dark:    #105446;
            --pine-light:   #e6f4ef;
            --forest:       #172522;
            --forest-mid:   #1d3330;
            --cream:        #F7F6F0;
            --cream-dark:   #EDE8DC;
            --amber:        #D99A45;
            --amber-soft:   #FFF3D9;
            --ink:          #25342F;
            --muted:        #53635b;
            --muted-light:  #8fa296;
            --white:        #ffffff;
            --border:       #D7DED4;
            --border-soft:  #E8EDE5;
            --shadow-sm:    0 2px 8px rgba(23,37,34,.08);
            --shadow-md:    0 8px 28px rgba(23,37,34,.11);
            --shadow-lg:    0 20px 56px rgba(23,37,34,.15);
            --ease:         cubic-bezier(.25,.46,.45,.94);
            --spring:       cubic-bezier(.34,1.56,.64,1);
            --r-sm: 10px; --r-md: 16px; --r-lg: 24px; --r-xl: 36px;
        }

        *, *::before, *::after { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            margin: 0; background: var(--cream); color: var(--ink);
            font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        h1,h2,h3,h4 { margin-top: 0; }
        p { margin-top: 0; }
        a { color: inherit; text-decoration: none; }
        img { max-width: 100%; display: block; }
        [data-color-mode=dark] { color-scheme: dark; --white:#1d3330; --cream:#172522; --cream-dark:#202f2b; --ink:#f7f6f0; --muted:#c0cfc6; --border:#486057; --border-soft:#304940; }
        [data-color-mode=dark] .topbar { background:#172522ed; border-color:var(--border); }
        [data-color-mode=dark] :is(.section--white,.role-card,.act-card,.trust-card,.btn-nav-out,.btn-nav-logout,.btn-outline,footer) { background:var(--white); }
        [data-color-mode=dark] :is(.role-link,.s-eyebrow,.nav-user,.nav-link:hover,.btn-outline:hover,.btn-nav-out:hover,.btn-nav-logout:hover,.footer-links a:hover) { color:#a1dec9; }
        #explorar button:focus-visible { outline:3px solid var(--amber); outline-offset:3px; }
        #explorar button { padding:.45rem .8rem; border:1px solid var(--border); border-radius:var(--r-sm); color:var(--ink); background:var(--cream); cursor:pointer; }
        #explorar button:disabled { cursor:default; opacity:.6; }
        #explorar { scroll-margin-top: 82px; }

        /* SKIP */
        .skip-link {
            position: absolute; top: -100px; left: 16px; z-index: 9999;
            padding: 10px 16px; border-radius: 8px;
            background: var(--pine); color: white; font-weight: 700;
            transition: top .2s;
        }
        .skip-link:focus { top: 16px; }

        /* LAYOUT */
        .container { width: min(1120px, calc(100% - 32px)); margin: 0 auto; }

        /* ───── TOPBAR ───── */
        .topbar {
            position: sticky; top: 0; z-index: 100;
            border-bottom: 1px solid rgba(215,222,212,.85);
            background: rgba(247,246,240,.92);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
        }

        .nav-wrap {
            display: flex; align-items: center; justify-content: space-between;
            gap: 24px; min-height: 70px;
        }

        .brand {
            display: inline-flex; align-items: center; gap: 10px;
            font-size: 1.2rem; font-weight: 800; letter-spacing: -.04em;
            color: var(--ink); text-decoration: none; flex-shrink: 0;
        }
        .brand-mark {
            width: 36px; height: 36px; border-radius: 11px;
            background: var(--pine); display: grid; place-items: center; color: white;
            transition: transform .2s var(--spring);
        }
        .brand:hover .brand-mark { transform: rotate(-6deg) scale(1.1); }

        .nav-links {
            display: flex; align-items: center; gap: 2px; flex: 1; justify-content: center;
        }
        .nav-link {
            padding: 8px 13px; border-radius: 9px;
            color: var(--muted); font-size: .9rem; font-weight: 600;
            transition: all .18s var(--ease);
        }
        .nav-link:hover { color: var(--pine-dark); background: rgba(23,107,91,.09); }

        .nav-actions { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }

        .btn-nav-out {
            padding: 9px 15px; border-radius: 9px;
            border: 1px solid var(--border); background: white;
            color: var(--ink); font-weight: 600; font-size: .88rem;
            transition: all .18s var(--ease);
        }
        .btn-nav-out:hover { border-color: var(--pine); color: var(--pine-dark); }

        .btn-nav-cta {
            padding: 10px 18px; border-radius: 10px;
            background: var(--pine); color: white; font-weight: 700; font-size: .9rem;
            transition: all .18s var(--ease); display: inline-flex; align-items: center; gap: 6px;
        }
        .btn-nav-cta:hover { background: var(--pine-dark); transform: translateY(-1px); }

        .nav-user { font-size: .88rem; font-weight: 700; color: var(--pine-dark); padding: 8px 12px; }

        .nav-logout-form { margin: 0; }
        .btn-nav-logout {
            padding: 9px 13px; border-radius: 9px; border: 1px solid var(--border);
            background: white; color: var(--muted); font-weight: 600; font-size: .88rem;
            cursor: pointer; font-family: inherit; transition: all .18s;
        }
        .btn-nav-logout:hover { border-color: var(--pine); color: var(--pine-dark); }

        /* ───── HERO ───── */
        .hero {
            position: relative; overflow: hidden;
            background: linear-gradient(145deg, var(--forest) 0%, var(--forest-mid) 55%, #0d2420 100%);
            color: white; padding: 100px 0 110px;
        }
        .hero::after {
            content: ''; position: absolute; bottom: -1px; left: 0; right: 0;
            height: 72px;
            background: linear-gradient(to bottom, transparent, var(--cream));
        }

        /* Animated orbs */
        .hero-bg { position: absolute; inset: 0; overflow: hidden; pointer-events: none; }
        .orb {
            position: absolute; border-radius: 50%; filter: blur(72px); opacity: .28;
            will-change: transform;
        }
        .orb-a { width: 420px; height: 420px; background: #176B5B; top: -100px; right: -60px; animation: orb-drift-a 14s ease-in-out infinite; }
        .orb-b { width: 280px; height: 280px; background: #2a9478; bottom: -40px; left: 12%; animation: orb-drift-b 18s ease-in-out infinite; }
        .orb-c { width: 220px; height: 220px; background: #D99A45; top: 35%; left: -60px; opacity: .18; animation: orb-drift-c 11s ease-in-out infinite; }
        .orb-d { width: 160px; height: 160px; background: #7de0c3; bottom: 15%; right: 30%; opacity: .15; animation: orb-drift-b 9s ease-in-out infinite reverse; }

        @keyframes orb-drift-a { 0%,100% { transform: translate(0,0) scale(1); } 33% { transform: translate(-30px,22px) scale(1.06); } 66% { transform: translate(18px,-14px) scale(.96); } }
        @keyframes orb-drift-b { 0%,100% { transform: translate(0,0); } 50% { transform: translate(28px,-22px); } }
        @keyframes orb-drift-c { 0%,100% { transform: translate(0,0) scale(1); } 50% { transform: translate(22px,32px) scale(1.1); } }

        /* Particles */
        .hero-particles { position: absolute; inset: 0; pointer-events: none; }
        .particle {
            position: absolute; width: 5px; height: 5px; border-radius: 50%;
            background: rgba(255,255,255,.12);
            animation: float-p 7s ease-in-out infinite;
        }
        @keyframes float-p { 0%,100% { transform: translateY(0) scale(1); opacity: .12; } 50% { transform: translateY(-22px) scale(1.4); opacity: .32; } }

        .hero-grid {
            position: relative; z-index: 2;
            display: grid; grid-template-columns: 1.1fr .9fr;
            gap: 56px; align-items: center;
        }

        .hero-eyebrow {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 6px 13px; border-radius: 999px;
            border: 1px solid rgba(217,154,69,.4);
            background: rgba(217,154,69,.1); color: #f5c76d;
            font-size: .73rem; font-weight: 800; letter-spacing: .07em; text-transform: uppercase;
            margin-bottom: 20px;
        }
        .eyebrow-dot {
            width: 7px; height: 7px; border-radius: 50%; background: var(--amber);
            animation: pulse-dot 2s ease-in-out infinite;
        }
        @keyframes pulse-dot { 0%,100% { opacity: 1; transform: scale(1); } 50% { opacity: .45; transform: scale(.75); } }

        .hero h1 {
            font-size: clamp(2.6rem,5.6vw,4.5rem); font-weight: 900;
            line-height: 1.03; letter-spacing: -.047em; margin-bottom: 22px; color: white;
        }
        .hero-accent { color: #7de0c3; }

        .hero-desc {
            color: rgba(255,255,255,.73); font-size: clamp(.98rem,1.7vw,1.13rem);
            line-height: 1.73; margin-bottom: 36px; max-width: 540px;
        }

        .hero-actions { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 38px; }

        .btn {
            display: inline-flex; align-items: center; gap: 8px;
            min-height: 50px; padding: 13px 22px; border-radius: 13px;
            font-weight: 750; font-size: .98rem; border: 2px solid transparent;
            cursor: pointer; transition: all .22s var(--ease);
        }
        .btn-green {
            background: var(--pine); color: white; border-color: var(--pine);
            box-shadow: 0 4px 22px rgba(23,107,91,.4);
        }
        .btn-green:hover { background: #19825f; transform: translateY(-2px); box-shadow: 0 8px 32px rgba(23,107,91,.52); }

        .btn-glass {
            background: rgba(255,255,255,.1); color: white;
            border-color: rgba(255,255,255,.24); backdrop-filter: blur(4px);
        }
        .btn-glass:hover { background: rgba(255,255,255,.18); transform: translateY(-2px); }

        .hero-trust {
            display: flex; align-items: center; gap: 10px;
            color: rgba(255,255,255,.52); font-size: .84rem;
        }
        .trust-check {
            width: 20px; height: 20px; border-radius: 50%; flex-shrink: 0;
            background: rgba(125,224,195,.18); display: grid; place-items: center;
            color: #7de0c3; font-size: .7rem;
        }

        /* ─ Preview card ─ */
        .hero-visual { position: relative; }

        .preview-card {
            position: relative; z-index: 2;
            background: rgba(255,255,255,.07);
            border: 1px solid rgba(255,255,255,.13); border-radius: 24px;
            padding: 24px; backdrop-filter: blur(18px); -webkit-backdrop-filter: blur(18px);
            box-shadow: 0 20px 64px rgba(0,0,0,.35);
            animation: card-float 7s ease-in-out infinite;
        }
        @keyframes card-float { 0%,100% { transform: translateY(0) rotate(.3deg); } 50% { transform: translateY(-13px) rotate(-.4deg); } }

        .preview-pill {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 5px 11px; border-radius: 999px;
            background: rgba(23,107,91,.3); border: 1px solid rgba(125,224,195,.3);
            color: #7de0c3; font-size: .71rem; font-weight: 800; letter-spacing: .05em; text-transform: uppercase;
            margin-bottom: 16px;
        }
        .preview-pill-dot { width: 6px; height: 6px; border-radius: 50%; background: #7de0c3; animation: pulse-dot 1.8s ease-in-out infinite; }

        .preview-title { font-size: 1.18rem; font-weight: 800; color: white; margin-bottom: 5px; }
        .preview-sub { font-size: .84rem; color: rgba(255,255,255,.62); margin-bottom: 18px; }

        .mem-grid { display: grid; grid-template-columns: repeat(4,1fr); gap: 8px; margin-bottom: 20px; }
        .mem-cell {
            aspect-ratio: 1; border-radius: 10px; display: grid; place-items: center;
            font-size: 1.45rem; cursor: default; transition: transform .25s var(--spring);
        }
        .mem-cell--hidden { background: rgba(23,107,91,.4); border: 1px solid rgba(125,224,195,.18); }
        .mem-cell--hidden::after { content: '?'; color: rgba(255,255,255,.35); font-size: 1.1rem; font-weight: 800; }
        .mem-cell--found { background: rgba(23,107,91,.58); border: 1px solid #7de0c3; }
        .mem-cell--found:hover { transform: scale(1.06); }

        .preview-stats { display: grid; grid-template-columns: repeat(3,1fr); gap: 8px; }
        .p-stat { padding: 10px 7px; border-radius: 10px; background: rgba(255,255,255,.07); text-align: center; }
        .p-stat-l { display: block; font-size: .67rem; color: rgba(255,255,255,.48); margin-bottom: 3px; }
        .p-stat-v { display: block; font-size: .98rem; font-weight: 800; color: white; }

        /* Floating badges */
        .float-badge {
            position: absolute; border-radius: 999px;
            display: flex; align-items: center; gap: 7px; padding: 8px 14px;
            font-size: .77rem; font-weight: 700; white-space: nowrap; color: white;
            backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,.14);
            background: rgba(255,255,255,.09); box-shadow: 0 8px 26px rgba(0,0,0,.22);
        }
        .fbadge-1 { top: -18px; right: -18px; animation: fbadge-a 5s ease-in-out infinite; }
        .fbadge-2 { bottom: 18px; left: -26px; animation: fbadge-b 7s ease-in-out infinite; }
        @keyframes fbadge-a { 0%,100% { transform: translateY(0) rotate(2deg); } 50% { transform: translateY(-9px) rotate(-1deg); } }
        @keyframes fbadge-b { 0%,100% { transform: translateY(0) rotate(-2deg); } 50% { transform: translateY(-7px) rotate(1deg); } }

        /* ───── SECTIONS ───── */
        .section { padding: 90px 0; }
        .section--white { background: white; }
        .section--cream { background: var(--cream); }
        .section--dark { background: var(--forest); color: white; }

        .s-eyebrow {
            display: inline-flex; align-items: center; gap: 7px;
            padding: 5px 12px; border-radius: 999px;
            background: rgba(23,107,91,.1); color: var(--pine-dark);
            font-size: .72rem; font-weight: 800; letter-spacing: .07em; text-transform: uppercase;
            margin-bottom: 13px;
        }
        .s-eyebrow--amber { background: rgba(217,154,69,.12); color: #7a4d0a; }

        .s-title {
            font-size: clamp(1.9rem,4vw,2.9rem); font-weight: 850;
            letter-spacing: -.036em; line-height: 1.08; margin-bottom: 13px;
        }
        .s-desc { max-width: 600px; color: var(--muted); font-size: 1.03rem; line-height: 1.72; }

        .s-header { margin-bottom: 52px; }
        .s-header--center { text-align: center; }
        .s-header--center .s-eyebrow { margin: 0 auto 13px; }
        .s-header--center .s-desc { margin: 0 auto; }

        /* ───── ROLES ───── */
        .roles-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 20px; }

        .role-card {
            padding: 30px; border-radius: var(--r-lg);
            border: 1px solid var(--border-soft); background: white;
            transition: all .25s var(--ease); position: relative; overflow: hidden;
        }
        .role-card::before {
            content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px;
            transform: scaleX(0); transform-origin: left;
            transition: transform .3s var(--ease);
        }
        .role-card--family::before { background: var(--pine); }
        .role-card--student::before { background: #3B82F6; }
        .role-card--pro::before { background: var(--amber); }

        .role-card:hover { transform: translateY(-5px); box-shadow: var(--shadow-md); }
        .role-card:hover::before { transform: scaleX(1); }

        .role-icon {
            width: 54px; height: 54px; border-radius: 15px;
            display: grid; place-items: center; font-size: 1.55rem; margin-bottom: 20px;
        }
        .role-icon--family { background: #e6f4ef; }
        .role-icon--student { background: #EFF6FF; }
        .role-icon--pro { background: #fff4e0; }

        .role-card h3 { font-size: 1.12rem; font-weight: 800; margin-bottom: 10px; }
        .role-card p { color: var(--muted); font-size: .91rem; line-height: 1.65; margin-bottom: 20px; }

        .role-link {
            display: inline-flex; align-items: center; gap: 6px;
            color: var(--pine-dark); font-weight: 700; font-size: .87rem;
            transition: gap .2s var(--ease);
        }
        .role-link:hover { gap: 11px; }

        /* ───── ACTIVITIES ───── */
        .acts-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 20px; }

        .act-card {
            padding: 28px; border-radius: var(--r-lg);
            border: 1px solid var(--border-soft); background: white;
            transition: all .25s var(--ease);
        }
        .act-card:hover { transform: translateY(-5px); box-shadow: var(--shadow-md); }

        .act-icon {
            width: 60px; height: 60px; border-radius: 18px;
            display: grid; place-items: center; font-size: 1.75rem; margin-bottom: 20px;
        }
        .act-icon--att { background: linear-gradient(135deg,#e0f2ed,#c5e8dc); }
        .act-icon--mem { background: linear-gradient(135deg,#fef3e2,#fce0ad); }
        .act-icon--read { background: linear-gradient(135deg,#EEF2FF,#DDE6FF); }

        .act-card h3 { font-size: 1.08rem; font-weight: 800; margin-bottom: 8px; }
        .act-card p { color: var(--muted); font-size: .9rem; line-height: 1.62; margin-bottom: 16px; }

        .tags { display: flex; flex-wrap: wrap; gap: 6px; }
        .tag {
            padding: 4px 10px; border-radius: 999px;
            background: var(--cream); color: var(--muted); font-size: .74rem; font-weight: 700;
        }
        .tag--green { background: #e6f4ef; color: var(--pine-dark); }

        /* ───── FOXY SECTION ───── */
        .foxy-wrap {
            padding: 100px 0; overflow: hidden;
            background: linear-gradient(140deg, var(--forest) 0%, var(--forest-mid) 100%);
        }
        .foxy-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 72px; align-items: center; }

        .foxy-visual { position: relative; display: flex; justify-content: center; align-items: center; }
        .foxy-aura {
            position: absolute; inset: -40px; border-radius: 50%;
            background: radial-gradient(circle,rgba(217,154,69,.1),transparent 65%);
            animation: aura-p 3.5s ease-in-out infinite;
        }
        @keyframes aura-p { 0%,100% { opacity: .5; transform: scale(1); } 50% { opacity: 1; transform: scale(1.1); } }

        .foxy-char {
            position: relative; z-index: 2;
            animation: foxy-sway 5s ease-in-out infinite;
        }
        @keyframes foxy-sway { 0%,100% { transform: translateY(0) rotate(-2deg); } 50% { transform: translateY(-18px) rotate(2deg); } }

        .foxy-glow {
            width: 230px; height: 230px; border-radius: 50%;
            background: radial-gradient(circle,rgba(217,154,69,.13),transparent 70%);
            display: grid; place-items: center; padding: 20px;
        }

        .foxy-content { color: white; }

        .foxy-eyebrow {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 6px 13px; border-radius: 999px;
            border: 1px solid rgba(217,154,69,.4);
            background: rgba(217,154,69,.12); color: #f5c76d;
            font-size: .73rem; font-weight: 800; letter-spacing: .07em; text-transform: uppercase;
            margin-bottom: 18px;
        }

        .foxy-title {
            font-size: clamp(2rem,4vw,3rem); font-weight: 850; letter-spacing: -.04em;
            line-height: 1.08; margin-bottom: 18px;
        }
        .foxy-desc { color: rgba(255,255,255,.7); font-size: 1.03rem; line-height: 1.73; margin-bottom: 28px; }

        .foxy-feats { display: grid; gap: 12px; }
        .foxy-feat {
            display: flex; align-items: flex-start; gap: 12px;
            padding: 14px 16px; border-radius: 13px;
            border: 1px solid rgba(255,255,255,.08); background: rgba(255,255,255,.05);
        }
        .foxy-feat-ico {
            width: 36px; height: 36px; border-radius: 10px; flex-shrink: 0;
            background: rgba(217,154,69,.15); display: grid; place-items: center; font-size: 1rem;
        }
        .foxy-feat-text strong { display: block; color: white; font-size: .9rem; margin-bottom: 2px; }
        .foxy-feat-text span { color: rgba(255,255,255,.54); font-size: .83rem; }

        /* ───── TRUST ───── */
        .trust-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 24px; }

        .trust-card {
            padding: 30px; border-radius: var(--r-lg); background: white;
            border: 1px solid var(--border-soft); text-align: center;
            transition: box-shadow .2s;
        }
        .trust-card:hover { box-shadow: var(--shadow-md); }

        .trust-ico {
            width: 64px; height: 64px; border-radius: 50%; background: #e6f4ef;
            display: grid; place-items: center; margin: 0 auto 18px; font-size: 1.55rem;
        }
        .trust-card h3 { font-size: 1rem; font-weight: 800; margin-bottom: 10px; }
        .trust-card p { color: var(--muted); font-size: .9rem; line-height: 1.65; margin: 0; }

        /* ───── PRO CTA ───── */
        .pro-cta {
            padding: clamp(36px,5vw,64px) clamp(32px,5vw,56px);
            border-radius: var(--r-xl);
            background: linear-gradient(135deg, var(--pine) 0%, #1d8a74 100%);
            color: white; display: grid; grid-template-columns: 1fr auto;
            gap: 40px; align-items: center;
            box-shadow: 0 20px 64px rgba(23,107,91,.32);
        }
        .pro-cta h2 {
            font-size: clamp(1.6rem,3vw,2.4rem); font-weight: 850;
            letter-spacing: -.03em; margin-bottom: 10px;
        }
        .pro-cta p { color: rgba(255,255,255,.76); font-size: .98rem; line-height: 1.65; margin: 0; }

        .btn-pro {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 14px 24px; border-radius: 13px; white-space: nowrap; flex-shrink: 0;
            background: white; color: var(--pine-dark); font-weight: 750; font-size: .95rem;
            transition: all .2s var(--ease);
        }
        .btn-pro:hover { transform: translateY(-2px); box-shadow: 0 8px 26px rgba(0,0,0,.18); }

        /* ───── FINAL CTA ───── */
        .final-cta { padding: 100px 0; text-align: center; }
        .final-cta h2 {
            font-size: clamp(2rem,4vw,3.2rem); font-weight: 850;
            letter-spacing: -.04em; margin-bottom: 16px;
        }
        .final-cta p { max-width: 560px; margin: 0 auto 36px; color: var(--muted); font-size: 1.03rem; line-height: 1.7; }
        .final-cta-actions { display: flex; justify-content: center; gap: 14px; flex-wrap: wrap; }

        .btn-solid {
            display: inline-flex; align-items: center; padding: 14px 26px; border-radius: 13px;
            background: var(--pine); color: white; font-weight: 750; font-size: 1rem;
            transition: all .2s var(--ease);
            box-shadow: 0 4px 18px rgba(23,107,91,.32);
        }
        .btn-solid:hover { background: var(--pine-dark); transform: translateY(-2px); box-shadow: 0 8px 28px rgba(23,107,91,.44); }

        .btn-outline {
            display: inline-flex; align-items: center; padding: 14px 26px; border-radius: 13px;
            border: 2px solid var(--border); background: white; color: var(--ink);
            font-weight: 700; font-size: 1rem; transition: all .2s var(--ease);
        }
        .btn-outline:hover { border-color: var(--pine); color: var(--pine-dark); transform: translateY(-2px); }

        /* ───── FOOTER ───── */
        footer { border-top: 1px solid var(--border); background: white; padding: 32px 0; }
        .footer-inner { display: flex; align-items: center; justify-content: space-between; gap: 20px; flex-wrap: wrap; }
        .footer-brand { display: flex; align-items: center; gap: 10px; font-weight: 800; color: var(--ink); letter-spacing: -.03em; }
        .footer-mark {
            width: 30px; height: 30px; border-radius: 9px;
            background: var(--pine); display: grid; place-items: center; color: white; font-size: .75rem;
        }
        .footer-links { display: flex; flex-wrap: wrap; gap: 12px 20px; }
        .footer-links a { color: var(--muted); font-size: .88rem; transition: color .15s; }
        .footer-links a:hover { color: var(--pine-dark); }
        .footer-copy { color: var(--muted); font-size: .83rem; }

        /* ───── RESPONSIVE ───── */
        @media (max-width: 1000px) {
            .hero-grid { grid-template-columns: 1fr; gap: 50px; }
            .hero { padding: 72px 0 90px; }
            .foxy-grid { grid-template-columns: 1fr; gap: 50px; }
            .foxy-visual { order: -1; }
        }
        @media (max-width: 860px) {
            .roles-grid, .acts-grid, .trust-grid { grid-template-columns: 1fr; }
            .pro-cta { grid-template-columns: 1fr; }
        }
        @media (max-width: 680px) {
            .nav-links { display: none; }
            .section { padding: 60px 0; }
            .foxy-wrap { padding: 70px 0; }
        }
        @media (max-width: 480px) {
            .nav-wrap { gap: .65rem; }
            .nav-actions { gap: .4rem; }
            .nav-actions .btn-nav-out { padding-inline: .55rem; }
            .nav-actions .btn-nav-cta, .nav-actions .nav-user, .nav-actions .nav-logout-form { display: none; }
            .hero-actions, .final-cta-actions { flex-direction: column; align-items: stretch; }
            .btn, .btn-solid, .btn-outline { width: 100%; justify-content: center; }
            .hero { padding: 56px 0 80px; }
        }

        /* ───── FOCUS ───── */
        a:focus-visible, button:focus-visible {
            outline: 3px solid var(--pine); outline-offset: 3px; border-radius: 6px;
        }

        /* ───── REDUCED MOTION ───── */
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            *, *::before, *::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; }
        }

        /* ───── SCROLL FADE IN ───── */
        .reveal { opacity: 0; transform: translateY(24px); transition: opacity .6s var(--ease), transform .6s var(--ease); }
        .reveal.in-view { opacity: 1; transform: none; }
        .reveal-delay-1 { transition-delay: .1s; }
        .reveal-delay-2 { transition-delay: .2s; }
        .reveal-delay-3 { transition-delay: .3s; }

        /* ───── HAMBURGER ───── */
        .nav-hamburger {
            display: none; flex-direction: column; gap: 4px;
            padding: .4rem; border: 1px solid var(--border); border-radius: 9px;
            background: none; cursor: pointer; color: var(--muted);
            transition: all .18s; flex-shrink: 0;
        }
        .nav-hamburger span { display: block; width: 20px; height: 2px; background: currentColor; border-radius: 2px; transition: transform .2s, opacity .2s; }
        .nav-hamburger[aria-expanded="true"] span:nth-child(1) { transform: rotate(45deg) translate(4px,4px); }
        .nav-hamburger[aria-expanded="true"] span:nth-child(2) { opacity: 0; }
        .nav-hamburger[aria-expanded="true"] span:nth-child(3) { transform: rotate(-45deg) translate(4px,-4px); }
        .nav-hamburger:hover { border-color: var(--pine); color: var(--pine-dark); }
        @media (max-width: 900px) {
            .nav-hamburger { display: flex; }
            .nav-links { display: none !important; }
        }
        .nav-mobile-panel {
            display: none; position: fixed; top: 70px; left: 0; right: 0;
            background: rgba(247,246,240,.96); backdrop-filter: blur(18px); -webkit-backdrop-filter: blur(18px);
            border-bottom: 1px solid var(--border); padding: .75rem 1rem 1rem;
            flex-direction: column; gap: .2rem; z-index: 90;
            box-shadow: 0 8px 32px rgba(23,37,34,.12);
            animation: nav-drop .2s var(--ease);
        }
        .nav-mobile-panel.is-open { display: flex; }
        @keyframes nav-drop { from { opacity: 0; transform: translateY(-8px); } to { opacity: 1; transform: none; } }
        .nav-mobile-panel a {
            display: block; padding: .65rem .9rem; border-radius: 10px;
            color: var(--muted); font-weight: 600; font-size: .95rem;
            transition: background .15s, color .15s; text-decoration: none;
        }
        .nav-mobile-panel a:hover, .nav-mobile-panel a:focus-visible { background: rgba(23,107,91,.09); color: var(--pine-dark); }
        [data-color-mode=dark] .nav-mobile-panel { background: rgba(23,37,34,.96); border-color: var(--border); }
        [data-color-mode=dark] .nav-mobile-panel a { color: var(--muted); }
        [data-color-mode=dark] .nav-mobile-panel a:hover { background: rgba(125,224,195,.1); color: #a1dec9; }

        /* ───── THEME BUTTON ───── */
        .theme-btn {
            display: grid; place-items: center; width: 36px; height: 36px;
            border-radius: 9px; border: 1px solid var(--border); background: none;
            cursor: pointer; font-size: .9rem; color: var(--muted); flex-shrink: 0;
            transition: all .18s; line-height: 1;
        }
        .theme-btn:hover { border-color: var(--pine); color: var(--pine-dark); background: rgba(23,107,91,.07); }
        .theme-btn:focus-visible { outline: 3px solid var(--pine); outline-offset: 2px; }
        [data-color-mode=dark] .theme-btn { border-color: var(--border); color: var(--muted); background: none; }
        [data-color-mode=dark] .theme-btn:hover { color: #a1dec9; background: rgba(125,224,195,.1); }

        /* ───── HERO VIDEO ───── */
        .hero-video {
            position: absolute; inset: 0; width: 100%; height: 100%;
            object-fit: cover; opacity: .22; z-index: 0; pointer-events: none; mix-blend-mode: screen;
        }
        .hero-pause-btn {
            position: absolute; bottom: 90px; right: 1.5rem; z-index: 5;
            width: 32px; height: 32px; border-radius: 50%;
            background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.2);
            color: rgba(255,255,255,.65); cursor: pointer; display: grid;
            place-items: center; font-size: .82rem; font-family: inherit;
            line-height: 1; transition: background .15s;
        }
        .hero-pause-btn:hover { background: rgba(255,255,255,.22); color: white; }
        .hero-pause-btn:focus-visible { outline: 2px solid var(--amber); outline-offset: 2px; }
        .hero-pause-btn[hidden] { display: none; }
        @media (prefers-reduced-motion: reduce) { .hero-video, .hero-pause-btn { display: none; } }

        /* ───── FOXY REAL ILLUSTRATION ───── */
        .foxy-real-img {
            max-height: 300px; width: auto;
            filter: drop-shadow(0 20px 40px rgba(23,37,34,.5));
            animation: foxy-sway 5s ease-in-out infinite;
        }
        @media (max-width: 680px) { .foxy-real-img { max-height: 200px; } }
        @media (prefers-reduced-motion: reduce) { .foxy-real-img { animation: none; } }
    </style>
</head>

<body>
<a class="skip-link" href="#contenido">Saltar al contenido principal</a>

<!-- ══════════ TOPBAR ══════════ -->
<header class="topbar">
    <div class="container">
        <div class="nav-wrap">
            @php $luminaLogo = \App\Services\LuminaAssets::path('lumina-logo', 'full'); @endphp
            <a class="brand" href="{{ route('inicio') }}">
                <span class="brand-mark" aria-hidden="true">
                    @if($luminaLogo)
                        <img src="{{ asset($luminaLogo) }}" alt="" width="28" height="28" style="width:100%;height:100%;object-fit:contain;border-radius:4px;display:block">
                    @else
                        <svg width="18" height="18" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                            <circle cx="9" cy="5" r="3" fill="white" opacity=".95"/>
                            <path d="M3 14c0-3.3 2.7-6 6-6s6 2.7 6 6" stroke="white" stroke-width="1.8" stroke-linecap="round" fill="none" opacity=".8"/>
                        </svg>
                    @endif
                </span>
                <span>Lúmina</span>
            </a>

            <nav class="nav-links" aria-label="Navegación principal">
                <a class="nav-link" href="#como-funciona">Cómo funciona</a>
                <a class="nav-link" href="#actividades">Actividades</a>
                <a class="nav-link" href="#foxy">Foxy</a>
                <a class="nav-link" href="#explorar">Explorar</a>
                <a class="nav-link" href="#profesionales">Profesionales</a>
            </nav>

            <div class="nav-actions">
                <button class="theme-btn" id="home-theme-btn" type="button"
                        title="Cambiar tema de color" aria-label="Cambiar tema de color">🌙</button>

                @guest
                    <a class="btn-nav-out" href="{{ route('login') }}">Iniciar sesión</a>
                    <a class="btn-nav-cta" href="{{ route('register') }}">
                        Crear cuenta
                        <svg width="14" height="14" viewBox="0 0 14 14" fill="none" aria-hidden="true"><path d="M5 3l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                    </a>
                @endguest

                @auth
                    <span class="nav-user">Hola, {{ auth()->user()->name }}</span>
                    <a class="btn-nav-cta" href="{{ route('dashboard') }}">Mi panel</a>
                    <form class="nav-logout-form" method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn-nav-logout" type="submit">Salir</button>
                    </form>
                @endauth

                <button class="nav-hamburger" id="nav-hamburger" type="button"
                        aria-expanded="false" aria-controls="nav-mobile-panel"
                        aria-label="Abrir menú de navegación">
                    <span></span><span></span><span></span>
                </button>
            </div>
        </div>
    </div>
    <nav class="nav-mobile-panel" id="nav-mobile-panel" aria-label="Menú de navegación móvil">
        <a href="#como-funciona">Cómo funciona</a>
        <a href="#actividades">Actividades</a>
        <a href="#foxy">Foxy</a>
        <a href="#explorar">Explorar</a>
        <a href="#profesionales">Profesionales</a>
        @guest
            <a href="{{ route('register') }}">Crear cuenta</a>
        @else
            <a href="{{ route('dashboard') }}">Mi panel</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn-nav-logout" type="submit">Salir</button>
            </form>
        @endguest
    </nav>
</header>

<main id="contenido">

<!-- ══════════ HERO ══════════ -->
<section class="hero" id="hero-section">
    <div class="hero-bg" aria-hidden="true">
        @php $heroVideoSrc = \App\Services\LuminaAssets::path('home-bg', 'video'); @endphp
        @if ($heroVideoSrc)
            <video class="hero-video" id="hero-bg-video" muted loop playsinline preload="metadata">
                <source src="{{ asset($heroVideoSrc) }}" type="video/mp4">
            </video>
        @endif
        <div class="orb orb-a"></div>
        <div class="orb orb-b"></div>
        <div class="orb orb-c"></div>
        <div class="orb orb-d"></div>
        <div class="hero-particles">
            <span class="particle" style="left:14%;top:22%;animation-delay:0s"></span>
            <span class="particle" style="left:26%;top:62%;animation-delay:1.3s"></span>
            <span class="particle" style="left:42%;top:35%;animation-delay:.7s"></span>
            <span class="particle" style="left:63%;top:72%;animation-delay:2.1s"></span>
            <span class="particle" style="left:78%;top:28%;animation-delay:.4s"></span>
            <span class="particle" style="left:52%;top:17%;animation-delay:1.7s"></span>
            <span class="particle" style="left:88%;top:55%;animation-delay:.9s"></span>
        </div>
    </div>

    @if ($heroVideoSrc ?? null)
    <button class="hero-pause-btn" id="hero-video-pause-btn" type="button"
            aria-label="Pausar video de fondo" title="Pausar">⏸</button>
    @endif

    <div class="container">
        <div class="hero-grid">
            <!-- Copy -->
            <div>
                <div class="hero-eyebrow">
                    <span class="eyebrow-dot" aria-hidden="true"></span>
                    Plataforma educativa activa
                </div>

                <h1>
                    Aprender juntos,<br>
                    <span class="hero-accent">crecer con confianza.</span>
                </h1>

                <p class="hero-desc">
                    Lúmina conecta niños, familias y profesionales en un entorno
                    de acompañamiento educativo personalizado, respetuoso y seguro.
                    Atención, memoria y lectura en un solo lugar.
                </p>

                <div class="hero-actions">
                    <a class="btn btn-green" href="{{ auth()->check() ? route('dashboard') : route('register') }}">
                        Comenzar gratis
                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M6 4l4 4-4 4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    </a>
                    <a class="btn btn-glass" href="#explorar">
                        Probar sin cuenta
                    </a>
                </div>

                <div class="hero-trust">
                    <span class="trust-check" aria-hidden="true">✓</span>
                    <span>Apoyo educativo, no diagnóstico. Tu privacidad siempre protegida.</span>
                </div>
            </div>

            <!-- Preview card -->
            <div class="hero-visual" aria-label="Vista previa: juego de memoria">
                <span class="float-badge fbadge-1">
                    <span aria-hidden="true">🧠</span> Memoria visual activa
                </span>

                <div class="preview-card">
                    <div class="preview-pill">
                        <span class="preview-pill-dot" aria-hidden="true"></span>
                        Juego de Memoria
                    </div>

                    <p class="preview-title">Encuentra las parejas</p>
                    <p class="preview-sub">Observa, recuerda y empareja. ¡Vas bien!</p>

                    <div class="mem-grid" aria-hidden="true">
                        <div class="mem-cell mem-cell--found">🦊</div>
                        <div class="mem-cell mem-cell--hidden"></div>
                        <div class="mem-cell mem-cell--found">🦊</div>
                        <div class="mem-cell mem-cell--hidden"></div>
                        <div class="mem-cell mem-cell--found">🐸</div>
                        <div class="mem-cell mem-cell--hidden"></div>
                        <div class="mem-cell mem-cell--found">🐸</div>
                        <div class="mem-cell mem-cell--hidden"></div>
                    </div>

                    <div class="preview-stats">
                        <div class="p-stat"><span class="p-stat-l">Parejas</span><span class="p-stat-v">4 / 8</span></div>
                        <div class="p-stat"><span class="p-stat-l">Intentos</span><span class="p-stat-v">7</span></div>
                        <div class="p-stat"><span class="p-stat-l">Tiempo</span><span class="p-stat-v">28 s</span></div>
                    </div>
                </div>

                <span class="float-badge fbadge-2">
                    <span aria-hidden="true">⭐</span> ¡Excelente ritmo!
                </span>
            </div>
        </div>
    </div>
</section>

<!-- ══════════ COMO FUNCIONA ══════════ -->
<section id="como-funciona" class="section section--white">
    <div class="container">
        <div class="s-header s-header--center reveal">
            <div class="s-eyebrow">Una plataforma, tres roles</div>
            <h2 class="s-title">Lúmina para cada persona</h2>
            <p class="s-desc">Cada participante tiene su propio espacio pensado para sus necesidades y responsabilidades específicas.</p>
        </div>

        <div class="roles-grid">
            <article class="role-card role-card--family reveal reveal-delay-1">
                <div class="role-icon role-icon--family" aria-hidden="true">🏠</div>
                <h3>Para tutores y familias</h3>
                <p>Administra perfiles infantiles, selecciona actividades y revisa el progreso descriptivo de cada niño. Todo sin jerga técnica.</p>
                <a class="role-link" href="{{ route('register') }}">
                    Crear cuenta familiar
                    <svg width="13" height="13" viewBox="0 0 13 13" fill="none" aria-hidden="true"><path d="M4.5 2.5l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                </a>
            </article>

            <article class="role-card role-card--student reveal reveal-delay-2">
                <div class="role-icon role-icon--student" aria-hidden="true">🌟</div>
                <h3>Para estudiantes</h3>
                <p>Tres experiencias según la edad: exploradores (5–8 años), aventureros (9–13) y desafíos personales (14–18). Con Foxy de guía.</p>
                <span class="role-link" role="text">
                    Acceso desde el perfil familiar
                    <svg width="13" height="13" viewBox="0 0 13 13" fill="none" aria-hidden="true"><path d="M4.5 2.5l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                </span>
            </article>

            <article class="role-card role-card--pro reveal reveal-delay-3">
                <div class="role-icon role-icon--pro" aria-hidden="true">📋</div>
                <h3>Para profesionales</h3>
                <p>Accede al progreso de familias que te autorizan, crea cuestionarios personalizados y acompaña el desarrollo educativo.</p>
                <a class="role-link" href="{{ route('professional.register') }}">
                    Registro profesional
                    <svg width="13" height="13" viewBox="0 0 13 13" fill="none" aria-hidden="true"><path d="M4.5 2.5l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
                </a>
            </article>
        </div>
    </div>
</section>

<!-- ══════════ ACTIVIDADES ══════════ -->
<section id="actividades" class="section section--cream">
    <div class="container">
        <div class="s-header reveal">
            <div class="s-eyebrow">Actividades incluidas</div>
            <h2 class="s-title">Tres áreas educativas, 150 niveles</h2>
            <p class="s-desc">Actividades diseñadas para acompañar el aprendizaje con retroalimentación inmediata, sin presión y respetando cada ritmo individual.</p>
        </div>

        <div class="acts-grid">
            <article class="act-card reveal reveal-delay-1">
                <div class="act-icon act-icon--att" aria-hidden="true">🎯</div>
                <h3>Atención visual</h3>
                <p>Ejercicios para identificar elementos en contextos visuales variados. Entrena la concentración de forma entretenida y progresiva.</p>
                <div class="tags">
                    <span class="tag tag--green">50 niveles</span>
                    <span class="tag">5–18 años</span>
                    <span class="tag">3 variantes por etapa</span>
                </div>
            </article>

            <article class="act-card reveal reveal-delay-2">
                <div class="act-icon act-icon--mem" aria-hidden="true">🧠</div>
                <h3>Memoria visual</h3>
                <p>Cartas por parejas con dificultad progresiva. Registra el tiempo, intentos y aciertos para un seguimiento descriptivo y honesto.</p>
                <div class="tags">
                    <span class="tag tag--green">50 niveles</span>
                    <span class="tag">5–18 años</span>
                    <span class="tag">3 variantes por etapa</span>
                </div>
            </article>

            <article class="act-card reveal reveal-delay-3">
                <div class="act-icon act-icon--read" aria-hidden="true">📖</div>
                <h3>Comprensión lectora</h3>
                <p>Cuestionarios contextualizados con preguntas de selección múltiple, verdadero/falso, completar respuestas y más tipos.</p>
                <div class="tags">
                    <span class="tag tag--green">50 niveles</span>
                    <span class="tag">5–18 años</span>
                    <span class="tag">3 variantes por etapa</span>
                </div>
            </article>
        </div>
    </div>
</section>

@include('partials.public-explore')

<!-- ══════════ FOXY ══════════ -->
<section id="foxy" class="foxy-wrap">
    <div class="container">
        <div class="foxy-grid">
            <!-- Character -->
            <div class="foxy-visual">
                <div class="foxy-aura" aria-hidden="true"></div>
                @php $foxyBookImg = \App\Services\LuminaAssets::path('foxy', 'book'); @endphp
                @if ($foxyBookImg)
                    <img class="foxy-real-img foxy-char"
                         src="{{ asset($foxyBookImg) }}"
                         alt="Foxy, la mascota de Lúmina, sosteniendo un libro"
                         width="320" height="400">
                @else
                <div class="foxy-char" aria-hidden="true">
                    <div class="foxy-glow">
                        <svg viewBox="0 0 200 200" fill="none" xmlns="http://www.w3.org/2000/svg" width="186" height="186" aria-label="Foxy, la mascota de Lúmina">
                            <polygon points="38,72 16,18 68,56" fill="#E8742A"/>
                            <polygon points="41,66 25,25 63,55" fill="#D99A45"/>
                            <polygon points="162,72 184,18 132,56" fill="#E8742A"/>
                            <polygon points="159,66 175,25 137,55" fill="#D99A45"/>
                            <ellipse cx="100" cy="118" rx="70" ry="66" fill="#E8742A"/>
                            <ellipse cx="100" cy="132" rx="52" ry="46" fill="#FFF3E0"/>
                            <circle cx="77" cy="106" r="13" fill="#2C1810"/>
                            <circle cx="123" cy="106" r="13" fill="#2C1810"/>
                            <circle cx="81" cy="101" r="4.5" fill="white"/>
                            <circle cx="127" cy="101" r="4.5" fill="white"/>
                            <ellipse cx="100" cy="130" rx="10" ry="7" fill="#2C1810"/>
                            <path d="M84 144 Q100 157 116 144" stroke="#2C1810" stroke-width="2.5" stroke-linecap="round" fill="none"/>
                            <circle cx="66" cy="128" r="11" fill="#E8742A" opacity=".35"/>
                            <circle cx="134" cy="128" r="11" fill="#E8742A" opacity=".35"/>
                            <path d="M158,168 Q194,148 190,186 Q174,202 158,188 Z" fill="#E8742A"/>
                            <path d="M162,174 Q186,158 184,184 Q172,196 162,184 Z" fill="#D99A45"/>
                            <ellipse cx="100" cy="175" rx="38" ry="12" fill="#176B5B" opacity=".7"/>
                            <path d="M68,172 Q100,183 132,172" fill="none" stroke="#D99A45" stroke-width="2.5" opacity=".8"/>
                        </svg>
                    </div>
                </div>
                @endif
            </div>

            <!-- Content -->
            <div class="foxy-content">
                <div class="foxy-eyebrow">
                    <span>🦊</span>
                    Mascota de Lúmina
                </div>

                <h2 class="foxy-title">
                    Conoce a Foxy,<br>tu guía de aprendizaje
                </h2>

                <p class="foxy-desc">
                    Foxy acompaña a niños y familias con mensajes motivadores, pistas amigables
                    y orientación cuando la necesitas. Siempre presente, nunca intrusivo ni agobiante.
                </p>

                <div class="foxy-feats">
                    <div class="foxy-feat">
                        <div class="foxy-feat-ico" aria-hidden="true">💬</div>
                        <div class="foxy-feat-text">
                            <strong>Mensajes personalizados por edad</strong>
                            <span>Diferentes para exploradores, aventureros y desafiantes</span>
                        </div>
                    </div>
                    <div class="foxy-feat">
                        <div class="foxy-feat-ico" aria-hidden="true">💡</div>
                        <div class="foxy-feat-text">
                            <strong>Pistas cuando se necesitan</strong>
                            <span>Nunca penaliza, siempre motiva con gentileza y respeto</span>
                        </div>
                    </div>
                    <div class="foxy-feat">
                        <div class="foxy-feat-ico" aria-hidden="true">🔒</div>
                        <div class="foxy-feat-text">
                            <strong>Guía orientada para adultos</strong>
                            <span>Funciona de forma local. Sin envío de datos personales.</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

@php
$pgAssets = [
    ['id'=>'cat',          'variant'=>'full', 'color'=>'#E8742A', 'r'=>42, 'g'=>0.20, 'b'=>0.74, 'f'=>0.996],
    ['id'=>'rabbit',       'variant'=>'full', 'color'=>'#D4C8B4', 'r'=>38, 'g'=>0.18, 'b'=>0.80, 'f'=>0.997],
    ['id'=>'bear',         'variant'=>'full', 'color'=>'#8B6B4A', 'r'=>48, 'g'=>0.26, 'b'=>0.60, 'f'=>0.990],
    ['id'=>'ball-red',     'variant'=>'full', 'color'=>'#E04444', 'r'=>42, 'g'=>0.28, 'b'=>0.78, 'f'=>0.993],
    ['id'=>'ball-blue',    'variant'=>'full', 'color'=>'#3A7BD5', 'r'=>44, 'g'=>0.28, 'b'=>0.78, 'f'=>0.993],
    ['id'=>'ball-yellow',  'variant'=>'full', 'color'=>'#D4A817', 'r'=>42, 'g'=>0.28, 'b'=>0.78, 'f'=>0.993],
    ['id'=>'planet-green', 'variant'=>'full', 'color'=>'#176B5B', 'r'=>54, 'g'=>0.40, 'b'=>0.40, 'f'=>0.984],
    ['id'=>'planet-purple','variant'=>'full', 'color'=>'#6B46A8', 'r'=>52, 'g'=>0.38, 'b'=>0.42, 'f'=>0.983],
    ['id'=>'planet-orange','variant'=>'full', 'color'=>'#D97B2A', 'r'=>56, 'g'=>0.42, 'b'=>0.38, 'f'=>0.982],
    ['id'=>'flojera', 'variant'=>'full'],
];
$pgSrcs = array_map(fn($d) => ($p = \App\Services\LuminaAssets::path($d['id'], $d['variant'])) ? asset($p) : null, $pgAssets);
$pgSpace = \App\Services\LuminaAssets::path('space');
@endphp
<!-- ══════════ UNIVERSO / PLAYGROUND ══════════ -->
<section class="pg-section" data-playground aria-label="Universo interactivo de Lúmina" @if ($pgSpace) style="--pg-space: url('{{ asset($pgSpace) }}')" @endif>
    <div class="pg-stars" aria-hidden="true"></div>
    <div class="pg-header container">
        <p class="s-eyebrow" style="color:var(--amber);margin-bottom:4px">Animales · Pelotas · Planetas</p>
        <h2 class="s-title" style="color:#fff;margin-bottom:0">Explora, arrastra y lanza</h2>
    </div>
    <div class="pg-hud container">
        <div class="pg-hud-left">
            <label class="sr-only" for="pg-category">Categoría</label>
            <select id="pg-category" class="pg-select">
                <option value="planets">🪐 Planetas</option>
                <option value="animals">🦊 Animales</option>
                <option value="balls">⚽ Pelotas</option>
            </select>
            <button type="button" class="pg-btn" data-pg-reset>↺ Nueva ronda</button>
        </div>
        <div class="pg-hud-right">
            <div class="pg-score-pill">
                <span class="pg-score-lbl">Puntos</span>
                <output class="pg-score-val" data-pg-score>0</output>
            </div>
            <div class="pg-score-pill pg-score-pill--rec">
                <span class="pg-score-lbl">Récord</span>
                <output class="pg-score-val" data-pg-record>0</output>
            </div>
        </div>
    </div>
    <p role="status" data-pg-status class="pg-status-card container" aria-live="polite"></p>
    <div class="pg-canvas-wrap">
        <div data-pg-alternative hidden class="pg-alt-panel">
            <button type="button" class="pg-btn pg-btn--launch" data-pg-launch>🚀 Lanzar</button>
            <button type="button" class="pg-btn pg-btn--catch" data-pg-catch disabled>🌀 Atrapar a Flojera</button>
        </div>
        <script type="application/json" data-pg-assets>{!! json_encode(array_map(fn($d,$s) => array_merge($d,['src'=>$s]), $pgAssets, $pgSrcs), JSON_HEX_TAG | JSON_THROW_ON_ERROR) !!}</script>
        <canvas id="lumina-playground" class="pg-canvas" role="img" aria-label="Personajes Lúmina animados interactivamente"></canvas>
    </div>
    <div class="pg-footer container">
        <details data-pg-rules class="pg-rules">
            <summary>Reglas de la ronda</summary>
            <p>El primer rebote vale 1 punto. Seis rebotes suma 2 más. Atrapar a Flojera vale 5. Si Flojera rebota seis veces, la ronda termina.</p>
            <label class="pg-label-sm" style="margin-top:.5rem;display:inline-flex;align-items:center;gap:.35rem"><input type="checkbox" data-pg-static> Modo accesible (sin animación)</label>
        </details>
        <p class="pg-hint" aria-hidden="true">Arrastra · Lanza · Colisiones reales</p>
    </div>
</section>
<style>
    .pg-section {
        background: radial-gradient(ellipse at 50% -10%, #0d3020c9 0%, #091a14bd 50%, #060e0be0 100%), var(--pg-space, none) center / cover #060e0b;
        padding: 52px 0 0;
        overflow: hidden;
        position: relative;
    }
    .pg-stars {
        position: absolute; inset: 0; pointer-events: none; overflow: hidden;
        background-image:
            radial-gradient(1px 1px at  8% 12%, rgba(255,255,255,.85) 0%, transparent 100%),
            radial-gradient(1px 1px at 23% 45%, rgba(255,255,255,.6)  0%, transparent 100%),
            radial-gradient(1px 1px at 38% 22%, rgba(255,255,255,.75) 0%, transparent 100%),
            radial-gradient(1px 1px at 54% 68%, rgba(255,255,255,.5)  0%, transparent 100%),
            radial-gradient(1px 1px at 67% 30%, rgba(255,255,255,.9)  0%, transparent 100%),
            radial-gradient(1px 1px at 79% 55%, rgba(255,255,255,.65) 0%, transparent 100%),
            radial-gradient(1px 1px at 91% 18%, rgba(255,255,255,.8)  0%, transparent 100%),
            radial-gradient(1.5px 1.5px at 15% 75%, rgba(255,220,120,.7) 0%, transparent 100%),
            radial-gradient(1.5px 1.5px at 48% 10%, rgba(180,220,255,.7) 0%, transparent 100%),
            radial-gradient(1.5px 1.5px at 85% 80%, rgba(255,200,180,.6) 0%, transparent 100%),
            radial-gradient(1px 1px at 31% 88%, rgba(255,255,255,.45) 0%, transparent 100%),
            radial-gradient(1px 1px at 60% 42%, rgba(255,255,255,.55) 0%, transparent 100%),
            radial-gradient(1px 1px at 73% 92%, rgba(255,255,255,.4)  0%, transparent 100%),
            radial-gradient(1px 1px at  5% 60%, rgba(255,255,255,.7)  0%, transparent 100%),
            radial-gradient(1px 1px at 95% 48%, rgba(255,255,255,.6)  0%, transparent 100%);
    }
    .pg-header { text-align: center; margin-bottom: 20px; position: relative; }
    .pg-hud {
        display: flex; align-items: center; gap: 10px; flex-wrap: wrap;
        padding: 0 0 14px; position: relative;
    }
    .pg-hud-left { display: flex; align-items: center; gap: 8px; flex: 1; flex-wrap: wrap; }
    .pg-hud-right { display: flex; align-items: center; gap: 8px; }
    .pg-select {
        padding: 7px 32px 7px 12px; border-radius: 9px;
        border: 1px solid rgba(255,255,255,.18); background: rgba(255,255,255,.1);
        color: white; font: inherit; font-size: .88rem; cursor: pointer;
        appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6' viewBox='0 0 10 6'%3E%3Cpath d='M1 1l4 4 4-4' stroke='rgba(255,255,255,.6)' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");
        background-repeat: no-repeat; background-position: right 10px center;
    }
    .pg-select option { background: #0d3020; color: white; }
    .pg-btn {
        padding: 7px 13px; border-radius: 9px; border: 1px solid rgba(255,255,255,.18);
        background: rgba(255,255,255,.1); color: white; font: inherit; font-size: .82rem;
        cursor: pointer; transition: all .15s;
    }
    .pg-btn:hover { background: rgba(255,255,255,.2); border-color: rgba(255,255,255,.35); }
    .pg-btn:focus-visible { outline: 2px solid var(--amber); outline-offset: 2px; }
    .pg-score-pill {
        padding: 5px 12px; border-radius: 999px;
        background: rgba(217,154,69,.15); border: 1px solid rgba(217,154,69,.35);
        display: flex; align-items: center; gap: 7px;
    }
    .pg-score-lbl { font-size: .68rem; font-weight: 700; color: rgba(255,255,255,.55); text-transform: uppercase; letter-spacing: .06em; }
    .pg-score-val { font-size: 1.05rem; font-weight: 800; color: var(--amber); min-width: 24px; }
    .pg-score-pill--rec .pg-score-val { color: rgba(255,255,255,.8); }
    .pg-canvas-wrap { position: relative; }
    .pg-status-card {
        box-sizing: border-box; min-height: 3rem;
        padding: .5rem 1rem; border-radius: 18px;
        background: rgba(10,22,18,.9); border: 1px solid rgba(217,154,69,.4);
        color: white; font-size: .95rem; font-weight: 700; text-align: center;
        line-height: 1.5;
    }
    .pg-status-card:empty { visibility: hidden; }
    .pg-alt-panel {
        position: absolute; top: 12px; right: 12px; z-index: 10;
        display: flex; gap: 8px;
    }
    .pg-alt-panel[hidden] { display: none; }
    .pg-canvas-wrap:has(.pg-canvas[hidden]) .pg-alt-panel { position: static; flex-wrap: wrap; justify-content: center; padding: .5rem; }
    .pg-btn--launch { background: rgba(217,154,69,.25); border-color: rgba(217,154,69,.4); }
    .pg-btn--catch { background: rgba(23,107,91,.25); border-color: rgba(23,107,91,.4); }
    .pg-canvas {
        display: block; width: 100%; height: 420px;
        cursor: grab; touch-action: none;
    }
    .pg-canvas:active { cursor: grabbing; }
    .pg-canvas[hidden] { display: none; }
    .pg-footer {
        display: flex; align-items: center; gap: 16px; flex-wrap: wrap;
        padding: 10px 0 16px; position: relative;
    }
    .pg-label-sm {
        font-size: .78rem; color: #c0cfc6; cursor: pointer;
        display: flex; align-items: center; gap: 5px;
    }
    .pg-rules { font-size: .78rem; color: #c0cfc6; }
    .pg-rules summary { cursor: pointer; list-style: none; }
    .pg-rules summary::-webkit-details-marker { display: none; }
    .pg-rules p { margin: 6px 0 0; line-height: 1.5; }
    .pg-hint {
        font-size: .72rem; font-weight: 600; color: rgba(255,255,255,.25);
        letter-spacing: .1em; text-transform: uppercase; margin: 0; margin-left: auto;
    }
    .sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; }
    @media (max-width: 600px) {
        .pg-canvas { height: 300px; }
        .pg-hud-right { width: 100%; }
        .pg-score-pill { flex: 1; justify-content: center; }
    }
    @media (prefers-reduced-motion: reduce) {
        .pg-canvas { display: none; }
        .pg-status-card { transition: none; }
        .pg-hint { padding-top: 1rem; color: rgba(255,255,255,.5); }
    }
    .pg-score-pop {
        position: fixed; pointer-events: none; z-index: 9000;
        font-size: 1.1rem; font-weight: 800; color: #ffd090;
        text-shadow: 0 2px 6px rgba(0,0,0,.55);
        animation: pg-pop .9s cubic-bezier(.22,.61,.36,1) forwards;
    }
    @keyframes pg-pop {
        0%   { opacity: 1; transform: translateY(0) scale(1); }
        60%  { opacity: .9; transform: translateY(-32px) scale(1.15); }
        100% { opacity: 0; transform: translateY(-58px) scale(.9); }
    }
    @media (prefers-reduced-motion: reduce) { .pg-score-pop { display: none; } }
</style>
@vite('resources/js/lumina-playground.js')
<script>
(function () {
    const pill = document.querySelector('[data-pg-score]');
    if (!pill) return;
    document.addEventListener('lumina:playground-score', function (e) {
        const { value, kind } = e.detail;
        const label = kind === 'catch' ? '+' + value + ' 🌀' : '+' + value;
        const pop = document.createElement('span');
        pop.className = 'pg-score-pop';
        pop.textContent = label;
        const rect = pill.getBoundingClientRect();
        pop.style.left = (rect.left + rect.width / 2 - 16) + 'px';
        pop.style.top = (rect.top + window.scrollY - 8) + 'px';
        document.body.appendChild(pop);
        setTimeout(function () { pop.remove(); }, 950);
    });
}());
</script>

<!-- ══════════ CONFIANZA ══════════ -->
<section class="section section--white">
    <div class="container">
        <div class="s-header s-header--center reveal">
            <div class="s-eyebrow">Nuestra responsabilidad</div>
            <h2 class="s-title">Diseñado para la confianza</h2>
            <p class="s-desc">Lúmina ofrece acompañamiento educativo y seguimiento descriptivo. No reemplaza la orientación de profesionales calificados.</p>
        </div>

        <div class="trust-grid">
            <div class="trust-card reveal reveal-delay-1">
                <div class="trust-ico" aria-hidden="true">🛡️</div>
                <h3>Privacidad desde el diseño</h3>
                <p>Solo recopilamos lo necesario. Los datos de menores están protegidos y el tutor controla cada acceso profesional.</p>
            </div>
            <div class="trust-card reveal reveal-delay-2">
                <div class="trust-ico" aria-hidden="true">📊</div>
                <h3>Resultados descriptivos</h3>
                <p>Presentamos hechos observables: aciertos, tiempo, intentos. Sin porcentajes de condiciones ni etiquetas clínicas.</p>
            </div>
            <div class="trust-card reveal reveal-delay-3">
                <div class="trust-ico" aria-hidden="true">🧒</div>
                <h3>Pensado para niños con TDAH</h3>
                <p>Interfaz clara, motivadora y sin saturación visual. Jerarquía fuerte, instrucciones breves y retroalimentación inmediata.</p>
            </div>
        </div>
    </div>
</section>

<!-- ══════════ PRO CTA ══════════ -->
<section id="profesionales" class="section section--cream">
    <div class="container reveal">
        <div class="pro-cta">
            <div>
                <h2>¿Eres profesional de la salud o educación?</h2>
                <p>
                    Accede a herramientas de seguimiento educativo, crea cuestionarios personalizados
                    y acompaña a las familias que te autoricen. Verificación profesional incluida.
                </p>
            </div>
            <a class="btn-pro" href="{{ route('professional.register') }}">
                Registrarse como profesional
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M6 4l4 4-4 4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
            </a>
        </div>
    </div>
</section>

<!-- ══════════ FINAL CTA ══════════ -->
<section class="final-cta section--cream">
    <div class="container reveal">
        <div class="s-eyebrow" style="display:inline-flex;margin:0 auto 14px;">Comienza hoy</div>
        <h2>Lúmina está listo para tu familia</h2>
        <p>
            Crea una cuenta familiar, agrega el perfil de tu hijo y empieza las
            primeras actividades educativas en minutos. Es gratis.
        </p>
        <div class="final-cta-actions">
            <a class="btn-solid" href="{{ auth()->check() ? route('dashboard') : route('register') }}">
                Crear cuenta gratis
            </a>
            <a class="btn-outline" href="{{ route('login') }}">
                Ya tengo una cuenta
            </a>
        </div>
    </div>
</section>

</main>

<!-- ══════════ FOOTER ══════════ -->
<footer>
    <div class="container">
        <div class="footer-inner">
            <div class="footer-brand">
                <span class="footer-mark" aria-hidden="true">✦</span>
                <span>Lúmina</span>
            </div>

            <div class="footer-links">
                <label for="lumina-color-mode">Tema</label>
                <select id="lumina-color-mode"><option value="system">Sistema</option><option value="light">Claro</option><option value="dark">Oscuro</option></select>
                <a href="{{ route('inicio') }}">Inicio</a>
                <a href="{{ route('login') }}">Iniciar sesión</a>
                <a href="{{ route('register') }}">Crear cuenta</a>
                <a href="{{ route('professional.register') }}">Profesionales</a>
                @auth
                    <a href="{{ route('dashboard') }}">Mi panel</a>
                @endauth
            </div>

            <span class="footer-copy">Apoyo educativo, acompañamiento y progreso</span>
        </div>
    </div>
</footer>

<script>
(function () {
    // ── HAMBURGER ────────────────────────────────────
    var ham = document.getElementById('nav-hamburger');
    var mPanel = document.getElementById('nav-mobile-panel');
    if (ham && mPanel) {
        ham.addEventListener('click', function () {
            var open = ham.getAttribute('aria-expanded') === 'true';
            ham.setAttribute('aria-expanded', String(!open));
            mPanel.classList.toggle('is-open', !open);
        });
        mPanel.querySelectorAll('a').forEach(function (a) {
            a.addEventListener('click', function () {
                mPanel.classList.remove('is-open');
                ham.setAttribute('aria-expanded', 'false');
            });
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && mPanel.classList.contains('is-open')) {
                mPanel.classList.remove('is-open');
                ham.setAttribute('aria-expanded', 'false');
                ham.focus();
            }
        });
    }

    // ── THEME BUTTON (syncs with footer select) ──────
    luminaTheme.bindToggle('home-theme-btn');

})();
</script>
@include('partials.decorative-video', ['videoId' => 'hero-bg-video', 'videoButtonId' => 'hero-video-pause-btn'])

<script>
(function () {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const io = new IntersectionObserver(entries => {
        entries.forEach(e => {
            if (e.isIntersecting) { e.target.classList.add('in-view'); io.unobserve(e.target); }
        });
    }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });
    document.querySelectorAll('.reveal').forEach(el => io.observe(el));
})();
</script>
@include('partials.public-explore-script')
</body>
</html>
