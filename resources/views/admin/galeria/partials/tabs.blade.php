@php
    $galleryTab = $galleryTab ?? 'albums';
    $canManageCarousel = auth('admin')->user()?->canManageGalleryCarousel();
@endphp
<div class="adm-tabs" role="tablist" aria-label="Seções da galeria">
    <a
        href="{{ route('admin.galeria.index') }}"
        class="adm-tabs__item {{ $galleryTab === 'albums' ? 'is-active' : '' }}"
        role="tab"
        aria-selected="{{ $galleryTab === 'albums' ? 'true' : 'false' }}"
    >
        <i class="bi bi-collection"></i>
        <span>Álbuns</span>
    </a>
    @if ($canManageCarousel)
        <a
            href="{{ route('admin.galeria.carousel') }}"
            class="adm-tabs__item {{ $galleryTab === 'carousel' ? 'is-active' : '' }}"
            role="tab"
            aria-selected="{{ $galleryTab === 'carousel' ? 'true' : 'false' }}"
        >
            <i class="bi bi-images"></i>
            <span>Carrossel</span>
        </a>
    @endif
</div>
