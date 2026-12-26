@extends('doutores.layouts.secured')

@php
    $activeNav = 'doutores-voluntarios';
    $abas = [
        'voluntarios' => ['label' => 'Voluntários', 'icon' => 'bi-people', 'url' => route('doutores.voluntarios.index')],
        'plantoes' => ['label' => 'Plantões', 'icon' => 'bi-calendar-check', 'url' => route('doutores.voluntarios.index', ['aba' => 'plantoes'])],
    ];
    if ($aba === 'voluntarios' && ! empty($openCreate) && $errors->any()) {
        view()->share('hideGlobalErrors', true);
    }
@endphp
@section('title', 'Voluntários')
@section('heading', 'Voluntários')

@section('actions')
    @if ($aba === 'plantoes')
        <button type="button" class="btn" data-dd-modal-open="plantao-create-modal"><i class="bi bi-plus-lg"></i> Novo plantão</button>
    @else
        <button type="button" class="btn" data-dd-modal-open="voluntario-create-modal">
            <i class="bi bi-person-plus"></i> Novo voluntário
        </button>
    @endif
@endsection

@section('content')
    <nav class="dd-tabs" aria-label="Seções de voluntários e plantões">
        @foreach ($abas as $key => $item)
            <a href="{{ $item['url'] }}" class="dd-tabs__item {{ $aba === $key ? 'is-active' : '' }}" @if ($aba === $key) aria-current="page" @endif>
                <i class="bi {{ $item['icon'] }}"></i> {{ $item['label'] }}
            </a>
        @endforeach
    </nav>

    @if ($aba === 'plantoes')
        @include('doutores.plantoes.panel')
    @else
        @include('doutores.voluntarios.panel')
    @endif
@endsection
