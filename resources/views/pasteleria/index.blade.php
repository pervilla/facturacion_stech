@extends($layout)

@section('title', 'Pastelería Bomberry - Dulces momentos')

@push('styles')
    <style>
        /* ============================================================
           FUENTES DEL HERO (Bruma)
           ============================================================ */
        @font-face {
            font-family: "Fraunces";
            src: url('{{ asset('cake/bruma/fuentes/fraunces-latin-full-normal.woff2') }}') format("woff2");
            font-weight: 100 900;
            font-style: normal;
            font-display: swap;
        }
        @font-face {
            font-family: "Fraunces";
            src: url('{{ asset('cake/bruma/fuentes/fraunces-latin-full-italic.woff2') }}') format("woff2");
            font-weight: 100 900;
            font-style: italic;
            font-display: swap;
        }
        @font-face {
            font-family: "DM Mono";
            src: url('{{ asset('cake/bruma/fuentes/dm-mono-latin-400-normal.woff2') }}') format("woff2");
            font-weight: 400;
            font-display: swap;
        }
        @font-face {
            font-family: "DM Mono";
            src: url('{{ asset('cake/bruma/fuentes/dm-mono-latin-500-normal.woff2') }}') format("woff2");
            font-weight: 500;
            font-display: swap;
        }

        /* ============================================================
           HERO BRUMA (efecto copiado) — todo scopeado a .bb-bruma
           ============================================================ */
        .bb-bruma {
            --fondo: #140f0b;
            --fondo-2: #1d1610;
            --crema: #f1e8d8;
            --crema-2: #d9ccb6;
            --mute: rgba(241, 232, 216, .58);
            --terracota: #d0683f;
            --ocre: #d9a24e;
            --salvia: #a3b18e;
            --linea: rgba(241, 232, 216, .14);
            --ease-out: cubic-bezier(.23, 1, .32, 1);
            --ease-io: cubic-bezier(.77, 0, .175, 1);
            --serif: "Fraunces", Georgia, serif;
            --mono: "DM Mono", ui-monospace, monospace;
            --tramo: 100vh;
            font-family: var(--serif);
            font-variation-settings: "SOFT" 50, "WONK" 0;
            color: var(--crema);
        }
        .bb-bruma *,
        .bb-bruma *::before,
        .bb-bruma *::after {
            box-sizing: border-box;
        }
        .bb-bruma button {
            font: inherit;
            color: inherit;
            background: none;
            border: 0;
            cursor: pointer;
        }
        .bb-bruma img {
            display: block;
            user-select: none;
            -webkit-user-drag: none;
        }
        .bb-bruma .mono {
            font-family: var(--mono);
            text-transform: uppercase;
            letter-spacing: .14em;
            font-size: 11px;
        }
        .bb-bruma .escena {
            position: fixed;
            inset: 0;
            z-index: 1;
            overflow: hidden;
            touch-action: pan-y;
            cursor: grab;
            background: var(--fondo);
        }
        .bb-bruma .escena.arrastrando {
            cursor: grabbing;
        }
        .bb-bruma .escena::after {
            content: "";
            position: absolute;
            inset: 0;
            pointer-events: none;
            background: linear-gradient(90deg, rgba(16, 11, 8, .92) 0, rgba(16, 11, 8, .7) 28%, rgba(16, 11, 8, 0) 48%);
        }
        @media (max-width: 759px) {
            .bb-bruma .escena::after {
                background: linear-gradient(0deg, rgba(16, 11, 8, .95) 0, rgba(16, 11, 8, .75) 30%, rgba(16, 11, 8, 0) 52%);
            }
        }
        .bb-bruma .escena::before {
            content: "";
            position: absolute;
            inset: 0;
            background: radial-gradient(70% 60% at 62% 42%, rgba(208, 104, 63, .10), transparent 70%), radial-gradient(120% 90% at 50% 120%, #0b0806, transparent 60%);
            pointer-events: none;
        }
        .bb-bruma .giro {
            position: absolute;
            width: 0;
            height: 0;
            will-change: transform;
        }
        .bb-bruma .tablero {
            position: absolute;
            border-radius: 50%;
            background: #2a1d14 center/cover no-repeat;
            opacity: 0;
            transition: opacity 1.2s ease;
            box-shadow: 0 60px 160px rgba(0, 0, 0, .65);
        }
        .bb-bruma .tablero.pintada {
            opacity: 1;
        }
        .bb-bruma .foco {
            position: absolute;
            border-radius: 50%;
            pointer-events: none;
            background: radial-gradient(circle, rgba(255, 226, 180, .16), transparent 62%);
            mix-blend-mode: screen;
        }
        .bb-bruma .taza {
            position: absolute;
            left: 0;
            top: 0;
            will-change: transform;
        }
        .bb-bruma .taza .sombra {
            position: absolute;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(0, 0, 0, .55) 30%, transparent 70%);
            filter: blur(10px);
        }
        .bb-bruma .taza .loza {
            position: absolute;
            will-change: transform;
        }
        .bb-bruma .taza .loza img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
        .bb-bruma .ing {
            position: absolute;
            left: 0;
            top: 0;
            will-change: transform, opacity;
            filter: drop-shadow(0 14px 18px rgba(0, 0, 0, .45));
        }
        .bb-bruma .ing img {
            width: 100%;
            height: auto;
        }
        .bb-bruma .vapor {
            position: absolute;
            width: 220px;
            height: 260px;
            margin-left: -110px;
            margin-top: -260px;
            pointer-events: none;
            transition: opacity .6s ease;
        }
        .bb-bruma .vapor path {
            fill: none;
            stroke: rgba(255, 246, 232, .55);
            stroke-width: 7;
            stroke-linecap: round;
            filter: blur(5px);
            opacity: 0;
            animation: vapor 3.6s ease-out infinite;
        }
        .bb-bruma .vapor path:nth-child(2) {
            animation-delay: 1.2s;
        }
        .bb-bruma .vapor path:nth-child(3) {
            animation-delay: 2.4s;
        }
        @keyframes vapor {
            0% { opacity: 0; transform: translateY(40px) scaleY(.8); }
            25% { opacity: .7; }
            100% { opacity: 0; transform: translateY(-50px) scaleY(1.15); }
        }
        .bb-bruma .ficha {
            position: fixed;
            z-index: 5;
            left: clamp(20px, 6vw, 90px);
            top: 50%;
            transform: translateY(-46%);
            width: min(440px, 34vw);
            transition: opacity .5s ease;
        }
        .bb-bruma .ficha.cambiando .cuerpo {
            opacity: 0;
            transform: translateY(6px);
        }
        .bb-bruma .ficha .cuerpo {
            transition: opacity .3s ease, transform .3s var(--ease-out);
        }
        .bb-bruma .cont {
            display: flex;
            align-items: center;
            gap: 14px;
            color: var(--mute);
            margin-bottom: 22px;
        }
        .bb-bruma .cont .barra {
            width: 56px;
            height: 1px;
            background: var(--linea);
            position: relative;
            overflow: hidden;
        }
        .bb-bruma .cont .barra i {
            position: absolute;
            inset: 0;
            background: var(--ocre);
            transform-origin: left;
            transform: scaleX(.25);
            transition: transform .6s var(--ease-out);
        }
        .bb-bruma .nombre {
            font-weight: 400;
            font-size: clamp(46px, 5.6vw, 92px);
            line-height: .92;
            letter-spacing: -.035em;
            font-variation-settings: "SOFT" 100, "WONK" 1, "opsz" 144;
            min-height: 1.84em;
            display: flex;
            align-items: flex-end;
            flex-wrap: wrap;
        }
        .bb-bruma .nombre .pal {
            display: inline-flex;
            overflow: hidden;
            padding-bottom: .08em;
            margin-right: .22em;
        }
        .bb-bruma .nombre .pal:last-child {
            font-style: italic;
            color: var(--ocre);
        }
        .bb-bruma .nombre .l {
            display: inline-block;
            transform: translateY(105%);
            transition: transform .7s var(--ease-out);
            transition-delay: calc(var(--i) * 22ms);
        }
        .bb-bruma .nombre.dentro .l {
            transform: none;
        }
        .bb-bruma .nombre.saliendo .l {
            transform: translateY(-105%);
            transition-duration: .25s;
            transition-timing-function: var(--ease-io);
            transition-delay: calc(var(--i) * 8ms);
        }
        .bb-bruma .origen {
            margin-top: 20px;
            color: var(--mute);
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .bb-bruma .origen::before {
            content: "";
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--terracota);
        }
        .bb-bruma .desc {
            margin-top: 14px;
            font-size: 17px;
            line-height: 1.5;
            color: var(--crema-2);
            max-width: 36ch;
            font-variation-settings: "SOFT" 50, "opsz" 14;
        }
        .bb-bruma .notas {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 18px;
        }
        .bb-bruma .chip {
            font-family: var(--mono);
            font-size: 11px;
            letter-spacing: .1em;
            text-transform: uppercase;
            padding: 7px 11px;
            border: 1px solid var(--linea);
            border-radius: 99px;
            color: var(--crema-2);
        }
        .bb-bruma .compra {
            display: flex;
            align-items: center;
            gap: 18px;
            margin-top: 30px;
        }
        .bb-bruma .precio {
            font-family: var(--mono);
            font-size: 30px;
            font-weight: 500;
            letter-spacing: -.02em;
            display: flex;
        }
        .bb-bruma .odo {
            display: inline-flex;
            overflow: hidden;
            height: 1.15em;
            line-height: 1.15em;
        }
        .bb-bruma .odo .col {
            display: flex;
            flex-direction: column;
            transition: transform .9s var(--ease-out);
            transition-delay: calc(var(--i) * 45ms);
        }
        .bb-bruma .odo .col span,
        .bb-bruma .odo .fijo {
            height: 1.15em;
            display: block;
        }
        .bb-bruma .cta {
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 15px 22px;
            border-radius: 99px;
            background: var(--terracota);
            color: #1a0f08;
            font-family: var(--mono);
            font-size: 12px;
            letter-spacing: .14em;
            text-transform: uppercase;
            font-weight: 500;
            transition: transform .45s var(--ease-out), background .2s ease;
        }
        .bb-bruma .cta svg {
            width: 16px;
            height: 16px;
            transition: transform .35s var(--ease-out);
        }
        .bb-bruma .cta:active {
            transform: scale(.97) !important;
            transition-duration: .12s;
        }
        @media (hover: hover) and (pointer: fine) {
            .bb-bruma .cta:hover {
                background: var(--ocre);
            }
            .bb-bruma .cta:hover svg {
                transform: rotate(45deg);
            }
        }
        .bb-bruma .puntos {
            position: fixed;
            right: clamp(16px, 3vw, 40px);
            top: 50%;
            transform: translateY(-50%);
            z-index: 5;
            display: flex;
            flex-direction: column;
            gap: 14px;
            transition: opacity .5s ease;
        }
        .bb-bruma .puntos button {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            border: 1px solid var(--mute);
            position: relative;
            transition: transform .3s var(--ease-out), background .3s ease;
        }
        .bb-bruma .puntos button.activo {
            background: var(--ocre);
            border-color: var(--ocre);
            transform: scale(1.3);
        }
        .bb-bruma .puntos button::after {
            content: attr(aria-label);
            position: absolute;
            right: 22px;
            top: 50%;
            transform: translate(6px, -50%);
            white-space: nowrap;
            font-family: var(--mono);
            font-size: 10px;
            letter-spacing: .14em;
            text-transform: uppercase;
            color: var(--crema-2);
            opacity: 0;
            transition: opacity .2s ease, transform .25s var(--ease-out);
            pointer-events: none;
        }
        @media (hover: hover) and (pointer: fine) {
            .bb-bruma .puntos button:hover::after {
                opacity: 1;
                transform: translate(0, -50%);
            }
        }
        .bb-bruma .pista {
            position: fixed;
            left: 50%;
            bottom: 28px;
            transform: translateX(-50%);
            z-index: 5;
            display: flex;
            align-items: center;
            gap: 12px;
            color: var(--mute);
            transition: opacity .5s ease;
        }
        .bb-bruma .pista svg {
            width: 18px;
            height: 18px;
            animation: vaiven 2.2s var(--ease-io) infinite;
        }
        @keyframes vaiven {
            0%, 100% { transform: translateX(-5px); }
            50% { transform: translateX(5px); }
        }
        .bb-bruma.fuera .ficha,
        .bb-bruma.fuera .puntos,
        .bb-bruma.fuera .pista {
            opacity: 0;
            pointer-events: none;
        }
        .bb-bruma.fuera .cursor {
            display: none !important;
        }
        .bb-bruma .cursor {
            position: fixed;
            left: 0;
            top: 0;
            z-index: 50;
            pointer-events: none;
            display: none;
        }
        @media (hover: hover) and (pointer: fine) {
            .bb-bruma .cursor {
                display: block;
            }
        }
        .bb-bruma .cursor .aro {
            position: absolute;
            left: -7px;
            top: -7px;
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background: var(--crema);
            transition: transform .35s var(--ease-out), opacity .25s ease;
            opacity: 0;
            transform: scale(.4);
        }
        .bb-bruma .cursor .etiqueta {
            position: absolute;
            left: 16px;
            top: 12px;
            white-space: nowrap;
            padding: 8px 12px;
            border-radius: 99px;
            background: var(--crema);
            color: var(--fondo);
            font-family: var(--mono);
            font-size: 11px;
            letter-spacing: .12em;
            text-transform: uppercase;
            opacity: 0;
            transform: scale(.9) translateY(4px);
            transform-origin: 0 0;
            transition: opacity .2s ease, transform .25s var(--ease-out);
        }
        .bb-bruma .cursor.on .aro {
            opacity: 1;
            transform: scale(1);
        }
        .bb-bruma .cursor.on.etq .etiqueta {
            opacity: 1;
            transform: none;
        }
        .bb-bruma .cursor.presion .aro {
            transform: scale(.6);
        }
        .bb-bruma .rueda {
            height: calc(var(--tramo) * 4);
        }

        /* ============================================================
           CONTENIDO (primera versión, antes de Bruma)
           ============================================================ */
        #catalogo, #locales {
            scroll-margin-top: 96px;
        }
        .bb-contenido {
            position: relative;
            z-index: 10;
            background: var(--bb-cream);
            border-radius: 28px 28px 0 0;
            box-shadow: 0 -40px 80px rgba(0, 0, 0, .35);
        }

        /* ============ CATALOGO ============ */
        .bb-catalog {
            padding: 56px 0 64px;
        }
        .bb-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .12em;
            font-size: .72rem;
            color: var(--bb-burgundy);
            background: rgba(118, 57, 50, .08);
            padding: 6px 14px;
            border-radius: 999px;
            margin-bottom: 14px;
        }
        .bb-section-title {
            font-size: clamp(1.9rem, 3.4vw, 2.7rem);
            margin: 6px 0 8px;
        }
        .bb-section-sub {
            color: #7a6d60;
            max-width: 640px;
            margin: 0 auto;
        }
        .bb-breadcrumb {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: .82rem;
            font-weight: 700;
            color: #8a7a66;
            margin-bottom: 14px;
            flex-wrap: wrap;
        }
        .bb-crumb {
            padding: 3px 12px;
            border-radius: 999px;
            background: rgba(118, 57, 50, .07);
            color: var(--bb-burgundy);
            border: none;
            font-weight: 700;
            font-size: .82rem;
        }
        .bb-crumb.is-active {
            background: var(--bb-burgundy);
            color: #fff;
        }
        .bb-tabs {
            display: flex;
            gap: 10px;
            overflow-x: auto;
            padding: 6px 4px 14px;
            margin-bottom: 12px;
            justify-content: center;
            flex-wrap: wrap;
            scrollbar-width: none;
        }
        .bb-tabs::-webkit-scrollbar {
            display: none;
        }
        .bb-tab {
            white-space: nowrap;
            border: 2px solid transparent;
            background: #fff;
            color: var(--bb-charcoal);
            border-radius: 999px;
            padding: 10px 18px;
            font-weight: 800;
            font-size: .88rem;
            box-shadow: 0 4px 14px rgba(31, 31, 31, .07);
            transition: all .2s ease;
            cursor: pointer;
        }
        .bb-tab i {
            color: var(--bb-burgundy);
            margin-right: 4px;
        }
        .bb-tab:hover {
            transform: translateY(-2px);
            border-color: rgba(253, 185, 0, .6);
        }
        .bb-tab.is-active {
            background: var(--bb-amber);
            border-color: var(--bb-amber);
            box-shadow: 0 8px 20px rgba(253, 185, 0, .35);
        }
        .bb-tab.is-active i {
            color: var(--bb-charcoal);
        }
        .bb-pane {
            display: none;
        }
        .bb-pane.is-active {
            display: block;
            animation: bbFadeUp .35s ease both;
        }
        @keyframes bbFadeUp {
            from { opacity: 0; transform: translateY(14px); }
            to { opacity: 1; transform: none; }
        }
        .bb-pane__head {
            text-align: center;
            margin: 8px 0 22px;
        }
        .bb-pane__head h3 {
            font-size: 1.5rem;
            margin-bottom: 2px;
        }
        .bb-pane__head p {
            color: #7a6d60;
            font-size: .92rem;
            margin: 0;
        }
        .bb-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(215px, 1fr));
            gap: 20px;
        }
        .bb-card {
            background: #fff;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 6px 22px rgba(31, 31, 31, .08);
            border: 1px solid rgba(31, 31, 31, .05);
            display: flex;
            flex-direction: column;
            transition: transform .25s ease, box-shadow .25s ease;
        }
        .bb-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 18px 40px rgba(31, 31, 31, .16);
        }
        .bb-card__media {
            position: relative;
            aspect-ratio: 4 / 3;
            overflow: hidden;
            background: var(--bb-cream);
        }
        .bb-card__media img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform .5s ease;
        }
        .bb-card:hover .bb-card__media img {
            transform: scale(1.08) rotate(-1deg);
        }
        .bb-card__tag {
            position: absolute;
            top: 12px;
            left: 12px;
            background: rgba(31, 31, 31, .82);
            color: #fff;
            font-size: .66rem;
            font-weight: 800;
            padding: 4px 10px;
            border-radius: 999px;
            letter-spacing: .05em;
            text-transform: uppercase;
            -webkit-backdrop-filter: blur(4px);
            backdrop-filter: blur(4px);
        }
        .bb-card__body {
            padding: 16px 16px 18px;
            display: flex;
            flex-direction: column;
            flex: 1;
            gap: 6px;
        }
        .bb-card__cat {
            font-size: .66rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: var(--bb-burgundy);
        }
        .bb-card__title {
            font-family: 'Baloo 2', sans-serif;
            font-size: 1.16rem;
            font-weight: 700;
            line-height: 1.15;
            margin: 0;
        }
        .bb-card__sizes {
            font-size: .78rem;
            color: #8a7a66;
            margin: 0 0 8px;
        }
        .bb-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border-radius: 999px;
            padding: 12px 22px;
            font-weight: 800;
            font-size: .95rem;
            text-decoration: none;
            border: 2px solid transparent;
            cursor: pointer;
            font-family: 'Nunito', sans-serif;
            transition: transform .2s ease, box-shadow .2s ease, background .2s ease, color .2s ease, border-color .2s ease;
        }
        .bb-btn--primary {
            background: var(--bb-amber);
            border-color: var(--bb-amber);
            color: var(--bb-charcoal);
            box-shadow: 0 10px 24px rgba(253, 185, 0, .35);
        }
        .bb-btn--primary:hover {
            background: #fff;
            border-color: rgba(31, 31, 31, .12);
            color: var(--bb-charcoal);
            transform: translateY(-2px);
        }
        .bb-btn--ghost {
            background: #fff;
            color: var(--bb-charcoal);
            border-color: rgba(31, 31, 31, .15);
            box-shadow: 0 6px 18px rgba(31, 31, 31, .06);
        }
        .bb-btn--ghost:hover {
            border-color: var(--bb-amber);
            transform: translateY(-2px);
        }
        .bb-btn--card {
            margin-top: auto;
            width: 100%;
            background: var(--bb-cream);
            color: var(--bb-charcoal);
            border: 2px solid var(--bb-amber);
            border-radius: 14px;
            padding: 10px 12px;
            font-size: .86rem;
        }
        .bb-btn--card:hover {
            background: var(--bb-amber);
        }

        /* ============ LOCALES ============ */
        .bb-locales {
            padding: 58px 0;
            background: #fff;
        }
        .bb-local {
            background: var(--bb-cream);
            border-radius: 24px;
            padding: 24px;
            height: 100%;
            border: 1px solid rgba(253, 185, 0, .35);
            transition: transform .2s ease, box-shadow .2s ease;
        }
        .bb-local:hover {
            transform: translateY(-4px);
            box-shadow: 0 14px 30px rgba(31, 31, 31, .10);
        }
        .bb-local__pin {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: var(--bb-amber);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--bb-charcoal);
            font-size: 1.1rem;
            margin-bottom: 14px;
        }
        .bb-local h4 {
            font-size: 1.2rem;
            margin-bottom: 4px;
        }
        .bb-local p {
            margin: 0;
            color: #5b5147;
            font-size: .92rem;
        }

        .bb-empty {
            text-align: center;
            padding: 50px 20px;
            background: #fff;
            border-radius: 24px;
            box-shadow: 0 6px 22px rgba(31, 31, 31, .07);
        }

        /* ============ MODAL COTIZADOR ============ */
        .bb-modal {
            border: none;
            border-radius: 26px;
            overflow: hidden;
            box-shadow: 0 30px 80px rgba(31, 31, 31, .3);
        }
        .bb-modal__header {
            padding: 20px 24px;
            background: linear-gradient(135deg, rgba(253, 185, 0, .28), rgba(225, 179, 130, .32));
            border: none;
            align-items: flex-start;
        }
        .bb-modal__cat {
            font-size: .68rem;
            font-weight: 800;
            letter-spacing: .1em;
            text-transform: uppercase;
            color: var(--bb-burgundy);
            display: block;
            margin-bottom: 2px;
        }
        .bb-modal .modal-title {
            font-family: 'Baloo 2', sans-serif;
            font-weight: 800;
            font-size: 1.5rem;
            color: var(--bb-charcoal);
        }
        .bb-modal__img {
            width: 100%;
            aspect-ratio: 1 / 1;
            object-fit: cover;
            border-radius: 20px;
            box-shadow: 0 12px 30px rgba(31, 31, 31, .12);
        }
        .bb-label {
            display: block;
            font-size: .7rem;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #8a7a66;
            margin-bottom: 6px;
        }
        .bb-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .bb-chip-size {
            border: 2px solid rgba(31, 31, 31, .12);
            background: #fff;
            border-radius: 999px;
            padding: 8px 16px;
            font-weight: 800;
            font-size: .88rem;
            color: var(--bb-charcoal);
            transition: all .15s ease;
            cursor: pointer;
        }
        .bb-chip-size:hover {
            border-color: var(--bb-amber);
        }
        .bb-chip-size.is-active {
            background: var(--bb-amber);
            border-color: var(--bb-amber);
            box-shadow: 0 6px 16px rgba(253, 185, 0, .35);
        }
        .bb-qty {
            display: inline-flex;
            align-items: center;
            border: 2px solid rgba(31, 31, 31, .12);
            border-radius: 14px;
            overflow: hidden;
            background: #fff;
        }
        .bb-qty button {
            width: 42px;
            height: 42px;
            border: none;
            background: var(--bb-cream);
            font-size: 1.2rem;
            font-weight: 800;
            color: var(--bb-charcoal);
            cursor: pointer;
        }
        .bb-qty input {
            width: 64px;
            height: 42px;
            border: none;
            text-align: center;
            font-weight: 800;
            font-size: 1rem;
            outline: none;
            -moz-appearance: textfield;
        }
        .bb-qty input::-webkit-outer-spin-button,
        .bb-qty input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        .bb-modal .form-select,
        .bb-modal .form-control {
            border-radius: 12px;
            border: 2px solid rgba(31, 31, 31, .12);
            font-weight: 600;
            padding: 10px 12px;
        }
        .bb-modal .form-select:focus,
        .bb-modal .form-control:focus {
            border-color: var(--bb-amber);
            box-shadow: 0 0 0 .18rem rgba(253, 185, 0, .25);
        }
        .bb-modal__footer {
            border: none;
            padding: 14px 24px 22px;
            gap: 10px;
        }

        /* El footer del layout debe tapar la escena fija del hero */
        .bb-footer {
            position: relative;
            z-index: 20;
        }

        /* ============ RESPONSIVE HERO BRUMA ============ */
        @media (max-width: 759px) {
            .bb-bruma .ficha {
                left: 20px;
                right: 20px;
                width: auto;
                top: auto;
                bottom: 22px;
                transform: none;
            }
            .bb-bruma .cont {
                margin-bottom: 10px;
            }
            .bb-bruma .nombre {
                font-size: 44px;
                min-height: 0;
            }
            .bb-bruma .desc {
                display: none;
            }
            .bb-bruma .origen {
                margin-top: 10px;
            }
            .bb-bruma .notas {
                margin-top: 12px;
            }
            .bb-bruma .compra {
                margin-top: 16px;
                justify-content: space-between;
            }
            .bb-bruma .precio {
                font-size: 24px;
            }
            .bb-bruma .puntos {
                top: 96px;
                transform: none;
                flex-direction: row;
                left: 20px;
                right: auto;
            }
            .bb-bruma .pista {
                display: none;
            }
            .bb-bruma .cursor {
                display: none !important;
            }
        }

        @media (max-width: 575.98px) {
            .bb-tabs {
                justify-content: flex-start;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .bb-bruma *,
            .bb-bruma *::before,
            .bb-bruma *::after {
                animation: none !important;
                transition-duration: .01ms !important;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $cfg = config('pasteleria');
    @endphp

    @if (count($destacados) > 0)
        <!-- ============ HERO BRUMA ============ -->
        <div class="bb-bruma" id="bbBruma">
            <div class="escena" id="escena" aria-hidden="true">
                <div class="giro" id="giroMesa">
                    <div class="tablero" id="tablero"></div>
                </div>
                <div class="foco" id="foco"></div>
                <div class="giro" id="giroTazas"></div>
                <svg class="vapor" id="vapor" viewBox="0 0 220 260">
                    <path d="M80 250c-20-40 30-60 10-100s20-60 10-110" />
                    <path d="M115 250c25-35-25-65 0-105s-15-60 5-110" />
                    <path d="M148 250c-15-30 25-55 5-95s15-55 0-95" />
                </svg>
            </div>

            <div class="ficha" id="ficha">
                <div class="cont mono">
                    <span id="num">01</span>
                    <span class="barra"><i id="barraProg"></i></span>
                    <span id="total">04</span>
                </div>
                <h1 class="nombre" id="nombre"></h1>
                <div class="cuerpo">
                    <div class="origen mono" id="origen"></div>
                    <p class="desc" id="desc"></p>
                    <div class="notas" id="notas"></div>
                    <div class="compra">
                        <div class="precio odo" id="precio" aria-live="polite"></div>
                        <button class="cta" id="pedir" data-iman>Pedir
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                stroke-linecap="round" stroke-linejoin="round">
                                <path d="M7 7h10v10" />
                                <path d="M7 17 17 7" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <div class="puntos" id="puntos"></div>

            <div class="pista mono" id="pista">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="18 8 22 12 18 16" />
                    <polyline points="6 8 2 12 6 16" />
                    <line x1="2" x2="22" y1="12" y2="12" />
                </svg>
                Desliza o arrastra la mesa
            </div>

            <div class="cursor" id="cursor">
                <div class="aro"></div>
                <div class="etiqueta" id="etiqueta">Arrastrá</div>
            </div>

            <div class="rueda" id="rueda"></div>
        </div>
    @endif

    <!-- ============ CONTENIDO (primera versión) ============ -->
    <div class="bb-contenido">
        <!-- CATALOGO -->
        <section id="catalogo" class="bb-catalog">
            <div class="container">
                <div class="text-center mb-4">
                    <span class="bb-eyebrow">Nuestro catálogo</span>
                    <h2 class="bb-section-title">Elige tu antojo</h2>
                    <p class="bb-section-sub">
                        Selecciona una categoría, el sabor y el tamaño. Luego envía tu cotización por WhatsApp.
                    </p>
                </div>

                @if (count($catalogo) === 0)
                    <div class="bb-empty">
                        <i class="fas fa-birthday-cake fa-2x mb-3" style="color:var(--bb-amber);"></i>
                        <h4>Estamos actualizando nuestro catálogo</h4>
                        <p class="text-muted mb-3">Escríbenos por WhatsApp y con gusto te ayudamos con tu pedido.</p>
                        <a href="https://wa.me/{{ $cfg['whatsapp']['numero'] }}?text={{ urlencode('Hola, quisiera cotizar un pedido') }}"
                            target="_blank" rel="noopener" class="bb-btn bb-btn--primary">
                            <i class="fab fa-whatsapp"></i> Cotizar por WhatsApp
                        </a>
                    </div>
                @else
                    <nav class="bb-breadcrumb" aria-label="Ruta de catálogo">
                        <span class="bb-crumb is-active" id="bbCrumbCat">{{ $catalogo[0]['nombre'] }}</span>
                        <span>›</span>
                        <span class="bb-crumb" id="bbCrumbSabor">Sabor</span>
                        <span>›</span>
                        <span class="bb-crumb" id="bbCrumbTam">Tamaño</span>
                    </nav>

                    <div class="bb-tabs" role="tablist">
                        @foreach ($catalogo as $i => $cat)
                            <button type="button" class="bb-tab {{ $i === 0 ? 'is-active' : '' }}"
                                data-cat="{{ $cat['slug'] }}" role="tab"
                                aria-selected="{{ $i === 0 ? 'true' : 'false' }}">
                                <i class="fas {{ $cat['icono'] }}"></i>{{ $cat['nombre'] }}
                            </button>
                        @endforeach
                    </div>

                    @foreach ($catalogo as $i => $cat)
                        <div class="bb-pane {{ $i === 0 ? 'is-active' : '' }}" data-pane="{{ $cat['slug'] }}">
                            <div class="bb-pane__head">
                                <h3>{{ $cat['nombre'] }}</h3>
                                <p>{{ $cat['descripcion'] }}</p>
                            </div>

                            <div class="bb-grid">
                                @foreach ($cat['sabores'] as $sabor)
                                    <article class="bb-card">
                                        <div class="bb-card__media">
                                            <img src="{{ $sabor['imagen'] }}" alt="{{ $sabor['nombre'] }}"
                                                loading="lazy">
                                            <span class="bb-card__tag">A cotizar</span>
                                        </div>
                                        <div class="bb-card__body">
                                            <span class="bb-card__cat">{{ $cat['nombre'] }}</span>
                                            <h4 class="bb-card__title">{{ $sabor['nombre'] }}</h4>
                                            <p class="bb-card__sizes">
                                                @if (count($sabor['tamanios']) > 1)
                                                    {{ count($sabor['tamanios']) }} tamaños:
                                                    {{ implode(' · ', array_slice($sabor['tamanios'], 0, 4)) }}
                                                @else
                                                    Presentación única
                                                @endif
                                            </p>
                                            <button type="button" class="bb-btn bb-btn--card"
                                                onclick="abrirCotizador({{ $sabor['id'] }})">
                                                Cotizar <i class="fab fa-whatsapp"></i>
                                            </button>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
        </section>

        <!-- LOCALES -->
        <section id="locales" class="bb-locales">
            <div class="container">
                <div class="text-center mb-4">
                    <span class="bb-eyebrow">Visítanos</span>
                    <h2 class="bb-section-title">Nuestros locales</h2>
                </div>
                <div class="row g-4">
                    @foreach ($cfg['locales'] as $local)
                        <div class="col-md-6 col-lg-3">
                            <div class="bb-local">
                                <div class="bb-local__pin"><i class="fas fa-map-marker-alt"></i></div>
                                <h4>{{ $local['nombre'] }}</h4>
                                <p>{{ $local['direccion'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </div>

    <!-- ============ MODAL COTIZADOR ============ -->
    <div class="modal fade" id="modalCotizador" tabindex="-1" aria-labelledby="cqNombre" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content bb-modal">
                <div class="modal-header bb-modal__header">
                    <div>
                        <span class="bb-modal__cat" id="cqCategoria"></span>
                        <h5 class="modal-title" id="cqNombre"></h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body px-4">
                    <div class="row g-4">
                        <div class="col-md-5">
                            <img id="cqImagen" src="" alt="" class="bb-modal__img">
                        </div>
                        <div class="col-md-7">
                            <label class="bb-label">Tamaño</label>
                            <div class="bb-chips" id="cqTamanios"></div>

                            <label class="bb-label mt-3">Cantidad</label>
                            <div class="bb-qty">
                                <button type="button" onclick="cambiarCantidad(-1)"
                                    aria-label="Disminuir cantidad">−</button>
                                <input type="number" id="cqCantidad" value="1" min="1" max="99"
                                    aria-label="Cantidad">
                                <button type="button" onclick="cambiarCantidad(1)"
                                    aria-label="Aumentar cantidad">+</button>
                            </div>

                            <label class="bb-label mt-3" for="cqLocal">Local de recojo</label>
                            <select id="cqLocal" class="form-select" required>
                                <option value="">Selecciona un local...</option>
                                @foreach ($cfg['locales'] as $local)
                                    <option value="{{ $local['nombre'] }}">{{ $local['nombre'] }} -
                                        {{ $local['direccion'] }}</option>
                                @endforeach
                            </select>

                            <label class="bb-label mt-3" for="cqDedicatoria">Dedicatoria (opcional)</label>
                            <input type="text" id="cqDedicatoria" class="form-control" maxlength="120"
                                placeholder="Ej: Feliz cumpleaños, mamá">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bb-modal__footer">
                    <button type="button" class="bb-btn bb-btn--ghost" data-bs-dismiss="modal">Volver</button>
                    <button type="button" class="bb-btn bb-btn--primary" onclick="enviarCotizacion()">
                        <i class="fab fa-whatsapp"></i> Enviar cotización
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('cake/bruma/lenis.min.js') }}"></script>
    <script>
        const BOMBERRY = {
            nombre: @json($cfg['nombre']),
            whatsapp: @json($cfg['whatsapp']['numero']),
            catalogo: @json($catalogo),
        };

        /* ============================================================
           CATÁLOGO: tabs
           ============================================================ */
        document.querySelectorAll('.bb-tab').forEach(function (tab) {
            tab.addEventListener('click', function () {
                document.querySelectorAll('.bb-tab').forEach(function (t) {
                    t.classList.remove('is-active');
                    t.setAttribute('aria-selected', 'false');
                });
                tab.classList.add('is-active');
                tab.setAttribute('aria-selected', 'true');

                const slug = tab.getAttribute('data-cat');
                document.querySelectorAll('.bb-pane').forEach(function (pane) {
                    pane.classList.toggle('is-active', pane.getAttribute('data-pane') === slug);
                });

                document.getElementById('bbCrumbCat').textContent = tab.textContent.trim();
                document.getElementById('bbCrumbSabor').textContent = 'Sabor';
                document.getElementById('bbCrumbTam').textContent = 'Tamaño';
            });
        });

        /* ============================================================
           COTIZADOR (primera versión)
           ============================================================ */
        let cqSabor = null;
        let cqTamanio = null;

        function actualizarBreadcrumb(cat, sabor, tam) {
            document.getElementById('bbCrumbCat').textContent = cat;
            document.getElementById('bbCrumbSabor').textContent = sabor;
            document.getElementById('bbCrumbTam').textContent = tam;
        }

        function abrirCotizador(id) {
            if (id === null || id === undefined) return;

            let cat = null;
            let sabor = null;
            for (let i = 0; i < BOMBERRY.catalogo.length; i++) {
                const c = BOMBERRY.catalogo[i];
                const s = c.sabores.find(function (x) { return x.id == id; });
                if (s) {
                    cat = c;
                    sabor = s;
                    break;
                }
            }
            if (!cat || !sabor) return;

            const tamanios = sabor.tamanios && sabor.tamanios.length ? sabor.tamanios : ['Único'];

            cqSabor = { categoria: cat.nombre, nombre: sabor.nombre };
            cqTamanio = tamanios[0];

            document.getElementById('cqCategoria').textContent = cat.nombre;
            document.getElementById('cqNombre').textContent = sabor.nombre;
            document.getElementById('cqImagen').src = sabor.imagen;
            document.getElementById('cqImagen').alt = sabor.nombre;

            const cont = document.getElementById('cqTamanios');
            cont.innerHTML = '';
            tamanios.forEach(function (t, i) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'bb-chip-size' + (i === 0 ? ' is-active' : '');
                btn.textContent = t;
                btn.addEventListener('click', function () {
                    cqTamanio = t;
                    cont.querySelectorAll('.bb-chip-size').forEach(function (x) {
                        x.classList.remove('is-active');
                    });
                    btn.classList.add('is-active');
                    document.getElementById('bbCrumbTam').textContent = t;
                });
                cont.appendChild(btn);
            });

            document.getElementById('cqCantidad').value = 1;
            document.getElementById('cqLocal').value = '';
            document.getElementById('cqLocal').classList.remove('is-invalid');
            document.getElementById('cqDedicatoria').value = '';

            actualizarBreadcrumb(cat.nombre, sabor.nombre, cqTamanio);

            bootstrap.Modal.getOrCreateInstance(document.getElementById('modalCotizador')).show();
        }

        function cambiarCantidad(delta) {
            const input = document.getElementById('cqCantidad');
            let valor = parseInt(input.value || '1', 10);
            if (isNaN(valor)) valor = 1;
            valor = Math.min(99, Math.max(1, valor + delta));
            input.value = valor;
        }

        function enviarCotizacion() {
            if (!cqSabor) return;

            const localSelect = document.getElementById('cqLocal');
            const local = localSelect.value;
            if (!local) {
                localSelect.classList.add('is-invalid');
                if (window.toastr) {
                    toastr.warning('Selecciona el local de recojo');
                } else {
                    alert('Selecciona el local de recojo');
                }
                localSelect.focus();
                return;
            }
            localSelect.classList.remove('is-invalid');

            let cantidad = parseInt(document.getElementById('cqCantidad').value || '1', 10);
            if (isNaN(cantidad) || cantidad < 1) cantidad = 1;

            const dedicatoria = document.getElementById('cqDedicatoria').value.trim();

            let mensaje = 'Hola ' + BOMBERRY.nombre + ', quiero cotizar:\n';
            mensaje += '- Producto: ' + cqSabor.nombre + '\n';
            mensaje += '- Categoría: ' + cqSabor.categoria + '\n';
            mensaje += '- Tamaño: ' + cqTamanio + '\n';
            mensaje += '- Cantidad: ' + cantidad + '\n';
            mensaje += '- Local de recojo: ' + local;
            if (dedicatoria) {
                mensaje += '\n- Dedicatoria: ' + dedicatoria;
            }

            const url = 'https://wa.me/' + BOMBERRY.whatsapp + '?text=' + encodeURIComponent(mensaje);
            window.open(url, '_blank', 'noopener');
        }

        /* ============================================================
           HERO BRUMA (efecto copiado de bruma)
           ============================================================ */
        (function initBrumaHero() {
            const brumaEl = document.getElementById('bbBruma');
            if (!brumaEl) return;

            const HERO_RAW = @json($destacados);
            if (!HERO_RAW.length) return;

            const IMG_BASE = @json(asset('cake/bruma/img') . '/');

            // Imagen principal e ingredientes vienen de config/pasteleria.php (sección "hero")
            const FALLBACK_IMG = ['torta-chocoberry', 'torta-chocomenta', 'torta-oreo', 'torta-tres-leches-lucuma'];

            const CARTA = HERO_RAW.map(function (d, i) {
                const precio = (d.precio_desde !== null && d.precio_desde !== undefined)
                    ? 'S/ ' + Number(d.precio_desde).toFixed(2)
                    : 'A cotizar';
                return {
                    id: d.id,
                    nombre: d.nombre,
                    img: d.hero_img || FALLBACK_IMG[i % FALLBACK_IMG.length],
                    precio: precio,
                    origen: (d.categoria || 'Pastelería Bomberry') + ' · hecho a pedido',
                    notas: d.tamanios || [],
                    desc: d.descripcion || '',
                    ing: d.ingredientes || [],
                };
            });

            const N = CARTA.length;
            const $ = function (s) { return document.querySelector(s); };
            const quieto = matchMedia("(prefers-reduced-motion: reduce)").matches;
            const raton = matchMedia("(hover: hover) and (pointer: fine)").matches;
            const suave = function (t) { return t * t * (3 - 2 * t); };
            const lerp = function (a, b, t) { return a + (b - a) * t; };
            const clamp = function (v, a, b) { return Math.min(b, Math.max(a, v)); };

            // Contador tipo odómetro
            function odometro(el, texto) {
                const prev = el.dataset.txt || "";
                if (prev.length !== texto.length) {
                    el.innerHTML = [...texto].map(function (c, i) {
                        return /\d/.test(c)
                            ? '<span class="col" style="--i:' + (texto.length - i) + '">' + "0123456789".split("").map(function (d) { return '<span>' + d + '</span>'; }).join("") + '</span>'
                            : '<span class="fijo">' + (c === " " ? "&nbsp;" : c) + '</span>';
                    }).join("");
                    void el.offsetWidth;
                }
                [...el.children].forEach(function (col, i) {
                    if (col.classList.contains("col")) col.style.transform = 'translateY(' + (-(+texto[i]) * 1.15) + 'em)';
                });
                el.dataset.txt = texto;
                el.setAttribute("aria-label", texto);
            }

            // Medidas
            const M = {};
            const giroMesa = $("#giroMesa");
            const giroTazas = $("#giroTazas");
            const tablero = $("#tablero");
            const foco = $("#foco");
            const vapor = $("#vapor");

            function medir() {
                const movil = innerWidth < 760;
                Object.assign(M, { movil: movil, ancho: innerWidth, tramo: innerHeight });
                M.rueda = movil ? innerWidth * 1.3 : Math.min(innerHeight * .95, 1000);
                M.taza = movil ? innerWidth * .66 : Math.min(innerHeight * .54, 580);
                M.cx = movil ? innerWidth * .5 : innerWidth * .63;
                M.cy = movil ? innerHeight * .37 : innerHeight * .5;
                M.paso = 2 * Math.asin(Math.min(1, (M.movil ? 1.5 : 1.85) * M.taza / (2 * M.rueda))) * 180 / Math.PI;
                brumaEl.style.setProperty("--tramo", M.tramo + "px");
                $("#rueda").style.height = (N - 1) * M.tramo + M.tramo * 1.05 + "px";
                for (const g of [giroMesa, giroTazas]) {
                    g.style.left = M.cx + "px";
                    g.style.top = M.cy + M.rueda + "px";
                }
                const T = M.rueda * 2.75;
                Object.assign(tablero.style, { width: T + "px", height: T + "px", left: -T / 2 + "px", top: -T / 2 + "px" });
                const F = M.taza * 2.4;
                Object.assign(foco.style, { width: F + "px", height: F + "px", left: M.cx - F / 2 + "px", top: M.cy - F / 2 + "px" });
                Object.assign(vapor.style, { left: M.cx + "px", top: M.cy - M.taza * .05 + "px" });
                tazas.forEach(colocar);
            }

            // Mesa de baldosa calcarea, pintada una sola vez en canvas
            function pintarMesa() {
                const S = M.movil ? 1600 : 2400, c = document.createElement("canvas");
                c.width = c.height = S;
                const x = c.getContext("2d"), r = S / 2;
                let semilla = 11;
                const azar = function () { return (semilla = (semilla * 16807) % 2147483647) / 2147483647; };
                const T = { hueso: [222, 210, 188], terra: [190, 92, 58], pizarra: [52, 62, 68], ocre: [205, 150, 72] };
                const col = function (col, k, a) { if (k === undefined) k = 0; if (a === undefined) a = 1; return 'rgba(' + (col[0] + k) + ',' + (col[1] + k) + ',' + (col[2] + k) + ',' + a + ')'; };
                x.translate(r, r);
                x.fillStyle = "#24170f";
                x.beginPath();
                x.arc(0, 0, r, 0, 7);
                x.fill();
                x.save();
                x.beginPath();
                x.arc(0, 0, r * .93, 0, 7);
                x.clip();
                const ts = r / 6.2, n = Math.ceil(r / ts) + 1;
                for (let i = -n; i < n; i++) for (let j = -n; j < n; j++) {
                    const px = i * ts, py = j * ts, k = Math.round((azar() - .5) * 16);
                    x.save();
                    x.beginPath();
                    x.rect(px, py, ts, ts);
                    x.clip();
                    x.fillStyle = col(T.hueso, k);
                    x.fillRect(px, py, ts, ts);
                    const cx = px + ts / 2, cy = py + ts / 2;
                    [[px, py], [px + ts, py], [px, py + ts], [px + ts, py + ts]].forEach(function (pt) {
                        const qx = pt[0], qy = pt[1];
                        x.fillStyle = col(T.pizarra, k);
                        x.beginPath();
                        x.arc(qx, qy, ts * .34, 0, 7);
                        x.fill();
                        x.fillStyle = col(T.hueso, k);
                        x.beginPath();
                        x.arc(qx, qy, ts * .25, 0, 7);
                        x.fill();
                        x.fillStyle = col(T.terra, k);
                        x.beginPath();
                        x.arc(qx, qy, ts * .15, 0, 7);
                        x.fill();
                    });
                    [[cx, py], [cx, py + ts], [px, cy], [px + ts, cy]].forEach(function (pt) {
                        const qx = pt[0], qy = pt[1];
                        x.fillStyle = col(T.ocre, k);
                        x.beginPath();
                        const d = ts * .09;
                        x.moveTo(qx, qy - d);
                        x.lineTo(qx + d, qy);
                        x.lineTo(qx, qy + d);
                        x.lineTo(qx - d, qy);
                        x.closePath();
                        x.fill();
                    });
                    for (let p = 0; p < 8; p++) {
                        x.save();
                        x.translate(cx, cy);
                        x.rotate(p * Math.PI / 4);
                        x.fillStyle = col(p % 2 ? T.ocre : T.terra, k);
                        x.beginPath();
                        x.ellipse(0, -ts * .17, ts * .055, ts * .15, 0, 0, 7);
                        x.fill();
                        x.restore();
                    }
                    x.fillStyle = col(T.pizarra, k);
                    x.beginPath();
                    x.arc(cx, cy, ts * .06, 0, 7);
                    x.fill();
                    x.strokeStyle = col(T.pizarra, k, .55);
                    x.lineWidth = ts * .012;
                    x.beginPath();
                    x.arc(cx, cy, ts * .3, 0, 7);
                    x.stroke();
                    x.restore();
                    x.strokeStyle = "rgba(30,20,14,.55)";
                    x.lineWidth = 2;
                    x.strokeRect(px, py, ts, ts);
                }
                for (let i = 0; i < 18000; i++) {
                    const a = azar() * 7, d = Math.sqrt(azar()) * r * .93, t = azar() * 2.2;
                    x.fillStyle = azar() < .5 ? 'rgba(40,25,15,' + (azar() * .35) + ')' : 'rgba(255,248,235,' + (azar() * .25) + ')';
                    x.fillRect(Math.cos(a) * d, Math.sin(a) * d, t, t);
                }
                for (let i = 0; i < 40; i++) {
                    const a = azar() * 7, d = azar() * r * .9, px = Math.cos(a) * d, py = Math.sin(a) * d, g = x.createRadialGradient(px, py, 0, px, py, 40 + azar() * 160);
                    g.addColorStop(0, "rgba(60,35,20,.16)");
                    g.addColorStop(1, "rgba(60,35,20,0)");
                    x.fillStyle = g;
                    x.fillRect(-r, -r, S, S);
                }
                x.fillStyle = "rgba(22,14,9,.5)";
                x.fillRect(-r, -r, S, S);
                x.restore();
                const g2 = x.createRadialGradient(0, 0, r * .9, 0, 0, r);
                g2.addColorStop(0, "#3a2416");
                g2.addColorStop(1, "#140c07");
                x.fillStyle = g2;
                x.beginPath();
                x.arc(0, 0, r, 0, 7);
                x.arc(0, 0, r * .93, 0, 7, true);
                x.fill();
                x.strokeStyle = "rgba(217,162,78,.55)";
                x.lineWidth = r * .006;
                x.beginPath();
                x.arc(0, 0, r * .93, 0, 7);
                x.stroke();
                const txt = " BOMBERRY · PASTELERÍA ARTESANAL · COMAS · HECHO CON AMOR ·".repeat(3);
                x.font = '500 ' + (r * .026) + 'px "DM Mono", monospace';
                x.fillStyle = "rgba(241,232,216,.34)";
                x.textAlign = "center";
                [...txt].forEach(function (ch, i) {
                    x.save();
                    x.rotate(i / txt.length * Math.PI * 2);
                    x.fillText(ch, 0, -r * .955);
                    x.restore();
                });
                const g = x.createRadialGradient(0, -r * .6, r * .05, 0, 0, r);
                g.addColorStop(0, "rgba(255,222,176,.18)");
                g.addColorStop(.65, "rgba(0,0,0,.08)");
                g.addColorStop(1, "rgba(0,0,0,.5)");
                x.fillStyle = g;
                x.beginPath();
                x.arc(0, 0, r, 0, 7);
                x.fill();
                c.toBlob(function (b) {
                    tablero.style.backgroundImage = "url(" + URL.createObjectURL(b) + ")";
                    tablero.classList.add("pintada");
                }, "image/jpeg", .86);
            }

            // Tazas con ingredientes orbitando
            const tazas = CARTA.map(function (p, k) {
                const el = document.createElement("div");
                el.className = "taza";
                el.innerHTML = '<div class="sombra"></div><div class="loza"><img src="' + IMG_BASE + p.img + '.webp" alt="" decoding="async" draggable="false"></div>';
                const ings = p.ing.map(function (g, j) {
                    const img = g[0], x = g[1], y = g[2], tam = g[3], giro = g[4];
                    const d = document.createElement("div");
                    d.className = "ing";
                    d.innerHTML = '<img src="' + IMG_BASE + img + '.webp" alt="" draggable="false">';
                    el.appendChild(d);
                    return { el: d, x: x, y: y, tam: tam, giro: giro, lado: j % 2 ? 1 : -1, fase: j * 1.7 + k };
                });
                giroTazas.appendChild(el);
                return { el: el, loza: el.querySelector(".loza"), sombra: el.querySelector(".sombra"), ings: ings, k: k };
            });

            function colocar(t) {
                const P = M.taza, a = (t.k * M.paso - 90) * Math.PI / 180;
                t.base = "translate(" + (Math.cos(a) * M.rueda) + "px, " + (Math.sin(a) * M.rueda) + "px) rotate(" + (t.k * M.paso) + "deg)";
                Object.assign(t.loza.style, { width: P + "px", height: P + "px", left: -P / 2 + "px", top: -P / 2 + "px" });
                Object.assign(t.sombra.style, { width: P * .9 + "px", height: P * .9 + "px", left: -P * .45 + "px", top: -P * .38 + "px" });
                t.ings.forEach(function (i) {
                    i.w = i.tam / 100 * P;
                    i.el.style.width = i.w + "px";
                });
            }

            $("#total").textContent = String(N).padStart(2, "0");
            CARTA.forEach(function (p, i) {
                const b = document.createElement("button");
                b.setAttribute("aria-label", p.nombre);
                b.onclick = function () { irA(i); };
                $("#puntos").appendChild(b);
            });

            // Scroll suave
            history.scrollRestoration = "manual";
            if (!location.hash) scrollTo(0, 0);
            const lenis = window.Lenis && !quieto ? new Lenis({ lerp: .08, wheelMultiplier: .85, touchMultiplier: 1.4 }) : null;
            const posScroll = function () { return lenis ? lenis.scroll : window.scrollY; };
            const ir = function (y, dur) {
                if (dur === undefined) dur = 1.4;
                return lenis ? lenis.scrollTo(y, { duration: dur, easing: function (t) { return 1 - Math.pow(1 - t, 4); } }) : window.scrollTo({ top: y, behavior: "smooth" });
            };
            function irA(i) { ir(i * M.tramo); }

            document.querySelectorAll('a[href^="#"]').forEach(function (a) {
                a.addEventListener('click', function (e) {
                    const id = a.getAttribute('href');
                    if (!id || id === "#") return;
                    const d = document.querySelector(id);
                    if (d) {
                        e.preventDefault();
                        lenis ? lenis.scrollTo(d, { offset: -70, duration: 1.6 }) : d.scrollIntoView({ behavior: "smooth" });
                    }
                });
            });

            // Ficha del producto activo
            let actual = -1;
            function mostrar(i) {
                const p = CARTA[i], nombre = $("#nombre"), ficha = $("#ficha");
                $("#num").textContent = String(i + 1).padStart(2, "0");
                $("#barraProg").style.transform = "scaleX(" + ((i + 1) / N) + ")";
                [...$("#puntos").children].forEach(function (b, k) { b.classList.toggle("activo", k === i); });
                const pintar = function () {
                    let n = 0;
                    nombre.setAttribute("aria-label", p.nombre);
                    nombre.innerHTML = p.nombre.split(" ").map(function (w) {
                        return '<span class="pal">' + [...w].map(function (ch) { return '<span class="l" style="--i:' + (n++) + '">' + ch + '</span>'; }).join("") + '</span>';
                    }).join("");
                    nombre.classList.remove("saliendo");
                    void nombre.offsetWidth;
                    nombre.classList.add("dentro");
                    $("#origen").textContent = p.origen;
                    $("#desc").textContent = p.desc;
                    $("#notas").innerHTML = p.notas.map(function (x) { return '<span class="chip">' + x + '</span>'; }).join("");
                    odometro($("#precio"), p.precio);
                    ficha.classList.remove("cambiando");
                };
                clearTimeout(mostrar.t);
                if (actual < 0) {
                    pintar();
                } else {
                    nombre.classList.remove("dentro");
                    nombre.classList.add("saliendo");
                    ficha.classList.add("cambiando");
                    mostrar.t = setTimeout(pintar, 300);
                }
                actual = i;
            }

            // Gestos: arrastrar la mesa / tocar la taza
            const escena = $("#escena"), cursor = $("#cursor"), etiqueta = $("#etiqueta");
            let puntero = { x: -999, y: -999, overUI: false }, arrastre = null, fuera = false;
            const sobreTaza = function (x, y) { return !fuera && Math.hypot(x - M.cx, y - M.cy) < M.taza * .46; };
            const finEscena = function () { return (N - 1) * M.tramo; };
            let arrastreElastico = 0;

            escena.addEventListener("pointerdown", function (e) {
                if (fuera) return;
                arrastre = { x0: e.clientX, y0: e.clientY, f0: posScroll() / M.tramo, ult: e.clientX, t: performance.now(), vel: 0, eje: null, movio: false, id: e.pointerId };
                cursor.classList.add("presion");
            });
            addEventListener("pointermove", function (e) {
                puntero.x = e.clientX;
                puntero.y = e.clientY;
                if (!arrastre) return;
                const dx = e.clientX - arrastre.x0, dy = e.clientY - arrastre.y0;
                if (!arrastre.eje && Math.hypot(dx, dy) > 6) {
                    arrastre.eje = Math.abs(dx) > Math.abs(dy) ? "x" : "y";
                    arrastre.movio = true;
                    if (arrastre.eje === "x") {
                        escena.setPointerCapture(arrastre.id);
                        escena.classList.add("arrastrando");
                    }
                }
                if (arrastre.eje !== "x") return;
                const grados = dx / (M.rueda * Math.PI / 180);
                const f = clamp(arrastre.f0 - grados / M.paso, -.25, N - .75);
                lenis ? lenis.scrollTo(clamp(f, 0, N - 1) * M.tramo, { immediate: true, force: true }) : scrollTo(0, clamp(f, 0, N - 1) * M.tramo);
                arrastreElastico = f < 0 ? f * .35 : f > N - 1 ? (f - (N - 1)) * .35 : 0;
                const now = performance.now(), dt = Math.max(1, now - arrastre.t);
                arrastre.vel = lerp(arrastre.vel, (e.clientX - arrastre.ult) / dt, .4);
                arrastre.ult = e.clientX;
                arrastre.t = now;
            });
            function soltar(e) {
                if (!arrastre) return;
                const a = arrastre;
                arrastre = null;
                escena.classList.remove("arrastrando");
                cursor.classList.remove("presion");
                if (a.eje === "x") {
                    const f = posScroll() / M.tramo, proy = -(a.vel * 260) / (M.rueda * Math.PI / 180) / M.paso;
                    const destino = clamp(Math.round(f + proy), 0, N - 1);
                    arrastreElastico = 0;
                    ir(destino * M.tramo, .9);
                } else if (!a.movio && e.type === "pointerup" && sobreTaza(e.clientX, e.clientY)) {
                    revolver();
                    abrirCotizador(CARTA[actual].id);
                }
            }
            addEventListener("pointerup", soltar);
            addEventListener("pointercancel", soltar);

            // Click en la taza: revuelve y abre el cotizador
            let estallido = { x: 0, v: 0 }, revuelta = 0;
            function revolver() {
                if (quieto) return;
                estallido.v += 9;
                revuelta += 540;
            }

            $("#pedir").onclick = function () {
                revolver();
                abrirCotizador(CARTA[actual].id);
            };

            // Botones magnéticos (solo ratón)
            if (raton) document.querySelectorAll("[data-iman]").forEach(function (b) {
                b.addEventListener("pointermove", function (e) {
                    const r = b.getBoundingClientRect();
                    b.style.transition = "transform .2s var(--ease-out)";
                    b.style.transform = "translate(" + ((e.clientX - r.left - r.width / 2) * .28) + "px, " + ((e.clientY - r.top - r.height / 2) * .35) + "px)";
                });
                b.addEventListener("pointerleave", function () {
                    b.style.transition = "transform .6s var(--ease-out)";
                    b.style.transform = "";
                });
            });

            // Ocultar cursor sobre UI
            ["#ficha", "#puntos", "header"].forEach(function (s) {
                const el = document.querySelector(s);
                if (!el) return;
                el.addEventListener("pointerenter", function () { puntero.overUI = true; });
                el.addEventListener("pointerleave", function () { puntero.overUI = false; });
            });

            // Bucle principal
            let fVis = 0;
            let antes = performance.now(), giroCafe = 0, inclX = 0, inclY = 0, cx = 0, cy = 0;
            const pista = $("#pista");
            const contenido = document.querySelector('.bb-contenido');

            function bucle(ahora) {
                lenis && lenis.raf(ahora);
                const dt = Math.min(.05, (ahora - antes) / 1000);
                antes = ahora;
                const y = posScroll();
                const fBase = clamp(y / M.tramo, 0, N - 1), fObj = fBase + arrastreElastico;
                fVis = quieto || (arrastre && arrastre.eje === 'x') ? fObj : fVis + (fObj - fVis) * (1 - Math.exp(-dt * 3.2));
                const f = fVis;
                const i = Math.round(clamp(fVis, 0, N - 1));
                if (i !== actual) mostrar(i);

                const acc = -170 * estallido.x - 13 * estallido.v;
                estallido.v += acc * dt;
                estallido.x += estallido.v * dt;
                const revDelta = revuelta * (1 - Math.exp(-dt * 4));
                revuelta -= revDelta;

                const ang = -f * M.paso;
                const giroCss = "rotate(" + ang + "deg)";
                giroMesa.style.transform = giroCss;
                giroTazas.style.transform = giroCss;
                giroCafe += quieto ? 0 : dt * 1.5 + revDelta;

                const sobre = raton && !arrastre && sobreTaza(puntero.x, puntero.y);
                const enEscena = raton && !fuera && puntero.y > 70 && !puntero.overUI;
                cursor.classList.toggle("on", raton && puntero.x > -500 && !puntero.overUI);
                cursor.classList.toggle("etq", enEscena);
                etiqueta.textContent = (arrastre && arrastre.eje === 'x') ? "Girando…" : sobre ? "Pedir ↗" : "Arrastrá";
                cx = lerp(cx, puntero.x, .35);
                cy = lerp(cy, puntero.y, .35);
                cursor.style.transform = "translate(" + cx + "px, " + cy + "px)";
                inclX = lerp(inclX, sobre ? (puntero.y - M.cy) / M.taza * -18 : 0, .08);
                inclY = lerp(inclY, sobre ? (puntero.x - M.cx) / M.taza * 18 : 0, .08);

                const R = M.taza / 2, t = ahora / 1000;
                tazas.forEach(function (tz) {
                    const c = Math.max(0, 1 - Math.abs(f - tz.k)), cs = suave(c), activa = tz.k === i;
                    const derecha = -(ang + tz.k * M.paso) * .88;
                    tz.el.style.transform = tz.base + " rotate(" + derecha + "deg) scale(" + (.58 + .42 * cs) + ")";
                    tz.loza.style.transform = "perspective(1200px) rotateX(" + (activa ? inclX : 0) + "deg) rotateY(" + (activa ? inclY : 0) + "deg) rotate(" + (giroCafe * cs) + "deg)";
                    const boom = activa ? estallido.x : 0;
                    tz.ings.forEach(function (g) {
                        const abre = .32 + .68 * cs + boom * .3;
                        const flota = quieto ? 0 : Math.sin(t * 1.1 + g.fase) * 6 * cs;
                        const x = g.x * R * abre, yy = g.y * R * abre - (1 - cs) * 30 + flota;
                        const giro = g.giro + (1 - cs) * 70 * g.lado + boom * 60 * g.lado;
                        g.el.style.transform = "translate(" + (x - g.w / 2) + "px, " + (yy - g.w / 2) + "px) rotate(" + giro + "deg) scale(" + (.5 + .5 * cs) + ")";
                        g.el.style.opacity = clamp((c - .25) / .5, 0, 1);
                    });
                });

                // Fin de la mesa: aparece el resto de la web
                const ahoraFuera = y > finEscena() + M.tramo * .35;
                if (ahoraFuera !== fuera) {
                    fuera = ahoraFuera;
                    brumaEl.classList.toggle("fuera", fuera);
                    vapor.style.opacity = fuera ? 0 : 1;
                }
                pista.style.opacity = y > 40 || fuera ? 0 : "";

                // Cuando el contenido ya tapa la escena, ocultar la escena fija
                if (contenido) {
                    const rectCont = contenido.getBoundingClientRect();
                    escena.style.visibility = rectCont.top <= 0 ? "hidden" : "visible";
                }

                requestAnimationFrame(bucle);
            }

            medir();
            mostrar(0);
            document.fonts.ready.then(pintarMesa);
            requestAnimationFrame(bucle);

            addEventListener("resize", function () {
                if (innerWidth !== M.ancho) {
                    medir();
                    pintarMesa();
                    actual = -1;
                }
            });

            // Si se llegó con hash (ej. /pasteleria#catalogo), posicionar en la sección
            if (location.hash) {
                const target = document.querySelector(location.hash);
                if (target) {
                    setTimeout(function () {
                        const y = target.getBoundingClientRect().top + window.scrollY - 80;
                        lenis ? lenis.scrollTo(y, { immediate: true }) : window.scrollTo(0, y);
                    }, 0);
                }
            }
        })();
    </script>
@endpush
