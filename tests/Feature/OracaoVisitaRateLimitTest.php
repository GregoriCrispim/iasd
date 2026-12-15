<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\GoogleSheetsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Mockery\MockInterface;
use Tests\TestCase;

class OracaoVisitaRateLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        config([
            'services.oracao_visita.daily_limit' => 2,
            'services.oracao_visita.bypass_rate_limit' => false,
            'services.estudo_biblico.daily_limit' => 2,
            'services.estudo_biblico.bypass_rate_limit' => false,
            'services.google_sheets.credentials_path' => 'fake-creds.json',
            'services.google_sheets.spreadsheet_id' => 'fake-spreadsheet-id',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'nome' => 'Maria de Teste',
            'telefone' => '(61) 99999-0000',
            'email' => 'maria@example.com',
            'contato_pastor' => '1',
            'pedido' => 'Pedido de oração pela minha família.',
        ], $overrides);
    }

    public function test_allows_two_submissions_per_day_and_blocks_third_from_same_device(): void
    {
        $this->mock(GoogleSheetsService::class, function (MockInterface $mock) {
            $mock->shouldReceive('appendRowToSheet')
                ->twice()
                ->withArgs(fn (string $sheet, array $row) => $sheet === 'Oração e Visita' && count($row) === 7);
        });

        $deviceId = Str::uuid()->toString();

        $this->withCookie('oracao_visita_device_id', $deviceId)
            ->post(route('oracao-visita.enviar'), $this->payload())
            ->assertRedirect(route('oracao-visita'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success')
            ->assertCookie('oracao_visita_device_id');

        $this->withCookie('oracao_visita_device_id', $deviceId)
            ->post(route('oracao-visita.enviar'), $this->payload())
            ->assertRedirect(route('oracao-visita'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->withCookie('oracao_visita_device_id', $deviceId)
            ->post(route('oracao-visita.enviar'), $this->payload(['nome' => 'Terceira Tentativa']))
            ->assertRedirect(route('oracao-visita'))
            ->assertSessionHasErrors('limite')
            ->assertSessionHasInput('nome', 'Terceira Tentativa')
            ->assertSessionMissing('success');

        $this->withCookie('oracao_visita_device_id', $deviceId)
            ->get(route('oracao-visita'))
            ->assertOk()
            ->assertSee('Você já atingiu o limite de 2 pedidos de oração por dia neste dispositivo. Tente novamente amanhã.')
            ->assertSee('Limite diário atingido')
            ->assertSee('disabled', false);
    }

    public function test_blocks_same_device_cookie_even_when_ip_changes(): void
    {
        $this->mock(GoogleSheetsService::class, function (MockInterface $mock) {
            $mock->shouldReceive('appendRowToSheet')->twice();
        });

        $deviceId = Str::uuid()->toString();

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->withCookie('oracao_visita_device_id', $deviceId)
            ->post(route('oracao-visita.enviar'), $this->payload())
            ->assertSessionHas('success');

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.11'])
            ->withCookie('oracao_visita_device_id', $deviceId)
            ->post(route('oracao-visita.enviar'), $this->payload())
            ->assertSessionHas('success');

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.12'])
            ->withCookie('oracao_visita_device_id', $deviceId)
            ->post(route('oracao-visita.enviar'), $this->payload())
            ->assertSessionHasErrors('limite')
            ->assertSessionMissing('success');
    }

    public function test_blocks_same_ip_even_without_cookie(): void
    {
        $this->mock(GoogleSheetsService::class, function (MockInterface $mock) {
            $mock->shouldReceive('appendRowToSheet')->twice();
        });

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.25'])
            ->post(route('oracao-visita.enviar'), $this->payload())
            ->assertSessionHas('success');

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.25'])
            ->post(route('oracao-visita.enviar'), $this->payload())
            ->assertSessionHas('success');

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.25'])
            ->post(route('oracao-visita.enviar'), $this->payload())
            ->assertSessionHasErrors('limite')
            ->assertSessionMissing('success');
    }

    public function test_resets_limit_on_the_next_day(): void
    {
        $this->mock(GoogleSheetsService::class, function (MockInterface $mock) {
            $mock->shouldReceive('appendRowToSheet')->times(3);
        });

        $deviceId = Str::uuid()->toString();
        Carbon::setTestNow(Carbon::create(2026, 12, 12, 15, 0, 0, 'America/Sao_Paulo'));

        $this->withCookie('oracao_visita_device_id', $deviceId)
            ->post(route('oracao-visita.enviar'), $this->payload())
            ->assertSessionHas('success');

        $this->withCookie('oracao_visita_device_id', $deviceId)
            ->post(route('oracao-visita.enviar'), $this->payload())
            ->assertSessionHas('success');

        $this->withCookie('oracao_visita_device_id', $deviceId)
            ->post(route('oracao-visita.enviar'), $this->payload())
            ->assertSessionHasErrors('limite');

        Carbon::setTestNow(Carbon::create(2026, 12, 13, 8, 0, 0, 'America/Sao_Paulo'));

        $this->withCookie('oracao_visita_device_id', $deviceId)
            ->post(route('oracao-visita.enviar'), $this->payload())
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');
    }

    public function test_admin_and_bypass_config_can_submit_beyond_daily_limit(): void
    {
        $this->mock(GoogleSheetsService::class, function (MockInterface $mock) {
            $mock->shouldReceive('appendRowToSheet')->times(4);
        });

        $deviceId = Str::uuid()->toString();

        $this->withCookie('oracao_visita_device_id', $deviceId)
            ->post(route('oracao-visita.enviar'), $this->payload())
            ->assertSessionHas('success');

        $this->withCookie('oracao_visita_device_id', $deviceId)
            ->post(route('oracao-visita.enviar'), $this->payload())
            ->assertSessionHas('success');

        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin-oracao@example.com',
            'password' => 'senha12345',
            'is_active' => true,
        ]);

        $this->actingAs($admin, 'admin')
            ->withCookie('oracao_visita_device_id', $deviceId)
            ->post(route('oracao-visita.enviar'), $this->payload())
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        auth('admin')->logout();
        config(['services.oracao_visita.bypass_rate_limit' => true]);

        $this->withCookie('oracao_visita_device_id', $deviceId)
            ->post(route('oracao-visita.enviar'), $this->payload())
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');
    }

    public function test_oracao_limit_is_independent_from_estudo_biblico_limit(): void
    {
        Mail::fake();
        $this->mock(GoogleSheetsService::class, function (MockInterface $mock) {
            $mock->shouldReceive('appendRowToSheet')->times(3);
        });

        $this->post(route('oracao-visita.enviar'), $this->payload())
            ->assertSessionHas('success');

        $this->post(route('oracao-visita.enviar'), $this->payload())
            ->assertSessionHas('success');

        $this->post(route('oracao-visita.enviar'), $this->payload())
            ->assertSessionHasErrors('limite');

        $this->post(route('estudo-biblico.enviar'), [
            'nome' => 'Maria de Teste',
            'email' => 'maria@example.com',
            'telefone' => '(61) 99999-0000',
            'formato' => 'online',
            'mensagem' => 'Gostaria de estudar a Bíblia.',
        ])->assertRedirect(route('estudo-biblico.formulario'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');
    }
}
