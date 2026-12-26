@extends('doutores.layouts.secured')

@php
    $activeNav = 'doutores-configuracoes';
    $abas = [
        'dominios' => ['label' => 'Domínios', 'icon' => 'bi-list-check', 'url' => route('doutores.configuracoes')],
        'hospitais' => ['label' => 'Hospitais', 'icon' => 'bi-hospital', 'url' => route('doutores.configuracoes', ['aba' => 'hospitais'])],
        'usuarios' => ['label' => 'Usuários e perfis', 'icon' => 'bi-person-gear', 'url' => route('doutores.configuracoes', ['aba' => 'usuarios'])],
        'logs' => ['label' => 'Logs de Segurança', 'icon' => 'bi-clock-history', 'url' => route('doutores.configuracoes', ['aba' => 'logs'])],
    ];
@endphp
@section('title', 'Configurações')
@section('heading', 'Configurações')

@section('actions')
    @if ($aba === 'dominios')
        <button type="button" class="btn" data-dd-modal-open="dominio-create-modal"><i class="bi bi-plus-lg"></i> Adicionar item</button>
    @elseif ($aba === 'hospitais')
        <button type="button" class="btn" data-dd-modal-open="hospital-create-modal"><i class="bi bi-plus-lg"></i> Novo hospital</button>
    @elseif ($aba === 'usuarios')
        <button type="button" class="btn" data-dd-modal-open="usuario-create-modal"><i class="bi bi-plus-lg"></i> Novo usuário</button>
    @endif
@endsection

@section('content')
    <nav class="dd-tabs" aria-label="Seções de configurações">
        @foreach ($abas as $key => $item)
            <a href="{{ $item['url'] }}" class="dd-tabs__item {{ $aba === $key ? 'is-active' : '' }}" @if ($aba === $key) aria-current="page" @endif>
                <i class="bi {{ $item['icon'] }}"></i> {{ $item['label'] }}
            </a>
        @endforeach
    </nav>

    @if ($aba === 'hospitais')
        @include('doutores.hospitais.panel')
    @elseif ($aba === 'usuarios')
        @include('doutores.usuarios.panel')
    @elseif ($aba === 'logs')
        @include('doutores.logs.panel')
    @else
        @include('doutores.dominios.panel')
    @endif
@endsection
