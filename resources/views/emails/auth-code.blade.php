<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sentinelle Santé — Vérification de sécurité</title>
</head>
<body style="margin:0;padding:0;background:#f4f8f7;color:#10211f;font-family:'Segoe UI',Arial,sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f4f8f7;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background:#ffffff;border:1px solid #dce7e4;border-radius:18px;overflow:hidden;">
                    <tr>
                        <td style="background:#0f5f5c;padding:22px 28px;color:#ffffff;">
                            <p style="margin:0;font-size:11px;font-weight:700;letter-spacing:1.6px;text-transform:uppercase;color:rgba(255,255,255,.65);">Sentinelle Santé</p>
                            <h1 style="margin:6px 0 0;font-size:21px;line-height:1.25;font-weight:600;">Vérification de sécurité</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 12px;font-size:15px;line-height:1.55;">Bonjour {{ $name }},</p>
                            <p style="margin:0 0 18px;font-size:14px;line-height:1.6;color:#52615f;">
                                Une vérification de sécurité est demandée pour votre espace professionnel Sentinelle Santé.
                                Saisissez le code suivant pour confirmer votre adresse :
                            </p>

                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:0 0 18px;background:#e6f0ee;border-radius:14px;">
                                <tr>
                                    <td align="center" style="padding:20px;">
                                        <p style="margin:0 0 6px;font-size:10px;font-weight:700;letter-spacing:1.6px;text-transform:uppercase;color:#52615f;">Code de vérification</p>
                                        <p style="margin:0;font-size:34px;line-height:1;font-weight:700;letter-spacing:8px;color:#0f5f5c;font-family:'Courier New',monospace;">{{ $code }}</p>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 8px;font-size:14px;line-height:1.6;">
                                Ce code est valable <strong>{{ $expiresInMinutes }} minutes</strong>.
                            </p>
                            <p style="margin:0 0 18px;font-size:13px;line-height:1.6;color:#7a3d00;background:#fff1e0;border:1px solid #f7c98a;border-radius:10px;padding:12px 14px;">
                                <strong>Ne partagez jamais ce code.</strong> Un membre de l’équipe Sentinelle Santé ne vous le demandera jamais par téléphone ou par message.
                            </p>
                            <p style="margin:0;font-size:13px;line-height:1.6;color:#52615f;">
                                Si vous n’êtes pas à l’origine de cette demande, ignorez cet e-mail : aucun accès ne sera ouvert sans le code.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px;border-top:1px solid #dce7e4;background:#fbfdfc;color:#52615f;font-size:11px;line-height:1.5;">
                            Sentinelle Santé · Espace professionnel · Cet e-mail automatique ne reçoit pas de réponse.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
