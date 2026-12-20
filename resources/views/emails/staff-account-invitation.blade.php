<!doctype html>
<html lang="en">
<body
    style="
        font-family: Arial, Helvetica, sans-serif;
        color: #18352c;
        line-height: 1.6;
    "
>
    <h1>Welcome to Mang TV Laundry Shop</h1>
    <p>Hello {{ $staffName }},</p>
    <p>An owner created a staff account for you. Use the secure link below to create your password:</p>
    <p><a href="{{ $setupUrl }}">{{ $setupUrl }}</a></p>
    <p>This link expires {{ $expiresAt }} and can be used only once. Do not share it with anyone.</p>
    <p>If you were not expecting this invitation, contact the shop owner.</p>
</body>
</html>
