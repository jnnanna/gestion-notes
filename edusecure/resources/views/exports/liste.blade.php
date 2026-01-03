<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des Étudiants{{ $filiere ? ' - ' . $filiere->nom : '' }}</title>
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
            border-bottom: 2px solid #f59e0b;
            padding-bottom: 12px;
            margin-bottom: 15px;
        }
        .header h1 {
            font-size: 16px;
            color: #f59e0b;
            margin-bottom: 5px;
            text-transform: uppercase;
        }
        .header h2 {
            font-size: 11px;
            font-weight: normal;
            color: #666;
        }
        .meta-info {
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: 5px;
            padding: 10px 15px;
            margin-bottom: 15px;
        }
        .meta-row {
            display: inline-block;
            margin-right: 30px;
        }
        .meta-label {
            font-weight: bold;
            color: #92400e;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 9px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 6px 8px;
            text-align: left;
        }
        th {
            background: #f59e0b;
            color: white;
            font-weight: bold;
            font-size: 9px;
            text-transform: uppercase;
        }
        tr:nth-child(even) {
            background: #fffbeb;
        }
        .text-center {
            text-align: center;
        }
        .numero {
            background: #fef3c7;
            font-weight: bold;
            text-align: center;
            width: 30px;
        }
        .footer {
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px solid #ddd;
            font-size: 9px;
            color: #666;
            text-align: center;
        }
        .total-box {
            background: #1f2937;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            margin-top: 15px;
            text-align: center;
        }
        .total-value {
            font-size: 18px;
            font-weight: bold;
        }
        .total-label {
            font-size: 10px;
            opacity: 0.8;
        }
    </style>
</head>
<body>
    <div class="header">
        <div style="font-size: 14px; font-weight: bold; color: #f59e0b; margin-bottom: 5px;">EDUSECURE</div>
        <h1>Liste des Étudiants</h1>
        <h2>{{ $filiere?->nom ?? 'Toutes les filières' }}{{ $niveau ? " - Niveau $niveau" : '' }}</h2>
    </div>

    <div class="meta-info">
        @if($filiere)
            <span class="meta-row">
                <span class="meta-label">Filière :</span> {{ $filiere->nom }} ({{ $filiere->code }})
            </span>
            <span class="meta-row">
                <span class="meta-label">Département :</span> {{ $filiere->departement?->nom ?? 'N/A' }}
            </span>
        @endif
        @if($niveau)
            <span class="meta-row">
                <span class="meta-label">Niveau :</span> {{ $niveau }}
            </span>
        @endif
        <span class="meta-row">
            <span class="meta-label">Total :</span> {{ $etudiants->count() }} étudiant(s)
        </span>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 30px;" class="text-center">N°</th>
                <th style="width: 80px;">Matricule</th>
                <th>Nom</th>
                <th>Prénom</th>
                <th style="width: 80px;">Date Naiss.</th>
                <th>Email</th>
                <th style="width: 80px;">Téléphone</th>
                @unless($filiere)
                    <th>Filière</th>
                @endunless
                <th style="width: 50px;" class="text-center">Niveau</th>
            </tr>
        </thead>
        <tbody>
            @foreach($etudiants as $index => $etudiant)
            <tr>
                <td class="numero">{{ $index + 1 }}</td>
                <td>{{ $etudiant->matricule }}</td>
                <td style="text-transform: uppercase; font-weight: bold;">{{ $etudiant->nom }}</td>
                <td>{{ $etudiant->prenom }}</td>
                <td class="text-center">{{ $etudiant->date_naissance?->format('d/m/Y') ?? '-' }}</td>
                <td>{{ $etudiant->email ?? '-' }}</td>
                <td>{{ $etudiant->telephone ?? '-' }}</td>
                @unless($filiere)
                    <td>{{ $etudiant->filiere?->code ?? '-' }}</td>
                @endunless
                <td class="text-center">{{ $etudiant->niveau ?? '-' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="total-box">
        <span class="total-value">{{ $etudiants->count() }}</span>
        <span class="total-label">étudiant(s) au total</span>
    </div>

    <div class="footer">
        <p>Document généré le {{ $date_generation->format('d/m/Y à H:i') }}</p>
    </div>
</body>
</html>
