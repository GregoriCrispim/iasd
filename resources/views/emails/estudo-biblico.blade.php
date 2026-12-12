<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nova Solicitação de Estudo Bíblico</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #f4f6f9; font-family: Arial, Helvetica, sans-serif; color: #1f2937;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 640px; margin: 0 auto; background-color: #ffffff; border-radius: 10px; overflow: hidden; border: 1px solid #e5e7eb;">
        <tr>
            <td style="background-color: #003366; padding: 24px 28px; color: #ffffff;">
                <h1 style="margin: 0; font-size: 20px; font-weight: 700;">Nova Solicitação de Estudo Bíblico</h1>
                <p style="margin: 6px 0 0; font-size: 13px; color: #dbeafe;">Enviado em {{ $enviadoEm }}</p>
            </td>
        </tr>
        <tr>
            <td style="padding: 24px 28px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                    <tr>
                        <td style="padding: 10px 0; border-bottom: 1px solid #e5e7eb; width: 150px; font-weight: 700; color: #374151; vertical-align: top;">Nome:</td>
                        <td style="padding: 10px 0; border-bottom: 1px solid #e5e7eb; color: #111827;">{{ $nome }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 10px 0; border-bottom: 1px solid #e5e7eb; font-weight: 700; color: #374151; vertical-align: top;">E-mail:</td>
                        <td style="padding: 10px 0; border-bottom: 1px solid #e5e7eb; color: #111827;">
                            <a href="mailto:{{ $email }}" style="color: #003366; text-decoration: none;">{{ $email }}</a>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 10px 0; border-bottom: 1px solid #e5e7eb; font-weight: 700; color: #374151; vertical-align: top;">Telefone:</td>
                        <td style="padding: 10px 0; border-bottom: 1px solid #e5e7eb; color: #111827;">{{ $telefone }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 10px 0; border-bottom: 1px solid #e5e7eb; font-weight: 700; color: #374151; vertical-align: top;">Formato:</td>
                        <td style="padding: 10px 0; border-bottom: 1px solid #e5e7eb; color: #111827;">{{ $formato }}</td>
                    </tr>
                    <tr>
                        <td style="padding: 14px 0 6px; font-weight: 700; color: #374151; vertical-align: top;" colspan="2">Mensagem:</td>
                    </tr>
                    <tr>
                        <td style="padding: 12px 14px; background-color: #f8fafc; border: 1px solid #e5e7eb; border-radius: 6px; color: #111827; line-height: 1.6;" colspan="2">{!! nl2br(e($mensagem)) !!}</td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td style="padding: 16px 28px; background-color: #f8fafc; border-top: 1px solid #e5e7eb; font-size: 12px; color: #6b7280;">
                Você pode responder diretamente a este e-mail para entrar em contato com {{ $nome }}.
            </td>
        </tr>
    </table>
</body>
</html>
