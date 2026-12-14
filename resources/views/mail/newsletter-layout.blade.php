<!DOCTYPE html>
<html lang="{{ $locale === 'en' ? 'en' : 'sr-Latn-RS' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>@yield('title')</title>
</head>
<body style="margin: 0; padding: 0; background: #eef2f4; font-family: Arial, Helvetica, sans-serif; color: #13262e; line-height: 1.55;">
    <div style="display: none; max-height: 0; overflow: hidden; opacity: 0;">@yield('preheader')</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background: #eef2f4;">
        <tr>
            <td align="center" style="padding: 32px 16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 600px; background: #ffffff; border-radius: 16px; overflow: hidden;">
                    <tr>
                        <td style="background: #183642; padding: 28px 32px; border-bottom: 4px solid #f47920;">
                            <img src="{{ asset('img/logoes/07_logo_belo_narandzasti_negativ.png') }}" width="150" height="57" alt="Fit Sport" style="display: block; border: 0; width: 150px; height: auto;">
                        </td>
                    </tr>
                    @yield('content')
                    <tr>
                        <td style="padding: 24px 32px 32px; border-top: 1px solid #e3e8eb; font-size: 13px; color: #56666e;">
                            <p style="margin: 0 0 8px;">Fit Sport Pančevo · <a href="{{ url('/') }}" style="color: #56666e;">fitsport.co.rs</a></p>
                            @yield('footer')
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
