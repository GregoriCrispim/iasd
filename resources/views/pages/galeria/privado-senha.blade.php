@extends('layouts.app')

@section('title', $album->title.' | Álbum privado | IASD Central de Brasília')
@section('meta-description', 'Álbum privado protegido por senha.')
@section('meta-robots', 'noindex, nofollow')
@section('page-name', 'Álbum privado')

@push('styles')
<style>
    .galeria-private-wrap {
        width: 100%;
        max-width: 480px;
        margin: 0 auto;
        padding: clamp(40px, 8vw, 88px) 16px;
    }
    .galeria-private-card {
        background: #fff;
        border: 1px solid rgba(0, 51, 102, 0.12);
        border-radius: 16px;
        padding: 28px 24px;
        box-shadow: 0 12px 40px rgba(15, 23, 42, 0.06);
    }
    .galeria-private-icon {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        background: #eef4fb;
        color: #003366;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        margin-bottom: 16px;
    }
    .galeria-private-card h1 {
        margin: 0 0 8px;
        font-family: "Bebas Neue", "Noto Sans JP", sans-serif;
        font-size: clamp(1.8rem, 4vw, 2.2rem);
        letter-spacing: 0.5px;
        color: #003366;
    }
    .galeria-private-card p {
        margin: 0 0 20px;
        color: #555;
        font-size: 0.95rem;
        line-height: 1.5;
    }
    .galeria-private-card .field { margin-bottom: 14px; }
    .galeria-private-card label {
        display: block;
        font-size: 0.85rem;
        font-weight: 600;
        color: #003366;
        margin-bottom: 6px;
    }
    .galeria-private-card .input {
        width: 100%;
        border: 1px solid rgba(0, 51, 102, 0.2);
        border-radius: 10px;
        padding: 12px 14px;
        font-size: 1rem;
    }
    .galeria-private-card .input:focus {
        outline: 2px solid rgba(0, 51, 102, 0.25);
        border-color: #003366;
    }
    .galeria-private-error {
        color: #b42318;
        font-size: 0.85rem;
        margin-top: 6px;
    }
    .galeria-private-submit {
        width: 100%;
        margin-top: 8px;
        border: 0;
        border-radius: 10px;
        background: #003366;
        color: #fff;
        font-weight: 600;
        padding: 12px 16px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }
    .galeria-private-submit:hover { background: #00264d; }
</style>
@endpush

@section('content')
<div class="galeria-private-wrap">
    <div class="galeria-private-card">
        <div class="galeria-private-icon" aria-hidden="true"><i class="bi bi-lock-fill"></i></div>
        <h1>{{ $album->title }}</h1>
        <p>Este álbum é privado. Informe a senha para ver e baixar as fotos.</p>

        <form method="POST" action="{{ route('galeria.privado.unlock', $token) }}">
            @csrf
            <div class="field">
                <label for="private-password">Senha</label>
                <input
                    type="password"
                    id="private-password"
                    name="password"
                    class="input"
                    required
                    autofocus
                    autocomplete="current-password"
                    placeholder="Digite a senha"
                >
                @error('password')
                    <div class="galeria-private-error">{{ $message }}</div>
                @enderror
            </div>
            <button type="submit" class="galeria-private-submit">
                <i class="bi bi-unlock"></i> Desbloquear álbum
            </button>
        </form>
    </div>
</div>
@endsection
