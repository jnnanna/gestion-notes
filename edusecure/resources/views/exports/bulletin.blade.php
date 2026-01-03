<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulletin de Notes - {{ $etudiant->nom }} {{ $etudiant->prenom }}</title>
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
            border-bottom: 2px solid #7c3aed;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .header h1 {
            font-size: 20px;
            color: #7c3aed;
            margin-bottom: 5px;
            text-transform: uppercase;
        }
        .header h2 {
            font-size: 13px;
            font-weight: normal;
            color: #666;
        }
        .student-card {
            background: linear-gradient(135deg, #7c3aed 0%, #5b21b6 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: table;
            width: 100%;
        }
        .student-photo {
            display: table-cell;
            width: 80px;
            vertical-align: top;
        }
        .student-photo-placeholder {
            width: 70px;
            height: 85px;
            background: rgba(255,255,255,0.2);
            border-radius: 5px;
            text-align: center;
            line-height: 85px;
            color: rgba(255,255,255,0.5);
            font-size: 30px;
        }
        .student-info {
            display: table-cell;
            vertical-align: top;
            padding-left: 20px;
        }
        .student-name {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 10px;
        }
        .student-details {
            font-size: 11px;
            opacity: 0.9;
        }
        .student-details div {
            margin-bottom: 3px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        th {
            background: #7c3aed;
            color: white;
            font-weight: bold;
            font-size: 10px;
            text-transform: uppercase;
        }
        tr:nth-child(even) {
            background: #faf5ff;
        }
        .text-center {
            text-align: center;
        }
        .note-cell {
            font-size: 14px;
            font-weight: bold;
            text-align: center;
        }
        .note-success {
            color: #059669;
        }
        .note-danger {
            color: #dc2626;
        }
        .result-box {
            background: #f5f3ff;
            border: 2px solid #7c3aed;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
        }
        .result-title {
            font-size: 14px;
            font-weight: bold;
            color: #7c3aed;
            margin-bottom: 15px;
            text-align: center;
        }
        .result-grid {
            display: table;
            width: 100%;
        }
        .result-item {
            display: table-cell;
            text-align: center;
            padding: 10px;
            border-right: 1px solid #e9d5ff;
        }
        .result-item:last-child {
            border-right: none;
        }
        .result-value {
            font-size: 22px;
            font-weight: bold;
            color: #5b21b6;
        }
        .result-label {
            font-size: 10px;
            color: #7c3aed;
            margin-top: 5px;
        }
        .decision-box {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            color: white;
            text-align: center;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
        }
        .decision-box.ajourne {
            background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%);
        }
        .decision-box.rattrapage {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }
        .decision-label {
            font-size: 10px;
            opacity: 0.9;
        }
        .decision-value {
            font-size: 20px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .mention-badge {
            display: inline-block;
            background: rgba(255,255,255,0.2);
            padding: 5px 15px;
            border-radius: 20px;
            margin-top: 10px;
            font-size: 11px;
        }
        .signature-section {
            margin-top: 40px;
            display: table;
            width: 100%;
        }
        .signature-box {
            display: table-cell;
            width: 50%;
            text-align: center;
            padding: 15px;
        }
        .signature-line {
            border-top: 1px solid #333;
            width: 180px;
            margin: 35px auto 8px;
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
        <div style="font-size: 14px; font-weight: bold; color: #7c3aed; margin-bottom: 5px;">EDUSECURE</div>
        <h1>Bulletin de Notes</h1>
        <h2>{{ $annee?->annee ?? 'Année N/A' }}{{ $semestre ? " - Semestre $semestre" : '' }}</h2>
    </div>

    <div class="student-card">
        <div class="student-photo">
            <div class="student-photo-placeholder">👤</div>
        </div>
        <div class="student-info">
            <div class="student-name">{{ $etudiant->nom }} {{ $etudiant->prenom }}</div>
            <div class="student-details">
                <div><strong>Matricule :</strong> {{ $etudiant->matricule }}</div>
                <div><strong>Date de naissance :</strong> {{ $etudiant->date_naissance?->format('d/m/Y') ?? 'N/A' }}</div>
                <div><strong>Filière :</strong> {{ $etudiant->filiere?->nom ?? 'N/A' }}</div>
                <div><strong>Niveau :</strong> {{ $etudiant->niveau ?? 'N/A' }}</div>
            </div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 80px;">Code</th>
                <th>Module</th>
                <th style="width: 60px;" class="text-center">Coef.</th>
                <th style="width: 60px;" class="text-center">Crédits</th>
                <th style="width: 80px;" class="text-center">Note/20</th>
                <th style="width: 80px;" class="text-center">Statut</th>
            </tr>
        </thead>
        <tbody>
            @foreach($notes as $note)
            <tr>
                <td>{{ $note->feuilleNote->module?->code ?? 'N/A' }}</td>
                <td>{{ $note->feuilleNote->module?->nom ?? 'N/A' }}</td>
                <td class="text-center">{{ $note->feuilleNote->module?->coefficient ?? 1 }}</td>
                <td class="text-center">{{ $note->feuilleNote->module?->credits ?? 0 }}</td>
                <td class="note-cell {{ $note->note >= 10 ? 'note-success' : 'note-danger' }}">
                    {{ number_format($note->note, 2) }}
                </td>
                <td class="text-center">
                    @if($note->note >= 10)
                        <span style="color: #059669; font-weight: bold;">✓ Validé</span>
                    @else
                        <span style="color: #dc2626; font-weight: bold;">✗ Non validé</span>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="result-box">
        <div class="result-title">Résultats du {{ $semestre ? "Semestre $semestre" : 'Période' }}</div>
        <div class="result-grid">
            <div class="result-item">
                <div class="result-value">{{ $moyenne }}/20</div>
                <div class="result-label">Moyenne Générale</div>
            </div>
            <div class="result-item">
                <div class="result-value">{{ $credits_valides }}</div>
                <div class="result-label">Crédits Validés</div>
            </div>
            <div class="result-item">
                <div class="result-value">{{ $rang['position'] ?? '-' }}/{{ $rang['total'] ?? '-' }}</div>
                <div class="result-label">Rang dans la Promotion</div>
            </div>
        </div>
    </div>

    @php
        $decisionClass = match($decision) {
            'Admis' => '',
            'Rattrapage' => 'rattrapage',
            default => 'ajourne',
        };
    @endphp
    <div class="decision-box {{ $decisionClass }}">
        <div class="decision-label">Décision du Jury</div>
        <div class="decision-value">{{ $decision }}</div>
        @if($moyenne >= 10)
            <div class="mention-badge">Mention : {{ $mention ?? 'Passable' }}</div>
        @endif
    </div>

    <div class="signature-section">
        <div class="signature-box">
            <div>Le Responsable Pédagogique</div>
            <div class="signature-line"></div>
        </div>
        <div class="signature-box">
            <div>Le Chef de Département</div>
            <div class="signature-line"></div>
        </div>
    </div>

    <div class="footer">
        <p>Document généré le {{ $date_generation->format('d/m/Y à H:i') }}</p>
        <p>Ce bulletin est un document officiel délivré par l'établissement.</p>
    </div>
</body>
</html>
