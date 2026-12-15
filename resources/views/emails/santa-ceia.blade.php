<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nova Solicitação de Santa Ceia em Casa</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #f4f6f9; font-family: Arial, Helvetica, sans-serif; color: #1f2937;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 640px; margin: 0 auto; background-color: #ffffff; border-radius: 10px; overflow: hidden; border: 1px solid #e5e7eb;">
        <tr>
            <td style="background-color: #003366; padding: 24px 28px; color: #ffffff;">
                <h1 style="margin: 0; font-size: 20px; font-weight: 700;">Nova Solicitação de Santa Ceia em Casa</h1>
                <p style="margin: 6px 0 0; font-size: 13px; color: #dbeafe;">Enviado em {{ $enviadoEm }}</p>
            </td>
        </tr>
        <tr>
            <td style="padding: 24px 28px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                    <tr>
                        <td style="padding: 10px 0; border-bottom: 1px solid #e5e7eb; width: 200px; font-weight: 700; color: #374151; vertical-align: top;">Nome completo:</td>
                        <td style="padding: 10px 0; border-bottom: 1px solid #e5e7eb; color: #111827;">{{ $nome }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 10px 0; border-bottom: 1px solid #e5e7eb; font-weight: 700; color: #374151; vertical-align: top;">Telefone:</td>
                        <td style="padding: 10px 0; border-bottom: 1px solid #e5e7eb; color: #111827;">{{ $telefone }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 10px 0; border-bottom: 1px solid #e5e7eb; font-weight: 700; color: #374151; vertical-align: top;">Adventista do Sétimo Dia:</td>
                        <td style="padding: 10px 0; border-bottom: 1px solid #e5e7eb; color: #111827;">{{ $adventista }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 10px 0; border-bottom: 1px solid #e5e7eb; font-weight: 700; color: #374151; vertical-align: top;">Melhor dia e horário:</td>
                        <td style="padding: 10px 0; border-bottom: 1px solid #e5e7eb; color: #111827;">{{ $disponibilidade }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 14px 0 6px; font-weight: 700; color: #374151; vertical-align: top;" colspan="2">Endereço:</td>
                    </tr>
                    <tr>
                        <td style="padding: 12px 14px; background-color: #f8fafc; border: 1px solid #e5e7eb; border-radius: 6px; color: #111827; line-height: 1.6;" colspan="2">{!! nl2br(e($endereco)) !!}</td>
                    </tr>
                </table>
                @if (!empty($spreadsheetUrl))
                    <p style="margin: 22px 0 0; text-align: center;">
                        <a href="{{ $spreadsheetUrl }}" target="_blank" rel="noopener noreferrer" style="display: inline-block; padding: 12px 22px; background-color: #bd4b00; color: #ffffff; text-decoration: none; border-radius: 8px; font-weight: 700; font-size: 14px;">
                            Abrir planilha de solicitações
                        </a>
                    </p>
                @endif
            </td>
        </tr>
        <tr>
            <td style="padding: 16px 28px; background-color: #f8fafc; border-top: 1px solid #e5e7eb; font-size: 12px; color: #6b7280;">
                Solicitação enviada pelo formulário Santa Ceia em Casa do site da IASD Central de Brasília.
            </td>
        </tr>
    </table>
</body>
</html>
