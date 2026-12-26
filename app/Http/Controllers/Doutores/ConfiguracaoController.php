<?php

namespace App\Http\Controllers\Doutores;

use Illuminate\Http\Request;
use Illuminate\View\View;

class ConfiguracaoController extends DoutoresController
{
    public const ABAS = ['dominios', 'hospitais', 'usuarios', 'logs'];

    public function index(
        Request $request,
        DominioController $dominios,
        HospitalController $hospitais,
        UsuarioController $usuarios,
        LogController $logs,
        ?string $aba = null,
    ): View {
        $this->abortUnlessAdmin();

        $aba = in_array($aba, self::ABAS, true) ? $aba : 'dominios';

        $data = match ($aba) {
            'hospitais' => $hospitais->indexData(),
            'usuarios' => $usuarios->indexData($request),
            'logs' => $logs->indexData($request),
            default => $dominios->indexData($request),
        };

        return view('doutores.configuracoes.index', $data + ['aba' => $aba]);
    }
}
