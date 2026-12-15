<?php

namespace Tests\Feature;

use App\Models\FormSubmission;
use App\Models\PageView;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpiritualGiftsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Monta 125 respostas válidas (1..4) com variação realista entre os 25 dons.
     *
     * @return list<int>
     */
    private function sampleAnswers(): array
    {
        $answers = array_fill(0, 125, 1);

        // Dom 3 (Ensino: índices 2, 27, 52, 77, 102) = 20 pontos (1º)
        foreach ([2, 27, 52, 77, 102] as $i) {
            $answers[$i] = 4;
        }
        // Dom 6 (Liderança: índices 5, 30, 55, 80, 105) = 18 pontos (2º)
        foreach ([5, 30, 55, 80] as $i) {
            $answers[$i] = 4;
        }
        $answers[105] = 2;

        // Dom 22 (Hospitalidade: índices 21, 46, 71, 96, 121) = 16 pontos (3º)
        foreach ([21, 46, 71] as $i) {
            $answers[$i] = 4;
        }
        $answers[96] = 2;
        $answers[121] = 2;

        // Dom 16 (Apostolado: contém <em> na descrição) = 13 pontos
        foreach ([15, 40, 65] as $i) {
            $answers[$i] = 3;
        }
        $answers[90] = 2;
        $answers[115] = 2;

        return $answers;
    }

    public function test_result_page_renders_pdf_export_controls_and_persists_session(): void
    {
        $answers = $this->sampleAnswers();

        $response = $this->post(route('teste-de-dons.resultado'), [
            'answers_json' => json_encode($answers),
        ]);

        $response->assertOk()
            ->assertSee('Resultado em PDF')
            ->assertSee('Visualizar PDF')
            ->assertSee('Baixar PDF')
            ->assertSee(route('teste-de-dons.pdf'), false)
            ->assertSee('Ensino')
            ->assertSee('Liderança')
            ->assertSee('Hospitalidade')
            ->assertSee('<em>Apostello</em>', false)
            ->assertDontSee('&lt;em lang=&quot;gr&quot;&gt;', false);

        $this->assertSame($answers, session('teste_de_dons.last_result.answers'));
        $this->assertSame(1, FormSubmission::query()->where('form_key', 'teste-de-dons')->count());
    }

    public function test_get_result_reopens_last_session_result_without_double_counting_analytics(): void
    {
        $answers = $this->sampleAnswers();

        $this->post(route('teste-de-dons.resultado'), [
            'answers_json' => json_encode($answers),
        ])->assertOk();

        $this->get(route('teste-de-dons.resultado.show'))
            ->assertOk()
            ->assertSee('Resultado em PDF')
            ->assertSee('Ensino');

        $this->assertSame(1, FormSubmission::query()->where('form_key', 'teste-de-dons')->count());
    }

    public function test_get_result_redirects_to_quiz_when_session_has_no_answers(): void
    {
        $this->get(route('teste-de-dons.resultado.show'))
            ->assertRedirect(route('teste-de-dons'));
    }

    public function test_post_pdf_generates_downloadable_pdf_with_participant_name(): void
    {
        $answers = $this->sampleAnswers();

        $response = $this->post(route('teste-de-dons.pdf'), [
            'answers_json' => json_encode($answers),
            'participant_name' => '  Maria   da Silva  ',
            'disposition' => 'download',
        ]);

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment;', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('resultado-teste-de-dons-maria-da-silva-', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame('noindex, nofollow', $response->headers->get('X-Robots-Tag'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertGreaterThan(5000, strlen($response->getContent()));
    }

    public function test_post_pdf_supports_inline_preview_mode(): void
    {
        $answers = $this->sampleAnswers();

        $response = $this->post(route('teste-de-dons.pdf'), [
            'answers_json' => json_encode($answers),
            'disposition' => 'inline',
        ]);

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('inline;', (string) $response->headers->get('Content-Disposition'));
        $this->assertMatchesRegularExpression(
            '/filename=resultado-teste-de-dons-\d{4}-\d{2}-\d{2}\.pdf/',
            (string) $response->headers->get('Content-Disposition')
        );
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_get_pdf_uses_session_answers_and_skips_page_view_analytics(): void
    {
        $answers = $this->sampleAnswers();

        $this->post(route('teste-de-dons.resultado'), [
            'answers_json' => json_encode($answers),
        ])->assertOk();

        $beforeCount = PageView::query()->count();

        $inlineResponse = $this->get(route('teste-de-dons.pdf'));
        $inlineResponse->assertOk();
        $this->assertSame('application/pdf', $inlineResponse->headers->get('Content-Type'));
        $this->assertStringContainsString('inline;', (string) $inlineResponse->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $inlineResponse->getContent());

        $downloadResponse = $this->get(route('teste-de-dons.pdf', ['disposition' => 'download']));
        $downloadResponse->assertOk();
        $this->assertStringContainsString('attachment;', (string) $downloadResponse->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $downloadResponse->getContent());

        $this->assertSame($beforeCount, PageView::query()->count());
    }

    public function test_pdf_rejects_invalid_answers_and_missing_session(): void
    {
        $this->get(route('teste-de-dons.pdf'))
            ->assertRedirect(route('teste-de-dons'))
            ->assertSessionHas('error');

        $this->post(route('teste-de-dons.pdf'), [
            'answers_json' => json_encode([1, 2, 3]),
        ])
            ->assertRedirect(route('teste-de-dons'))
            ->assertSessionHas('error');

        $invalidRange = array_fill(0, 125, 1);
        $invalidRange[10] = 5;

        $this->post(route('teste-de-dons.pdf'), [
            'answers_json' => json_encode($invalidRange),
        ])
            ->assertRedirect(route('teste-de-dons'))
            ->assertSessionHas('error');
    }

    public function test_pdf_handles_tied_top_gifts_and_special_characters_in_name(): void
    {
        $answers = array_fill(0, 125, 2);
        // Empata 4 dons na 1ª posição (20 pontos cada)
        foreach ([0, 1, 2, 3] as $giftIdx) {
            foreach ([0, 25, 50, 75, 100] as $offset) {
                $answers[$giftIdx + $offset] = 4;
            }
        }

        $response = $this->post(route('teste-de-dons.pdf'), [
            'answers_json' => json_encode($answers),
            'participant_name' => '<script>alert("x")</script> José & Ana',
            'disposition' => 'download',
        ]);

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }
}
