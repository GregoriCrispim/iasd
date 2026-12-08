@extends('admin.layout')

@php
    $activeNav = 'galeria';
    $isManual = ($settings['mode'] ?? 'auto') === 'manual';
@endphp
@section('title', 'Carrossel')
@section('heading', 'Carrossel')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-carousel.css') }}?v={{ @filemtime(public_path('css/admin-carousel.css')) ?: time() }}">
@endpush

@section('content')
    <p class="adm-page-subtitle">Monte o carrossel público automaticamente ou personalize foto a foto, com enquadramento e ordem.</p>
    @include('admin.galeria.partials.tabs', ['galleryTab' => 'carousel'])

    <div
        id="admCarouselApp"
        class="adm-carousel"
        data-settings-url="{{ route('admin.galeria.carousel.settings') }}"
        data-preview-url="{{ route('admin.galeria.carousel.preview') }}"
        data-materialize-url="{{ route('admin.galeria.carousel.materialize') }}"
        data-store-url="{{ route('admin.galeria.carousel.store') }}"
        data-frame-url="{{ route('admin.galeria.carousel.frame') }}"
        data-reorder-url="{{ route('admin.galeria.carousel.reorder') }}"
        data-destroy-photo-url-template="{{ url('/admin/galeria/carrossel/foto') }}/__ID__"
        data-album-photos-url-template="{{ url('/admin/galeria/carrossel/albuns') }}/__ID__/fotos"
        data-frame-aspect="{{ $frameAspect }}"
        data-min-zoom="{{ $minZoom }}"
        data-max-zoom="{{ $maxZoom }}"
        data-csrf="{{ csrf_token() }}"
    >
    <script type="application/json" id="admCarouselBoot">@json(['settings' => $settings, 'slides' => $slides])</script>
        <section class="card adm-carousel__panel">
            <div class="card-body">
                <div class="adm-carousel__panel-head">
                    <div>
                        <h2 class="adm-carousel__title">Modo e algoritmo</h2>
                        <p class="adm-carousel__hint">Defina se o carrossel roda automático ou com a seleção que você montar.</p>
                    </div>
                    <div class="adm-carousel__mode" role="group" aria-label="Modo do carrossel">
                        <button type="button" class="adm-carousel__mode-btn{{ ! $isManual ? ' is-active' : '' }}" data-mode="auto">
                            <i class="bi bi-magic"></i> Automático
                        </button>
                        <button type="button" class="adm-carousel__mode-btn{{ $isManual ? ' is-active' : '' }}" data-mode="manual">
                            <i class="bi bi-sliders"></i> Personalizado
                        </button>
                    </div>
                </div>

                <div class="adm-carousel__settings" data-auto-settings>
                    <div class="adm-carousel__settings-grid">
                        <div class="field">
                            <label for="cfgAlbumSource">Origem dos álbuns</label>
                            <select id="cfgAlbumSource" class="input">
                                <option value="recent" @selected(($settings['album_source'] ?? '') === 'recent')>Últimos álbuns publicados</option>
                                <option value="selected" @selected(($settings['album_source'] ?? '') === 'selected')>Álbuns que eu escolher</option>
                            </select>
                        </div>
                        <div class="field" data-recent-only>
                            <label for="cfgAlbumLimit">Quantidade de álbuns</label>
                            <input id="cfgAlbumLimit" class="input" type="number" min="1" max="100" value="{{ $settings['album_limit'] ?? 3 }}">
                        </div>
                        <div class="field">
                            <label for="cfgPhotoStrategy">Como escolher as fotos</label>
                            <select id="cfgPhotoStrategy" class="input">
                                <option value="random" @selected(($settings['photo_strategy'] ?? '') === 'random')>Fotos aleatórias de cada álbum</option>
                                <option value="cover" @selected(($settings['photo_strategy'] ?? '') === 'cover')>Somente a capa de cada álbum</option>
                            </select>
                        </div>
                        <div class="field" data-random-only>
                            <label for="cfgPhotosPerAlbum">Fotos por álbum</label>
                            <input id="cfgPhotosPerAlbum" class="input" type="number" min="1" max="50" value="{{ $settings['photos_per_album'] ?? 4 }}">
                        </div>
                        <div class="field">
                            <label for="cfgTargetCount">Total no carrossel <span class="text-muted">(0 = sem limite)</span></label>
                            <input id="cfgTargetCount" class="input" type="number" min="0" max="500" value="{{ $settings['target_count'] ?? 10 }}">
                        </div>
                        <div class="field adm-carousel__check-field">
                            <label class="adm-carousel__check">
                                <input id="cfgReshuffle" type="checkbox" @checked(!empty($settings['reshuffle_on_view']))>
                                <span>Embaralhar a cada visita na página pública</span>
                            </label>
                        </div>
                    </div>

                    <div class="adm-carousel__album-picks" data-selected-albums hidden>
                        <div class="adm-carousel__panel-head" style="margin-bottom:10px;">
                            <div>
                                <h3 class="adm-carousel__subtitle">Álbuns selecionados</h3>
                                <p class="adm-carousel__hint">Marque os álbuns que entram no algoritmo automático.</p>
                            </div>
                        </div>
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
                                            @unless ($album->is_published)
                                                · rascunho
                                            @endunless
                                        </small>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="adm-carousel__settings-actions">
                    <button type="button" class="btn" id="admCarouselSaveSettings">
                        <i class="bi bi-check-lg"></i> Salvar configuração
                    </button>
                    <button type="button" class="btn btn-secondary" id="admCarouselMaterialize" @if ($isManual) hidden @endif>
                        <i class="bi bi-bookmark-star"></i> Personalizar este carrossel
                    </button>
                    <span class="adm-carousel__settings-status text-muted" id="admCarouselSettingsStatus"></span>
                </div>
            </div>
        </section>

        <section class="card adm-carousel__panel">
            <div class="card-body">
                <div class="adm-carousel__panel-head">
                    <div>
                        <h2 class="adm-carousel__title">Carrossel atual</h2>
                        <p class="adm-carousel__hint">
                            Prévia igual à da galeria pública.
                            <span id="admCarouselCountLabel">0 fotos</span>.
                        </p>
                    </div>
                    <div class="adm-carousel__preview-actions">
                        <button type="button" class="btn btn-secondary btn-sm" id="admCarouselRefreshPreview" title="Atualizar prévia">
                            <i class="bi bi-arrow-clockwise"></i> Atualizar
                        </button>
                    </div>
                </div>

                <div id="admCarouselPreviewEmpty" class="adm-carousel__empty" hidden>
                    Nenhuma foto no carrossel com a configuração atual.
                </div>

                <div id="admCarouselLive" class="adm-carousel__live" hidden>
                    <div class="adm-carousel__live-frame" id="admCarouselLiveRoot" role="region" aria-label="Prévia do carrossel">
                        <div class="adm-carousel__live-track" id="admCarouselLiveTrack"></div>
                        <button type="button" class="adm-carousel__live-nav prev" id="admCarouselLivePrev" aria-label="Anterior"><i class="bi bi-chevron-left"></i></button>
                        <button type="button" class="adm-carousel__live-nav next" id="admCarouselLiveNext" aria-label="Próxima"><i class="bi bi-chevron-right"></i></button>
                        <div class="adm-carousel__live-dots" id="admCarouselLiveDots"></div>
                    </div>
                </div>

                <div class="adm-carousel__filmstrip-wrap">
                    <div class="adm-carousel__panel-head" style="margin-top:8px;margin-bottom:10px;">
                        <div>
                            <h3 class="adm-carousel__subtitle">Slides</h3>
                            <p class="adm-carousel__hint">Reenquadre, remova ou reordene. Ao adicionar/remover no automático, o carrossel vira personalizado.</p>
                        </div>
                    </div>
                    <ul id="admCarouselFilmstrip" class="adm-carousel__filmstrip" aria-label="Slides do carrossel"></ul>
                </div>
            </div>
        </section>

        <section class="card adm-carousel__panel adm-carousel__picker">
            <div class="card-body">
                <div class="adm-carousel__panel-head">
                    <div>
                        <h2 class="adm-carousel__title">Adicionar fotos</h2>
                        <p class="adm-carousel__hint">Escolha um álbum e clique numa foto — o enquadramento abre na hora.</p>
                    </div>
                    <div class="field adm-carousel__album-field">
                        <label id="admCarouselAlbumLabel" for="admCarouselAlbumInput">Álbum</label>
                        <div class="adm-sselect" data-carousel-sselect>
                            <select id="admCarouselAlbum" class="adm-sselect__native" tabindex="-1" aria-hidden="true">
                                <option value="">Selecione um álbum…</option>
                                @foreach ($albums as $album)
                                    <option
                                        value="{{ $album->id }}"
                                        data-search="{{ $album->title }} {{ $album->event_date?->format('d/m/Y') }} {{ $album->photos_count }}"
                                        data-date="{{ $album->event_date?->format('d/m/Y') }}"
                                        data-photos="{{ $album->photos_count }} foto{{ $album->photos_count === 1 ? '' : 's' }}"
                                    >{{ $album->title }}</option>
                                @endforeach
                            </select>
                            <div class="adm-sselect__control">
                                <input
                                    type="text"
                                    id="admCarouselAlbumInput"
                                    class="adm-sselect__input"
                                    placeholder="Buscar álbum…"
                                    autocomplete="off"
                                    spellcheck="false"
                                    role="combobox"
                                    aria-autocomplete="list"
                                    aria-expanded="false"
                                    aria-controls="admCarouselAlbumMenu"
                                    aria-labelledby="admCarouselAlbumLabel"
                                >
                                <button type="button" class="adm-sselect__toggle" tabindex="-1" aria-label="Abrir lista">
                                    <i class="bi bi-chevron-down adm-sselect__chevron" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="adm-sselect__panel" hidden>
                                <ul class="adm-sselect__menu" id="admCarouselAlbumMenu" role="listbox" aria-labelledby="admCarouselAlbumLabel"></ul>
                                <div class="adm-sselect__empty" hidden>Nenhum álbum encontrado.</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="admCarouselPhotosEmpty" class="adm-carousel__empty">Selecione um álbum para ver as fotos.</div>
                <div id="admCarouselPhotos" class="adm-carousel__photos" hidden></div>
            </div>
        </section>
    </div>

    <dialog id="admCarouselFrameModal" class="adm-dialog adm-dialog--carousel-frame" aria-labelledby="admCarouselFrameTitle">
        <div class="adm-carousel-frame-modal">
            <div class="adm-carousel-frame-modal__head">
                <div>
                    <h2 id="admCarouselFrameTitle">Enquadramento</h2>
                    <p class="adm-carousel__hint" id="admCarouselFrameSubtitle">Arraste a imagem e use o zoom — a janela já está na proporção do carrossel.</p>
                </div>
                <button type="button" class="btn btn-secondary btn-sm" data-close-frame aria-label="Fechar">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <div class="adm-carousel-frame-modal__body">
                <div
                    id="admCarouselViewport"
                    class="adm-carousel-frame-modal__viewport"
                    role="application"
                    aria-label="Mover e dar zoom na foto"
                    tabindex="0"
                >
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
