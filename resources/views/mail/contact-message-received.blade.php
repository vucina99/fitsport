<!DOCTYPE html>
<html lang="sr-Latn-RS">
<head>
    <meta charset="utf-8">
    <title>Nova poruka sa sajta</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #262626; line-height: 1.5;">
    <h1 style="font-size: 20px;">Nova poruka sa sajta</h1>
    <table role="presentation" cellpadding="4" cellspacing="0">
        <tr><td><strong>Ime</strong></td><td>{{ $senderName }}</td></tr>
        <tr><td><strong>E-mail</strong></td><td>{{ $senderEmail }}</td></tr>
        @if ($senderPhone)
            <tr><td><strong>Telefon</strong></td><td>{{ $senderPhone }}</td></tr>
        @endif
        @if ($locationName)
            <tr><td><strong>Lokacija</strong></td><td>{{ $locationName }}</td></tr>
        @endif
        @if ($subjectLine)
            <tr><td><strong>Tema</strong></td><td>{{ $subjectLine }}</td></tr>
        @endif
    </table>
    <p style="white-space: pre-line; border-left: 3px solid #F47720; padding-left: 12px;">{{ $body }}</p>
    <p>Odgovor na ovaj e-mail ide direktno pošiljaocu.</p>
    <p><a href="{{ $adminUrl }}" style="color: #F47720;">Otvori u administraciji</a></p>
</body>
</html>
