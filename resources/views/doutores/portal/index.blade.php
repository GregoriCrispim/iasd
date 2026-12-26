@extends('doutores.layouts.secured')

@php
    $activeNav = 'doutores-portal';
    $abas = [
        'informacoes' => ['label' => 'Informações do portal', 'icon' => 'bi-window-sidebar', 'url' => route('doutores.portal.edit')],
        'publicacoes' => ['label' => 'Publicações', 'icon' => 'bi-newspaper', 'url' => route('doutores.portal.edit', ['aba' => 'publicacoes'])],
    ];
@endphp
@section('title', 'Portal')
@section('heading', 'Portal')

@section('actions')
    @if ($aba === 'publicacoes')
        <a href="{{ route('doutores.public.publicacoes.index') }}" class="btn btn-secondary" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Ver página pública</a>
        <button type="button" class="btn" data-dd-modal-open="publicacao-create-modal"><i class="bi bi-plus-lg"></i> Nova publicação</button>
    @endif
@endsection

@section('content')
    <nav class="dd-tabs" aria-label="Seções do portal">
        @foreach ($abas as $key => $item)
            <a href="{{ $item['url'] }}" class="dd-tabs__item {{ $aba === $key ? 'is-active' : '' }}" @if ($aba === $key) aria-current="page" @endif>
                <i class="bi {{ $item['icon'] }}"></i> {{ $item['label'] }}
            </a>
        @endforeach
    </nav>

    @if ($aba === 'publicacoes')
        @include('doutores.publicacoes.panel')
    @else
        @include('doutores.portal.panel')
    @endif
@endsection
