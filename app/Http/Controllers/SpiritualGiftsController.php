<?php

namespace App\Http\Controllers;

use App\Services\SpiritualGiftsScorer;
use App\Support\SiteAnalytics;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;

class SpiritualGiftsController extends Controller
{
    private const DATA_PATH = 'data/spiritual-gifts';

    private const SESSION_KEY = 'teste_de_dons.last_result';

    public function show(): View
    {
        return view('pages.teste-de-dons', [
            'questions' => $this->loadJson('questions.json'),
            'gifts' => $this->loadJson('gifts.json'),
            'texts' => $this->loadJson('result_texts.json'),
        ]);
    }

    public function result(Request $request, SpiritualGiftsScorer $scorer): View|RedirectResponse
    {
        $questions = $this->loadJson('questions.json');
        $gifts = $this->loadJson('gifts.json');
        $texts = $this->loadJson('result_texts.json');

        // O browser envia um único campo JSON; nada de totais calculados no
        // cliente. Aqui validamos estrutura/valores e o scorer recalcula tudo
        // no servidor, sem confiar em qualquer pontuação recebida.
        $answers = $this->parseAnswers(
            json_decode((string) $request->input('answers_json', ''), true),
            count($questions['questions'])
        );

        if ($answers === null) {
            return $this->redirectWithCalculationError($texts);
        }

        try {
            [$scored, $results] = $this->evaluateAnswers($answers, $questions, $gifts, $scorer);
        } catch (InvalidArgumentException) {
            return $this->redirectWithCalculationError($texts);
        }

        $request->session()->put(self::SESSION_KEY, [
            'answers' => $answers,
            'completed_at' => now('America/Sao_Paulo')->toIso8601String(),
        ]);

        app(SiteAnalytics::class)->recordFormSubmission($request, 'teste-de-dons');

        return $this->renderResultView($request, $questions, $texts, $scored, $results, $answers);
    }

    public function showLastResult(Request $request, SpiritualGiftsScorer $scorer): View|RedirectResponse
    {
        $questions = $this->loadJson('questions.json');
        $gifts = $this->loadJson('gifts.json');
        $texts = $this->loadJson('result_texts.json');

        $answers = $this->parseAnswers(
            $request->session()->get(self::SESSION_KEY.'.answers'),
            count($questions['questions'])
        );

        if ($answers === null) {
            return redirect()->route('teste-de-dons');
        }

        try {
            [$scored, $results] = $this->evaluateAnswers($answers, $questions, $gifts, $scorer);
        } catch (InvalidArgumentException) {
            return redirect()->route('teste-de-dons');
        }

        return $this->renderResultView($request, $questions, $texts, $scored, $results, $answers);
    }

    public function pdf(Request $request, SpiritualGiftsScorer $scorer): Response|RedirectResponse
    {
        $questions = $this->loadJson('questions.json');
        $gifts = $this->loadJson('gifts.json');
        $texts = $this->loadJson('result_texts.json');
        $questionCount = count($questions['questions']);

        if ($request->isMethod('post') && $request->has('answers_json')) {
            $answers = $this->parseAnswers(
                json_decode((string) $request->input('answers_json', ''), true),
                $questionCount
            );

            if ($answers === null) {
                return $this->redirectWithCalculationError($texts);
            }
        } else {
            $answers = $this->parseAnswers(
                $request->session()->get(self::SESSION_KEY.'.answers'),
                $questionCount
            );

            if ($answers === null) {
                return redirect()
                    ->route('teste-de-dons')
                    ->with('error', 'Seu resultado expirou ou ainda não foi calculado. Complete o teste para gerar o PDF.');
            }
        }

        try {
            [$scored, $results] = $this->evaluateAnswers($answers, $questions, $gifts, $scorer);
        } catch (InvalidArgumentException) {
            return $this->redirectWithCalculationError($texts);
        }

        $participantName = $request->isMethod('post')
            ? $this->sanitizeParticipantName((string) $request->input('participant_name', ''))
            : $this->sanitizeParticipantName((string) $request->session()->get(self::SESSION_KEY.'.participant_name', ''));

        if ($request->isMethod('post')) {
            $sessionData = $request->session()->get(self::SESSION_KEY, []);
            if (! is_array($sessionData)) {
                $sessionData = [];
            }
            $sessionData['answers'] = $answers;
            $sessionData['participant_name'] = $participantName;
            $sessionData['completed_at'] ??= now('America/Sao_Paulo')->toIso8601String();
            $request->session()->put(self::SESSION_KEY, $sessionData);
        }

        $generatedAt = now('America/Sao_Paulo');
        $topGifts = $results->take(3)->values();
        $tiedTopGifts = $results->slice(3)->filter(fn (array $row) => $row['rank'] <= 3)->values();

        $logoDataUri = $this->buildLogoDataUri();

        $pdf = Pdf::loadView('pages.teste-de-dons-pdf', [
            'texts' => $texts,
            'scored' => $scored,
            'results' => $results,
            'topGifts' => $topGifts,
            'tiedTopGifts' => $tiedTopGifts,
            'participantName' => $participantName,
            'generatedAt' => $generatedAt,
            'logoDataUri' => $logoDataUri,
        ])
            ->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', false)
            ->setOption('isPhpEnabled', false)
            ->setOption('isFontSubsettingEnabled', true);

        $pdf->render();

        $pdf->addInfo([
            'Title' => 'Resultado do Teste de Dons Espirituais',
            'Author' => 'IASD Central de Brasília',
            'Subject' => 'Resultado do Teste de Dons Espirituais',
        ]);

        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $canvas->page_script(function (int $pageNumber, int $pageCount, $canvas, $fontMetrics): void {
            $font = $fontMetrics->getFont('DejaVu Sans', 'normal');
            if (! $font) {
                return;
            }
            $label = "Página {$pageNumber} de {$pageCount}";
            $size = 7.0;
            $textWidth = $fontMetrics->getTextWidth($label, $font, $size);
            // Alinha à margem direita (13mm ≈ 36.85pt) na mesma linha base do rodapé fixo.
            $canvas->text(
                $canvas->get_width() - 36.85 - $textWidth,
                $canvas->get_height() - 29.6,
                $label,
                $font,
                $size,
                [0.39, 0.45, 0.55]
            );
        });

        $nameSlug = $participantName !== ''
            ? Str::slug(Str::limit($participantName, 40, ''))
            : '';
        $filename = 'resultado-teste-de-dons'
            .($nameSlug !== '' ? '-'.$nameSlug : '')
            .'-'.$generatedAt->format('Y-m-d')
            .'.pdf';

        $disposition = $request->input('disposition');
        $isInline = $request->isMethod('get')
            ? ($disposition !== 'download' && ! $request->boolean('download'))
            : $disposition === 'inline';

        $response = $isInline
            ? $pdf->stream($filename)
            : $pdf->download($filename);

        return $response
            ->header('Cache-Control', 'private, no-store, max-age=0')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * @param  array<string, mixed>  $questions
     * @param  array<string, mixed>  $texts
     * @param  array<string, mixed>  $scored
     * @param  Collection<int, array<string, mixed>>  $results
     * @param  list<int>  $answers
     */
    private function renderResultView(
        Request $request,
        array $questions,
        array $texts,
        array $scored,
        Collection $results,
        array $answers
    ): View {
        $savedName = $this->sanitizeParticipantName(
            (string) $request->session()->get(self::SESSION_KEY.'.participant_name', '')
        );
        $defaultParticipantName = $savedName !== ''
            ? $savedName
            : $this->sanitizeParticipantName((string) ($request->user('web')?->name ?? ''));

        return view('pages.teste-de-dons-resultado', [
            'questions' => $questions,
            'texts' => $texts,
            'scored' => $scored,
            'results' => $results,
            'answersJson' => json_encode($answers, JSON_THROW_ON_ERROR),
            'defaultParticipantName' => $defaultParticipantName,
        ]);
    }

    /**
     * @return list<int>|null
     */
    private function parseAnswers(mixed $answers, int $questionCount): ?array
    {
        if (! is_array($answers) || count($answers) !== $questionCount) {
            return null;
        }

        foreach ($answers as $value) {
            if (is_bool($value) || ! is_numeric($value)
                || (string) (int) $value !== (string) $value
                || (int) $value < 1 || (int) $value > 4) {
                return null;
            }
        }

        return array_map('intval', array_values($answers));
    }

    /**
     * @param  list<int>  $answers
     * @param  array<string, mixed>  $questions
     * @param  array<string, mixed>  $gifts
     * @return array{0: array<string, mixed>, 1: Collection<int, array<string, mixed>>}
     */
    private function evaluateAnswers(
        array $answers,
        array $questions,
        array $gifts,
        SpiritualGiftsScorer $scorer
    ): array {
        $giftIndexes = array_column($questions['questions'], 'gift_index');
        $scored = $scorer->score($answers, $gifts['gifts'], $giftIndexes);

        $descriptions = collect($gifts['gifts'])->mapWithKeys(
            fn (array $gift) => [$gift['name'] => (string) $gift['description']]
        );

        // Tela de resultado e PDF: do maior para o menor (1º dom no início;
        // empates mantêm a ordem da lista do questionário).
        $results = collect($scored['results'])
            ->map(function (array $row) use ($descriptions): array {
                $description = (string) $descriptions->get($row['name'], '');

                return $row + [
                    'description' => $description,
                    'description_html' => $this->formatGiftDescriptionHtml($description),
                ];
            })
            ->sortByDesc(fn (array $row) => $row['points'])
            ->values();

        return [$scored, $results];
    }

    private function formatGiftDescriptionHtml(string $description): string
    {
        return (string) preg_replace(
            '/&lt;em(?:\s+lang=&quot;[a-z-]+&quot;)?&gt;(.*?)&lt;\/em&gt;/i',
            '<em>$1</em>',
            e($description)
        );
    }

    private function sanitizeParticipantName(string $name): string
    {
        $cleaned = preg_replace('/\p{C}+/u', ' ', $name) ?? '';
        $cleaned = preg_replace('/\s+/u', ' ', trim($cleaned)) ?? '';

        return Str::limit($cleaned, 100, '');
    }

    private function redirectWithCalculationError(array $texts): RedirectResponse
    {
        return redirect()
            ->route('teste-de-dons')
            ->with('error', $texts['messages']['calculation_error']);
    }

    private function buildLogoDataUri(): ?string
    {
        $svgPath = public_path('img/central-de-brasilia-logo-iasd.svg');
        if (is_file($svgPath)) {
            $svg = (string) file_get_contents($svgPath);
            if ($svg !== '') {
                // php-svg-lib (DomPDF) não resolve CSS custom properties (var(--fill-color))
                // nem sempre lê <style> dentro de <defs>; aplicamos fill direto e dimensões explícitas.
                $svg = preg_replace('/\s+style="[^"]*"/', '', $svg, 1) ?? $svg;
                $svg = preg_replace(
                    '/<svg\b([^>]*)\bviewBox="([^"]+)"/',
                    '<svg$1 width="1247.93" height="454.404" viewBox="$2"',
                    $svg,
                    1
                ) ?? $svg;
                $svg = str_replace('var(--fill-color, #12100b)', '#003366', $svg);
                $svg = str_replace('class="brandfill"', 'fill="#003366"', $svg);

                return 'data:image/svg+xml;base64,'.base64_encode($svg);
            }
        }

        // Fallback PNG apenas quando a extensão GD está disponível (CPDF exige GD para PNG com alpha).
        $pngPath = public_path('img/logo_iasd.png');
        if (extension_loaded('gd') && is_file($pngPath)) {
            return 'data:image/png;base64,'.base64_encode((string) file_get_contents($pngPath));
        }

        return null;
    }

    private function loadJson(string $file): array
    {
        $path = resource_path(self::DATA_PATH.'/'.$file);

        $decoded = json_decode((string) file_get_contents($path), true);

        if (! is_array($decoded)) {
            abort(500, "Não foi possível carregar os dados do teste de dons ({$file}).");
        }

        return $decoded;
    }
}
