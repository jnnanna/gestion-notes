<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapport Statistique{{ $filiere ? ' - ' . $filiere->nom : ' Global' }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 11px;
            line-height: 1.4;
            color: #333;
            padding: 20px;
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #6366f1;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .header h1 {
            font-size: 18px;
            color: #6366f1;
            margin-bottom: 5px;
            text-transform: uppercase;
        }
        .header h2 {
            font-size: 12px;
            font-weight: normal;
            color: #666;
        }
        .summary-cards {
            display: table;
            width: 100%;
            margin-bottom: 25px;
        }
        .summary-card {
            display: table-cell;
            width: 25%;
            padding: 5px;
            vertical-align: top;
        }
        .card-inner {
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            color: white;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
        }
        .card-inner.success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }
        .card-inner.warning {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }
        .card-inner.danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }
        .card-value {
            font-size: 24px;
            font-weight: bold;
        }
        .card-label {
            font-size: 9px;
            opacity: 0.9;
            margin-top: 5px;
        }
        .section {
            margin-bottom: 25px;
        }
        .section-title {
            font-size: 14px;
            font-weight: bold;
            color: #6366f1;
            margin-bottom: 15px;
            padding-bottom: 8px;
            border-bottom: 2px solid #e0e7ff;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px 10px;
            text-align: left;
        }
        th {
            background: #6366f1;
            color: white;
            font-weight: bold;
            font-size: 10px;
            text-transform: uppercase;
        }
        tr:nth-child(even) {
            background: #f5f3ff;
        }
        .text-center {
            text-align: center;
        }
        .text-right {
            text-align: right;
        }
        .distribution-box {
            background: #f5f3ff;
            border: 1px solid #c7d2fe;
            border-radius: 8px;
            padding: 15px;
        }
        .distribution-row {
            display: table;
            width: 100%;
            margin-bottom: 8px;
        }
        .distribution-label {
            display: table-cell;
            width: 80px;
            font-weight: bold;
            color: #4f46e5;
        }
        .distribution-bar-container {
            display: table-cell;
            padding: 0 10px;
        }
        .distribution-bar {
            height: 20px;
            background: #6366f1;
            border-radius: 3px;
            min-width: 5px;
        }
        .distribution-value {
            display: table-cell;
            width: 50px;
            text-align: right;
            font-weight: bold;
        }
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #ddd;
            font-size: 9px;
            color: #666;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <div style="font-size: 14px; font-weight: bold; color: #6366f1; margin-bottom: 5px;">EDUSECURE</div>
        <h1>Rapport Statistique</h1>
        <h2>
            {{ $annee?->annee ?? 'Toutes les années' }} 
            {{ $filiere ? ' - ' . $filiere->nom : ' - Toutes filières' }}
        </h2>
    </div>

    <div class="summary-cards">
        <div class="summary-card">
            <div class="card-inner">
                <div class="card-value">{{ $stats['nb_etudiants'] ?? 0 }}</div>
                <div class="card-label">Étudiants</div>
            </div>
        </div>
        <div class="summary-card">
            <div class="card-inner success">
                <div class="card-value">{{ $stats['moyenne_generale'] ?? 0 }}/20</div>
                <div class="card-label">Moyenne Générale</div>
            </div>
        </div>
        <div class="summary-card">
            <div class="card-inner warning">
                <div class="card-value">{{ $stats['taux_reussite'] ?? 0 }}%</div>
                <div class="card-label">Taux de Réussite</div>
            </div>
        </div>
        <div class="summary-card">
            <div class="card-inner danger">
                <div class="card-value">{{ $stats['nb_notes'] ?? 0 }}</div>
                <div class="card-label">Notes Enregistrées</div>
            </div>
        </div>
    </div>

    <div class="section">
        <div class="section-title">Indicateurs Statistiques</div>
        <table>
            <tr>
                <th style="width: 50%;">Indicateur</th>
                <th>Valeur</th>
            </tr>
            <tr>
                <td>Note Maximale</td>
                <td class="text-center" style="font-weight: bold; color: #059669;">{{ $stats['note_max'] ?? 0 }}/20</td>
            </tr>
            <tr>
                <td>Note Minimale</td>
                <td class="text-center" style="font-weight: bold; color: #dc2626;">{{ $stats['note_min'] ?? 0 }}/20</td>
            </tr>
            <tr>
                <td>Médiane</td>
                <td class="text-center" style="font-weight: bold;">{{ $stats['mediane'] ?? 0 }}/20</td>
            </tr>
            <tr>
                <td>Écart-type</td>
                <td class="text-center" style="font-weight: bold;">{{ $stats['ecart_type'] ?? 0 }}</td>
            </tr>
        </table>
    </div>

    @if(!empty($stats['distribution']))
    <div class="section">
        <div class="section-title">Distribution des Notes</div>
        <div class="distribution-box">
            @php
                $maxCount = max($stats['distribution'] ?? [1]);
            @endphp
            @foreach($stats['distribution'] as $range => $count)
            <div class="distribution-row">
                <span class="distribution-label">{{ $range }}</span>
                <span class="distribution-bar-container">
                    <div class="distribution-bar" style="width: {{ ($count / max($maxCount, 1)) * 100 }}%;"></div>
                </span>
                <span class="distribution-value">{{ $count }}</span>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    @if(!empty($stats['par_module']))
    <div class="section">
        <div class="section-title">Statistiques par Module</div>
        <table>
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Module</th>
                    <th class="text-center">Nb Notes</th>
                    <th class="text-center">Moyenne</th>
                    <th class="text-center">Taux Réussite</th>
                </tr>
            </thead>
            <tbody>
                @foreach($stats['par_module'] as $module)
                <tr>
                    <td>{{ $module['code'] }}</td>
                    <td>{{ $module['nom'] }}</td>
                    <td class="text-center">{{ $module['stats']['nb_notes'] ?? 0 }}</td>
                    <td class="text-center" style="font-weight: bold;">{{ $module['stats']['moyenne'] ?? 0 }}/20</td>
                    <td class="text-center">{{ $module['stats']['taux_reussite'] ?? 0 }}%</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <div class="footer">
        <p>Rapport généré le {{ $date_generation->format('d/m/Y à H:i') }}</p>
        <p>Les données présentées sont calculées à partir des notes validées dans le système.</p>
    </div>
</body>
</html>
