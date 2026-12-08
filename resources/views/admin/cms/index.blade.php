@extends('admin.layout')

@php
    use App\Http\Controllers\Admin\CmsHubController;
    $activeNav = 'cms';
    $tab = $tab ?? CmsHubController::TAB_REVISIONS;
    $tabMeta = [
        CmsHubController::TAB_REVISIONS => [
            'title' => 'Revisões',
            'subtitle' => 'Acompanhe rascunhos, envios e publicações do conteúdo.',
        ],
        CmsHubController::TAB_APPROVALS => [
            'title' => 'Aprovações',
            'subtitle' => 'Revise e decida sobre as alterações aguardando análise.',
        ],
        CmsHubController::TAB_BLOCKS => [
            'title' => 'Blocos',
            'subtitle' => 'Gerencie os blocos editáveis vinculados às páginas.',
        ],
        CmsHubController::TAB_PAGES => [
            'title' => 'Páginas',
            'subtitle' => 'Configure rotas, views e disponibilidade no CMS.',
        ],
    ];
    $current = $tabMeta[$tab] ?? $tabMeta[CmsHubController::TAB_REVISIONS];
@endphp
@section('title', $current['title'])
@section('heading', $current['title'])

@section('actions')
    @if ($tab === CmsHubController::TAB_REVISIONS && ($canCreateRevision ?? false))
        <a href="{{ route('admin.revisions.create') }}" class="btn"><i class="bi bi-plus-lg"></i> Nova revisão</a>
    @elseif ($tab === CmsHubController::TAB_BLOCKS && ($canManageStructure ?? false))
        <a href="{{ route('admin.blocks.create') }}" class="btn"><i class="bi bi-plus-lg"></i> Novo bloco</a>
    @elseif ($tab === CmsHubController::TAB_PAGES && ($canManageStructure ?? false))
        <form method="POST" action="{{ route('admin.pages.sync') }}" onsubmit="return confirm('Sincronizar páginas a partir das rotas nomeadas?');">
            @csrf
            <button type="submit" class="btn btn-secondary"><i class="bi bi-arrow-repeat"></i> Sincronizar rotas</button>
        </form>
    @endif
@endsection

@section('content')
    <p class="adm-page-subtitle">{{ $current['subtitle'] }}</p>

    <div class="adm-tabs" role="tablist" aria-label="Seções do CMS">
        <a
            href="{{ route('admin.cms.index', ['tab' => 'revisions']) }}"
            class="adm-tabs__item {{ $tab === 'revisions' ? 'is-active' : '' }}"
            role="tab"
            aria-selected="{{ $tab === 'revisions' ? 'true' : 'false' }}"
        >
            <i class="bi bi-pencil-square"></i>
            <span>Revisões</span>
        </a>

        @if ($canApprovals ?? false)
            <a
                href="{{ route('admin.cms.index', ['tab' => 'approvals']) }}"
                class="adm-tabs__item {{ $tab === 'approvals' ? 'is-active' : '' }}"
                role="tab"
                aria-selected="{{ $tab === 'approvals' ? 'true' : 'false' }}"
            >
                <i class="bi bi-inbox"></i>
                <span>Aprovações</span>
                @if (!empty($pendingApprovalsCount))
                    <span class="adm-tabs__badge">{{ $pendingApprovalsCount }}</span>
                @endif
            </a>
        @endif

        @if ($canManageStructure ?? false)
            <a
                href="{{ route('admin.cms.index', ['tab' => 'blocks']) }}"
                class="adm-tabs__item {{ $tab === 'blocks' ? 'is-active' : '' }}"
                role="tab"
                aria-selected="{{ $tab === 'blocks' ? 'true' : 'false' }}"
            >
                <i class="bi bi-grid-1x2"></i>
                <span>Blocos</span>
            </a>
            <a
                href="{{ route('admin.cms.index', ['tab' => 'pages']) }}"
                class="adm-tabs__item {{ $tab === 'pages' ? 'is-active' : '' }}"
                role="tab"
                aria-selected="{{ $tab === 'pages' ? 'true' : 'false' }}"
            >
                <i class="bi bi-file-earmark-text"></i>
                <span>Páginas</span>
            </a>
        @endif
    </div>

    @if ($tab === 'revisions')
        @include('admin.cms.partials.tab-revisions')
    @elseif ($tab === 'approvals')
        @include('admin.cms.partials.tab-approvals')
    @elseif ($tab === 'blocks')
        @include('admin.cms.partials.tab-blocks')
    @elseif ($tab === 'pages')
        @include('admin.cms.partials.tab-pages')
    @endif
@endsection
