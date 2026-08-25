<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#8A2036" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#8A2036" media="(prefers-color-scheme: dark)">
<meta name="color-scheme" content="light">
<title>Consulta de Boletas</title>
<link rel="icon" type="image/png" href="{{ asset('images/colibri.png') }}">
<link rel="apple-touch-icon" href="{{ asset('images/colibri.png') }}">

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

html{
    background:#8A2036;
    overscroll-behavior-y:none;
}

body{
    font-family:'Montserrat',sans-serif;
    background:#f9f8f4;
    min-height:100vh;
    position:relative;
    display:flex;
    flex-direction:column;
    overscroll-behavior-y:none;
    width:100%;
    max-width:100%;
}


/*
   Tinte isla / status bar (Safari iOS). Independiente del header.
   Cambia solo --island-tint-color si quieres otro color en la isla.
*/

html,
body{
    background:#8A2036;
    margin:0;
    padding:0;
    width:100%;
    max-width:100%;
}

.safari-island-tint{
    display:none;
}

/*
   Fondo decorativo solo en escritorio/tablet (en móvil va la franja .page-backdrop-band).
 */
.page-backdrop{
    display:none;
}

@media (min-width:768px){
    .page-backdrop{
        display:block;
        position:fixed;
        inset:0;
        z-index:0;
        pointer-events:none;
        overflow:hidden;
        background-color:#f9f8f4;
    }
}

.page-backdrop-layout{
    position:absolute;
    left:0;
    right:0;
    bottom:0;
    background-repeat:no-repeat;
    background-position:center bottom;
}

/* Celular: franja con fondo (encima del footer) */
.page-backdrop-band{
    display:none;
    width:100%;
    min-height:280px;
    height:clamp(300px, 48vh, 420px);
    background-color:#f9f8f4;
    background-repeat:no-repeat;
    background-position:center bottom;
    background-size:165% auto;
    flex-shrink:0;
    position:relative;
    z-index:1;
    overflow:hidden;
}

/* iPad */
@media (min-width:768px) and (max-width:1024px){
    .page-backdrop-layout{
        top:0;
        width:100%;
        height:100%;
        background-size:auto 100%;
        background-position:center bottom;
    }
}

/* PC — sin cambios (como lo tienes ahora) */
@media (min-width:1025px){
    .page-backdrop-layout{
        top:210px;
        width:100%;
        height:100%;
        background-size:100% auto;
        background-position:center bottom;
    }
}

/* Celular: imagen real de fondo (misma que escritorio), detrás de la card */
@media (max-width:767px){
    html,
    body{
        overflow-x:hidden;
    }

    body{
        min-height:auto;
    }

    .page-backdrop{
        display:block;
        position:absolute;
        left:0;
        right:0;
        top:0;
        width:100%;
        max-width:100%;
        height:clamp(360px, 62vh, 520px);
        z-index:0;
        pointer-events:none;
        overflow:hidden;
        background-color:transparent;
    }

    .page-backdrop-layout{
        top:40px;
        left:0;
        right:0;
        bottom:auto;
        width:100%;
        height:100%;
        transform:none;
        background-size:220% auto;
        background-position:center bottom;
        background-repeat:no-repeat;
    }

    /* Ya no usamos la franja suelta debajo de la card */
    .page-backdrop-band{
        display:none !important;
    }

    /* Franja vino solo bajo la isla; el header queda igual que antes */
    .island-spacer{
        display:block;
        width:100%;
        height:env(safe-area-inset-top, 0px);
        background-color:var(--island-tint-color);
        flex-shrink:0;
    }

    /*
       Capa fixed solo para que Safari iOS 26+ muestre el color en la isla.
       No altera layout ni el header.
    */
    .safari-island-tint{
        display:block;
        position:fixed;
        top:0;
        left:0;
        width:100%;
        height:max(env(safe-area-inset-top, 0px), 3px);
        background-color:var(--island-tint-color);
        z-index:9999;
        pointer-events:none;
        transition:opacity .15s ease, visibility .15s ease;
    }

    html.is-scrolled .safari-island-tint{
        opacity:0;
        visibility:hidden;
    }

    .header{
        z-index:2;
        width:100%;
        max-width:100%;
    }

    .main{
        flex:0 0 auto;
        justify-content:flex-start;
        background:transparent;
        width:100%;
        max-width:100%;
        padding:8px 12px 20px;
    }

    .card{
        position:relative;
        z-index:1;
        max-width:100%;
    }

    .site-footer{
        position:relative;
        z-index:2;
        width:100%;
        max-width:100%;
        margin-top:0;
    }
}

@media (max-width:480px){
    .page-backdrop{
    position:absolute;
    inset:0;
    height:130vh;
}


    .page-backdrop-layout{
    background-size:cover;
    background-position:center bottom;
    }

    .main{
        padding:6px 8px 16px;
    }
}

    


.header,
.main,
.site-footer{
    position:relative;
    z-index:1;
}

/* ==========================
   HEADER
========================== */

.header{
    position:relative;
    width:100%;
    background-color:#8A2036;
    background-image:linear-gradient(90deg,#8A2036,#A1263F);
    padding:16px clamp(12px, 4vw, 50px);
    border-bottom:4px solid #C9A66B;
    overflow:hidden;
    min-height:80px;
}

.header-content{
    display:flex;
    align-items:center;
    gap:20px;
    position:relative;
    z-index:2;
    width:100%;
    min-width:0;
}

.header-logo{
    display:block;
    width:100%;
    max-width:min(100%, 820px);
    height:auto;
    max-height:72px;
    object-fit:contain;
    object-position:left center;
}

@media (max-width:768px){
    .header{
        min-height:72px;
        padding:12px 14px;
    }

    .header-logo{
        max-height:58px;
        object-position:center center;
    }

    .header-pattern{
        width:45%;
        opacity:.85;
    }
}

@media (max-width:480px){
    .header{
        padding:10px 12px;
        min-height:64px;
    }

    .header-logo{
        max-height:48px;
    }
}

/*
   Patrón shippo (círculos entrelazados) generado en CSS — sin imagen.
   Misma idea que el patrón Edomex: líneas claras sobre fondo guinda.
*/
.header-pattern{
    position:absolute;
    right:0;
    top:0;
    width:min(58%, 560px);
    height:100%;
    pointer-events:none;
    z-index:1;
    background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='48' height='48' viewBox='0 0 48 48'%3E%3Cg fill='none' stroke='%23E8D5D8' stroke-width='0.65' opacity='0.42'%3E%3Ccircle cx='24' cy='0' r='24'/%3E%3Ccircle cx='48' cy='24' r='24'/%3E%3Ccircle cx='24' cy='48' r='24'/%3E%3Ccircle cx='0' cy='24' r='24'/%3E%3C/g%3E%3C/svg%3E");
    background-size:44px 44px;
    -webkit-mask-image:linear-gradient(to left, #000 0%, #000 55%, transparent 100%);
    mask-image:linear-gradient(to left, #000 0%, #000 55%, transparent 100%);
}

.header-title{
    color:white;
}

.header-title h1{
    font-size:28px;
    font-weight:700;
}

.header-title span{
    font-size:14px;
    opacity:.9;
}

/* ==========================
   CONTENIDO
========================== */

.main{
    flex:1;
    display:flex;
    flex-direction:column;
    justify-content:center;
    align-items:center;
    padding:32px 24px 48px;
}

.card{
    background:#fff;
    width:100%;
    max-width:480px;
    border-radius:18px;
    padding:40px;
    box-shadow:
        0 10px 35px rgba(0,0,0,.12);
    border-bottom:6px solid #C9A66B;
}

.icon-circle{
    width:90px;
    height:90px;
    margin:auto;
    border-radius:50%;
    background:#F5EBEE;
    display:flex;
    align-items:center;
    justify-content:center;
    overflow:hidden;
}

.icon-circle img{
    width:56px;
    height:56px;
    object-fit:contain;
    display:block;
}

.card h2{
    text-align:center;
    margin-top:20px;
    color:#8A2036;
    font-size:36px;
    margin-bottom:16px;
}

label{
    display:block;
    margin-bottom:8px;
    margin-top:18px;
    font-weight:600;
    color:#333;
}

/* Línea partida: segmento — colibrí — segmento */
.card-line{
    display:flex;
    align-items:center;
    justify-content:center;
    gap:14px;
    width:90%;
    max-width:420px;
    margin:0 auto 24px;
}

.card-line-segment{
    flex:1;
    height:2px;
    background:#C9A66B;
    opacity:0.55;
}

.card-line-colibri{
    width:36px;
    height:auto;
    flex-shrink:0;
    object-fit:contain;
    display:block;
}

input,
select{
    width:100%;
    padding:14px;
    border:1px solid #d5d5d5;
    border-radius:10px;
    font-size:15px;
    transition:.3s;
}

input:focus,
select:focus{
    border-color:#8A2036;
    outline:none;
    box-shadow:0 0 0 4px rgba(138,32,54,.15);
}

button{
    width:100%;
    margin-top:30px;
    padding:15px;
    border:none;
    border-radius:10px;
    font-size:17px;
    font-weight:600;
    color:white;
    cursor:pointer;
    background:linear-gradient(90deg,#8A2036,#A1263F);
    transition:.3s;
}

button:hover{
    transform:translateY(-2px);
    box-shadow:0 8px 20px rgba(138,32,54,.25);
}

button:disabled{
    background:#999;
    cursor:not-allowed;
}

.error{
    background:#ffe7e7;
    color:#c40026;
    padding:12px;
    border-radius:10px;
    margin-bottom:15px;
}

.search-tabs{
    display:flex;
    gap:8px;
    margin-bottom:4px;
}

.search-tab{
    flex:1;
    padding:10px 12px;
    border:1px solid #d5d5d5;
    border-radius:10px;
    background:#fff;
    font-family:inherit;
    font-size:13px;
    font-weight:600;
    color:#555;
    cursor:pointer;
    transition:border-color .2s, background .2s, color .2s;
}

.search-tab:hover{
    border-color:#C9A66B;
}

.search-tab.active{
    background:linear-gradient(90deg,#8A2036,#A1263F);
    color:#fff;
    border-color:#8A2036;
}

.nivel-grado-field.hidden,
.cct-field{
    display:none;
}

.cct-field.visible{
    display:block;
}

.folio-field{
    display:none;
}

.folio-field.visible{
    display:block;
}

.cct-hint{
    font-size:12px;
    color:#666;
    margin-top:6px;
}

.card-footer{
    margin-top:30px;
    display:flex;
    flex-direction:column;
    align-items:center;
}

.footer-line{
    width:90%;
    max-width:420px;
    height:2px;
    background:#C9A66B;
    opacity:0.55;
    margin:0 auto 24px;
    border:none;
}

.footer-text{
    text-align:center;
    margin-top:0;
    color:#333;
    font-size:13px;
}

.footer-text p{
    margin-top:10px;
    font-size:12px;
    color:#C9A66B;
}

/* ==========================
   FOOTER SITIO
========================== */

.site-footer{
    width:100%;
    margin-top:auto;
    box-shadow:0 -4px 24px rgba(0,0,0,.06);
}

.site-footer-grid{
    display:grid;
    grid-template-columns:1fr minmax(260px, 300px);
}

.site-footer-main{
    background:linear-gradient(135deg,#8A2036 0%,#6E1A2C 100%);
    padding:40px 48px 36px;
    display:grid;
    grid-template-columns:repeat(3, minmax(0, 1fr));
    gap:28px 32px;
}

.site-footer-col h3{
    color:#fff;
    font-size:16px;
    font-weight:700;
    letter-spacing:.02em;
    margin-bottom:14px;
    padding-bottom:8px;
    border-bottom:2px solid rgba(201,166,107,.45);
}

.site-footer-col ul{
    list-style:none;
}

.site-footer-col li{
    position:relative;
    padding-left:14px;
    margin-bottom:8px;
}

.site-footer-col li::before{
    content:'';
    position:absolute;
    left:0;
    top:.55em;
    width:5px;
    height:5px;
    border-radius:50%;
    background:#C9A66B;
}

.site-footer-col a{
    color:#E8DCC8;
    font-size:14px;
    line-height:1.5;
    text-decoration:none;
    transition:color .2s;
}

.site-footer-col a:hover{
    color:#fff;
    text-decoration:underline;
}

.site-footer-col p{
    color:#E8DCC8;
    font-size:14px;
    line-height:1.6;
    padding-left:14px;
}

.site-footer-aside{
    background:#F0E8DF;
    padding:40px 32px;
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    text-align:center;
    border-left:4px solid #C9A66B;
}

.site-footer-aside img{
    max-width:260px;
    width:100%;
    height:auto;
}

.site-footer-aside hr{
    width:100%;
    max-width:220px;
    border:none;
    border-top:1px solid rgba(138,32,54,.2);
    margin:22px 0 16px;
}

.site-footer-aside .aside-title{
    font-size:16px;
    font-weight:700;
    color:#8A2036;
    line-height:1.4;
    max-width:280px;
}

.site-footer-aside .aside-sub{
    margin-top:8px;
    font-size:14px;
    color:#6B5B50;
    line-height:1.45;
}

.site-footer-social{
    display:flex;
    align-items:center;
    justify-content:center;
    gap:16px;
    margin-top:22px;
}

.site-footer-social a{
    display:flex;
    align-items:center;
    justify-content:center;
    width:42px;
    height:42px;
    border:1px solid rgba(138,32,54,.35);
    border-radius:8px;
    color:#8A2036;
    background:rgba(255,255,255,.55);
    transition:background .2s, color .2s, border-color .2s;
}

.site-footer-social a:hover{
    background:#8A2036;
    color:#fff;
    border-color:#8A2036;
}

.site-footer-social svg{
    width:20px;
    height:20px;
    fill:currentColor;
}

.site-footer-bar{
    background:#5C1524;
    color:#E8DCC8;
    text-align:center;
    padding:12px 20px;
    font-size:12px;
    letter-spacing:.02em;
}

@media (max-width:960px){
    .site-footer-grid{
        grid-template-columns:1fr;
    }

    .site-footer-main{
        grid-template-columns:1fr 1fr;
        padding:32px 28px;
    }

    .site-footer-aside{
        border-left:none;
        border-top:4px solid #C9A66B;
        padding:36px 24px 40px;
    }

    .site-footer-aside img{
        max-width:280px;
    }

    .site-footer-aside .aside-title{
        font-size:17px;
        max-width:320px;
    }

    .site-footer-aside .aside-sub{
        font-size:15px;
    }
}

@media (max-width:560px){
    .site-footer-main{
        grid-template-columns:1fr;
    }
}

</style>
</head>
<body>

{{-- Tinte isla Safari (no modifica el header) --}}
<div class="safari-island-tint" aria-hidden="true"></div>
<div class="island-spacer" aria-hidden="true"></div>

@php
    $fondoLayoutExt = collect(['png', 'jpg', 'jpeg', 'webp'])
        ->first(fn (string $ext) => is_file(public_path("images/fondo-layout.{$ext}")));
    $fondoLayoutUrl = $fondoLayoutExt
        ? asset('images/fondo-layout.' . $fondoLayoutExt)
        : null;
@endphp

@if ($fondoLayoutUrl)
<div class="page-backdrop" aria-hidden="true">
    <div
        class="page-backdrop-layout"
        style="background-image:url('{{ $fondoLayoutUrl }}')">
    </div>
</div>
@endif

<header class="header">

    <div class="header-content">
        <img class="header-logo" src="{{ asset('images/logosdorado.png') }}" alt="Edomex">
        <div class="header-title">
            {{-- Título opcional: h1 / span --}}
        </div>
    </div>

    <div class="header-pattern" aria-hidden="true"></div>

</header>

<div class="main">

    <div class="card">

        <div class="icon-circle">
            <img src="{{ asset('images/boleta-de-calificaciones.png') }}" alt="Boleta">
        </div>

        <h2>Consulta tu boleta</h2>

        <div class="card-line" role="presentation">
            <span class="card-line-segment"></span>
            <img class="card-line-colibri" src="{{ asset('images/colibri.png') }}" alt="">
            <span class="card-line-segment"></span>
        </div>

        @if ($errors->any())
            <div class="error">
                {{ $errors->first() }}
            </div>
        @endif

        @php
            $initialModo = old('modo');
            if ($initialModo === null) {
                $initialModo = in_array(request('modo'), ['curp', 'curp_cct'], true)
                    ? request('modo')
                    : 'curp';
            }
        @endphp

        <form method="POST" action="/buscar" id="searchForm">
            @csrf
            <input type="hidden" name="modo" id="modo" value="{{ $initialModo }}">

            <div class="search-tabs" role="tablist" aria-label="Método de búsqueda">
                <button type="button" class="search-tab" data-modo="curp" role="tab">
                    Solo CURP
                </button>
                <button type="button" class="search-tab" data-modo="curp_cct" role="tab">
                    CURP + CCT
                </button>
            </div>

            <label>CURP</label>
            <input
                type="text"
                name="curp"
                maxlength="18"
                minlength="18"
                required
                value="{{ old('curp') }}"
                placeholder="Ingresa tu CURP">

            <div class="nivel-grado-field" id="nivelGradoField">
                <label>Nivel educativo</label>
                <select name="nivel" id="nivel" required>
                    <option value="">Selecciona...</option>
                    <option value="preescolar">Preescolar</option>
                    <option value="primaria">Primaria</option>
                    <option value="secundaria">Secundaria</option>
                </select>

                <label>Grado</label>
                <select name="grado" id="grado" required>
                    <option value="">Selecciona...</option>
                </select>
            </div>

            <div class="cct-field" id="cctField">
                <label for="cct">CCT (Clave del centro de trabajo)</label>
                <input
                    type="text"
                    name="cct"
                    id="cct"
                    value="{{ old('cct') }}"
                    placeholder="Ej. 15DPR0123A"
                    maxlength="15"
                    autocomplete="off">
                <p class="cct-hint">Ingresa la clave de tu escuela tal como aparece en tu credencial o constancia.</p>
            </div>

            @php
                $showFolio = session('requiere_folio') || $errors->has('ofolioboleta') || filled(old('ofolioboleta'));
            @endphp
            <div class="folio-field{{ $showFolio ? ' visible' : '' }}" id="folioField">
                <label for="ofolioboleta">Folio de boleta</label>
                <input
                    type="text"
                    name="ofolioboleta"
                    id="ofolioboleta"
                    value="{{ old('ofolioboleta') }}"
                    placeholder="Como aparece en tu boleta, ej. BF15250012345"
                    maxlength="40"
                    autocomplete="off"
                    @if ($showFolio) required @endif>
                <p class="cct-hint">Escríbelo exactamente como viene impreso en el documento.</p>
            </div>

            <button id="submitBtn" type="submit">
                Consultar boleta
            </button>

        </form>

    </div>

</div>

@if ($fondoLayoutUrl)
<div
    class="page-backdrop-band"
    aria-hidden="true"
    style="background-image:url('{{ $fondoLayoutUrl }}')">
</div>
@endif

<footer class="site-footer">
    <div class="site-footer-grid">
        <div class="site-footer-main">
            <div class="site-footer-col">
                <h3>Consulta de boletas</h3>
                <ul>
                    <li><a href="{{ url('/') }}">Inicio</a></li>
                    <li><a href="{{ url('/?modo=curp') }}" class="footer-nav-link" data-modo="curp">Consultar por CURP</a></li>
                    <li><a href="{{ url('/?modo=curp_cct') }}" class="footer-nav-link" data-modo="curp_cct">Consultar por CURP + CCT</a></li>
                </ul>
            </div>
            <div class="site-footer-col">
                <h3>Información</h3>
                <ul>
                    <li><a href="https://www.seiem.gob.mx" target="_blank" rel="noopener">Portal SEIEM</a></li>
                    <li><a href="https://www.gob.mx/sep" target="_blank" rel="noopener">Secretaría de Educación Pública</a></li>
                    <li><a href="https://www.dof.gob.mx" target="_blank" rel="noopener">Diario Oficial de la Federación</a></li>
                </ul>
            </div>
            <div class="site-footer-col">
                <h3>Contacto</h3>
                <p>

                    Servicios Educativos Integrados al Estado de México<br>
                    Profesor Agripín García Estrada No.1306, Santa Cruz Atzcapotzaltongo<br>
                    Toluca, Estado de México, C.P. 50030<br>
                    <a href="tel:+527222797700">(722) 279 77 00</a> ·
                    <a href="https://www.seiem.gob.mx" target="_blank" rel="noopener">www.seiem.gob.mx</a>
                </p>
            </div>
        </div>
        <aside class="site-footer-aside">
            <img src="{{ asset('images/logo.svg') }}" alt="Gobierno del Estado de México">
            <hr>
            <p class="aside-title">Secretaría de Educación del Estado de México</p>
            <p class="aside-sub">Consulta oficial de boletas escolares</p>
            <div class="site-footer-social">
                <a href="https://www.facebook.com/SEIedomex" target="_blank" rel="noopener noreferrer" aria-label="Facebook SEIEM">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M24 12.073C24 5.405 18.627 0 12 0S0 5.405 0 12.073c0 6.027 4.408 11.02 10.125 11.91v-8.385H7.078v-3.525h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.525h-2.796v8.385C19.592 23.093 24 18.1 24 12.073z"/></svg>
                </a>
                <a href="https://x.com/SEIEM_" target="_blank" rel="noopener noreferrer" aria-label="X (Twitter) SEIEM">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                </a>
            </div>
        </aside>
    </div>
    <div class="site-footer-bar">
        © {{ date('Y') }} Gobierno del Estado de México · Servicios Educativos Integrados al Estado de México
    </div>
</footer>

<script>

const form = document.getElementById('searchForm');
const submitBtn = document.getElementById('submitBtn');
const nivelSelect = document.getElementById('nivel');
const gradoSelect = document.getElementById('grado');
const modoInput = document.getElementById('modo');
const nivelGradoField = document.getElementById('nivelGradoField');
const cctField = document.getElementById('cctField');
const cctInput = document.getElementById('cct');
const folioField = document.getElementById('folioField');
const folioInput = document.getElementById('ofolioboleta');
const tabButtons = document.querySelectorAll('.search-tab');

const oldGrado = @json(old('grado'));
const oldNivel = @json(old('nivel'));
const oldModo = @json($initialModo);

function setModo(modo) {
    modoInput.value = modo;
    tabButtons.forEach(btn => {
        const active = btn.dataset.modo === modo;
        btn.classList.toggle('active', active);
        btn.setAttribute('aria-selected', active ? 'true' : 'false');
    });

    const showCct = modo === 'curp_cct';
    cctField.classList.toggle('visible', showCct);
    nivelGradoField.classList.toggle('hidden', showCct);

    cctInput.required = showCct;
    nivelSelect.required = !showCct;
    gradoSelect.required = !showCct;

    if (showCct) {
        nivelSelect.value = '';
        gradoSelect.innerHTML = '<option value="">Selecciona...</option>';
    } else {
        cctInput.value = '';
        if (oldNivel) {
            nivelSelect.value = oldNivel;
        }
        renderGrados();
    }

    updateSubmitState();
}

function renderGrados() {
    const nivel = nivelSelect.value;
    let max = 0;

    if (nivel === 'preescolar') max = 3;
    if (nivel === 'primaria') max = 6;
    if (nivel === 'secundaria') max = 3;

    gradoSelect.innerHTML = '<option value="">Selecciona...</option>';

    for (let i = 1; i <= max; i++) {
        const option = document.createElement('option');
        option.value = i;
        option.textContent = i;
        if (String(oldGrado) === String(i)) {
            option.selected = true;
        }
        gradoSelect.appendChild(option);
    }

}

function updateSubmitState() {
    if (modoInput.value !== 'curp_cct') {
        submitBtn.disabled = false;
        return;
    }

    submitBtn.disabled = cctInput.value.trim().length < 3;
}

tabButtons.forEach(btn => {
    btn.addEventListener('click', () => setModo(btn.dataset.modo));
});

document.querySelectorAll('.footer-nav-link[data-modo]').forEach(link => {
    link.addEventListener('click', (e) => {
        const modo = link.dataset.modo;
        const onBuscarPage = ['/', '/buscar'].includes(window.location.pathname);

        if (onBuscarPage && modo) {
            e.preventDefault();
            setModo(modo);

            const url = new URL(window.location.href);
            url.searchParams.set('modo', modo);
            window.history.replaceState({}, '', url);

            document.querySelector('.card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });
});

nivelSelect.addEventListener('change', renderGrados);
cctInput.addEventListener('input', updateSubmitState);

if (oldNivel) {
    nivelSelect.value = oldNivel;
}

renderGrados();
setModo(oldModo);

form.addEventListener('submit', function() {
    if (modoInput.value === 'curp_cct') {
        cctInput.value = cctInput.value.trim().toUpperCase();
    }
    if (folioInput && folioField.classList.contains('visible')) {
        folioInput.value = folioInput.value.trim().toUpperCase();
    }

    submitBtn.disabled = true;
    submitBtn.innerHTML = 'Generando boleta...';
});

/* Tinte isla: ocultar capa fixed al hacer scroll (el header no se toca) */
(function () {
    var root = document.documentElement;
    function syncIslandTint() {
        root.classList.toggle('is-scrolled', window.scrollY > 6);
    }
    window.addEventListener('scroll', syncIslandTint, { passive: true });
    syncIslandTint();
})();

</script>

</body>
</html>