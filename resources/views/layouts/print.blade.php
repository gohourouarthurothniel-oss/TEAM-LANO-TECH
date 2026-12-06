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

        /* Aperçu mobile : le rapport reste lisible sans défilement horizontal.
           La mise en page A4 est conservée telle quelle à l'impression. */
        @media screen and (max-width: 720px) {
            body {
                padding: 12px 8px 24px;
                font-size: 10pt;
            }

            .no-print {
                position: static;
                display: flex;
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
                margin-bottom: 10px;
                padding: 10px 12px;
                border: 1px solid var(--line);
                border-radius: 14px;
                box-shadow: 0 4px 12px rgba(16, 33, 31, .08);
            }

            .toolbar-link {
                display: flex;
                align-items: center;
                justify-content: center;
                min-height: 44px;
                padding: 0 12px;
                border-radius: 10px;
                background: #f4f8f7;
                text-align: center;
            }

            .toolbar-actions {
                display: grid;
                grid-template-columns: 1fr;
                gap: 8px;
            }

            .button {
                min-height: 44px;
                padding: 6px 12px;
                font-size: 12px;
                line-height: 1.25;
            }

            .sheet {
                padding: 16px;
                border-radius: 16px;
                box-shadow: 0 6px 18px rgba(16, 33, 31, .10);
            }

            .report-header {
                flex-direction: column;
                gap: 12px;
                padding-bottom: 10px;
            }

            .report-logo { height: 30px; }

            h1 { font-size: 13pt; }

            .report-meta {
                width: 100%;
                min-width: 0;
                padding-top: 8px;
                border-top: 1px solid var(--line);
            }

            .report-meta p { margin-bottom: 3px; }

            .kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 7px;
            }

            .kpi { padding: 9px; }
            .kpi span { font-size: 8pt; }
            .kpi strong { font-size: 16pt; }
            .kpi:last-child { grid-column: 1 / -1; }

            .report-section { margin-top: 16px; }

            /* Tableaux en cartes empilées : plus de colonnes coupées. */
            .report-table { font-size: 9pt; }
            .report-table thead { display: none; }

            .report-table tbody,
            .report-table tr,
            .report-table td {
                display: block;
                width: 100%;
            }

            .report-table tr {
                margin-bottom: 8px;
                padding: 10px 12px;
                border: 1px solid var(--line);
                border-radius: 10px;
                background: #fbfdfc;
            }

            .report-table td {
                padding: 5px 0;
                border-bottom: 1px dashed var(--line);
                text-align: left;
            }

            .report-table td:last-child { border-bottom: 0; }

            .report-table td::before {
                content: attr(data-label);
                display: block;
                margin-bottom: 2px;
                color: var(--muted);
                font-size: 8pt;
                font-weight: 600;
            }

            .report-table td.num { text-align: left; }

            .report-table td[colspan] {
                border-bottom: 0;
                text-align: center;
            }

            .report-table td[colspan]::before { content: none; }

            .message-author { text-align: left; }
        }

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
