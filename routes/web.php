<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\ApprovalsController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CampaignMetricsController;
use App\Http\Controllers\Admin\CmsBlockController;
use App\Http\Controllers\Admin\CmsCompareController;
use App\Http\Controllers\Admin\CmsHubController;
use App\Http\Controllers\Admin\CmsPageController;
use App\Http\Controllers\Admin\CmsPreviewController;
use App\Http\Controllers\Admin\CmsRevisionController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GalleryAlbumController;
use App\Http\Controllers\Admin\GalleryCarouselController;
use App\Http\Controllers\Admin\GalleryFaceController;
use App\Http\Controllers\Admin\UploadsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\TalentoController;
use App\Http\Controllers\Auth\MemberAuthController;
use App\Http\Controllers\CampaignRedirectController;
use App\Http\Controllers\FaceSearchController;
use App\Http\Controllers\GaleriaController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\AsaCourseController;
use App\Http\Controllers\CommunionRequestController;
use App\Http\Controllers\Doutores as D;
use App\Http\Controllers\Doutores\CadastroPublicoController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SpiritualGiftsController;
use App\Http\Controllers\VolunteerApplicationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Painel administrativo (Blade)
|--------------------------------------------------------------------------
*/

// Autenticação do painel (guard: admin)
Route::middleware('guest:admin')->group(function () {
    Route::get('/login', fn () => redirect()->route('admin.login'))->name('login');
    Route::get('/admin/login', [AuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/admin/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('admin.login.post');
});

Route::post('/admin/logout', [AuthController::class, 'logout'])
    ->middleware('auth:admin')
    ->name('admin.logout');

// Autenticação do site (guard: web) — sessão independente do painel.
// Membros e usuários do painel usam /entrar; o redirect segue o formulário usado.
Route::get('/entrar', [MemberAuthController::class, 'showLogin'])->name('member.login');
Route::post('/entrar', [MemberAuthController::class, 'login'])
    ->middleware('throttle:10,1')
    ->name('member.login.post');
Route::get('/cadastrar', [MemberAuthController::class, 'showRegister'])->name('member.register');
Route::post('/cadastrar', [MemberAuthController::class, 'register'])
    ->middleware('throttle:10,1')
    ->name('member.register.post');

Route::post('/sair', [MemberAuthController::class, 'logout'])
    ->middleware('auth:web')
    ->name('member.logout');

Route::middleware(['auth:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::middleware('role:super_admin,admin,manager,collaborator,fotografia_lider,fotografia_colaborador')->group(function () {
            Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        });

        Route::middleware('role:super_admin,admin,manager,collaborator')->group(function () {
            // Uploads (editor)
            Route::middleware('throttle:20,1')->group(function () {
                Route::post('/uploads/image', [UploadsController::class, 'image'])->name('uploads.image');
                Route::post('/uploads/file', [UploadsController::class, 'file'])->name('uploads.file');
            });

            // Preview / comparação de revisões
            Route::get('/cms/preview/{cmsRevision}', [CmsPreviewController::class, 'show'])->name('cms.preview');
            Route::get('/cms/compare/{cmsRevision}', [CmsCompareController::class, 'show'])->name('cms.compare');

            // Hub CMS (revisões, aprovações, blocos e páginas em abas)
            Route::get('/cms', [CmsHubController::class, 'index'])->name('cms.index');

            // Revisões (todos os papéis CMS; escopo aplicado no controller)
            Route::get('/cms/revisions', function (Request $request) {
                return redirect()->route('admin.cms.index', array_merge($request->query(), ['tab' => 'revisions']));
            })->name('revisions.index');
            Route::get('/cms/revisions/create', [CmsRevisionController::class, 'create'])->name('revisions.create');
            Route::post('/cms/revisions', [CmsRevisionController::class, 'store'])->name('revisions.store');
            Route::get('/cms/revisions/{revision}/edit', [CmsRevisionController::class, 'edit'])->name('revisions.edit');
            Route::put('/cms/revisions/{revision}', [CmsRevisionController::class, 'update'])->name('revisions.update');
            Route::post('/cms/revisions/{revision}/submit', [CmsRevisionController::class, 'submit'])->name('revisions.submit');
            Route::post('/cms/revisions/{revision}/approve-manager', [CmsRevisionController::class, 'approveManager'])->name('revisions.approveManager');
            Route::post('/cms/revisions/{revision}/approve-super', [CmsRevisionController::class, 'approveSuper'])->name('revisions.approveSuper');
            Route::post('/cms/revisions/{revision}/reject', [CmsRevisionController::class, 'reject'])->name('revisions.reject');
            Route::delete('/cms/revisions/{revision}', [CmsRevisionController::class, 'destroy'])->name('revisions.destroy');

            // Aprovações (super-admin, admin e gestor)
            Route::middleware('role:super_admin,admin,manager')->group(function () {
                Route::get('/cms/approvals', function (Request $request) {
                    return redirect()->route('admin.cms.index', array_merge($request->query(), ['tab' => 'approvals']));
                })->name('approvals.index');
                Route::post('/cms/approvals/{revision}/approve', [ApprovalsController::class, 'approve'])->name('approvals.approve');
                Route::post('/cms/approvals/{revision}/reject', [ApprovalsController::class, 'reject'])->name('approvals.reject');

                Route::get('/campanhas/{slug}', [CampaignMetricsController::class, 'show'])->name('campanhas.show');
                Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

                Route::get('/talento', [TalentoController::class, 'index'])->name('talento.index');
                Route::get('/talento/pdf', [TalentoController::class, 'pdf'])->name('talento.pdf');
            });

            // Super Admin e Admin
            Route::middleware('role:super_admin,admin')->group(function () {
                Route::get('/cms/pages', function (Request $request) {
                    return redirect()->route('admin.cms.index', array_merge($request->query(), ['tab' => 'pages']));
                })->name('pages.index');
                Route::post('/cms/pages/sync', [CmsPageController::class, 'sync'])->name('pages.sync');
                Route::get('/cms/pages/{page}/edit', [CmsPageController::class, 'edit'])->name('pages.edit');
                Route::put('/cms/pages/{page}', [CmsPageController::class, 'update'])->name('pages.update');

                Route::get('/cms/blocks', function (Request $request) {
                    return redirect()->route('admin.cms.index', array_merge($request->query(), ['tab' => 'blocks']));
                })->name('blocks.index');
                Route::get('/cms/blocks/create', [CmsBlockController::class, 'create'])->name('blocks.create');
                Route::post('/cms/blocks', [CmsBlockController::class, 'store'])->name('blocks.store');
                Route::get('/cms/blocks/{block}/edit', [CmsBlockController::class, 'edit'])->name('blocks.edit');
                Route::put('/cms/blocks/{block}', [CmsBlockController::class, 'update'])->name('blocks.update');
                Route::delete('/cms/blocks/{block}', [CmsBlockController::class, 'destroy'])->name('blocks.destroy');
            });
        });

        // Usuários: super-admin, admin, gestor CMS e líder de fotografia
        Route::middleware('role:super_admin,admin,manager,fotografia_lider')->group(function () {
            Route::get('/users', [UserController::class, 'index'])->name('users.index');
            Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
            Route::post('/users', [UserController::class, 'store'])->name('users.store');
            Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
            Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
            Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

            Route::get('/users/{user}/pages', [UserController::class, 'pages'])->name('users.pages');
            Route::post('/users/{user}/pages', [UserController::class, 'attachPage'])->name('users.pages.attach');
            Route::put('/users/{user}/pages/{page}', [UserController::class, 'updatePage'])->name('users.pages.update');
            Route::delete('/users/{user}/pages/{page}', [UserController::class, 'detachPage'])->name('users.pages.detach');
        });

        // Galeria de fotos
        Route::middleware('role:super_admin,admin,manager,fotografia_lider,fotografia_colaborador')->group(function () {
            Route::get('/galeria', [GalleryAlbumController::class, 'index'])->name('galeria.index');
            Route::get('/galeria/create', [GalleryAlbumController::class, 'create'])->name('galeria.create');
            Route::post('/galeria', [GalleryAlbumController::class, 'store'])->name('galeria.store');
            Route::post('/galeria/merge', [GalleryAlbumController::class, 'merge'])->name('galeria.merge');

            // Carrossel público
            Route::get('/galeria/carrossel', [GalleryCarouselController::class, 'index'])->name('galeria.carousel');
            Route::get('/galeria/carrossel/preview', [GalleryCarouselController::class, 'preview'])->name('galeria.carousel.preview');
            Route::put('/galeria/carrossel/config', [GalleryCarouselController::class, 'updateSettings'])->name('galeria.carousel.settings');
            Route::post('/galeria/carrossel/executar', [GalleryCarouselController::class, 'runAlgorithm'])->name('galeria.carousel.run');
            Route::post('/galeria/carrossel/personalizar', [GalleryCarouselController::class, 'materialize'])->name('galeria.carousel.materialize');
            Route::get('/galeria/carrossel/albuns/{album}/fotos', [GalleryCarouselController::class, 'albumPhotos'])->name('galeria.carousel.album-photos');
            Route::post('/galeria/carrossel', [GalleryCarouselController::class, 'store'])->name('galeria.carousel.store');
            Route::put('/galeria/carrossel/enquadramento', [GalleryCarouselController::class, 'updateFrame'])->name('galeria.carousel.frame');
            Route::put('/galeria/carrossel/ordem', [GalleryCarouselController::class, 'reorder'])->name('galeria.carousel.reorder');
            Route::put('/galeria/carrossel/{slide}', [GalleryCarouselController::class, 'update'])->name('galeria.carousel.update');
            Route::delete('/galeria/carrossel/foto/{photo}', [GalleryCarouselController::class, 'destroyByPhoto'])->name('galeria.carousel.destroy-photo');
            Route::delete('/galeria/carrossel/{slide}', [GalleryCarouselController::class, 'destroy'])->name('galeria.carousel.destroy');

            Route::get('/galeria/{album}', [GalleryAlbumController::class, 'show'])->name('galeria.show');
            Route::get('/galeria/{album}/edit', [GalleryAlbumController::class, 'edit'])->name('galeria.edit');
            Route::put('/galeria/{album}', [GalleryAlbumController::class, 'update'])->name('galeria.update');
            Route::delete('/galeria/{album}', [GalleryAlbumController::class, 'destroy'])->name('galeria.destroy');
            Route::post('/galeria/{album}/photos', [GalleryAlbumController::class, 'upload'])
                ->middleware('throttle:120,1')
                ->name('galeria.upload');
            Route::post('/galeria/{album}/photos/transfer', [GalleryAlbumController::class, 'transferPhotos'])
                ->name('galeria.photos.transfer');
            Route::post('/galeria/{album}/photos/{photo}/cover', [GalleryAlbumController::class, 'setCover'])->name('galeria.photos.cover');
            Route::delete('/galeria/{album}/photos/{photo}', [GalleryAlbumController::class, 'destroyPhoto'])->name('galeria.photos.destroy');

            // Reconhecimento facial: indexação/reprocessamento no navegador
            Route::get('/galeria/{album}/faces', [GalleryFaceController::class, 'index'])->name('galeria.faces');
            Route::get('/galeria/{album}/faces/queue', [GalleryFaceController::class, 'queue'])->name('galeria.faces.queue');
            Route::post('/galeria/{album}/faces/{photo}', [GalleryFaceController::class, 'store'])
                ->middleware('throttle:300,1')
                ->name('galeria.faces.store');
        });
    });

/*
|--------------------------------------------------------------------------
| Doutores da Esperança — portal próprio (guard: doutores)
|--------------------------------------------------------------------------
| Totalmente separado do painel do CMS (/admin) e do site de membros.
*/
Route::prefix('doutores')->name('doutores.')->group(function () {
    // Autenticação própria
    Route::get('/entrar', [D\AuthController::class, 'showLogin'])->name('login');
    Route::post('/entrar', [D\AuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.post');
    Route::post('/sair', [D\AuthController::class, 'logout'])
        ->middleware('auth:doutores')
        ->name('logout');

    // Cadastro público de voluntários
    Route::get('/cadastrar', [CadastroPublicoController::class, 'show'])->name('cadastrar');
    Route::post('/cadastrar', [CadastroPublicoController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('cadastrar.store');

    // Publicações públicas + comentários
    Route::get('/publicacoes', [D\PortalPublicController::class, 'index'])->name('public.publicacoes.index');
    Route::get('/publicacoes/{publicacao}', [D\PortalPublicController::class, 'show'])
        ->whereNumber('publicacao')
        ->name('public.publicacoes.show');
    Route::post('/publicacoes/{publicacao}/comentarios', [D\PortalPublicController::class, 'comentar'])
        ->whereNumber('publicacao')
        ->middleware('throttle:5,1')
        ->name('public.publicacoes.comentar');

    // Área segura
    Route::middleware(['auth:doutores'])->group(function () {
        // Disponíveis para qualquer perfil Doutores autenticado
        Route::middleware('doutores.perfil')->group(function () {
            Route::get('/perfil/escolher', [D\AuthController::class, 'escolherPerfil'])->name('perfil.escolher');
            Route::post('/perfil/trocar', [D\PerfilSwitchController::class, 'switch'])->name('perfil.trocar');

            Route::get('/anexos', [D\AnexoController::class, 'index'])->name('anexos.index');
            Route::post('/anexos', [D\AnexoController::class, 'store'])
                ->middleware('throttle:30,1')
                ->name('anexos.store');
            Route::get('/anexos/{anexo}/download', [D\AnexoController::class, 'download'])->name('anexos.download');
            Route::delete('/anexos/{anexo}', [D\AnexoController::class, 'destroy'])->name('anexos.destroy');
        });

        // Área do voluntário
        Route::middleware('doutores.perfil:voluntario')->prefix('area')->name('area.')->group(function () {
            Route::get('/', [D\VoluntarioAreaController::class, 'inicio'])->name('inicio');
            Route::get('/perfil', [D\VoluntarioAreaController::class, 'perfil'])->name('perfil');
            Route::put('/perfil', [D\VoluntarioAreaController::class, 'updatePerfil'])->name('perfil.update');
            Route::get('/termos', [D\VoluntarioAreaController::class, 'termos'])->name('termos');
            Route::post('/termos', [D\VoluntarioAreaController::class, 'aceitarTermos'])->name('termos.aceitar');

            Route::get('/plantoes', [D\PlantaoController::class, 'areaIndex'])->name('plantoes');

            Route::get('/inscricoes', [D\InscricaoController::class, 'index'])->name('inscricoes');
            Route::post('/inscricoes', [D\InscricaoController::class, 'store'])->name('inscricoes.store');
            Route::delete('/inscricoes/{inscricao}', [D\InscricaoController::class, 'destroy'])->name('inscricoes.destroy');
            Route::post('/inscricoes/{inscricao}/confirmar-presenca', [D\InscricaoController::class, 'confirmAttendance'])->name('inscricoes.confirmar');

            Route::get('/testemunhos', [D\TestemunhoController::class, 'index'])->name('testemunhos');
            Route::post('/testemunhos', [D\TestemunhoController::class, 'store'])->name('testemunhos.store');
            Route::put('/testemunhos/{testemunho}', [D\TestemunhoController::class, 'update'])->name('testemunhos.update');

            Route::get('/avisos', [D\AvisoController::class, 'areaIndex'])->name('avisos');
            Route::post('/avisos/{aviso}/lido', [D\AvisoController::class, 'markRead'])->name('avisos.lido');
        });

        // Coordenação e administração
        Route::middleware('doutores.perfil:manager')->group(function () {
            Route::get('/', [D\HomeController::class, 'index'])->name('home');
            Route::get('/dashboard/{aba?}', [D\DashboardController::class, 'index'])
                ->whereIn('aba', ['relatorios'])
                ->name('dashboard');

            Route::get('/voluntarios/{aba?}', [D\VoluntarioController::class, 'index'])
                ->where('aba', 'plantoes')
                ->name('voluntarios.index');
            Route::post('/voluntarios', [D\VoluntarioController::class, 'store'])->name('voluntarios.store');
            Route::get('/voluntarios/{profile}', [D\VoluntarioController::class, 'show'])->name('voluntarios.show');
            Route::put('/voluntarios/{profile}', [D\VoluntarioController::class, 'update'])->name('voluntarios.update');
            Route::post('/voluntarios/{profile}/aprovar', [D\VoluntarioController::class, 'approve'])->name('voluntarios.approve');
            Route::post('/voluntarios/{profile}/reprovar', [D\VoluntarioController::class, 'reject'])->name('voluntarios.reject');

            Route::get('/plantoes', [D\PlantaoController::class, 'index'])->name('plantoes.index');
            Route::get('/plantoes/create', [D\PlantaoController::class, 'create'])->name('plantoes.create');
            Route::post('/plantoes', [D\PlantaoController::class, 'store'])->name('plantoes.store');
            Route::get('/plantoes/{plantao}', [D\PlantaoController::class, 'show'])->name('plantoes.show');
            Route::get('/plantoes/{plantao}/edit', [D\PlantaoController::class, 'edit'])->name('plantoes.edit');
            Route::put('/plantoes/{plantao}', [D\PlantaoController::class, 'update'])->name('plantoes.update');
            Route::delete('/plantoes/{plantao}', [D\PlantaoController::class, 'destroy'])->name('plantoes.destroy');
            Route::put('/plantoes/{plantao}/resultados', [D\PlantaoController::class, 'registerResults'])->name('plantoes.resultados');
            Route::get('/plantoes/{plantao}/equipes', [D\PlantaoController::class, 'equipes'])->name('plantoes.equipes');
            Route::post('/plantoes/{plantao}/equipes', [D\PlantaoController::class, 'gerarEquipes'])->name('plantoes.equipes.gerar');

            Route::put('/inscricoes/{inscricao}/status', [D\InscricaoController::class, 'updateStatus'])->name('inscricoes.status');
            Route::put('/anexos/{anexo}/revisar', [D\AnexoController::class, 'review'])->name('anexos.revisar');

            Route::get('/avisos', [D\AvisoController::class, 'index'])->name('avisos.index');
            Route::get('/avisos/create', [D\AvisoController::class, 'create'])->name('avisos.create');
            Route::post('/avisos', [D\AvisoController::class, 'store'])->name('avisos.store');
            Route::delete('/avisos/{aviso}', [D\AvisoController::class, 'destroy'])->name('avisos.destroy');

            Route::get('/estudos', [D\EstudoController::class, 'index'])->name('estudos.index');
            Route::post('/estudos', [D\EstudoController::class, 'store'])->name('estudos.store');
            Route::get('/estudos/{estudo}', [D\EstudoController::class, 'show'])->name('estudos.show');
            Route::put('/estudos/{estudo}', [D\EstudoController::class, 'update'])->name('estudos.update');
            Route::delete('/estudos/{estudo}', [D\EstudoController::class, 'destroy'])->name('estudos.destroy');

            Route::get('/relatorios', [D\RelatorioController::class, 'index'])->name('relatorios.index');
            Route::get('/relatorios/exportar', [D\RelatorioController::class, 'export'])->name('relatorios.export');
        });

        // Somente administradores do módulo
        Route::middleware('doutores.perfil:administrador')->group(function () {
            Route::get('/configuracoes/{aba?}', [D\ConfiguracaoController::class, 'index'])
                ->whereIn('aba', ['dominios', 'hospitais', 'usuarios', 'logs'])
                ->name('configuracoes');

            Route::get('/usuarios', [D\UsuarioController::class, 'index'])->name('usuarios.index');
            Route::post('/usuarios', [D\UsuarioController::class, 'store'])->name('usuarios.store');
            Route::put('/usuarios/{usuario}', [D\UsuarioController::class, 'update'])->name('usuarios.update');
            Route::delete('/usuarios/{usuario}', [D\UsuarioController::class, 'destroy'])->name('usuarios.destroy');

            Route::get('/polos', [D\PoloController::class, 'index'])->name('polos.index');
            Route::get('/polos/create', [D\PoloController::class, 'create'])->name('polos.create');
            Route::post('/polos', [D\PoloController::class, 'store'])->name('polos.store');
            Route::get('/polos/{polo}/edit', [D\PoloController::class, 'edit'])->name('polos.edit');
            Route::put('/polos/{polo}', [D\PoloController::class, 'update'])->name('polos.update');
            Route::delete('/polos/{polo}', [D\PoloController::class, 'destroy'])->name('polos.destroy');

            Route::get('/hospitais', [D\HospitalController::class, 'index'])->name('hospitais.index');
            Route::get('/hospitais/create', [D\HospitalController::class, 'create'])->name('hospitais.create');
            Route::get('/hospitais/cep/{cep}', [D\HospitalController::class, 'cep'])->name('hospitais.cep');
            Route::post('/hospitais', [D\HospitalController::class, 'store'])->name('hospitais.store');
            Route::get('/hospitais/{hospital}/edit', [D\HospitalController::class, 'edit'])->name('hospitais.edit');
            Route::put('/hospitais/{hospital}', [D\HospitalController::class, 'update'])->name('hospitais.update');
            Route::delete('/hospitais/{hospital}', [D\HospitalController::class, 'destroy'])->name('hospitais.destroy');

            Route::get('/dominios', [D\DominioController::class, 'index'])->name('dominios.index');
            Route::post('/dominios', [D\DominioController::class, 'store'])->name('dominios.store');
            Route::put('/dominios/{dominio}', [D\DominioController::class, 'update'])->name('dominios.update');
            Route::delete('/dominios/{dominio}', [D\DominioController::class, 'destroy'])->name('dominios.destroy');

            Route::get('/gestao/publicacoes', [D\PublicacaoController::class, 'index'])->name('publicacoes.index');
            Route::get('/gestao/publicacoes/create', [D\PublicacaoController::class, 'create'])->name('publicacoes.create');
            Route::post('/gestao/publicacoes', [D\PublicacaoController::class, 'store'])->name('publicacoes.store');
            Route::get('/gestao/publicacoes/{publicacao}/edit', [D\PublicacaoController::class, 'edit'])->name('publicacoes.edit');
            Route::put('/gestao/publicacoes/{publicacao}', [D\PublicacaoController::class, 'update'])->name('publicacoes.update');
            Route::delete('/gestao/publicacoes/{publicacao}', [D\PublicacaoController::class, 'destroy'])->name('publicacoes.destroy');
            Route::put('/gestao/publicacoes/comentarios/{comentario}', [D\PublicacaoController::class, 'moderarComentario'])->name('publicacoes.comentarios.moderar');
            Route::delete('/gestao/publicacoes/comentarios/{comentario}', [D\PublicacaoController::class, 'destroyComentario'])->name('publicacoes.comentarios.destroy');

            Route::get('/portal/{aba?}', [D\PortalController::class, 'edit'])
                ->where('aba', 'publicacoes')
                ->name('portal.edit');
            Route::put('/portal', [D\PortalController::class, 'update'])->name('portal.update');

            Route::get('/logs', [D\LogController::class, 'index'])->name('logs.index');
        });
    });
});

// Compatibilidade: marketing mantém o cadastro antigo e URLs antigas do painel.
Route::redirect('/doutores-da-esperanca/cadastrar', '/doutores/cadastrar', 301);
Route::get('/admin/doutores/{path?}', function (?string $path = null) {
    $path = trim((string) $path, '/');
    if (str_starts_with($path, 'publicacoes')) {
        $path = 'gestao/'.$path;
    }

    return redirect('/doutores'.($path !== '' ? '/'.$path : ''), 301);
})->where('path', '.*');

// Sitemap
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

// Página inicial
Route::get('/', [PageController::class, 'home'])->name('home');

// Campanhas QR (tracking + redirect)
Route::middleware('throttle:120,1')->group(function () {
    Route::get('/sementes', [CampaignRedirectController::class, 'sementes'])->name('campanha.sementes');
    Route::get('/c/{slug}', [CampaignRedirectController::class, 'show'])
        ->where('slug', '[a-z0-9\-]+')
        ->name('campanha.redirect');
});

// Páginas do site
Route::get('/igreja', [PageController::class, 'igreja'])->name('igreja');
Route::get('/dizimos-ofertas', [PageController::class, 'dizimosOfertas'])->name('dizimos-ofertas');
Route::get('/escola-sabatina', [PageController::class, 'escolaSabatina'])->name('escola-sabatina');
Route::get('/estudo-biblico', [PageController::class, 'estudoBiblico'])->name('estudo-biblico');
Route::get('/estudo-biblico/formulario', [PageController::class, 'estudoBiblicoFormulario'])->name('estudo-biblico.formulario');
Route::get('/oracao-visita', [PageController::class, 'oracaoVisita'])->name('oracao-visita');
Route::get('/classe-novo-tempo', [PageController::class, 'classeNovoTempo'])->name('classe-novo-tempo');
Route::get('/classe-saude', [PageController::class, 'classeSaude'])->name('classe-saude');
Route::get('/clube-do-livro', [PageController::class, 'clubeDoLivro'])->name('clube-do-livro');
Route::get('/corais', [PageController::class, 'corais'])->name('corais');
Route::get('/cemab', [PageController::class, 'cemab'])->name('cemab');
Route::get('/unaspeadadv', [PageController::class, 'ead'])->name('ead');
Route::get('/doutores-da-esperanca', [PageController::class, 'doutoresDaEsperanca'])->name('doutores-da-esperanca');
Route::get('/programacoes', [PageController::class, 'programacoes'])->name('programacoes');
Route::view('/boletim-digital', 'pages.boletim-digital')->name('boletim-digital');
Route::get('/cpb', [PageController::class, 'cpb'])->name('cpb');
Route::get('/asa', [PageController::class, 'asa'])->name('asa');
Route::get('/asa/formulario', [AsaCourseController::class, 'show'])->name('asa.formulario');
Route::post('/asa/formulario', [AsaCourseController::class, 'store'])
    ->middleware('throttle:5,1')->name('asa.enviar');
Route::get('/map', [PageController::class, 'map'])->name('map');
Route::get('/secretaria', [PageController::class, 'secretaria'])->name('secretaria');
Route::get('/secretaria/santa-ceia', [CommunionRequestController::class, 'show'])->name('santa-ceia.formulario');
Route::post('/secretaria/santa-ceia', [CommunionRequestController::class, 'store'])
    ->middleware('throttle:5,1')->name('santa-ceia.enviar');
Route::get('/criacionismo', [PageController::class, 'criacionismo'])->name('criacionismo');
Route::get('/evidencias-biblicas', [PageController::class, 'evidenciasBiblicas'])->name('evidencias-biblicas');
Route::get('/filmes-series', [PageController::class, 'filmesSeries'])->name('filmes-series');
Route::get('/profecias', [PageController::class, 'profecias'])->name('profecias');
Route::get('/radio-tv-novo-tempo', [PageController::class, 'radioTvNovoTempo'])->name('radio-tv-novo-tempo');
Route::get('/ministerio-mulher', [PageController::class, 'ministerioMulher'])->name('ministerio-mulher');
Route::view('/desbravadores-cruzeiro-do-sul', 'pages.desbravadores-cruzeiro-do-sul')->name('desbravadores-cruzeiro-do-sul');
Route::view('/historia-desbravadores', 'pages.historia-desbravadores')->name('historia-desbravadores');
Route::view('/noticias/desbravadores-campori-2026', 'pages.noticia-desbravadores')->name('noticia-desbravadores');

// Galeria de fotos (em testes - sem links no site ainda)
Route::get('/galeria', [GaleriaController::class, 'index'])->name('galeria');
// Miniatura via query string (evento/foto) para funcionar também com `php -S -t public`,
// que serve URLs terminadas em extensão (.webp) como arquivo estático antes de rotear.
Route::get('/galeria/thumb', [GaleriaController::class, 'thumb'])->name('galeria.thumb');

// Álbuns privados (link + senha; fora da listagem pública)
Route::get('/galeria/privado/{token}', [GaleriaController::class, 'showPrivate'])
    ->where('token', '[A-Za-z0-9]+')
    ->name('galeria.privado.show');
Route::post('/galeria/privado/{token}/desbloquear', [GaleriaController::class, 'unlockPrivate'])
    ->middleware('throttle:20,1')
    ->where('token', '[A-Za-z0-9]+')
    ->name('galeria.privado.unlock');
Route::get('/galeria/privado/{token}/download', [GaleriaController::class, 'downloadPrivate'])
    ->middleware('throttle:30,1')
    ->where('token', '[A-Za-z0-9]+')
    ->name('galeria.privado.download');

Route::get('/galeria/{evento}/download', [GaleriaController::class, 'download'])->name('galeria.download');
Route::get('/galeria/{evento}/faces/progresso', [GaleriaController::class, 'faceProgress'])
    ->middleware('throttle:60,1')
    ->name('galeria.faces.progress');
// Busca facial autenticada e fortemente limitada por usuário/IP
Route::post('/galeria/{evento}/busca-facial', [FaceSearchController::class, 'search'])
    ->middleware(['auth:web', 'throttle:20,1'])
    ->name('galeria.busca-facial');
Route::get('/galeria/{evento}', [GaleriaController::class, 'show'])->name('galeria.show');

// Teste de dons espirituais
Route::get('/teste-de-dons', [SpiritualGiftsController::class, 'show'])->name('teste-de-dons');
Route::get('/teste-de-dons/resultado', [SpiritualGiftsController::class, 'showLastResult'])
    ->name('teste-de-dons.resultado.show');
Route::post('/teste-de-dons/resultado', [SpiritualGiftsController::class, 'result'])
    ->middleware('throttle:10,1')
    ->name('teste-de-dons.resultado');
Route::match(['get', 'post'], '/teste-de-dons/resultado/pdf', [SpiritualGiftsController::class, 'pdf'])
    ->middleware('throttle:15,1')
    ->name('teste-de-dons.pdf');

// Time de desenvolvimento
Route::view('/time-de-desenvolvimento', 'pages.time-desenvolvimento')->name('time-desenvolvimento');
Route::view('/faq', 'pages.faq')->name('faq');
Route::view('/politica-de-privacidade', 'pages.politica-privacidade')->name('privacidade');

// Meu Talento, Meu Ministério (página solo, sem layout geral)
Route::get('/talento', [VolunteerApplicationController::class, 'show'])
    ->middleware('throttle:60,1')
    ->name('talento.show');
Route::post('/talento', [VolunteerApplicationController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('talento.store');
Route::post('/talento/verificar', [VolunteerApplicationController::class, 'check'])
    ->middleware('throttle:30,1')
    ->name('talento.check');
Route::redirect('/voluntariado', '/talento', 301);

// Formulários
Route::post('/contato/enviar', [PageController::class, 'enviarContato'])->name('contato.enviar');
Route::post('/estudo-biblico/enviar', [PageController::class, 'enviarEstudoBiblico'])->name('estudo-biblico.enviar');
Route::post('/oracao-visita/enviar', [PageController::class, 'enviarOracaoVisita'])->name('oracao-visita.enviar');
Route::post('/secretaria/atualizar-dados', [PageController::class, 'atualizarDadosSecretaria'])->name('secretaria.atualizar-dados');

// API para vídeos do YouTube
Route::get('/api/videos-youtube', [PageController::class, 'getVideosYoutube'])->name('api.videos-youtube');
Route::get('/api/videos-novotempo', [PageController::class, 'getVideosNovoTempo'])->name('api.videos-novotempo');
Route::get('/api/videos-casapublicadora', [PageController::class, 'getVideosCasaPublicadora'])->name('api.videos-casapublicadora');
Route::get('/api/videos-provaievede', [PageController::class, 'getVideosProvaiEVede'])->name('api.videos-provaievede');
