@extends('admin.layout')

@php
    $activeNav = 'galeria';
    $carouselBoot = [
        'settings' => $settings,
        'slides' => $slides,
        'albums' => $albumsPayload,
    ];
@endphp
@section('title', 'Carrossel')
@section('heading', 'Carrossel')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-carousel.css') }}?v={{ @filemtime(public_path('css/admin-carousel.css')) ?: time() }}">
@endpush

@section('content')
    <p class="adm-page-subtitle">Configure o algoritmo do carrossel público, o tempo de cada foto e o enquadramento.</p>
    @include('admin.galeria.partials.tabs', ['galleryTab' => 'carousel'])

    <div
        id="admCarouselApp"
        class="adm-carousel"
        data-settings-url="{{ route('admin.galeria.carousel.settings') }}"
        data-preview-url="{{ route('admin.galeria.carousel.preview') }}"
        data-run-url="{{ route('admin.galeria.carousel.run') }}"
        data-store-url="{{ route('admin.galeria.carousel.store') }}"
        data-frame-url="{{ route('admin.galeria.carousel.frame') }}"
        data-destroy-photo-url-template="{{ url('/admin/galeria/carrossel/foto') }}/__ID__"
        data-album-photos-url-template="{{ url('/admin/galeria/carrossel/albuns') }}/__ID__/fotos"
        data-min-zoom="{{ $minZoom }}"
        data-max-zoom="{{ $maxZoom }}"
        data-csrf="{{ csrf_token() }}"
    >
        <script type="application/json" id="admCarouselBoot">@json($carouselBoot)</script>

        <section class="card adm-carousel__panel" id="admCarouselSettingsCard">
            <div class="card-body">
                <div class="adm-carousel__panel-head">
                    <div>
                        <h2 class="adm-carousel__title">Algoritmo</h2>
                        <p class="adm-carousel__hint">Regras usadas para montar o carrossel automaticamente na galeria pública.</p>
                    </div>
                    <div class="adm-carousel__panel-head-actions">
                        <label class="adm-carousel__switch" id="admCarouselReshuffleSwitch" for="cfgReshuffle" hidden>
                            <input
                                id="cfgReshuffle"
                                class="adm-carousel__switch-input"
                                type="checkbox"
                                role="switch"
                                disabled
                                @checked(!empty($settings['reshuffle_on_view']))
                            >
                            <span class="adm-carousel__switch-track" aria-hidden="true"></span>
                            <span class="adm-carousel__switch-text">Embaralhar a cada execução</span>
                        </label>
                        <button type="button" class="btn btn-secondary" id="admCarouselEditSettings">
                            <i class="bi bi-pencil"></i> Editar
                        </button>
                    </div>
                </div>

                <fieldset id="admCarouselSettingsFields" class="adm-carousel__settings-fieldset" disabled>
                    <div class="adm-carousel__settings-row">
                        <div class="field adm-carousel__field">
                            <label id="cfgAlbumSourceLabel">Origem dos álbuns</label>
                            <div class="adm-sselect" data-settings-sselect data-select-id="cfgAlbumSource">
                                <select id="cfgAlbumSource" class="adm-sselect__native" tabindex="-1" aria-hidden="true">
                                    <option value="recent" @selected(($settings['album_source'] ?? '') === 'recent')>Últimos álbuns publicados</option>
                                    <option value="selected" @selected(($settings['album_source'] ?? '') === 'selected')>Seleção personalizada</option>
                                </select>
                                <div class="adm-sselect__control">
                                    <input type="text" class="adm-sselect__input" placeholder="Selecione…" autocomplete="off" spellcheck="false" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-labelledby="cfgAlbumSourceLabel">
                                    <button type="button" class="adm-sselect__toggle" tabindex="-1" aria-label="Abrir lista"><i class="bi bi-chevron-down adm-sselect__chevron"></i></button>
                                </div>
                                <div class="adm-sselect__panel" hidden>
                                    <ul class="adm-sselect__menu" role="listbox"></ul>
                                    <div class="adm-sselect__empty" hidden>Nenhuma opção.</div>
                                </div>
                            </div>
                        </div>

                        <div class="field adm-carousel__field" data-recent-only>
                            <label for="cfgAlbumLimit">Qtd. de álbuns</label>
                            <input id="cfgAlbumLimit" class="input" type="number" min="1" max="100" value="{{ $settings['album_limit'] ?? 3 }}">
                        </div>

                        <div class="field adm-carousel__field">
                            <label id="cfgPhotoStrategyLabel">Escolha das fotos</label>
                            <div class="adm-sselect" data-settings-sselect data-select-id="cfgPhotoStrategy">
                                <select id="cfgPhotoStrategy" class="adm-sselect__native" tabindex="-1" aria-hidden="true">
                                    <option value="random" @selected(($settings['photo_strategy'] ?? '') === 'random')>Fotos aleatórias de cada álbum</option>
                                    <option value="cover" @selected(($settings['photo_strategy'] ?? '') === 'cover')>Somente a capa de cada álbum</option>
                                </select>
                                <div class="adm-sselect__control">
                                    <input type="text" class="adm-sselect__input" placeholder="Selecione…" autocomplete="off" spellcheck="false" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-labelledby="cfgPhotoStrategyLabel">
                                    <button type="button" class="adm-sselect__toggle" tabindex="-1" aria-label="Abrir lista"><i class="bi bi-chevron-down adm-sselect__chevron"></i></button>
                                </div>
                                <div class="adm-sselect__panel" hidden>
                                    <ul class="adm-sselect__menu" role="listbox"></ul>
                                    <div class="adm-sselect__empty" hidden>Nenhuma opção.</div>
                                </div>
                            </div>
                        </div>

                        <div class="field adm-carousel__field" data-random-only>
                            <label for="cfgPhotosPerAlbum">Fotos por álbum</label>
                            <input id="cfgPhotosPerAlbum" class="input" type="number" min="1" max="50" value="{{ $settings['photos_per_album'] ?? 4 }}">
                        </div>

                        <div class="field adm-carousel__field">
                            <label for="cfgTargetCount">Total</label>
                            <input id="cfgTargetCount" class="input" type="number" min="0" max="500" value="{{ $settings['target_count'] ?? 10 }}">
                        </div>

                        <div class="field adm-carousel__field">
                            <label for="cfgSlideDuration">Tempo por foto (s)</label>
                            <input id="cfgSlideDuration" class="input" type="number" min="1" max="60" value="{{ $settings['slide_duration_sec'] ?? 5 }}">
                        </div>
                    </div>

                    <div class="adm-carousel__album-picks" data-selected-albums hidden>
                        <h3 class="adm-carousel__subtitle">Álbuns selecionados</h3>
                        <p class="adm-carousel__hint">Marque os álbuns que entram no algoritmo.</p>
                        <div class="adm-carousel__album-grid" id="cfgAlbumGrid">
                            @foreach ($albums as $album)
                                <label class="adm-carousel__album-chip">
                                    <input
                                        type="checkbox"
                                        value="{{ $album->id }}"
                                        @checked(in_array($album->id, $settings['selected_album_ids'] ?? [], true))
                                    >
                                    <span class="adm-carousel__album-chip-body">
                                        <strong>{{ $album->title }}</strong>
                                        <small>
                                            {{ $album->event_date?->format('d/m/Y') ?? 'Sem data' }}
                                            · {{ $album->photos_count }} foto{{ $album->photos_count === 1 ? '' : 's' }}
                                        </small>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </fieldset>

                <div class="adm-carousel__settings-foot" id="admCarouselSettingsFoot" hidden>
                    <span class="adm-carousel__settings-status text-muted" id="admCarouselSettingsStatus"></span>
                    <div class="adm-carousel__settings-foot-actions">
                        <button type="button" class="btn btn-secondary" id="admCarouselCancelSettings">Cancelar</button>
                        <button type="button" class="btn" id="admCarouselSaveSettings">
                            <i class="bi bi-check-lg"></i> Salvar
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <section class="card adm-carousel__panel">
            <div class="card-body">
                <div class="adm-carousel__panel-head">
                    <div>
                        <h2 class="adm-carousel__title">Carrossel atual</h2>
                        <p class="adm-carousel__hint">
                            Navegue pelas fotos para reenquadrar ou remover.
                            <span id="admCarouselCountLabel">0 fotos</span>.
                        </p>
                    </div>
                    <div class="adm-carousel__preview-actions">
                        <button type="button" class="btn btn-secondary btn-sm" id="admCarouselRefreshPreview">
                            <i class="bi bi-arrow-clockwise"></i> Atualizar
                        </button>
                        <button type="button" class="btn btn-secondary btn-sm" id="admCarouselRunAlgorithm" title="Rodar o algoritmo e gerar uma nova montagem">
                            <i class="bi bi-play-fill"></i> Executar algoritmo
                        </button>
                        <button type="button" class="btn btn-sm" id="admCarouselOpenAdd">
                            <i class="bi bi-plus-lg"></i> Adicionar
                        </button>
                    </div>
                </div>

                <div id="admCarouselPreviewEmpty" class="adm-carousel__empty" hidden>
                    Nenhuma foto no carrossel com a configuração atual.
                </div>

                <div id="admCarouselLive" class="adm-carousel__live" hidden>
                    <div class="adm-carousel__live-frame" role="region" aria-label="Prévia do carrossel">
                        <div class="adm-carousel__live-track" id="admCarouselLiveTrack"></div>
                        <button type="button" class="adm-carousel__live-nav prev" id="admCarouselLivePrev" aria-label="Anterior"><i class="bi bi-chevron-left"></i></button>
                        <button type="button" class="adm-carousel__live-nav next" id="admCarouselLiveNext" aria-label="Próxima"><i class="bi bi-chevron-right"></i></button>
                        <div class="adm-carousel__live-dots" id="admCarouselLiveDots"></div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <dialog id="admCarouselAddModal" class="adm-dialog adm-dialog--carousel-add" aria-labelledby="admCarouselAddTitle">
        <div class="adm-carousel-add-modal">
            <div class="adm-carousel-add-modal__head">
                <div>
                    <h2 id="admCarouselAddTitle">Adicionar foto</h2>
                    <p class="adm-carousel__hint" id="admCarouselAddHint">Escolha um álbum.</p>
                </div>
                <button type="button" class="btn btn-secondary btn-sm" data-close-add aria-label="Fechar"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="adm-carousel-add-modal__body">
                <div id="admCarouselAddAlbums" class="adm-carousel-add-grid"></div>
                <div id="admCarouselAddPhotosWrap" hidden>
                    <button type="button" class="btn btn-secondary btn-sm adm-carousel-add-back" id="admCarouselAddBack">
                        <i class="bi bi-arrow-left"></i> Voltar aos álbuns
                    </button>
                    <div id="admCarouselAddPhotos" class="adm-carousel-add-grid"></div>
                    <div class="adm-carousel-add-pager" id="admCarouselAddPager" hidden>
                        <button type="button" class="btn btn-secondary btn-sm" id="admCarouselAddPrevPage"><i class="bi bi-chevron-left"></i></button>
                        <span id="admCarouselAddPageLabel" class="text-muted"></span>
                        <button type="button" class="btn btn-secondary btn-sm" id="admCarouselAddNextPage"><i class="bi bi-chevron-right"></i></button>
                    </div>
                </div>
            </div>
        </div>
    </dialog>

    <dialog id="admCarouselFrameModal" class="adm-dialog adm-dialog--carousel-frame" aria-labelledby="admCarouselFrameTitle">
        <div class="adm-carousel-frame-modal">
            <div class="adm-carousel-frame-modal__head">
                <div>
                    <h2 id="admCarouselFrameTitle">Enquadramento</h2>
                    <p class="adm-carousel__hint" id="admCarouselFrameSubtitle">Arraste a imagem e use o zoom — a janela já está na proporção do carrossel.</p>
                </div>
                <button type="button" class="btn btn-secondary btn-sm" data-close-frame aria-label="Fechar"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="adm-carousel-frame-modal__body">
                <div id="admCarouselViewport" class="adm-carousel-frame-modal__viewport" role="application" aria-label="Mover e dar zoom na foto" tabindex="0">
                    <img id="admCarouselViewportImg" alt="" draggable="false">
                </div>
                <div class="adm-carousel-frame-modal__controls">
                    <label for="admCarouselModalZoom">Zoom</label>
                    <input id="admCarouselModalZoom" type="range" min="1" max="4" step="0.01" value="1">
                    <span id="admCarouselModalZoomValue">1.00×</span>
                </div>
            </div>
            <div class="adm-carousel-frame-modal__foot">
                <span class="text-muted" id="admCarouselFrameStatus">Pronto</span>
                <div class="adm-carousel-frame-modal__actions">
                    <button type="button" class="btn btn-secondary" data-close-frame>Cancelar</button>
                    <button type="button" class="btn" id="admCarouselFrameSave"><i class="bi bi-check-lg"></i> Salvar enquadramento</button>
                </div>
            </div>
        </div>
    </dialog>
@endsection

@push('scripts')
<script src="{{ asset('js/galeria-carousel-admin.js') }}?v={{ @filemtime(public_path('js/galeria-carousel-admin.js')) ?: time() }}"></script>
@endpush
