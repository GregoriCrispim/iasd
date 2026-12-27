<?php

namespace Tests\Feature;

use App\Models\Doutores\Anexo;
use App\Models\Doutores\Aviso;
use App\Models\Doutores\AvisoLeitura;
use App\Models\Doutores\Dominio;
use App\Models\Doutores\Hospital;
use App\Models\Doutores\Inscricao;
use App\Models\Doutores\Plantao;
use App\Models\Doutores\Polo;
use App\Models\Doutores\PortalConfig;
use App\Models\Doutores\Profile;
use App\Models\Doutores\Publicacao;
use App\Models\Doutores\SolicitacaoEstudo;
use App\Models\Doutores\Testemunho;
use App\Models\Role;
use App\Models\User;
use App\Support\DoutoresAuth;
use App\Support\DoutoresPoloScope;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DoutoresAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super_admin', 'admin', 'member', 'doutores_admin', 'doutores_coordenador', 'doutores_voluntario'] as $role) {
            Role::query()->firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }
    }

    private function makeUser(string $email, array $roles, ?string $profileStatus = Profile::STATUS_ATIVO, array $profile = []): User
    {
        $user = User::create([
            'name' => 'User '.$email,
            'email' => $email,
            'password' => 'senha12345',
            'is_active' => true,
        ]);
        $user->syncRoles($roles);

        if ($profileStatus !== null) {
            Profile::create(array_merge([
                'user_id' => $user->id,
                'status' => $profileStatus,
                'termos_aceitos_em' => now(),
            ], $profile));
        }

        return $user->fresh();
    }

    private function asDoutores(User $user, string $perfil): static
    {
        return $this->actingAs($user, 'doutores')
            ->withSession([DoutoresAuth::SESSION_PERFIL_KEY => $perfil]);
    }

    private function adminUser(): User
    {
        return $this->makeUser('admin@ex.com', ['doutores_admin']);
    }

    private function seedStructure(): array
    {
        $poloA = Polo::create(['nome' => 'Polo Asa Sul', 'estado' => 'DF']);
        $poloB = Polo::create(['nome' => 'Polo Taguatinga', 'estado' => 'DF']);
        $hospA = Hospital::create(['nome' => 'HRAN', 'polo_id' => $poloA->id, 'endereco' => 'SMHN']);
        $hospB = Hospital::create(['nome' => 'HRT', 'polo_id' => $poloB->id]);

        return [$poloA, $poloB, $hospA, $hospB];
    }

    private function plantaoPayload(string $hospital, array $extra = []): array
    {
        return array_merge([
            'data' => now()->addDays(10)->format('Y-m-d'),
            'hora_inicio' => '08:00',
            'hora_fim' => '12:00',
            'hospital' => $hospital,
            'tipo' => 'visita_mensal',
            'status' => 'aberto',
        ], $extra);
    }

    public function test_admin_can_open_all_manager_and_admin_pages(): void
    {
        [, , $hospA] = $this->seedStructure();
        $plantao = Plantao::create($this->plantaoPayload('HRAN'));
        $polo = Polo::first();
        $estudo = SolicitacaoEstudo::create(['nome_paciente' => 'Maria', 'hospital' => 'HRAN']);
        $profile = Profile::create([
            'user_id' => $this->makeUser('vol0@ex.com', ['doutores_voluntario'], null)->id,
            'status' => 'pendente',
        ]);

        $admin = $this->adminUser();
        $this->asDoutores($admin, 'administrador');

        $routes = [
            route('doutores.home'),
            route('doutores.dashboard'),
            route('doutores.voluntarios.index'),
            route('doutores.voluntarios.show', $profile),
            route('doutores.voluntarios.index', ['aba' => 'plantoes']),
            route('doutores.plantoes.show', $plantao),
            route('doutores.plantoes.equipes', $plantao),
            route('doutores.avisos.index'),
            route('doutores.estudos.index'),
            route('doutores.estudos.show', $estudo),
            route('doutores.anexos.index'),
            route('doutores.dashboard', ['aba' => 'relatorios']),
            route('doutores.polos.index'),
            route('doutores.configuracoes'),
            route('doutores.configuracoes', ['aba' => 'hospitais']),
            route('doutores.configuracoes', ['aba' => 'usuarios']),
            route('doutores.configuracoes', ['aba' => 'logs']),
            route('doutores.portal.edit'),
            route('doutores.portal.edit', ['aba' => 'publicacoes']),
        ];

        foreach ($routes as $url) {
            $this->get($url)->assertOk();
        }

        $this->get(route('doutores.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Indicadores dos últimos 12 meses.');
        $this->get(route('doutores.relatorios.index'))->assertRedirect(route('doutores.dashboard', ['aba' => 'relatorios']));

        $this->get(route('doutores.configuracoes'))
            ->assertOk()
            ->assertSee('Configurações')
            ->assertSee('Adicionar item');
        $this->get(route('doutores.dominios.index'))->assertRedirect(route('doutores.configuracoes'));
        $this->get(route('doutores.hospitais.index'))->assertRedirect(route('doutores.configuracoes', ['aba' => 'hospitais']));
        $this->get(route('doutores.usuarios.index'))->assertRedirect(route('doutores.configuracoes', ['aba' => 'usuarios']));
        $this->get(route('doutores.logs.index'))->assertRedirect(route('doutores.configuracoes', ['aba' => 'logs']));

        $this->get(route('doutores.hospitais.create'))->assertRedirect(route('doutores.configuracoes', ['aba' => 'hospitais']));
        $this->get(route('doutores.hospitais.edit', $hospA))->assertRedirect(route('doutores.configuracoes', ['aba' => 'hospitais']));
        $this->get(route('doutores.plantoes.index'))->assertRedirect(route('doutores.voluntarios.index', ['aba' => 'plantoes']));
        $this->get(route('doutores.plantoes.create'))->assertRedirect(route('doutores.voluntarios.index', ['aba' => 'plantoes']));
        $this->get(route('doutores.plantoes.edit', $plantao))->assertRedirect(route('doutores.voluntarios.index', ['aba' => 'plantoes']));
        $this->get(route('doutores.avisos.create'))->assertRedirect(route('doutores.avisos.index'));
        $this->get(route('doutores.polos.create'))->assertRedirect(route('doutores.polos.index'));
        $this->get(route('doutores.polos.edit', $polo))->assertRedirect(route('doutores.polos.index'));
        $this->get(route('doutores.publicacoes.index'))->assertRedirect(route('doutores.portal.edit', ['aba' => 'publicacoes']));
        $this->get(route('doutores.publicacoes.create'))->assertRedirect(route('doutores.portal.edit', ['aba' => 'publicacoes']));

        $this->get(route('doutores.configuracoes', ['aba' => 'hospitais']))
            ->assertSee('hospital-create-modal', false)
            ->assertSee('hospital-edit-modal-'.$hospA->id, false)
            ->assertSee('Novo hospital')
            ->assertSee('Editar hospital');
        $this->get(route('doutores.voluntarios.index', ['aba' => 'plantoes']))
            ->assertSee('plantao-create-modal', false)
            ->assertSee('plantao-edit-modal-'.$plantao->id, false);
        $this->get(route('doutores.avisos.index'))->assertSee('aviso-create-modal', false);
        $this->get(route('doutores.configuracoes', ['aba' => 'usuarios']))->assertSee('usuario-create-modal', false);

        $this->get(route('doutores.relatorios.export', ['tipo' => 'plantoes']))->assertOk();
        $this->get(route('doutores.relatorios.export', ['tipo' => 'voluntarios']))->assertOk();
    }

    public function test_admin_crud_polo_hospital_dominio_portal_publicacao(): void
    {
        $admin = $this->adminUser();
        $this->asDoutores($admin, 'administrador');

        $this->post(route('doutores.polos.store'), ['nome' => 'Polo X', 'estado' => 'df', 'status' => 'ativo'])
            ->assertRedirect(route('doutores.polos.index'));
        $polo = Polo::where('nome', 'Polo X')->firstOrFail();
        $this->assertSame('DF', $polo->estado);

        $coord = $this->makeUser('coord@ex.com', ['doutores_coordenador']);
        $this->put(route('doutores.polos.update', $polo), [
            'nome' => 'Polo X2', 'estado' => 'DF', 'status' => 'ativo', 'coordenadores' => [$coord->id],
        ])->assertRedirect();
        $this->assertSame([$coord->id], $polo->coordenadores()->pluck('users.id')->all());

        $this->post(route('doutores.hospitais.store'), [
            'nome' => 'Hospital X', 'polo_id' => $polo->id, 'uf' => 'df', 'status' => 'ativo',
        ])->assertRedirect(route('doutores.configuracoes', ['aba' => 'hospitais']));
        $hospital = Hospital::where('nome', 'Hospital X')->firstOrFail();

        $plantao = Plantao::create($this->plantaoPayload('Hospital X'));
        $this->put(route('doutores.hospitais.update', $hospital), [
            'nome' => 'Hospital Y', 'polo_id' => $polo->id, 'uf' => 'DF', 'status' => 'ativo',
        ])->assertRedirect();
        $this->assertSame('Hospital Y', $plantao->fresh()->hospital);

        // polo com hospital não pode ser removido
        $this->delete(route('doutores.polos.destroy', $polo))->assertSessionHas('error');
        $this->delete(route('doutores.hospitais.destroy', $hospital))->assertRedirect();
        $this->delete(route('doutores.polos.destroy', $polo))->assertRedirect();
        $this->assertDatabaseMissing('doutores_polos', ['id' => $polo->id]);

        // domínios
        $this->post(route('doutores.dominios.store'), ['categoria' => 'funcao', 'descricao' => 'Música'])->assertRedirect();
        $dom = Dominio::firstOrFail();
        $this->post(route('doutores.dominios.store'), ['categoria' => 'funcao', 'descricao' => 'Música'])->assertSessionHas('error');
        $this->put(route('doutores.dominios.update', $dom), ['descricao' => 'Louvor'])->assertRedirect();
        $this->assertFalse($dom->fresh()->ativo);
        $this->get(route('doutores.configuracoes', ['categoria' => 'funcao']))->assertOk()->assertSee('Louvor');
        $this->delete(route('doutores.dominios.destroy', $dom))->assertRedirect();

        // portal
        $this->put(route('doutores.portal.update'), ['titulo_hero' => 'Olá', 'contato_email' => 'a@b.com'])->assertRedirect();
        $this->assertDatabaseHas('doutores_portal_config', ['id' => 'portal', 'titulo_hero' => 'Olá']);

        // publicações + comentários (disco público em public/img/doutores — sem storage:link)
        Storage::fake('doutores');
        $this->post(route('doutores.publicacoes.store'), [
            'titulo' => 'Notícia', 'conteudo' => 'Texto', 'status' => 'publicado',
            'imagens' => [UploadedFile::fake()->image('a.jpg')],
        ])->assertRedirect();
        $pub = Publicacao::firstOrFail();
        $this->assertCount(1, $pub->imagens);
        Storage::disk('doutores')->assertExists($pub->imagens[0]);

        $coment = $pub->comentarios()->create(['nome' => 'Ana', 'mensagem' => 'Amei', 'status' => 'pendente']);
        $this->get(route('doutores.publicacoes.edit', $pub))->assertRedirect(route('doutores.portal.edit', ['aba' => 'publicacoes']));
        $this->get(route('doutores.portal.edit', ['aba' => 'publicacoes']))->assertOk()->assertSee('Amei')->assertSee('publicacao-edit-modal-'.$pub->id, false)->assertSee('Ver página pública');
        $this->put(route('doutores.publicacoes.comentarios.moderar', $coment), ['status' => 'aprovado'])->assertRedirect();
        $this->assertSame('aprovado', $coment->fresh()->status);
        $this->put(route('doutores.publicacoes.update', $pub), [
            'titulo' => 'Notícia 2', 'status' => 'rascunho', 'remover_imagens' => [$pub->imagens[0]],
        ])->assertRedirect();
        $this->assertNull($pub->fresh()->imagens);
        $this->delete(route('doutores.publicacoes.destroy', $pub))->assertRedirect();

        $this->get(route('doutores.configuracoes', ['aba' => 'logs', 'q' => 'polo']))->assertOk();
        $this->assertDatabaseHas('doutores_logs', ['acao' => 'polo.criado']);
    }

    public function test_public_registration_then_approval_and_login(): void
    {
        [, , $hospA] = $this->seedStructure();

        $this->get(route('doutores.cadastrar'))->assertOk()->assertSee('HRAN');

        $payload = [
            'name' => 'Voluntário Novo',
            'email' => 'novo@ex.com',
            'password' => 'Senha1234',
            'password_confirmation' => 'Senha1234',
            'cpf' => '529.982.247-25',
            'telefone' => '(61) 99999-0000',
            'hospital_preferido' => 'HRAN',
            'accept_terms' => '1',
        ];

        $this->post(route('doutores.cadastrar.store'), array_merge($payload, ['cpf' => '111.111.111-11']))
            ->assertSessionHasErrors('cpf');

        $this->post(route('doutores.cadastrar.store'), $payload)
            ->assertRedirect(route('doutores.cadastrar'))
            ->assertSessionHas('cadastro_ok');

        $user = User::where('email', 'novo@ex.com')->firstOrFail();
        $this->assertTrue($user->hasAnyRoleName(['doutores_voluntario']));
        $this->assertSame('pendente', $user->doutoresProfile->status);
        $this->assertSame('52998224725', $user->doutoresProfile->cpf);

        // e-mail só do CMS pode se cadastrar no Doutores sem perder o papel do site
        $cms = $this->makeUser('cmsvol@ex.com', ['super_admin'], null);
        $this->post(route('doutores.cadastrar.store'), [
            'name' => 'Vol CMS',
            'email' => 'cmsvol@ex.com',
            'password' => 'Senha1234',
            'password_confirmation' => 'Senha1234',
            'cpf' => '390.533.447-05',
            'telefone' => '(61) 98888-0000',
            'hospital_preferido' => 'HRAN',
            'accept_terms' => '1',
        ])->assertRedirect(route('doutores.cadastrar'))->assertSessionHas('cadastro_ok');
        $cms = $cms->fresh('roles');
        $this->assertEqualsCanonicalizing(['super_admin', 'doutores_voluntario'], $cms->roles->pluck('name')->all());
        $this->assertSame('pendente', $cms->doutoresProfile->status);

        // não consegue entrar enquanto pendente
        $this->post(route('doutores.login.post'), ['email' => 'novo@ex.com', 'password' => 'Senha1234'])
            ->assertSessionHasErrors('email');

        // coordenador do polo aprova
        $coord = $this->makeUser('coord@ex.com', ['doutores_coordenador']);
        $coord->doutoresPolos()->attach(Polo::first()->id);
        $this->asDoutores($coord, 'coordenador')
            ->get(route('doutores.voluntarios.index', ['status' => 'pendente']))
            ->assertOk()->assertSee('Voluntário Novo');
        $this->post(route('doutores.voluntarios.approve', $user->doutoresProfile))->assertRedirect();
        $this->assertSame('ativo', $user->doutoresProfile->fresh()->status);

        auth('doutores')->logout();
        $this->flushSession();

        $this->post(route('doutores.login.post'), ['email' => 'novo@ex.com', 'password' => 'Senha1234'])
            ->assertRedirect(route('doutores.area.inicio'));
        $this->assertAuthenticated('doutores');
    }

    public function test_volunteer_flow_signup_confirm_notices_testimony_and_attachments(): void
    {
        Storage::fake('local');
        Storage::fake('doutores');
        $this->seedStructure();
        $plantao = Plantao::create($this->plantaoPayload('HRAN'));
        $vol = $this->makeUser('vol@ex.com', ['doutores_voluntario'], Profile::STATUS_ATIVO, ['cargo' => 'Música']);
        $other = $this->makeUser('vol2@ex.com', ['doutores_voluntario']);

        $this->asDoutores($vol, 'voluntario');

        foreach (['inicio', 'perfil', 'termos', 'plantoes', 'inscricoes', 'testemunhos', 'avisos'] as $name) {
            $this->get(route('doutores.area.'.$name))->assertOk();
        }
        $this->get(route('doutores.anexos.index'))->assertOk();

        // voluntário não acessa área gerencial
        $this->get(route('doutores.home'))->assertForbidden();
        $this->get(route('doutores.polos.index'))->assertForbidden();

        // perfil
        $this->put(route('doutores.area.perfil.update'), [
            'name' => 'Nome Novo', 'telefone' => '(61) 98888-7777', 'cidade' => 'Brasília',
        ])->assertRedirect();
        $this->assertSame('Nome Novo', $vol->fresh()->name);
        $this->assertSame('61988887777', $vol->doutoresProfile->fresh()->telefone);

        // inscrição
        $this->post(route('doutores.area.inscricoes.store'), ['plantao_id' => $plantao->id, 'papel' => 'Música'])
            ->assertRedirect(route('doutores.area.inscricoes'));
        $insc = Inscricao::firstOrFail();
        $this->assertSame('pendente', $insc->status);
        $this->post(route('doutores.area.inscricoes.store'), ['plantao_id' => $plantao->id])->assertSessionHas('error');
        $this->post(route('doutores.area.inscricoes.confirmar', $insc))->assertRedirect();
        $this->assertNotNull($insc->fresh()->confirmada_por_voluntario_em);

        // outro voluntário não pode mexer
        $this->actingAs($other, 'doutores')->delete(route('doutores.area.inscricoes.destroy', $insc))->assertForbidden();
        $this->actingAs($vol, 'doutores');

        // gestor confirma, gera equipes e envia aviso
        $admin = $this->adminUser();
        $this->asDoutores($admin, 'administrador');
        $this->put(route('doutores.inscricoes.status', $insc), ['status' => 'confirmada'])->assertRedirect();
        $this->assertSame([$vol->id], $plantao->fresh()->voluntarios);

        $this->post(route('doutores.plantoes.equipes.gerar', $plantao), ['acao' => 'gerar', 'tamanho' => 2])->assertRedirect();
        $equipes = $plantao->fresh()->equipes;
        $this->assertCount(1, $equipes);
        $this->assertSame('Música', $equipes[0]['papel']);
        $this->get(route('doutores.plantoes.equipes', $plantao))->assertOk()->assertSee('Equipe 1');

        $this->post(route('doutores.avisos.store'), ['plantao_id' => $plantao->id, 'titulo' => 'Levar crachá', 'conteudo' => 'Ok'])->assertRedirect();
        $this->post(route('doutores.avisos.store'), ['plantao_id' => $plantao->id, 'equipe_numero' => 9, 'titulo' => 'Outra equipe'])->assertRedirect();
        $aviso = Aviso::where('titulo', 'Levar crachá')->firstOrFail();

        // voluntário vê só o aviso da sua equipe/geral e marca como lido
        $this->asDoutores($vol, 'voluntario');
        $this->get(route('doutores.area.avisos'))->assertOk()->assertSee('Levar crachá')->assertDontSee('Outra equipe');
        $this->post(route('doutores.area.avisos.lido', $aviso))->assertRedirect();
        $this->assertSame(1, AvisoLeitura::count());
        $outro = Aviso::where('titulo', 'Outra equipe')->first();
        $this->post(route('doutores.area.avisos.lido', $outro))->assertForbidden();

        // testemunho só após o plantão
        $this->post(route('doutores.area.testemunhos.store'), ['plantao_id' => $plantao->id, 'texto' => 'Foi lindo demais!'])->assertRedirect();
        $this->assertSame(1, Testemunho::count());
        $plantao->update(['data' => now()->subDay()]);
        $this->get(route('doutores.area.testemunhos'))->assertOk();
        $t = Testemunho::first();
        $this->put(route('doutores.area.testemunhos.update', $t), ['texto' => 'Texto atualizado ok'])->assertRedirect();
        $this->assertSame('Texto atualizado ok', $t->fresh()->texto);

        // anexos (disco privado — download autenticado, sem symlink)
        $this->post(route('doutores.anexos.store'), [
            'tipo' => 'documento_identidade', 'arquivo' => UploadedFile::fake()->create('rg.pdf', 100, 'application/pdf'),
        ])->assertRedirect();
        $anexo = Anexo::firstOrFail();
        Storage::disk('local')->assertExists($anexo->path);
        $this->get(route('doutores.anexos.download', $anexo))->assertOk();
        $this->actingAs($other, 'doutores')->get(route('doutores.anexos.download', $anexo))->assertForbidden();
        $this->asDoutores($vol, 'voluntario')->put(route('doutores.anexos.revisar', $anexo), ['status' => 'aprovado'])->assertForbidden();

        $this->asDoutores($admin, 'administrador')->put(route('doutores.anexos.revisar', $anexo), ['status' => 'aprovado'])->assertRedirect();
        $this->assertSame('aprovado', $anexo->fresh()->status);

        $this->asDoutores($vol, 'voluntario')->delete(route('doutores.anexos.destroy', $anexo))->assertSessionHas('error');

        // cancelamento
        $this->delete(route('doutores.area.inscricoes.destroy', $insc))->assertRedirect();
        $this->assertSame('cancelada', $insc->fresh()->status);
    }

    public function test_volunteer_without_terms_is_redirected_to_terms_on_signup(): void
    {
        $this->seedStructure();
        $plantao = Plantao::create($this->plantaoPayload('HRAN'));
        $vol = $this->makeUser('vol@ex.com', ['doutores_voluntario'], Profile::STATUS_ATIVO, ['termos_aceitos_em' => null]);

        $this->asDoutores($vol, 'voluntario')
            ->post(route('doutores.area.inscricoes.store'), ['plantao_id' => $plantao->id])
            ->assertRedirect(route('doutores.area.termos'));

        $this->post(route('doutores.area.termos.aceitar'), [])->assertSessionHasErrors('aceito');
        $this->post(route('doutores.area.termos.aceitar'), ['aceito' => '1'])->assertRedirect(route('doutores.area.inicio'));
        $this->assertNotNull($vol->doutoresProfile->fresh()->termos_aceitos_em);
    }

    public function test_coordinator_is_scoped_to_polo_hospitals(): void
    {
        [$poloA, , $hospA] = $this->seedStructure();
        $plantaoA = Plantao::create($this->plantaoPayload('HRAN'));
        $plantaoB = Plantao::create($this->plantaoPayload('HRT'));
        $estudoB = SolicitacaoEstudo::create(['nome_paciente' => 'Paciente B', 'hospital' => 'HRT']);
        $estudoA = SolicitacaoEstudo::create(['nome_paciente' => 'Paciente A', 'hospital' => 'HRAN']);

        $coord = $this->makeUser('coord@ex.com', ['doutores_coordenador']);
        $coord->doutoresPolos()->attach($poloA->id);

        $this->assertSame([$poloA->id], DoutoresPoloScope::getPoloIds($coord));
        $this->assertSame(['HRAN'], DoutoresPoloScope::hospitalNamesInScope($coord));
        $admin = $this->adminUser();
        $this->assertNull(DoutoresPoloScope::getPoloIds($admin));
        $this->assertSame(['HRAN', 'HRT'], DoutoresPoloScope::hospitalNamesInScope($admin));

        $this->asDoutores($coord, 'coordenador');

        $this->get(route('doutores.voluntarios.index', ['aba' => 'plantoes']))->assertOk()->assertSee('HRAN')->assertDontSee('HRT');
        $this->get(route('doutores.plantoes.show', $plantaoA))->assertOk();
        $this->get(route('doutores.plantoes.show', $plantaoB))->assertForbidden();
        $this->get(route('doutores.estudos.show', $estudoB))->assertForbidden();
        $this->get(route('doutores.estudos.index'))->assertOk()->assertSee('Paciente A')->assertDontSee('Paciente B');

        $this->post(route('doutores.plantoes.store'), $this->plantaoPayload('HRT'))->assertForbidden();
        $this->post(route('doutores.plantoes.store'), $this->plantaoPayload('HRAN'))->assertRedirect();
        $this->put(route('doutores.plantoes.resultados', $plantaoA), [
            'quartos_visitados' => 10, 'visitas_realizadas' => 8, 'livros_distribuidos' => 5,
        ])->assertRedirect();
        $this->assertSame('realizado', $plantaoA->fresh()->status);

        $this->put(route('doutores.estudos.update', $estudoA), ['status' => 'encaminhado', 'atribuido_a' => 'Fulano'])->assertRedirect();
        $this->assertNotNull($estudoA->fresh()->encaminhado_em);
        $this->assertSame(1, $estudoA->logs()->count());

        // áreas de administrador são bloqueadas
        $this->get(route('doutores.polos.index'))->assertForbidden();
        $this->get(route('doutores.configuracoes'))->assertForbidden();
        $this->get(route('doutores.logs.index'))->assertForbidden();

        // voluntário de outro polo
        $volB = $this->makeUser('volb@ex.com', ['doutores_voluntario'], 'pendente', ['hospital_preferido' => 'HRT']);
        $this->post(route('doutores.voluntarios.approve', $volB->doutoresProfile))->assertForbidden();
        $this->post(route('doutores.voluntarios.store'), [
            'name' => 'Fora', 'email' => 'fora@ex.com', 'hospital_preferido' => 'HRT',
        ])->assertForbidden();
        $this->post(route('doutores.voluntarios.store'), [
            'name' => 'Dentro', 'email' => 'dentro@ex.com', 'hospital_preferido' => 'HRAN', 'cpf' => '52998224725',
        ])->assertRedirect(route('doutores.voluntarios.index'));
        $novo = User::where('email', 'dentro@ex.com')->firstOrFail();
        $this->assertTrue($novo->hasAnyRoleName(['doutores_voluntario']));
        $this->assertSame($coord->id, (int) $novo->doutoresProfile->coordenador_responsavel_id);

        // dashboard e relatórios
        $this->get(route('doutores.dashboard'))->assertOk();
        $csv = $this->get(route('doutores.relatorios.export', ['tipo' => 'plantoes']));
        $csv->assertOk();
        $content = $csv->streamedContent();
        $this->assertStringContainsString('HRAN', $content);
        $this->assertStringNotContainsString('HRT', $content);
    }

    public function test_profile_switch_changes_active_perfil(): void
    {
        $user = $this->makeUser('multi@ex.com', ['doutores_coordenador', 'doutores_voluntario']);

        $this->asDoutores($user, 'coordenador')
            ->get(route('doutores.home'))->assertOk()->assertSee('ddPerfilSwitch');

        $this->post(route('doutores.perfil.trocar'), ['perfil' => 'administrador'])->assertSessionHasErrors('perfil');
        $this->post(route('doutores.perfil.trocar'), ['perfil' => 'voluntario'])
            ->assertRedirect(route('doutores.area.inicio'));
        $this->get(route('doutores.area.inicio'))->assertOk();
        $this->get(route('doutores.home'))->assertForbidden();
    }

    public function test_doutores_user_management_uses_only_doutores_roles(): void
    {
        $admin = $this->adminUser();
        $poloA = Polo::create(['nome' => 'P1', 'estado' => 'DF']);

        $this->asDoutores($admin, 'administrador');

        $this->post(route('doutores.usuarios.store'), [
            'name' => 'Coord Só', 'email' => 'coordso@ex.com', 'password' => 'senha1234',
            'doutores_roles' => ['doutores_coordenador'], 'polo_ids' => [$poloA->id],
        ])->assertRedirect(route('doutores.configuracoes', ['aba' => 'usuarios']));

        $u = User::where('email', 'coordso@ex.com')->firstOrFail();
        $this->assertSame(['doutores_coordenador'], $u->roles->pluck('name')->all());
        $this->assertSame([$poloA->id], $u->doutoresPolos()->pluck('doutores_polos.id')->all());
        $this->assertSame('ativo', $u->doutoresProfile->status);

        // exige ao menos um papel
        $this->post(route('doutores.usuarios.store'), [
            'name' => 'Ninguém', 'email' => 'nin@ex.com', 'password' => 'senha1234',
        ])->assertSessionHasErrors('doutores_roles');

        // papéis do CMS não são aceitos
        $this->post(route('doutores.usuarios.store'), [
            'name' => 'Hacker', 'email' => 'h@ex.com', 'password' => 'senha1234',
            'doutores_roles' => ['super_admin'],
        ])->assertSessionHasErrors('doutores_roles.0');

        // atualização substitui papéis e limpa polos quando deixa de ser coordenador
        $this->put(route('doutores.usuarios.update', $u), [
            'name' => 'Coord Só', 'email' => 'coordso@ex.com', 'status' => 'ativo',
            'doutores_roles' => ['doutores_voluntario'], 'polo_ids' => [$poloA->id],
        ])->assertRedirect(route('doutores.configuracoes', ['aba' => 'usuarios']));
        $u = $u->fresh();
        $this->assertSame(['doutores_voluntario'], $u->roles->pluck('name')->all());
        $this->assertSame(0, $u->doutoresPolos()->count());

        $this->get(route('doutores.configuracoes', ['aba' => 'usuarios']))
            ->assertOk()
            ->assertSee('usuario-edit-modal-'.$u->id, false)
            ->assertSee('usuario-edit-modal-'.$admin->id, false)
            ->assertSee('Editar usuário')
            ->assertSee('Minha conta');

        // contas só do CMS/site (sem papel Doutores) não são gerenciáveis aqui
        $cms = $this->makeUser('cms@ex.com', ['super_admin'], null);
        $this->put(route('doutores.usuarios.update', $cms), [
            'name' => 'X', 'email' => 'cms@ex.com', 'status' => 'ativo', 'doutores_roles' => ['doutores_admin'],
        ])->assertNotFound();
        $this->assertSame(['super_admin'], $cms->fresh()->roles->pluck('name')->all());

        // conta híbrida: pode receber papéis Doutores sem perder o CMS
        $this->post(route('doutores.usuarios.store'), [
            'name' => 'CMS Híbrido', 'email' => 'cms@ex.com', 'password' => 'senha1234',
            'doutores_roles' => ['doutores_coordenador'],
        ])->assertRedirect(route('doutores.configuracoes', ['aba' => 'usuarios']));
        $cms = $cms->fresh('roles');
        $this->assertEqualsCanonicalizing(['super_admin', 'doutores_coordenador'], $cms->roles->pluck('name')->all());
        $this->assertSame('ativo', $cms->doutoresProfile->status);

        // remover acesso Doutores preserva a conta do site
        $this->delete(route('doutores.usuarios.destroy', $cms))->assertRedirect(route('doutores.configuracoes', ['aba' => 'usuarios']));
        $cms = $cms->fresh('roles');
        $this->assertSame(['super_admin'], $cms->roles->pluck('name')->all());
        $this->assertNull($cms->doutoresProfile);

        // não remove a si mesmo nem seu próprio acesso
        $this->put(route('doutores.usuarios.update', $admin), [
            'name' => 'Admin', 'email' => 'admin@ex.com', 'status' => 'ativo', 'doutores_roles' => ['doutores_voluntario'],
        ])->assertSessionHasErrors('doutores_roles');
        $this->delete(route('doutores.usuarios.destroy', $admin))->assertSessionHas('error');

        $this->delete(route('doutores.usuarios.destroy', $u))->assertRedirect(route('doutores.configuracoes', ['aba' => 'usuarios']));
        $this->assertDatabaseMissing('users', ['id' => $u->id]);

        // coordenador não acessa usuários
        $coord = $this->makeUser('coord9@ex.com', ['doutores_coordenador']);
        $this->asDoutores($coord, 'coordenador')->get(route('doutores.configuracoes', ['aba' => 'usuarios']))->assertForbidden();
        $this->asDoutores($coord, 'coordenador')->get(route('doutores.usuarios.index'))->assertForbidden();
    }

    public function test_admin_can_change_own_password_and_non_admin_passwords_but_not_other_admins(): void
    {
        $admin = $this->adminUser();
        $outroAdmin = $this->makeUser('outro-admin@ex.com', ['doutores_admin']);
        $hibridoAdmin = $this->makeUser('hibrido-admin@ex.com', ['super_admin', 'doutores_admin']);
        $coord = $this->makeUser('coord-senha@ex.com', ['doutores_coordenador']);
        $vol = $this->makeUser('vol-senha@ex.com', ['doutores_voluntario']);

        $this->asDoutores($admin, 'administrador');

        $lista = $this->get(route('doutores.configuracoes', ['aba' => 'usuarios']))->assertOk();
        $lista->assertSee('usuario-edit-modal-'.$admin->id, false);
        $lista->assertSee('usuario-edit-modal-'.$coord->id, false);
        $lista->assertSee('usuario-edit-modal-'.$vol->id, false);
        $lista->assertDontSee('usuario-edit-modal-'.$outroAdmin->id, false);
        $lista->assertDontSee('usuario-edit-modal-'.$hibridoAdmin->id, false);
        $lista->assertSee('data-dd-modal-open="usuario-edit-modal-'.$admin->id.'"', false);
        $lista->assertDontSee('data-dd-modal-open="usuario-edit-modal-'.$outroAdmin->id.'"', false);
        $lista->assertDontSee('data-dd-modal-open="usuario-edit-modal-'.$hibridoAdmin->id.'"', false);

        $this->put(route('doutores.usuarios.update', $admin), [
            'name' => 'Admin Atualizado',
            'email' => 'admin@ex.com',
            'password' => 'novaSenha99',
            'status' => 'ativo',
            'doutores_roles' => ['doutores_admin'],
        ])->assertRedirect(route('doutores.configuracoes', ['aba' => 'usuarios']));
        $admin = $admin->fresh();
        $this->assertSame('Admin Atualizado', $admin->name);
        $this->assertTrue(Hash::check('novaSenha99', $admin->password));

        $this->put(route('doutores.usuarios.update', $vol), [
            'name' => 'Voluntário Editado',
            'email' => 'vol-senha@ex.com',
            'password' => 'senhaVol88',
            'status' => 'ativo',
            'doutores_roles' => ['doutores_voluntario'],
        ])->assertRedirect(route('doutores.configuracoes', ['aba' => 'usuarios']));
        $vol = $vol->fresh();
        $this->assertSame('Voluntário Editado', $vol->name);
        $this->assertTrue(Hash::check('senhaVol88', $vol->password));

        $this->put(route('doutores.usuarios.update', $coord), [
            'name' => 'Coord Editado',
            'email' => 'coord-senha@ex.com',
            'password' => 'senhaCoord77',
            'status' => 'ativo',
            'doutores_roles' => ['doutores_coordenador'],
        ])->assertRedirect(route('doutores.configuracoes', ['aba' => 'usuarios']));
        $this->assertTrue(Hash::check('senhaCoord77', $coord->fresh()->password));

        $senhaOutro = $outroAdmin->password;
        $this->put(route('doutores.usuarios.update', $outroAdmin), [
            'name' => 'Hack',
            'email' => 'outro-admin@ex.com',
            'password' => 'senhaHack11',
            'status' => 'ativo',
            'doutores_roles' => ['doutores_admin'],
        ])->assertForbidden();
        $outroAdmin = $outroAdmin->fresh();
        $this->assertSame('User outro-admin@ex.com', $outroAdmin->name);
        $this->assertSame($senhaOutro, $outroAdmin->password);

        $senhaHibrido = $hibridoAdmin->password;
        $this->put(route('doutores.usuarios.update', $hibridoAdmin), [
            'name' => 'Hack Híbrido',
            'email' => 'hibrido-admin@ex.com',
            'password' => 'senhaHack22',
            'status' => 'ativo',
            'doutores_roles' => ['doutores_admin'],
        ])->assertForbidden();
        $this->assertSame($senhaHibrido, $hibridoAdmin->fresh()->password);

        $this->delete(route('doutores.usuarios.destroy', $outroAdmin))->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $outroAdmin->id]);
        $this->assertTrue($outroAdmin->fresh()->hasAnyRoleName(['doutores_admin']));
    }

    public function test_hybrid_admin_can_edit_own_account_in_modal(): void
    {
        $hibrido = $this->makeUser('hibrido-self@ex.com', ['super_admin', 'doutores_admin']);
        $outroAdmin = $this->makeUser('par-admin@ex.com', ['doutores_admin']);

        $this->asDoutores($hibrido, 'administrador');

        $this->get(route('doutores.configuracoes', ['aba' => 'usuarios']))
            ->assertOk()
            ->assertSee('usuario-edit-modal-'.$hibrido->id, false)
            ->assertSee('Minha conta')
            ->assertDontSee('usuario-edit-modal-'.$outroAdmin->id, false);

        $this->put(route('doutores.usuarios.update', $hibrido), [
            'name' => 'Híbrido Self',
            'email' => 'hibrido-self@ex.com',
            'password' => 'senhaSelf66',
            'status' => 'ativo',
            'doutores_roles' => ['doutores_admin'],
        ])->assertRedirect(route('doutores.configuracoes', ['aba' => 'usuarios']));

        $hibrido = $hibrido->fresh('roles');
        $this->assertSame('Híbrido Self', $hibrido->name);
        $this->assertTrue(Hash::check('senhaSelf66', $hibrido->password));
        $this->assertEqualsCanonicalizing(['super_admin', 'doutores_admin'], $hibrido->roles->pluck('name')->all());
    }

    public function test_public_publicacoes_and_comments(): void
    {
        $pub = Publicacao::create(['titulo' => 'Visita ao HRAN', 'conteudo' => 'Foi lindo', 'status' => 'publicado']);
        $rascunho = Publicacao::create(['titulo' => 'Oculta', 'status' => 'rascunho']);
        $pub->comentarios()->create(['nome' => 'Aprovada', 'mensagem' => 'Visível', 'status' => 'aprovado']);
        $pub->comentarios()->create(['nome' => 'Pendente', 'mensagem' => 'Escondido', 'status' => 'pendente']);

        PortalConfig::query()->create(['id' => 'portal', 'titulo_hero' => 'Portal X', 'contato_email' => 'contato@portal.test']);

        $this->get(route('doutores.public.publicacoes.index'))
            ->assertOk()->assertSee('Visita ao HRAN')->assertDontSee('Oculta')->assertSee('Portal X')->assertSee('contato@portal.test');

        $this->get(route('doutores.public.publicacoes.show', $pub))
            ->assertOk()->assertSee('Foi lindo')->assertSee('Visível')->assertDontSee('Escondido');
        $this->get(route('doutores.public.publicacoes.show', $rascunho))->assertNotFound();

        $this->post(route('doutores.public.publicacoes.comentar', $pub), ['nome' => 'Bia', 'mensagem' => 'Parabéns!'])
            ->assertRedirect(route('doutores.public.publicacoes.show', $pub));
        $this->assertDatabaseHas('doutores_comentarios_publicacao', ['nome' => 'Bia', 'status' => 'pendente']);
        $this->post(route('doutores.public.publicacoes.comentar', $pub), ['nome' => '', 'mensagem' => ''])
            ->assertSessionHasErrors(['nome', 'mensagem']);
        $this->post(route('doutores.public.publicacoes.comentar', $rascunho), ['nome' => 'Bia', 'mensagem' => 'Oi!'])->assertNotFound();

        $this->get(route('doutores-da-esperanca'))->assertOk()->assertSee('Portal X')->assertSee('contato@portal.test');
    }

    public function test_old_admin_routes_redirect_and_guests_go_to_doutores_login(): void
    {
        $this->get('/admin/doutores/publicacoes')->assertRedirect('/doutores/gestao/publicacoes');
        $this->get('/admin/doutores')->assertRedirect('/doutores');
        $this->get('/doutores-da-esperanca/cadastrar')->assertRedirect('/doutores/cadastrar');

        $this->get(route('doutores.home'))->assertRedirect(route('doutores.login'));
        $this->get(route('doutores.area.inicio'))->assertRedirect(route('doutores.login'));
        $this->get(route('doutores.configuracoes'))->assertRedirect(route('doutores.login'));
        $this->get(route('doutores.usuarios.index'))->assertRedirect(route('doutores.login'));
        $this->get(route('doutores.login'))->assertOk()->assertSee('Doutores de Esperança');
    }

    public function test_hospital_saves_responsavel_telefone_and_validates_cep_phone(): void
    {
        $admin = $this->adminUser();
        $this->asDoutores($admin, 'administrador');

        $this->get(route('doutores.configuracoes', ['aba' => 'hospitais']))
            ->assertOk()
            ->assertSee('Responsável')
            ->assertSee('Telefone')
            ->assertSee('data-dd-cep', false)
            ->assertSee('data-dd-phone', false);

        $this->post(route('doutores.hospitais.store'), [
            'nome' => 'Hospital Contato',
            'responsavel' => 'Maria Silva',
            'telefone' => '(61) 99113-2590',
            'cep' => '70340-908',
            'endereco' => 'SGAS 915',
            'cidade' => 'Brasília',
            'uf' => 'df',
            'status' => 'ativo',
        ])->assertRedirect(route('doutores.configuracoes', ['aba' => 'hospitais']));

        $hospital = Hospital::where('nome', 'Hospital Contato')->firstOrFail();
        $this->assertSame('Maria Silva', $hospital->responsavel);
        $this->assertSame('61991132590', $hospital->telefone);
        $this->assertSame('70340908', $hospital->cep);
        $this->assertSame('DF', $hospital->uf);

        $this->post(route('doutores.hospitais.store'), [
            'nome' => 'Hospital CEP inválido',
            'cep' => '70340',
            'uf' => 'DF',
            'status' => 'ativo',
        ])->assertSessionHasErrors('cep');

        $this->post(route('doutores.hospitais.store'), [
            'nome' => 'Hospital telefone inválido',
            'telefone' => '(61) 9911',
            'uf' => 'DF',
            'status' => 'ativo',
        ])->assertSessionHasErrors('telefone');

        $this->put(route('doutores.hospitais.update', $hospital), [
            'nome' => 'Hospital Contato',
            'responsavel' => 'João Souza',
            'telefone' => '(61) 3333-4444',
            'cep' => '70340908',
            'endereco' => 'SGAS 915',
            'cidade' => 'Brasília',
            'uf' => 'DF',
            'status' => 'ativo',
        ])->assertRedirect();

        $hospital->refresh();
        $this->assertSame('João Souza', $hospital->responsavel);
        $this->assertSame('6133334444', $hospital->telefone);
    }

    public function test_hospital_cep_lookup_fills_address_and_is_admin_only(): void
    {
        Http::fake([
            'viacep.com.br/*' => Http::response([
                'cep' => '70340-908',
                'logradouro' => 'SGAS 915',
                'bairro' => 'Asa Sul',
                'localidade' => 'Brasília',
                'uf' => 'DF',
            ]),
        ]);

        $admin = $this->adminUser();
        $this->asDoutores($admin, 'administrador');

        $this->getJson(route('doutores.hospitais.cep', ['cep' => '70340908']))
            ->assertOk()
            ->assertJson([
                'cep' => '70340-908',
                'endereco' => 'SGAS 915 — Asa Sul',
                'cidade' => 'Brasília',
                'uf' => 'DF',
            ]);

        $this->getJson(route('doutores.hospitais.cep', ['cep' => '123']))
            ->assertStatus(422);

        $coord = $this->makeUser('coord-cep@ex.com', ['doutores_coordenador']);
        $this->asDoutores($coord, 'coordenador');
        $this->getJson(route('doutores.hospitais.cep', ['cep' => '70340908']))
            ->assertForbidden();
    }
}
