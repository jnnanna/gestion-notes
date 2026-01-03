<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relevé de Notes - {{ $etudiant->nom }} {{ $etudiant->prenom }}</title>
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
            border-bottom: 2px solid #135bec;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .header h1 {
            font-size: 18px;
            color: #135bec;
            margin-bottom: 5px;
        }
        .header h2 {
            font-size: 14px;
            font-weight: normal;
            color: #666;
        }
        .logo {
            margin-bottom: 10px;
        }
        .info-section {
            display: table;
            width: 100%;
            margin-bottom: 20px;
            background: #f8f9fc;
            padding: 15px;
            border-radius: 5px;
        }
        .info-row {
            display: table-row;
        }
        .info-label {
            display: table-cell;
            font-weight: bold;
            padding: 3px 15px 3px 0;
            width: 150px;
            color: #4c669a;
        }
        .info-value {
            display: table-cell;
            padding: 3px 0;
        }
        .semester-section {
            margin-bottom: 25px;
        }
        .semester-title {
            background: #135bec;
            color: white;
            padding: 8px 15px;
            font-weight: bold;
            font-size: 12px;
            margin-bottom: 0;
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
            background: #f0f4f8;
            font-weight: bold;
            color: #4c669a;
            font-size: 10px;
            text-transform: uppercase;
        }
        td {
            font-size: 11px;
        }
        .text-center {
            text-align: center;
        }
        .text-right {
            text-align: right;
        }
        .note-cell {
            font-weight: bold;
            text-align: center;
        }
        .note-success {
            color: #059669;
        }
        .note-danger {
            color: #dc2626;
        }
        .summary-box {
            background: linear-gradient(135deg, #135bec 0%, #0f4bc4 100%);
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }
        .summary-title {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 15px;
            border-bottom: 1px solid rgba(255,255,255,0.3);
            padding-bottom: 10px;
        }
        .summary-grid {
            display: table;
            width: 100%;
        }
        .summary-item {
            display: table-cell;
            text-align: center;
            padding: 10px;
        }
        .summary-value {
            font-size: 24px;
            font-weight: bold;
        }
        .summary-label {
            font-size: 10px;
            opacity: 0.8;
            margin-top: 5px;
        }
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            font-size: 10px;
            color: #666;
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
            padding: 20px;
        }
        .signature-line {
            border-top: 1px solid #333;
            width: 200px;
            margin: 40px auto 10px;
        }
        .mention {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: bold;
        }
        .mention-tb { background: #059669; color: white; }
        .mention-b { background: #10b981; color: white; }
        .mention-ab { background: #f59e0b; color: white; }
        .mention-p { background: #6b7280; color: white; }
        .mention-i { background: #dc2626; color: white; }
    </style>
</head>
<body>
    <div class="header">
        <div class="logo">
            <strong style="font-size: 16px; color: #135bec;">EDUSECURE</strong>
        </div>
        <h1>RELEVÉ DE NOTES</h1>
        <h2>Année Académique {{ $annee?->annee ?? 'N/A' }}</h2>
    </div>

    <div class="info-section">
        <div class="info-row">
            <span class="info-label">Matricule :</span>
            <span class="info-value">{{ $etudiant->matricule }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Nom & Prénom :</span>
            <span class="info-value">{{ $etudiant->nom }} {{ $etudiant->prenom }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Date de naissance :</span>
            <span class="info-value">{{ $etudiant->date_naissance?->format('d/m/Y') ?? 'N/A' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Filière :</span>
            <span class="info-value">{{ $etudiant->filiere?->nom ?? 'N/A' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Département :</span>
            <span class="info-value">{{ $etudiant->filiere?->departement?->nom ?? 'N/A' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Niveau :</span>
            <span class="info-value">{{ $etudiant->niveau ?? 'N/A' }}</span>
        </div>
    </div>

    @foreach($notes_par_semestre as $semestre => $notes)
    <div class="semester-section">
        <div class="semester-title">Semestre {{ $semestre }}</div>
        <table>
            <thead>
                <tr>
                    <th style="width: 80px;">Code</th>
                    <th>Module</th>
                    <th style="width: 50px;" class="text-center">Coef.</th>
                    <th style="width: 50px;" class="text-center">Créd.</th>
                    <th style="width: 60px;" class="text-center">Note/20</th>
                    <th style="width: 80px;" class="text-center">Résultat</th>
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
                            <span style="color: #059669;">Validé</span>
                        @else
                            <span style="color: #dc2626;">Non validé</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endforeach

    <div class="summary-box">
        <div class="summary-title">Récapitulatif</div>
        <div class="summary-grid">
            <div class="summary-item">
                <div class="summary-value">{{ $moyenne_generale }}/20</div>
                <div class="summary-label">Moyenne Générale</div>
            </div>
            <div class="summary-item">
                <div class="summary-value">{{ $credits_valides }}</div>
                <div class="summary-label">Crédits Validés</div>
            </div>
            <div class="summary-item">
                <div class="summary-value">
                    @php
                        $mention = match(true) {
                            $moyenne_generale >= 16 => ['Très Bien', 'tb'],
                            $moyenne_generale >= 14 => ['Bien', 'b'],
                            $moyenne_generale >= 12 => ['Assez Bien', 'ab'],
                            $moyenne_generale >= 10 => ['Passable', 'p'],
                            default => ['Insuffisant', 'i'],
                        };
                    @endphp
                    <span class="mention mention-{{ $mention[1] }}">{{ $mention[0] }}</span>
                </div>
                <div class="summary-label">Mention</div>
            </div>
        </div>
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
        <p><strong>Document généré le :</strong> {{ $date_generation->format('d/m/Y à H:i') }}</p>
        <p>Ce document est un relevé officiel délivré par l'établissement.</p>
    </div>
</body>
</html>
