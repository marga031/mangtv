<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="color-scheme" content="light" />
    <title>Your Mang TV Laundry receipt</title>
</head>
<body
    style="
        margin: 0;
        padding: 32px 12px;
        background: #f2f5f3;
        font-family: Arial, Helvetica, sans-serif;
        color: #18352c;
    "
>
    <div style="display: none; max-height: 0; overflow: hidden; opacity: 0">
        Payment received — your receipt for reservation {{ $receipt->reference_number }} is
        inside.
    </div>
    <table
        role="presentation"
        width="100%"
        cellspacing="0"
        cellpadding="0"
        style="max-width: 600px; margin: 0 auto"
    >
        <tr>
            <td
                style="
                    padding: 0 0 18px;
                    text-align: center;
                    color: #557268;
                    font-size: 12px;
                    letter-spacing: 2px;
                    font-weight: bold;
                "
            >
                MANG TV &nbsp;·&nbsp; LAUNDRY SHOP
            </td>
        </tr>
        <tr>
            <td
                style="
                    background: #fff;
                    border: 1px solid #e3ebe6;
                    border-radius: 18px;
                    overflow: hidden;
                "
            >
                <div
                    style="
                        padding: 34px 36px 30px;
                        background: #eaf5ef;
                        text-align: center;
                    "
                >
                    <div
                        style="
                            width: 48px;
                            height: 48px;
                            margin: 0 auto 15px;
                            border-radius: 50%;
                            background: #d5eadc;
                            color: #28704e;
                            font-size: 25px;
                            line-height: 48px;
                        "
                    >
                        ✓
                    </div>
                    <p style="
                            margin: 0 0 8px;
                            color: #4d7563;
                            font-size: 12px;
                            letter-spacing: 1.5px;
                            font-weight: bold;
                            text-transform: uppercase;
                        ">Payment received</p>
                    <h1
                        style="
                            margin: 0;
                            color: #18352c;
                            font-size: 26px;
                            line-height: 1.25;
                        "
                    >
                        Thanks, {{ $receipt->customer_name }}!
                    </h1>
                    <p style="
                            margin: 10px 0 0;
                            color: #557268;
                            font-size: 14px;
                            line-height: 1.6;
                        ">We’ve received your payment. Keep this email as your receipt.</p>
                </div>
                <div style="padding: 28px 36px 34px">
                    <table
                        role="presentation"
                        width="100%"
                        cellspacing="0"
                        cellpadding="0"
                        style="
                            margin-bottom: 22px;
                            border-bottom: 1px solid #e8eeea;
                        "
                    >
                        <tr>
                            <td
                                style="
                                    padding: 0 0 16px;
                                    color: #71867e;
                                    font-size: 12px;
                                "
                            >
                                RESERVATION
                            </td>
                            <td
                                style="
                                    padding: 0 0 16px;
                                    text-align: right;
                                    color: #18352c;
                                    font-size: 14px;
                                    font-weight: bold;
                                "
                            >
                                {{ $receipt->reference_number }}
                            </td>
                        </tr>
                        <tr>
                            <td
                                style="
                                    padding: 0 0 16px;
                                    color: #71867e;
                                    font-size: 12px;
                                "
                            >
                                PAYMENT REFERENCE
                            </td>
                            <td
                                style="
                                    padding: 0 0 16px;
                                    text-align: right;
                                    color: #18352c;
                                    font-size: 14px;
                                    font-weight: bold;
                                "
                            >
                                {{ $receipt->payment_reference }}
                            </td>
                        </tr>
                        <tr>
                            <td
                                style="
                                    padding: 0 0 16px;
                                    color: #71867e;
                                    font-size: 12px;
                                "
                            >
                                DATE PAID
                            </td>
                            <td
                                style="
                                    padding: 0 0 16px;
                                    text-align: right;
                                    color: #18352c;
                                    font-size: 14px;
                                "
                            >
                                {{ \Illuminate\Support\Carbon::parse($receipt->paid_at)->format('M j, Y · g:i A') }}
                            </td>
                        </tr>
                        <tr>
                            <td
                                style="
                                    padding: 0 0 16px;
                                    color: #71867e;
                                    font-size: 12px;
                                "
                            >
                                PAYMENT METHOD
                            </td>
                            <td
                                style="
                                    padding: 0 0 16px;
                                    text-align: right;
                                    color: #18352c;
                                    font-size: 14px;
                                "
                            >
                                {{ ucfirst(str_replace('_', ' ', $receipt->payment_method)) }}
                            </td>
                        </tr>
                        <tr>
                            <td
                                style="
                                    padding: 0 0 16px;
                                    color: #71867e;
                                    font-size: 12px;
                                "
                            >
                                RESERVATION DATE
                            </td>
                            <td
                                style="
                                    padding: 0 0 16px;
                                    text-align: right;
                                    color: #18352c;
                                    font-size: 14px;
                                "
                            >
                                {{ \Illuminate\Support\Carbon::parse($receipt->reservation_date)->format('M j, Y') }}
                                @if ($receipt->start_time) ·{{ \Illuminate\Support\Carbon::parse($receipt->start_time)->format('g:i A') }}@if ($receipt->end_time) –{{ \Illuminate\Support\Carbon::parse($receipt->end_time)->format('g:i A') }}@endif @endif
                            </td>
                        </tr>
                    </table>
                    <h2
                        style="
                            margin: 0 0 14px;
                            color: #18352c;
                            font-size: 15px;
                        "
                    >
                        Reservation summary
                    </h2>
                    <table
                        role="presentation"
                        width="100%"
                        cellspacing="0"
                        cellpadding="0"
                        style="font-size: 14px"
                    >
                        <tr>
                            <td style="padding: 7px 0; color: #557268">
                                {{ $receipt->service_name ?? 'Laundry service' }}
                                @if ($receipt->weight_kg !== null) ·{{ number_format((float) $receipt->weight_kg, 2) }}kg @endif
                            </td>
                            <td
                                style="
                                    padding: 7px 0;
                                    text-align: right;
                                    color: #18352c;
                                "
                            >
                                ₱{{ number_format((float) ($receipt->service_price ?? 0), 2) }}
                            </td>
                        </tr>
                        @if ((float) $receipt->rush_charge > 0)
                            <tr>
                                <td style="padding: 7px 0; color: #557268">
                                    Rush service add-on
                                </td>
                                <td
                                    style="
                                        padding: 7px 0;
                                        text-align: right;
                                        color: #18352c;
                                    "
                                >
                                    ₱{{ number_format((float) $receipt->rush_charge, 2) }}
                                </td>
                            </tr>
                        @endif
                        @if (!$receipt->service_name && $receipt->reservation_notes)
                            <tr>
                                <td
                                    colspan="2"
                                    style="padding: 7px 0; color: #557268"
                                >
                                    {{ $receipt->reservation_notes }}
                                </td>
                            </tr>
                        @endif
                        <tr>
                            <td
                                style="
                                    padding: 14px 0 7px;
                                    border-top: 1px solid #e8eeea;
                                    color: #18352c;
                                    font-weight: bold;
                                "
                            >
                                Reservation total
                            </td>
                            <td
                                style="
                                    padding: 14px 0 7px;
                                    border-top: 1px solid #e8eeea;
                                    text-align: right;
                                    color: #18352c;
                                    font-weight: bold;
                                "
                            >
                                ₱{{ number_format((float) $receipt->total_amount, 2) }}
                            </td>
                        </tr>
                        <tr>
                            <td
                                style="
                                    padding: 7px 0;
                                    color: #28704e;
                                    font-weight: bold;
                                "
                            >
                                Payment received
                            </td>
                            <td
                                style="
                                    padding: 7px 0;
                                    text-align: right;
                                    color: #28704e;
                                    font-size: 18px;
                                    font-weight: bold;
                                "
                            >
                                ₱{{ number_format((float) $receipt->amount, 2) }}
                            </td>
                        </tr>
                    </table>
                    <p style="margin: 24px 0 0; color: #71867e; font-size: 12px; line-height: 1.6; text-align: center">Questions about this receipt? Reply to this email or contact Mang TV Laundry Shop.</p>
                </div>
            </td>
        </tr>
        <tr>
            <td
                style="
                    padding: 18px 12px;
                    text-align: center;
                    color: #91a29b;
                    font-size: 11px;
                    line-height: 1.6;
                "
            >
                Mang TV Laundry Shop<br />Thank you for choosing us.
            </td>
        </tr>
    </table>
</body>
</html>
