<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $title }}</title>
    <style>
        @media only screen and (max-width: 620px) {
            .email-shell { width: 100% !important; }
            .email-gutter { padding-right: 20px !important; padding-left: 20px !important; }
            .email-heading { font-size: 25px !important; }
            .email-details-key, .email-details-value { display: block !important; width: 100% !important; }
            .email-details-value { padding-top: 3px !important; text-align: left !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background:#f1f5f2;color:#1b2923;font-family:Arial,Helvetica,sans-serif;-webkit-text-size-adjust:100%;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;">{{ $bodyCopy }}</div>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#f1f5f2;">
        <tr>
            <td align="center" style="padding:34px 14px;">
                <table class="email-shell" role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="width:600px;max-width:600px;">
                    <tr>
                        <td class="email-gutter" style="padding:22px 34px;background:#174c3c;border-radius:10px 10px 0 0;">
                            <a href="{{ route('home') }}" style="color:#fff;font-size:17px;font-weight:700;letter-spacing:.4px;text-decoration:none;">CHOP CHOP <span style="color:#f3a47c;">NAIJA</span></a>
                            <span style="float:right;color:#cfe0d8;font-size:11px;line-height:24px;">GOOD FOOD, YOUR WAY</span>
                        </td>
                    </tr>
                    <tr>
                        <td class="email-gutter" style="padding:38px 42px 32px;background:#fff;border:1px solid #e1e9e4;border-top:0;">
                            <p style="margin:0 0 12px;color:#bf5129;font-size:11px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;">{{ $eyebrow }}</p>
                            <h1 class="email-heading" style="margin:0 0 17px;color:#17392d;font-size:30px;line-height:1.25;font-weight:700;">{{ $title }}</h1>
                            <p style="margin:0 0 12px;color:#26372f;font-size:15px;line-height:1.6;">{{ $greeting }}</p>
                            <p style="margin:0 0 22px;color:#526159;font-size:14px;line-height:1.75;">{{ $bodyCopy }}</p>

                            @if ($code)
                                <div style="margin:0 0 24px;padding:18px;border:1px solid #dce8e0;border-radius:7px;background:#f6faf7;text-align:center;">
                                    <span style="display:block;color:#66766d;font-size:10px;font-weight:700;letter-spacing:1.1px;text-transform:uppercase;">YOUR SECURE CODE</span>
                                    <strong style="display:block;margin-top:8px;color:#174c3c;font-size:28px;letter-spacing:6px;">{{ $code }}</strong>
                                </div>
                            @endif

                            @if ($details !== [])
                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 24px;border-top:1px solid #e8eeea;border-bottom:1px solid #e8eeea;">
                                    @foreach ($details as $label => $value)
                                        <tr>
                                            <td class="email-details-key" style="width:42%;padding:11px 8px 11px 0;border-bottom:1px solid #eef2ef;color:#718078;font-size:12px;">{{ $label }}</td>
                                            <td class="email-details-value" style="padding:11px 0;border-bottom:1px solid #eef2ef;color:#24372e;font-size:13px;font-weight:700;text-align:right;">{{ $value }}</td>
                                        </tr>
                                    @endforeach
                                </table>
                            @endif

                            @if ($actionText && $actionUrl)
                                <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 22px;">
                                    <tr>
                                        <td style="border-radius:5px;background:#c9532a;">
                                            <a href="{{ $actionUrl }}" style="display:inline-block;padding:13px 20px;color:#fff;font-size:13px;font-weight:700;text-decoration:none;">{{ $actionText }}</a>
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            @if ($footerNote)
                                <p style="margin:0;color:#77847d;font-size:12px;line-height:1.65;">{{ $footerNote }}</p>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="email-gutter" style="padding:19px 34px;background:#f8faf8;border:1px solid #e1e9e4;border-top:0;border-radius:0 0 10px 10px;">
                            <p style="margin:0;color:#6d7b73;font-size:11px;line-height:1.6;">Chop Chop Naija · Fresh food, made with care.</p>
                            <p style="margin:6px 0 0;color:#97a39c;font-size:10px;line-height:1.5;">This is an automatically generated account message. Please do not reply with passwords or verification codes.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>