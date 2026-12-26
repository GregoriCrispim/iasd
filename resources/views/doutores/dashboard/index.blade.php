@extends('doutores.layouts.secured')

@php
    $activeNav = 'doutores-dashboard';
    $abas = [
        'dashboard' => ['label' => 'Dashboard', 'icon' => 'bi-bar-chart', 'url' => route('doutores.dashboard')],
        'relatorios' => ['label' => 'Relatórios', 'icon' => 'bi-file-earmark-bar-graph', 'url' => route('doutores.dashboard', ['aba' => 'relatorios'])],
    ];
@endphp
@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('actions')
    @if ($aba === 'relatorios')
        <a href="{{ route('doutores.relatorios.export', array_merge(request()->only(['hospital', 'de', 'ate']), ['tipo' => 'plantoes'])) }}" class="btn btn-secondary"><i class="bi bi-download"></i> CSV plantões</a>
        <a href="{{ route('doutores.relatorios.export', array_merge(request()->only(['hospital']), ['tipo' => 'voluntarios'])) }}" class="btn btn-secondary"><i class="bi bi-download"></i> CSV voluntários</a>
    @endif
@endsection

@section('content')
    <nav class="dd-tabs" aria-label="Seções de dashboard">
        @foreach ($abas as $key => $item)
            <a href="{{ $item['url'] }}" class="dd-tabs__item {{ $aba === $key ? 'is-active' : '' }}" @if ($aba === $key) aria-current="page" @endif>
                <i class="bi {{ $item['icon'] }}"></i> {{ $item['label'] }}
            </a>
        @endforeach
    </nav>

    @if ($aba === 'relatorios')
        @include('doutores.relatorios.panel')
    @else
        @include('doutores.dashboard.panel')
    @endif
@endsection
