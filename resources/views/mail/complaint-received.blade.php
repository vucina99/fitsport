<!DOCTYPE html>
<html lang="sr-Latn-RS">
<head>
    <meta charset="utf-8">
    <title>Nova povratna informacija {{ $reference }}</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #262626; line-height: 1.5;">
    <h1 style="font-size: 20px;">Nova povratna informacija</h1>
    <p>Stigla je nova povratna informacija preko sajta.</p>
    <table role="presentation" cellpadding="4" cellspacing="0">
        <tr><td><strong>Broj</strong></td><td>{{ $reference }}</td></tr>
        <tr><td><strong>Vrsta</strong></td><td>{{ $typeLabel }}</td></tr>
        @if ($locationName)
            <tr><td><strong>Lokacija</strong></td><td>{{ $locationName }}</td></tr>
        @endif
        @if ($receivedAt)
            <tr><td><strong>Primljeno</strong></td><td>{{ $receivedAt }}</td></tr>
        @endif
    </table>
    <p>Sadržaj poruke i podaci pošiljaoca nalaze se samo u administraciji.</p>
    <p><a href="{{ $adminUrl }}" style="color: #F47720;">Otvori u administraciji</a></p>
</body>
</html>
