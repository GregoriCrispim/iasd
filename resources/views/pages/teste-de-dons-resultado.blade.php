@extends('layouts.app')

@section('title', 'IASD Central de Brasília | Resultado do Teste de Dons')

@section('meta-description', 'Resultado do teste de dons espirituais | veja a tendência dos seus principais dons.')
@section('meta-robots', 'noindex, nofollow')
@section('og-title', 'Resultado do Teste de Dons | IASD Central de Brasília')
@section('og-description', 'Confira o ranking dos seus dons espirituais.')
@section('page-name', 'Resultado do Teste de Dons')

@push('styles')
<style>
    /* Container padrão das páginas do site */
    .tdr-container {
        width: 80%;
        max-width: 1200px;
        margin: 0 auto;
        padding: 40px 0 60px;
    }

    /* Cabeçalho (padrão .page-hero + .acb-fullbleed) */
    .tdr-header {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border-radius: 15px;
        padding: 40px 40px 30px;
        margin-bottom: 20px;
        text-align: center;
    }

    .tdr-header h1 {
        font-family: 'Bebas neue', sans-serif;
        font-size: 3em;
        color: #003366;
        margin-bottom: 15px;
        font-weight: 500;
    }

    .tdr-header p {
        font-family: 'Roboto', sans-serif;
        font-size: 1.15rem;
        color: #333;
        margin: 0 auto;
        max-width: 900px;
    }

    /* Tendência dos principais dons (padrão da seção convite navy) */
    .tdr-top {
        background: linear-gradient(135deg, #003366 0%, #001531 100%);
        color: #fff;
        border-radius: 20px;
        padding: 30px 50px;
        margin: 20px 0 24px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 40px rgba(0, 51, 102, 0.3);
        text-align: center;
        font-family: 'Roboto', sans-serif;
    }

    .tdr-top::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
        animation: tdr-pulse 15s ease-in-out infinite;
    }

    @keyframes tdr-pulse {
        0%, 100% { transform: translate(0, 0) scale(1); }
        50% { transform: translate(-10px, -10px) scale(1.1); }
    }

    .tdr-top h2 {
        font-family: 'Bebas neue', sans-serif;
        font-size: 2.2em;
        margin: 0 0 10px;
        font-weight: 500;
        position: relative;
        z-index: 1;
    }

    .tdr-top p {
        position: relative;
        z-index: 1;
        margin: 0;
        font-size: 1.15rem;
        line-height: 1.7;
    }

    /* Painel de exportação em PDF */
    .tdr-pdf-panel {
        background: #fff;
        border: 2px solid #003366;
        border-radius: 16px;
        box-shadow: 0 6px 24px rgba(0, 51, 102, 0.10);
        padding: 24px 28px;
        margin: 0 0 40px;
        font-family: 'Roboto', sans-serif;
    }

    .tdr-pdf-panel__head {
        display: flex;
        align-items: center;
        gap: 16px;
        margin-bottom: 18px;
    }

    .tdr-pdf-panel__icon {
        flex: 0 0 auto;
        width: 52px;
        height: 52px;
        border-radius: 12px;
        background: rgba(211, 84, 0, 0.12);
        color: #d35400;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.6rem;
    }

    .tdr-pdf-panel__text h2 {
        font-family: 'Bebas neue', sans-serif;
        font-size: 1.75em;
        font-weight: 500;
        color: #003366;
        margin: 0 0 4px;
        line-height: 1.1;
    }

    .tdr-pdf-panel__text p {
        margin: 0;
        font-size: 0.98rem;
        line-height: 1.5;
        color: #4b5563;
    }

    .tdr-pdf-form {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 12px;
    }

    .tdr-pdf-input-wrap {
        flex: 1 1 260px;
        min-width: 0;
    }

    .tdr-pdf-input {
        width: 100%;
        padding: 13px 16px;
        border: 2px solid #d1d9e6;
        border-radius: 10px;
        font-family: 'Roboto', sans-serif;
        font-size: 0.98rem;
        color: #1f2937;
        background: #f8f9fa;
        transition: border-color 0.2s, background-color 0.2s, box-shadow 0.2s;
    }

    .tdr-pdf-input:focus {
        outline: none;
        border-color: #003366;
        background: #fff;
        box-shadow: 0 0 0 3px rgba(0, 51, 102, 0.14);
    }

    .tdr-pdf-buttons {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
    }

    .tdr-list {
        list-style: none;
        margin: 0;
        padding: 0;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 18px;
    }

    .tdr-item {
        background: #fff;
        border: 2px solid #e0e0e0;
        border-radius: 14px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        padding: 22px 18px;
    }

    .tdr-item--top {
        border-color: #003366;
    }

    .tdr-rank-row {
        display: flex;
        align-items: baseline;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 8px;
    }

    .tdr-rank {
        font-family: 'Bebas neue', sans-serif;
        font-size: 1.5em;
        color: #d35400;
        min-width: 44px;
    }

    .tdr-name {
        font-family: 'Roboto', sans-serif;
        font-size: 1.05rem;
        font-weight: 700;
        color: #003366;
    }

    .tdr-points {
        margin-left: auto;
        font-family: 'Roboto', sans-serif;
        font-size: 0.95rem;
        color: #333;
        white-space: nowrap;
    }

    .tdr-bar-track {
        height: 12px;
        border-radius: 999px;
        background: #e9ecef;
        overflow: hidden;
        margin-bottom: 12px;
    }

    .tdr-bar-fill {
        height: 100%;
        min-width: 2px;
        background: linear-gradient(135deg, #d35400 0%, #ba4a00 100%);
        border-radius: 999px;
    }

    .tdr-desc {
        font-family: 'Roboto', sans-serif;
        font-size: 1rem;
        line-height: 1.7;
        color: #333;
        margin: 0;
        text-align: justify;
    }

    /* Nota final (padrão faq-item / callout) */
    .tdr-note {
        background: #f8f9fa;
        border-left: 5px solid #003366;
        border-radius: 12px;
        padding: 18px;
        margin: 45px 0 0;
        font-family: 'Roboto', sans-serif;
        font-size: 1.05rem;
        line-height: 1.7;
        color: #333;
    }

    .tdr-note .label {
        color: #003366;
    }

    .tdr-actions {
        margin-top: 40px;
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 14px;
    }

    .tdr-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        padding: 13px 26px;
        border: 2px solid transparent;
        border-radius: 10px;
        font-family: 'Roboto', sans-serif;
        font-size: 1.02rem;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none;
        background: linear-gradient(135deg, #d35400 0%, #ba4a00 100%);
        color: #fff;
        transition: transform 0.25s, box-shadow 0.25s, background-color 0.2s;
    }

    .tdr-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 22px rgba(211, 84, 0, 0.32);
        color: #fff;
    }

    .tdr-btn--navy {
        background: linear-gradient(135deg, #003366 0%, #001f44 100%);
        color: #fff;
    }

    .tdr-btn--navy:hover {
        box-shadow: 0 8px 22px rgba(0, 51, 102, 0.32);
        color: #fff;
    }

    .tdr-btn--secondary {
        background: #fff;
        color: #003366;
        border-color: #003366;
    }

    .tdr-btn--secondary:hover {
        background: #f0f5fa;
        box-shadow: 0 6px 16px rgba(0, 51, 102, 0.16);
        color: #003366;
    }

    .tdr-btn:focus-visible {
        outline: 3px solid #f5a623;
        outline-offset: 2px;
    }

    @media (max-width: 768px) {
        .tdr-container {
            width: 90%;
        }

        .tdr-header {
            padding: 30px 18px 20px;
        }

        .tdr-top {
            padding: 25px 22px;
        }

        .tdr-pdf-panel {
            padding: 20px 18px;
        }
    }

    @media (max-width: 560px) {
        .tdr-pdf-panel__head {
            align-items: flex-start;
        }

        .tdr-pdf-buttons {
            width: 100%;
        }

        .tdr-pdf-buttons .tdr-btn,
        .tdr-actions .tdr-btn {
            flex: 1 1 100%;
            width: 100%;
        }
    }

    @media (max-width: 480px) {
        .tdr-points {
            margin-left: 0;
        }
    }
</style>
@endpush

@section('content')
<div class="tdr-container">
    <div class="tdr-header">
        <h1>{{ $texts['labels']['result_title'] }}</h1>
        <p>Soma de cada dom: 5 afirmações × 1 a 4 pontos (máximo de {{ $scored['max_points_per_gift'] }} pontos por dom).</p>
    </div>

    <section class="tdr-top" aria-label="Tendência dos principais dons">
        <h2>Tendência dos seus principais dons</h2>
        <p>
            @forelse ($results->sortByDesc('points')->take(3) as $row)
                {{ $row['name'] }}@if(!$loop->last), @endif
            @empty
                —
            @endforelse
        </p>
    </section>

    {{-- Geração do relatório completo em PDF --}}
    <section class="tdr-pdf-panel" aria-label="Gerar resultado em PDF">
        <div class="tdr-pdf-panel__head">
            <span class="tdr-pdf-panel__icon" aria-hidden="true">
                <i class="bi bi-file-earmark-pdf-fill"></i>
            </span>
            <div class="tdr-pdf-panel__text">
                <h2>Resultado em PDF</h2>
                <p>Visualize ou baixe seu relatório completo com o gráfico comparativo dos {{ $scored['total_gifts'] }} dons e a descrição de cada um.</p>
            </div>
        </div>

        <form id="tdr-pdf-form" class="tdr-pdf-form" method="POST" action="{{ route('teste-de-dons.pdf') }}">
            @csrf
            <input type="hidden" name="answers_json" value="{{ $answersJson }}">

            <div class="tdr-pdf-input-wrap">
                <input
                    type="text"
                    id="tdr-participant-name"
                    name="participant_name"
                    class="tdr-pdf-input"
                    value="{{ old('participant_name', $defaultParticipantName ?? '') }}"
                    maxlength="100"
                    autocomplete="name"
                    placeholder="Seu nome (opcional, para aparecer no PDF)"
                    aria-label="Seu nome (opcional, para aparecer no PDF)"
                >
            </div>

            <div class="tdr-pdf-buttons">
                <button type="submit" name="disposition" value="inline" formtarget="_blank" class="tdr-btn tdr-btn--navy">
                    <i class="bi bi-eye" aria-hidden="true"></i> Visualizar PDF
                </button>
                <button type="submit" name="disposition" value="download" class="tdr-btn">
                    <i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i> Baixar PDF
                </button>
            </div>
        </form>
    </section>

    {{-- Lista completa do maior para o menor (empates na ordem do questionário) --}}
    <ol class="tdr-list" aria-label="Pontuação de cada dom, do maior para o menor">
        @foreach ($results as $row)
            <li class="tdr-item {{ $row['rank'] <= 3 ? 'tdr-item--top' : '' }}">
                <div class="tdr-rank-row">
                    <span class="tdr-rank" aria-label="Posição {{ $row['rank'] }}">{{ $row['rank'] }}º</span>
                    <span class="tdr-name">{{ $row['name'] }}</span>
                    <span class="tdr-points">{{ $row['points'] }} de {{ $scored['max_points_per_gift'] }} pontos</span>
                </div>
                <div class="tdr-bar-track" role="img"
                     aria-label="Proporção de {{ $row['percentage'] }}% em relação ao maior resultado">
                    <div class="tdr-bar-fill" style="width: {{ (int) $row['percentage'] }}%;"></div>
                </div>
                <p class="tdr-desc">{!! $row['description_html'] !!}</p>
            </li>
        @endforeach
    </ol>

    <div class="tdr-note">
        {!! $texts['result_comment_html'] !!}
    </div>

    <div class="tdr-actions">
        <button type="submit" form="tdr-pdf-form" name="disposition" value="inline" formtarget="_blank" class="tdr-btn tdr-btn--navy">
            <i class="bi bi-eye" aria-hidden="true"></i> Visualizar PDF
        </button>
        <button type="submit" form="tdr-pdf-form" name="disposition" value="download" class="tdr-btn">
            <i class="bi bi-file-earmark-arrow-down" aria-hidden="true"></i> Baixar PDF
        </button>
        <a class="tdr-btn tdr-btn--secondary" href="{{ route('teste-de-dons') }}?refazer=1"
           data-td-refazer>
            <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Refazer o teste
        </a>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    var STORAGE_KEY = 'teste-dons:answers';
    var link = document.querySelector('[data-td-refazer]');
    if (!link) return;

    var confirmMessage = @js($texts['messages']['clear_data_confirm']);

    link.addEventListener('click', function (event) {
        var saved = null;
        try { saved = window.localStorage.getItem(STORAGE_KEY); } catch (e) { /* sem storage */ }

        if (!saved) return; // nada a descartar: segue direto

        if (!window.confirm(confirmMessage)) {
            event.preventDefault();
            return;
        }
        try { window.localStorage.removeItem(STORAGE_KEY); } catch (e) { /* segue sem limpar */ }
    });
})();
</script>
@endpush
