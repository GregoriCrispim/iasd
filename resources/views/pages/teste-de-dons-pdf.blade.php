<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Resultado do Teste de Dons Espirituais | IASD Central de Brasília</title>
    <style>
        @page {
            margin: 14mm 13mm 17mm 13mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9.5px;
            color: #1e293b;
            line-height: 1.42;
            margin: 0;
            padding: 0;
        }

        /* Cabeçalho institucional */
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            border-bottom: 2px solid #003366;
        }

        .header-table td {
            vertical-align: middle;
            padding: 0 0 8px 0;
        }

        .logo {
            width: 148px;
            height: auto;
            display: block;
        }

        .doc-kicker {
            font-size: 7.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: #d35400;
            margin: 0 0 2px 0;
        }

        .doc-title {
            font-size: 16px;
            font-weight: bold;
            color: #003366;
            margin: 0 0 3px 0;
            line-height: 1.15;
        }

        .doc-meta {
            font-size: 8.5px;
            color: #475569;
            margin: 0;
        }

        .doc-meta strong {
            color: #003366;
        }

        /* Destaque dos 3 principais dons */
        .hero-top {
            background: #003366;
            color: #ffffff;
            border-radius: 8px;
            padding: 10px 12px 11px 12px;
            margin-bottom: 9px;
        }

        .hero-top-kicker {
            font-size: 7.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.09em;
            color: #f5a623;
            margin: 0 0 7px 0;
        }

        .top-grid {
            width: 100%;
            border-collapse: collapse;
        }

        .top-card {
            width: 31.6%;
            background: #0a4275;
            border: 1px solid #2b6294;
            border-top: 3px solid #f5a623;
            border-radius: 6px;
            padding: 7px 9px;
            vertical-align: top;
        }

        .top-gap {
            width: 2.6%;
            padding: 0;
            border: 0;
        }

        .top-rank {
            font-size: 7.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #f5a623;
            margin: 0 0 2px 0;
        }

        .top-name {
            font-size: 11.5px;
            font-weight: bold;
            color: #ffffff;
            margin: 0 0 3px 0;
            line-height: 1.2;
        }

        .top-score {
            font-size: 8px;
            color: #dbeafe;
            margin: 0;
        }

        .hero-ties {
            margin: 6px 0 0 0;
            font-size: 7.5px;
            color: #cbd5e1;
        }

        /* Faixa de resumo */
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .summary-table td {
            width: 33.33%;
            background: #f8fafc;
            border: 1px solid #dbe4ee;
            padding: 6px 9px;
            text-align: center;
        }

        .summary-label {
            display: block;
            font-size: 7.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            margin-bottom: 1px;
        }

        .summary-value {
            display: block;
            font-size: 12px;
            font-weight: bold;
            color: #003366;
        }

        /* Títulos de seção */
        .section-heading {
            font-size: 10.5px;
            font-weight: bold;
            color: #003366;
            border-left: 3px solid #d35400;
            padding-left: 7px;
            margin: 0 0 4px 0;
        }

        .section-subtitle {
            font-size: 8px;
            color: #64748b;
            margin: 0 0 7px 0;
        }

        /* Tabela comparativa dos 25 dons (página 1) */
        .ranking-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #dbe4ee;
        }

        .ranking-table th {
            background: #f1f5f9;
            color: #334155;
            font-size: 7.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            padding: 5px 6px;
            border-bottom: 1px solid #cbd5e1;
            text-align: left;
        }

        .ranking-table th.col-pos {
            text-align: center;
        }

        .ranking-table th.col-pts,
        .ranking-table th.col-pct {
            text-align: right;
        }

        .ranking-table td {
            padding: 3.3px 6px;
            border-bottom: 1px solid #edf2f7;
            vertical-align: middle;
            font-size: 8.5px;
        }

        .ranking-table tr:nth-child(even) td {
            background: #fafcff;
        }

        .ranking-table tr.row-top td {
            background: #eef4fb;
        }

        .ranking-table tr:last-child td {
            border-bottom: 0;
        }

        .col-pos {
            width: 7%;
            text-align: center;
            font-weight: bold;
            color: #475569;
        }

        .row-top .col-pos {
            color: #d35400;
        }

        .col-name {
            width: 24%;
            font-weight: bold;
            color: #1e293b;
        }

        .row-top .col-name {
            color: #003366;
        }

        .col-bar {
            width: 47%;
        }

        .col-pts {
            width: 13%;
            text-align: right;
            color: #334155;
            white-space: nowrap;
        }

        .col-pct {
            width: 9%;
            text-align: right;
            font-weight: bold;
            color: #475569;
            white-space: nowrap;
        }

        .row-top .col-pct {
            color: #d35400;
        }

        .bar-track {
            width: 100%;
            height: 7px;
            background: #e2e8f0;
            border-radius: 4px;
            overflow: hidden;
        }

        .bar-fill {
            height: 7px;
            background: #4f7396;
            border-radius: 4px;
        }

        .bar-fill--top {
            background: #d35400;
        }

        /* Quebra para detalhamento */
        .page-break {
            page-break-before: always;
        }

        /* Cards detalhados de cada dom */
        .gift-card {
            border: 1px solid #e2e8f0;
            border-left: 3px solid #003366;
            border-radius: 6px;
            padding: 7px 10px 8px 10px;
            margin-bottom: 7px;
            background: #ffffff;
            page-break-inside: avoid;
        }

        .gift-card--top {
            border-color: #bfd3e8;
            border-left: 4px solid #d35400;
            background: #f7faff;
        }

        .gift-card-head {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }

        .gift-card-head td {
            padding: 0;
            vertical-align: middle;
        }

        .gift-rank-num {
            font-size: 11px;
            font-weight: bold;
            color: #d35400;
            margin-right: 4px;
        }

        .gift-title {
            font-size: 10.5px;
            font-weight: bold;
            color: #003366;
        }

        .gift-badge {
            display: inline;
            background: #d35400;
            color: #ffffff;
            font-size: 6.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 1.5px 5.5px;
            border-radius: 999px;
            margin-left: 5px;
            vertical-align: 1px;
        }

        .gift-points {
            text-align: right;
            font-size: 8.5px;
            font-weight: bold;
            color: #334155;
            white-space: nowrap;
        }

        .gift-bar-track {
            width: 100%;
            height: 4px;
            background: #e2e8f0;
            border-radius: 3px;
            overflow: hidden;
            margin-bottom: 5px;
        }

        .gift-bar-fill {
            height: 4px;
            background: #4f7396;
            border-radius: 3px;
        }

        .gift-bar-fill--top {
            background: #d35400;
        }

        .gift-desc {
            font-size: 8.8px;
            line-height: 1.44;
            color: #334155;
            margin: 0;
            text-align: justify;
        }

        /* Blocos finais (Nota do NUMCI + Próximo passo) */
        .closing-wrap {
            margin-top: 10px;
            page-break-inside: avoid;
        }

        .note-box {
            background: #f8fafc;
            border: 1px solid #dbe4ee;
            border-left: 4px solid #003366;
            border-radius: 6px;
            padding: 9px 11px;
            margin-bottom: 8px;
        }

        .note-title {
            font-size: 8.8px;
            font-weight: bold;
            color: #003366;
            margin: 0 0 3px 0;
        }

        .note-text {
            font-size: 8.5px;
            line-height: 1.48;
            color: #334155;
            margin: 0;
            text-align: justify;
        }

        .next-step-box {
            background: #003366;
            color: #ffffff;
            border-radius: 6px;
            border-left: 4px solid #f5a623;
            padding: 9px 12px;
        }

        .next-step-title {
            font-size: 9.2px;
            font-weight: bold;
            color: #f5a623;
            margin: 0 0 3px 0;
        }

        .next-step-text {
            font-size: 8.4px;
            line-height: 1.45;
            color: #e2e8f0;
            margin: 0;
        }

        .next-step-text strong {
            color: #ffffff;
        }

        /* Rodapé fixo em todas as páginas */
        .footer {
            position: fixed;
            bottom: -10.5mm;
            left: 0;
            right: 0;
            border-top: 1px solid #dbe4ee;
            padding-top: 4px;
            font-size: 7pt;
            color: #64748b;
        }
    </style>
</head>
<body>
    <div class="footer">
        IASD Central de Brasília · Teste de Dons Espirituais · adventistascentralbrasilia.org/teste-de-dons
    </div>

    {{-- Página 1: Cabeçalho, principais dons e visão comparativa dos 25 dons --}}
    <table class="header-table">
        <tr>
            <td style="width: 42%;">
                @if ($logoDataUri)
                    <img class="logo" src="{{ $logoDataUri }}" alt="IASD Central de Brasília">
                @else
                    <strong style="font-size: 12px; color: #003366;">IASD Central de Brasília</strong>
                @endif
            </td>
            <td style="width: 58%; text-align: right;">
                <p class="doc-kicker">Teste de Dons Espirituais</p>
                <p class="doc-title">Resultado do Teste de Dons</p>
                <p class="doc-meta">
                    @if ($participantName !== '')
                        <strong>Participante:</strong> {{ $participantName }} ·
                    @endif
                    Gerado em {{ $generatedAt->format('d/m/Y \à\s H:i') }}
                </p>
            </td>
        </tr>
    </table>

    <div class="hero-top">
        <p class="hero-top-kicker">Tendência dos seus principais dons</p>
        <table class="top-grid">
            <tr>
                @foreach ($topGifts as $gift)
                    @if (! $loop->first)
                        <td class="top-gap"></td>
                    @endif
                    <td class="top-card">
                        <p class="top-rank">{{ $gift['rank'] }}º lugar</p>
                        <p class="top-name">{{ $gift['name'] }}</p>
                        <p class="top-score">
                            {{ $gift['points'] }} de {{ $scored['max_points_per_gift'] }} pts ({{ $gift['percentage'] }}%)
                        </p>
                    </td>
                @endforeach
            </tr>
        </table>
        @if ($tiedTopGifts->isNotEmpty())
            <p class="hero-ties">
                Também empatado(s) nas 3 primeiras posições: {{ $tiedTopGifts->pluck('name')->implode(', ') }}.
            </p>
        @endif
    </div>

    <table class="summary-table">
        <tr>
            <td>
                <span class="summary-label">Afirmações respondidas</span>
                <span class="summary-value">{{ $scored['total_questions'] }}</span>
            </td>
            <td>
                <span class="summary-label">Dons avaliados</span>
                <span class="summary-value">{{ $scored['total_gifts'] }}</span>
            </td>
            <td>
                <span class="summary-label">Maior pontuação</span>
                <span class="summary-value">{{ $scored['highest_points'] }} de {{ $scored['max_points_per_gift'] }} pts</span>
            </td>
        </tr>
    </table>

    <p class="section-heading">Visão Geral dos {{ $scored['total_gifts'] }} Dons Espirituais</p>
    <p class="section-subtitle">
        Soma de cada dom: 5 afirmações × 1 a 4 pontos (máximo de {{ $scored['max_points_per_gift'] }} pontos por dom). Proporção calculada em relação à maior pontuação obtida.
    </p>

    <table class="ranking-table">
        <thead>
            <tr>
                <th class="col-pos">Pos.</th>
                <th class="col-name">Dom Espiritual</th>
                <th class="col-bar">Proporção</th>
                <th class="col-pts">Pontos</th>
                <th class="col-pct">%</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($results as $row)
                @php
                    $isTop = $row['rank'] <= 3;
                    $barWidth = max(2, min(100, (int) $row['percentage']));
                @endphp
                <tr class="{{ $isTop ? 'row-top' : '' }}">
                    <td class="col-pos">{{ $row['rank'] }}º</td>
                    <td class="col-name">{{ $row['name'] }}</td>
                    <td class="col-bar">
                        <div class="bar-track">
                            <div class="bar-fill {{ $isTop ? 'bar-fill--top' : '' }}" style="width: {{ $barWidth }}%;"></div>
                        </div>
                    </td>
                    <td class="col-pts">{{ $row['points'] }} / {{ $scored['max_points_per_gift'] }}</td>
                    <td class="col-pct">{{ $row['percentage'] }}%</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Páginas seguintes: descrição completa de cada dom + orientações --}}
    <div class="page-break"></div>

    <p class="section-heading">Descrição Detalhada dos Dons</p>
    <p class="section-subtitle">
        Lista completa ordenada da maior para a menor pontuação (empates mantêm a ordem do questionário).
    </p>

    @foreach ($results as $row)
        @php
            $isTop = $row['rank'] <= 3;
            $barWidth = max(2, min(100, (int) $row['percentage']));
        @endphp
        <div class="gift-card {{ $isTop ? 'gift-card--top' : '' }}">
            <table class="gift-card-head">
                <tr>
                    <td>
                        <span class="gift-rank-num">{{ $row['rank'] }}º</span>
                        <span class="gift-title">{{ $row['name'] }}</span>
                        @if ($isTop)
                            <span class="gift-badge">Destaque</span>
                        @endif
                    </td>
                    <td class="gift-points">
                        {{ $row['points'] }} de {{ $scored['max_points_per_gift'] }} pontos ({{ $row['percentage'] }}%)
                    </td>
                </tr>
            </table>
            <div class="gift-bar-track">
                <div class="gift-bar-fill {{ $isTop ? 'gift-bar-fill--top' : '' }}" style="width: {{ $barWidth }}%;"></div>
            </div>
            <p class="gift-desc">{!! $row['description_html'] !!}</p>
        </div>
    @endforeach

    <div class="closing-wrap">
        <div class="note-box">
            <p class="note-title">Nota do NUMCI (Núcleo de Missões &amp; Crescimento de Igreja)</p>
            <p class="note-text">
                Os três primeiros tendem a ser os seus principais dons. Disponha-se a ajudar em diferentes frentes de trabalho dentro e fora da igreja, para servir os irmãos e pessoas que não conhecem a Deus. Ao trabalhar você perceberá uma satisfação enorme, uma convicção e uma paz não experimentada quando você exercer o seu(s) dom(ns).
            </p>
        </div>

        <div class="next-step-box">
            <p class="next-step-title">Próximo passo · Meu Talento, Meu Ministério</p>
            <p class="next-step-text">
                Quer colocar seus dons em prática na IASD Central de Brasília? Acesse
                <strong>adventistascentralbrasilia.org/talento</strong> e inscreva-se nos ministérios em que gostaria de servir.
            </p>
        </div>
    </div>
</body>
</html>
