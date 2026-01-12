<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Procès-Verbal de Délibération - {{ $filiere->nom }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 10px;
            line-height: 1.3;
            color: #333;
            padding: 15px;
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #059669;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .header h1 {
            font-size: 16px;
            color: #059669;
            margin-bottom: 5px;
            text-transform: uppercase;
        }
        .header h2 {
            font-size: 12px;
            font-weight: normal;
            color: #666;
        }
        .meta-info {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 5px;
            padding: 10px 15px;
            margin-bottom: 20px;
            display: table;
            width: 100%;
        }
        .meta-row {
            display: table-row;
        }
        .meta-cell {
            display: table-cell;
            padding: 3px 0;
        }
        .meta-label {
            font-weight: bold;
            color: #166534;
            width: 150px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
            font-size: 9px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 6px 8px;
            text-align: left;
        }
        th {
            background: #059669;
            color: white;
            font-weight: bold;
            font-size: 9px;
            text-transform: uppercase;
        }
        tr:nth-child(even) {
            background: #f9fafb;
        }
        .text-center {
            text-align: center;
        }
        .text-right {
            text-align: right;
        }
        .rang {
            background: #f0fdf4;
            font-weight: bold;
            text-align: center;
        }
        .moyenne {
            font-weight: bold;
            text-align: center;
        }
        .moyenne-success {
            color: #059669;
        }
        .moyenne-danger {
            color: #dc2626;
        }
        .decision {
            font-weight: bold;
            text-align: center;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 8px;
        }
        .decision-admis {
            background: #dcfce7;
            color: #166534;
        }
        .decision-rattrapage {
            background: #fef3c7;
            color: #92400e;
        }
        .decision-ajourne {
            background: #fee2e2;
            color: #991b1b;
        }
        .stats-box {
            background: #1f2937;
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
            display: table;
            width: 100%;
        }
        .stats-title {
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 10px;
            border-bottom: 1px solid #4b5563;
            padding-bottom: 8px;
        }
        .stats-grid {
            display: table-row;
        }
        .stat-item {
            display: table-cell;
            text-align: center;
            padding: 10px;
            width: 25%;
        }
        .stat-value {
            font-size: 20px;
            font-weight: bold;
            color: #10b981;
        }
        .stat-label {
            font-size: 9px;
            color: #9ca3af;
            margin-top: 3px;
        }
        .signature-section {
            margin-top: 30px;
            display: table;
            width: 100%;
        }
        .signature-box {
            display: table-cell;
            width: 33%;
            text-align: center;
            padding: 10px;
            font-size: 10px;
        }
        .signature-line {
            border-top: 1px solid #333;
            width: 150px;
            margin: 30px auto 5px;
        }
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #ddd;
            font-size: 9px;
            color: #666;
            text-align: center;
        }
        .page-break {
            page-break-after: always;
        }
    </style>
</head>
<body>
    <div class="header">
        <div style="font-size: 14px; font-weight: bold; color: #059669; margin-bottom: 5px;">EDUSECURE</div>
        <h1>PROCÈS-VERBAL DE DÉLIBÉRATION</h1>
        <h2>Année Académique {{ $annee?->annee ?? 'N/A' }}{{ $semestre ? " - Semestre $semestre" : '' }}</h2>
    </div>

    <div class="meta-info">
        <div class="meta-row">
            <span class="meta-cell meta-label">Filière :</span>
            <span class="meta-cell">{{ $filiere->nom }} ({{ $filiere->code }})</span>
        </div>
        <div class="meta-row">
            <span class="meta-cell meta-label">Département :</span>
            <span class="meta-cell">{{ $filiere->departement?->nom ?? 'N/A' }}</span>
        </div>
        <div class="meta-row">
            <span class="meta-cell meta-label">Date de délibération :</span>
            <span class="meta-cell">{{ $date_generation->format('d/m/Y') }}</span>
        </div>
        <div class="meta-row">
            <span class="meta-cell meta-label">Nombre d'étudiants :</span>
            <span class="meta-cell">{{ $stats['total'] }}</span>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 40px;" class="text-center">Rang</th>
                <th style="width: 80px;">Matricule</th>
                <th>Nom & Prénom</th>
                <th style="width: 70px;" class="text-center">Moyenne</th>
                <th style="width: 80px;" class="text-center">Décision</th>
            </tr>
        </thead>
        <tbody>
            @foreach($resultats as $resultat)
            <tr>
                <td class="rang">{{ $resultat['rang'] }}</td>
                <td>{{ $resultat['etudiant']->matricule }}</td>
                <td>{{ $resultat['etudiant']->nom }} {{ $resultat['etudiant']->prenom }}</td>
                <td class="moyenne {{ $resultat['moyenne'] >= 10 ? 'moyenne-success' : 'moyenne-danger' }}">
                    {{ number_format($resultat['moyenne'], 2) }}/20
                </td>
                <td class="text-center">
                    @php
                        $decisionClass = match($resultat['decision']) {
                            'Admis' => 'decision-admis',
                            'Rattrapage' => 'decision-rattrapage',
                            default => 'decision-ajourne',
                        };
                    @endphp
                    <span class="decision {{ $decisionClass }}">{{ $resultat['decision'] }}</span>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="stats-box">
        <div class="stats-title">Statistiques de la Promotion</div>
        <div class="stats-grid">
            <div class="stat-item">
                <div class="stat-value">{{ $stats['total'] }}</div>
                <div class="stat-label">Total Étudiants</div>
            </div>
            <div class="stat-item">
                <div class="stat-value" style="color: #10b981;">{{ $stats['admis'] }}</div>
                <div class="stat-label">Admis</div>
            </div>
            <div class="stat-item">
                <div class="stat-value" style="color: #f59e0b;">{{ $stats['ajourne'] }}</div>
                <div class="stat-label">Ajournés</div>
            </div>
            <div class="stat-item">
                <div class="stat-value">{{ $stats['moyenne_promo'] }}/20</div>
                <div class="stat-label">Moyenne Promotion</div>
            </div>
        </div>
    </div>

    <div class="signature-section">
        <div class="signature-box">
            <div>Le Responsable Pédagogique</div>
            <div class="signature-line"></div>
        </div>
        <div class="signature-box">
            <div>Le Chef de Filière</div>
            <div class="signature-line"></div>
        </div>
        <div class="signature-box">
            <div>Le Chef de Département</div>
            <div class="signature-line"></div>
        </div>
    </div>

    <div class="footer">
        <p>Document généré le {{ $date_generation->format('d/m/Y à H:i') }} | Référence : PV-{{ $filiere->code }}-{{ $annee?->annee ?? 'N/A' }}</p>
        <p>Ce procès-verbal fait foi et engage l'établissement.</p>
    </div>
</body>
</html>
