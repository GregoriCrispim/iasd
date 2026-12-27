<?php

namespace App\Http\Controllers\Doutores;

use App\Models\Doutores\Hospital;
use App\Models\Doutores\Plantao;
use App\Models\Doutores\Polo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class HospitalController extends DoutoresController
{
    public function index(): RedirectResponse
    {
        $this->abortUnlessAdmin();

        return redirect()->to($this->configuracoesUrl('hospitais'));
    }

    public function create(): RedirectResponse
    {
        $this->abortUnlessAdmin();

        return $this->redirectOpeningModal('doutores.configuracoes', 'hospital-create-modal', ['aba' => 'hospitais']);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->abortUnlessAdmin();

        $hospital = Hospital::create($this->validated($request));

        $this->log('hospital.criado', 'hospital', "Hospital {$hospital->nome} criado.", null, "hospital:{$hospital->id}");

        return redirect()->to($this->configuracoesUrl('hospitais'))->with('success', 'Hospital criado.');
    }

    public function edit(Hospital $hospital): RedirectResponse
    {
        $this->abortUnlessAdmin();

        return $this->redirectOpeningModal('doutores.configuracoes', 'hospital-edit-modal-'.$hospital->id, ['aba' => 'hospitais']);
    }

    public function update(Request $request, Hospital $hospital): RedirectResponse
    {
        $this->abortUnlessAdmin();

        $antigo = $hospital->nome;
        $hospital->update($this->validated($request, $hospital));

        // Mantém plantões já cadastrados vinculados ao nome atualizado.
        if ($antigo !== $hospital->nome) {
            Plantao::query()->where('hospital', $antigo)->update(['hospital' => $hospital->nome]);
        }

        $this->log('hospital.atualizado', 'hospital', "Hospital {$hospital->nome} atualizado.", null, "hospital:{$hospital->id}");

        return redirect()->to($this->configuracoesUrl('hospitais'))->with('success', 'Hospital atualizado.');
    }

    public function destroy(Hospital $hospital): RedirectResponse
    {
        $this->abortUnlessAdmin();

        $nome = $hospital->nome;
        $hospital->delete();

        $this->log('hospital.removido', 'hospital', "Hospital {$nome} removido.", null, null, 'warning');

        return redirect()->to($this->configuracoesUrl('hospitais'))->with('success', 'Hospital removido.');
    }

    public function cep(string $cep): JsonResponse
    {
        $this->abortUnlessAdmin();

        $digits = Hospital::digits($cep);
        if (strlen($digits) !== 8) {
            return response()->json(['message' => 'Informe um CEP com 8 dígitos.'], 422);
        }

        try {
            $response = Http::timeout(6)
                ->acceptJson()
                ->get('https://viacep.com.br/ws/'.$digits.'/json/');
        } catch (\Throwable) {
            return response()->json(['message' => 'Não foi possível consultar o CEP agora. Preencha o endereço manualmente.'], 503);
        }

        if (! $response->ok()) {
            return response()->json(['message' => 'Não foi possível consultar o CEP agora. Preencha o endereço manualmente.'], 503);
        }

        $payload = $response->json();
        if (! is_array($payload) || ! empty($payload['erro'])) {
            return response()->json(['message' => 'CEP não encontrado. Confira o número ou preencha o endereço manualmente.'], 404);
        }

        $logradouro = trim((string) ($payload['logradouro'] ?? ''));
        $bairro = trim((string) ($payload['bairro'] ?? ''));
        $endereco = collect([$logradouro, $bairro])->filter()->implode(' — ');

        return response()->json([
            'cep' => Hospital::formatCep($digits),
            'endereco' => $endereco,
            'cidade' => trim((string) ($payload['localidade'] ?? '')),
            'uf' => strtoupper(trim((string) ($payload['uf'] ?? ''))),
        ]);
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    public function indexData(array $extra = []): array
    {
        return array_merge([
            'hospitais' => Hospital::query()->with('polo')->orderBy('nome')->get(),
            'polos' => Polo::query()->orderBy('nome')->get(['id', 'nome']),
            'hospital' => new Hospital(['uf' => 'DF', 'status' => 'ativo']),
            'ufs' => self::ufs(),
        ], $extra);
    }

    /**
     * @return list<string>
     */
    public static function ufs(): array
    {
        return ['AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO'];
    }

    /**
     * @return array<string, mixed>
     */
    protected function validated(Request $request, ?Hospital $hospital = null): array
    {
        $request->merge([
            'uf' => strtoupper(trim((string) $request->input('uf', ''))),
        ]);

        $data = $request->validate([
            'nome' => ['required', 'string', 'max:255', Rule::unique('doutores_hospitais', 'nome')->ignore($hospital?->id)],
            'polo_id' => ['nullable', 'integer', 'exists:doutores_polos,id'],
            'responsavel' => ['nullable', 'string', 'max:255'],
            'telefone' => ['nullable', 'string', 'max:20'],
            'cep' => ['nullable', 'string', 'max:9'],
            'endereco' => ['nullable', 'string', 'max:255'],
            'cidade' => ['nullable', 'string', 'max:255'],
            'uf' => ['required', 'string', 'size:2', Rule::in(self::ufs())],
            'status' => ['required', Rule::in(['ativo', 'inativo'])],
        ], [
            'uf.in' => 'Selecione uma UF válida.',
        ]);

        $telefoneDigits = Hospital::digits($data['telefone'] ?? null);
        if (trim((string) ($data['telefone'] ?? '')) !== '' && ! in_array(strlen($telefoneDigits), [10, 11], true)) {
            throw ValidationException::withMessages([
                'telefone' => 'Informe um telefone com DDD, usando 10 ou 11 dígitos.',
            ]);
        }

        $cepDigits = Hospital::digits($data['cep'] ?? null);
        if (trim((string) ($data['cep'] ?? '')) !== '' && strlen($cepDigits) !== 8) {
            throw ValidationException::withMessages([
                'cep' => 'Informe um CEP válido com 8 dígitos.',
            ]);
        }

        $data['uf'] = strtoupper($data['uf']);
        $data['responsavel'] = filled($data['responsavel'] ?? null) ? trim($data['responsavel']) : null;
        $data['telefone'] = $telefoneDigits !== '' ? $telefoneDigits : null;
        $data['cep'] = $cepDigits !== '' ? $cepDigits : null;

        return $data;
    }
}
