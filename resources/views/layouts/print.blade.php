<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Rapport hebdomadaire')</title>
    <style>
        :root {
            --ink: #10211f;
            --teal: #0f5f5c;
            --muted: #52615f;
            --line: #dce7e4;
            --mint: #e6f0ee;
            --red: #dc2626;
            --amber: #d97706;
            --green: #16a34a;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: #d7e2e0;
            color: var(--ink);
            font-family: 'Plus Jakarta Sans', 'Segoe UI', Arial, sans-serif;
            font-size: 10pt;
            line-height: 1.45;
            padding: 76px 16px 36px;
        }

        .icon {
            width: 18px;
            height: 18px;
            fill: none;
            stroke: currentColor;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .no-print {
            position: fixed;
            inset: 0 0 auto;
            z-index: 20;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 12px 20px;
            background: #fff;
            border-bottom: 1px solid var(--line);
        }

        .no-print a,
        .no-print button {
            font: inherit;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }

        .toolbar-link { color: var(--teal); }

        .toolbar-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            padding: 0 16px;
            border-radius: 12px;
            border: 1px solid var(--line);
            background: #fff;
            color: var(--ink);
        }

        .button.primary {
            background: var(--teal);
            border-color: var(--teal);
            color: #fff;
        }

        .sheet {
            width: 100%;
            max-width: 210mm;
            margin: 0 auto;
            padding: 13mm;
            background: #fff;
            border: 1px solid var(--line);
            box-shadow: 0 12px 32px rgba(16, 33, 31, .12);
        }

        .report-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 24px;
            padding-bottom: 12px;
            border-bottom: 2px solid var(--teal);
        }

        .report-brand {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            min-width: 0;
        }

        .report-logo {
            width: auto;
            height: 36px;
            flex: none;
        }

        .brand-mark {
            display: grid;
            place-items: center;
            width: 34px;
            height: 34px;
            flex: none;
            border-radius: 10px;
            background: var(--mint);
            color: var(--teal);
        }

        .eyebrow {
            margin: 0;
            color: var(--muted);
            font-size: 8.5pt;
            font-weight: 600;
        }

        h1 {
            margin: 3px 0 0;
            font-size: 15pt;
            line-height: 1.2;
            letter-spacing: -.02em;
        }

        .brandline {
            margin: 2px 0 0;
            color: var(--teal);
            font-size: 8.5pt;
            font-weight: 600;
        }

        .report-meta {
            flex: none;
            min-width: 230px;
            margin: 0;
            font-size: 8.5pt;
        }

        .report-meta p {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin: 0 0 4px;
        }

        .report-meta span { color: var(--muted); }
        .report-meta strong { font-weight: 600; text-align: right; }

        .report-section { margin-top: 18px; }

        .section-heading {
            margin: 0 0 8px;
            font-size: 10.5pt;
            font-weight: 600;
            letter-spacing: -.01em;
        }

        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 8px;
        }

        .kpi {
            padding: 10px;
            border: 1px solid var(--line);
            border-radius: 10px;
            background: #fbfdfc;
        }

        .kpi span {
            display: block;
            color: var(--muted);
            font-size: 7.5pt;
            line-height: 1.3;
        }

        .kpi strong {
            display: block;
            margin-top: 4px;
            font-size: 18pt;
            line-height: 1;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5pt;
        }

        .report-table th,
        .report-table td {
            padding: 7px 8px;
            border-bottom: 1px solid var(--line);
            text-align: left;
            vertical-align: top;
        }

        .report-table th {
            background: #f4f8f7;
            color: var(--muted);
            font-size: 7.5pt;
            font-weight: 600;
        }

        .report-table td.num {
            text-align: right;
            white-space: nowrap;
        }

        .report-table .empty {
            color: var(--muted);
            text-align: center;
        }

        .report-status {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            white-space: nowrap;
            font-weight: 600;
        }

        .status-dot {
            width: 7px;
            height: 7px;
            border-radius: 999px;
            background: currentColor;
        }

        .status-detectee { color: var(--amber); }
        .status-validee { color: var(--red); }
        .status-rejetee { color: var(--muted); }
        .status-cloturee { color: var(--green); }
        .status-obsolete { color: var(--muted); }

        .message-title { font-weight: 600; }
        .message-author { display: block; margin-top: 2px; color: var(--muted); font-size: 7.5pt; }

        .report-footer {
            margin-top: 22px;
            padding-top: 10px;
            border-top: 1px solid var(--line);
            color: var(--muted);
            font-size: 7.5pt;
        }

        .report-footer p { margin: 0 0 4px; }

        @media print {
            @page { size: A4; margin: 12mm 11mm 14mm; }

            body {
                padding: 0;
                background: #fff;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .no-print { display: none !important; }

            .sheet {
                max-width: none;
                margin: 0;
                padding: 0;
                border: 0;
                box-shadow: none;
            }

            .report-section { break-inside: avoid; }
            .report-table tr { break-inside: avoid; }
            .report-footer { break-inside: avoid; }
        }
    </style>
</head>
<body>
    @include('partials.icons')

    <div class="no-print" role="toolbar" aria-label="Actions du rapport">
        <a href="{{ route('supervisor.dashboard') }}" class="toolbar-link">Retour au tableau de bord</a>
        <div class="toolbar-actions">
            <a href="{{ route('supervisor.report.csv') }}" class="button">Télécharger le CSV</a>
            <button type="button" class="button primary" onclick="window.print()">Imprimer / Enregistrer en PDF</button>
        </div>
    </div>

    <main class="sheet">
        @yield('content')
    </main>
</body>
</html>
