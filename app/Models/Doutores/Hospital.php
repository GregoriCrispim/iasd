<?php

namespace App\Models\Doutores;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Hospital extends Model
{
    protected $table = 'doutores_hospitais';

    protected $fillable = [
        'polo_id',
        'nome',
        'responsavel',
        'telefone',
        'cep',
        'endereco',
        'cidade',
        'uf',
        'status',
    ];

    public function polo(): BelongsTo
    {
        return $this->belongsTo(Polo::class, 'polo_id');
    }

    public static function digits(?string $value): string
    {
        return preg_replace('/\D+/', '', (string) $value) ?? '';
    }

    public static function formatCep(?string $cep): ?string
    {
        $digits = self::digits($cep);
        if (strlen($digits) !== 8) {
            return $cep ?: null;
        }

        return substr($digits, 0, 5).'-'.substr($digits, 5);
    }

    public static function formatTelefone(?string $telefone): ?string
    {
        $digits = self::digits($telefone);
        if ($digits === '') {
            return null;
        }

        if (strlen($digits) === 11) {
            return sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 5), substr($digits, 7));
        }

        if (strlen($digits) === 10) {
            return sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 4), substr($digits, 6));
        }

        return $telefone;
    }

    public function cepFormatado(): ?string
    {
        return self::formatCep($this->cep);
    }

    public function telefoneFormatado(): ?string
    {
        return self::formatTelefone($this->telefone);
    }
}
