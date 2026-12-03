<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lista de asistentes · {{ $congreso->nombre }}</title>
    <style>
        body { color: #111; font: 12pt Arial, sans-serif; margin: 24px; }
        h1, p { text-align: center; margin: 0 0 8px; }
        .actions { margin: 20px 0; text-align: center; }
        button { font: inherit; padding: 8px 16px; }
        table { border-collapse: collapse; margin-top: 24px; width: 100%; }
        th, td { border: 1px solid #333; padding: 9px 8px; text-align: left; }
        th { background: #eee; }
        .firma-linea { border-bottom: 1px solid #333; display: block; height: 20px; }
        @media print {
            body { margin: 12mm; }
            .actions { display: none; }
            tr { break-inside: avoid; }
        }
    </style>
</head>
<body>
    <h1>{{ $congreso->nombre }}</h1>
    <p>Lista de asistentes · {{ $congreso->fecha_inicio->format('d/m/Y') }}–{{ $congreso->fecha_fin->format('d/m/Y') }}</p>
    <div class="actions"><button type="button" onclick="window.print()">Imprimir</button></div>
    <table>
        <thead>
            <tr><th>#</th><th>Nombre</th><th>Matrícula / número de trabajador</th><th>Firma</th></tr>
        </thead>
        <tbody>
            @forelse ($asistentes as $indice => $asistente)
                <tr>
                    <td>{{ $indice + 1 }}</td>
                    <td>{{ trim($asistente->nombres.' '.$asistente->apellidos) }}</td>
                    <td>{{ $asistente->matricula_numtrabajador ?? '' }}</td>
                    <td><span class="firma-linea">&nbsp;</span></td>
                </tr>
            @empty
                <tr><td colspan="4">No hay asistentes registrados.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
