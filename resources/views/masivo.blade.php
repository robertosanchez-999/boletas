<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Generacion Masiva de Boletas</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        body {
            margin: 0;
            font-family: 'Segoe UI', Tahoma, sans-serif;
            background: linear-gradient(135deg, rgb(175, 76, 76), #8A2036);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .card {
            background: #fff;
            padding: 30px 40px;
            border-radius: 12px;
            width: 480px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            text-align: center;
        }
        h2 { margin-bottom: 20px; color: #8A2036; }
        label {
            display: block;
            text-align: left;
            margin-top: 15px;
            font-weight: 600;
            color: #333;
        }
        select {
            width: 100%;
            padding: 10px;
            margin-top: 5px;
            border-radius: 8px;
            border: 1px solid #ccc;
            font-size: 14px;
            transition: 0.2s;
        }
        select:focus {
            border-color: #8A2036;
            outline: none;
            box-shadow: 0 0 5px rgba(175, 76, 76, 0.3);
        }
        select:disabled { background: #f0f0f0; }
        button {
            margin-top: 25px;
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 8px;
            background: rgb(125, 46, 46);
            color: white;
            font-size: 16px;
            cursor: pointer;
            transition: 0.3s;
        }
        button:hover { background: rgb(94, 27, 27); }
        button:disabled { background: #9E9E9E; cursor: not-allowed; }
        .error {
            background: #ffe5e5;
            color: #b00020;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 15px;
            font-size: 14px;
        }
        .info {
            margin-top: 12px;
            font-size: 13px;
            color: #666;
            text-align: left;
        }
        .spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid #fff;
            border-top-color: transparent;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            vertical-align: middle;
            margin-right: 6px;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        .back-link {
            display: inline-block;
            margin-top: 18px;
            color: #8A2036;
            text-decoration: none;
            font-size: 14px;
        }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>

<div class="card">
    <h2>Generacion masiva de boletas</h2>

    @if ($errors->any())
        <div class="error">{{ $errors->first() }}</div>
    @endif

    <form id="masivoForm" method="POST" action="/masivo">
        @csrf

        <label>Nivel educativo</label>
        <select name="nivel" id="nivel" required>
            <option value="">Selecciona...</option>
            <option value="preescolar" @selected(old('nivel') === 'preescolar')>Preescolar</option>
            <option value="primaria" @selected(old('nivel') === 'primaria')>Primaria</option>
            <option value="secundaria" @selected(old('nivel') === 'secundaria')>Secundaria</option>
        </select>

        <label>Grado</label>
        <select name="grado" id="grado" required>
            <option value="">Selecciona...</option>
        </select>

        <label>Escuela (CCT)</label>
        <input type="text" name="cct" id="cct" list="cctList" required disabled
               placeholder="Selecciona nivel y grado primero"
               autocomplete="off"
               style="width:100%; padding:10px; margin-top:5px; border-radius:8px; border:1px solid #ccc; font-size:14px; box-sizing:border-box;">
        <datalist id="cctList"></datalist>

        <div class="info" id="cctInfo"></div>

        <button id="submitBtn" type="submit" disabled>Generar boletas</button>
    </form>

    <a href="/" class="back-link">Volver a busqueda individual</a>
</div>

<script>
    const form = document.getElementById('masivoForm');
    const nivelSelect = document.getElementById('nivel');
    const gradoSelect = document.getElementById('grado');
    const cctInput = document.getElementById('cct');
    const cctList = document.getElementById('cctList');
    const submitBtn = document.getElementById('submitBtn');
    const cctInfo = document.getElementById('cctInfo');
    const oldGrado = @json(old('grado'));
    const oldCct = @json(old('cct'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

    function renderGrados() {
        const nivel = nivelSelect.value;
        let max = 0;
        if (nivel === 'preescolar') max = 3;
        if (nivel === 'primaria') max = 6;
        if (nivel === 'secundaria') max = 3;

        gradoSelect.innerHTML = '<option value="">Selecciona...</option>';
        for (let i = 1; i <= max; i++) {
            const opt = document.createElement('option');
            opt.value = String(i);
            opt.textContent = String(i);
            if (String(oldGrado) === String(i)) opt.selected = true;
            gradoSelect.appendChild(opt);
        }

        cctList.innerHTML = '';
        cctInput.value = '';
        cctInput.placeholder = 'Selecciona nivel y grado primero';
        cctInput.disabled = true;
        submitBtn.disabled = true;
        cctInfo.textContent = '';
    }

    let cctData = [];

    async function loadCcts() {
        const nivel = nivelSelect.value;
        const grado = gradoSelect.value;

        cctList.innerHTML = '';
        cctInput.value = '';
        cctData = [];

        if (!nivel || !grado) {
            cctInput.placeholder = 'Selecciona nivel y grado primero';
            cctInput.disabled = true;
            submitBtn.disabled = true;
            cctInfo.textContent = '';
            return;
        }

        cctInput.placeholder = 'Cargando escuelas...';
        cctInput.disabled = true;
        submitBtn.disabled = true;
        cctInfo.textContent = '';

        try {
            const resp = await fetch(`/masivo/ccts?nivel=${nivel}&grado=${grado}`, {
                headers: { 'Accept': 'application/json' }
            });
            const data = await resp.json();

            if (data.error) {
                cctInput.placeholder = 'Error al cargar';
                cctInfo.textContent = data.error;
                return;
            }

            if (data.length === 0) {
                cctInput.placeholder = 'No hay escuelas para este nivel/grado';
                return;
            }

            cctData = data;
            data.forEach(function(item) {
                const opt = document.createElement('option');
                opt.value = item.cct + ' - ' + item.escuela;
                cctList.appendChild(opt);
            });
            cctInput.disabled = false;
            cctInput.placeholder = 'Escribe la CCT o selecciona...';
            cctInfo.textContent = data.length + ' escuela(s) encontrada(s)';

            if (oldCct) {
                const match = data.find(d => d.cct === oldCct);
                if (match) cctInput.value = match.cct + ' - ' + match.escuela;
            }
        } catch (e) {
            cctInput.placeholder = 'Error de conexion';
            cctInfo.textContent = 'No se pudo conectar al servidor';
        }
    }

    nivelSelect.addEventListener('change', function() {
        renderGrados();
        loadCcts();
    });

    gradoSelect.addEventListener('change', loadCcts);

    cctInput.addEventListener('input', function() {
        submitBtn.disabled = !cctInput.value.trim();
    });

    form.addEventListener('submit', function(e) {
        const raw = cctInput.value.trim();
        const cctOnly = raw.split(' - ')[0].trim();
        if (!cctOnly) {
            e.preventDefault();
            return;
        }
        cctInput.value = cctOnly;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner"></span> Generando boletas...';
    });

    renderGrados();
    if (nivelSelect.value && gradoSelect.value) loadCcts();
</script>

</body>
</html>
