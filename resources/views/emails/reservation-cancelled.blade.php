<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Reservation cancelled</title>
</head>
<body style="margin:0;padding:32px 12px;background:#f2f5f3;font-family:Arial,Helvetica,sans-serif;color:#18352c">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;margin:0 auto">
        <tr><td style="padding:0 0 18px;text-align:center;color:#557268;font-size:12px;letter-spacing:2px;font-weight:bold">MANG TV · LAUNDRY SHOP</td></tr>
        <tr>
            <td style="padding:28px;background:#fff;border:1px solid #e3ebe6;border-radius:18px">
                <p style="margin:0 0 8px;color:#9a3e35;font-size:12px;font-weight:bold;letter-spacing:1px;text-transform:uppercase">Reservation update</p>
                <h1 style="margin:0 0 16px;font-size:24px">Your reservation was cancelled</h1>
                <p style="margin:0 0 20px;color:#557268;line-height:1.6">Reservation <strong>{{ $reservation->reservation_code }}</strong> has been cancelled by the shop.</p>
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse">
                    <tr><td style="padding:8px 0;color:#557268">Date</td><td style="padding:8px 0;text-align:right">{{ \Illuminate\Support\Carbon::parse($reservation->reservation_date)->format('M j, Y g:i A') }}</td></tr>
                    <tr><td style="padding:8px 0;color:#557268">Service</td><td style="padding:8px 0;text-align:right">{{ $reservation->service_name_snapshot ?? $reservation->service_name ?? 'Laundry service' }}</td></tr>
                    <tr><td style="padding:8px 0;color:#557268">Reason</td><td style="padding:8px 0;text-align:right">{{ $reason }}</td></tr>
                </table>
                <p style="margin:20px 0 0;color:#557268;line-height:1.6">Please contact the shop if you have questions or would like to make another reservation.</p>
            </td>
        </tr>
        <tr><td style="padding:18px 0;text-align:center;color:#7a8b83;font-size:12px">Mang TV Laundry Shop</td></tr>
    </table>
</body>
</html>
