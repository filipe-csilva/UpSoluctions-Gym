<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} | GymControl</title>
</head>
<body style="margin: 0; padding: 0; background: #f1f5f9; color: #172033; font-family: Arial, Helvetica, sans-serif;">
    <div style="display: none; max-height: 0; overflow: hidden; opacity: 0;">{{ $intro }}</div>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background: #f1f5f9; padding: 32px 12px;">
        <tr><td align="center">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width: 600px; background: #ffffff; border-radius: 14px; overflow: hidden; box-shadow: 0 8px 30px rgba(15, 23, 42, .08);">
                <tr><td style="background: #111827; padding: 28px 36px; text-align: center;">
                    <div style="font-size: 26px; font-weight: 800; color: #ffffff;">Gym<span style="color: #ef4444;">Control</span></div>
                    <div style="margin-top: 7px; color: #cbd5e1; font-size: 12px; letter-spacing: 1.5px; text-transform: uppercase;">Sua academia sob controle total</div>
                </td></tr>
                <tr><td style="padding: 42px 44px 36px;">
                    <div style="margin-bottom: 8px; color: #ef4444; font-size: 12px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase;">Acesso seguro</div>
                    <h1 style="margin: 0 0 18px; color: #111827; font-size: 28px; line-height: 1.2;">{{ $title }}</h1>
                    <p style="margin: 0 0 14px; font-size: 16px; line-height: 1.6;">{{ $greeting }}</p>
                    <p style="margin: 0; color: #475569; font-size: 15px; line-height: 1.7;">{{ $intro }}</p>
                    <div style="padding: 28px 0; text-align: center;"><a href="{{ $url }}" style="display: inline-block; padding: 15px 28px; border-radius: 8px; background: #ef4444; color: #ffffff; font-size: 14px; font-weight: 700; text-decoration: none;">{{ $actionText }}</a></div>
                    <p style="margin: 0; color: #64748b; font-size: 13px; line-height: 1.6;">Este link ficará disponível por <strong>{{ $expires }} minutos</strong>.</p>
                    <div style="height: 1px; margin: 28px 0; background: #e2e8f0;"></div>
                    <p style="margin: 0; color: #64748b; font-size: 13px; line-height: 1.6;">{{ $securityText }}</p>
                    <p style="margin: 24px 0 0; color: #475569; font-size: 14px; line-height: 1.6;">Atenciosamente,<br><strong>Equipe GymControl</strong></p>
                </td></tr>
                <tr><td style="padding: 20px 36px; background: #f8fafc; color: #94a3b8; font-size: 12px; line-height: 1.5; text-align: center;">Esta é uma mensagem automática. Não responda a este e-mail.</td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
