<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="color-scheme" content="light" />
    <title>Your Mang TV Laundry reservation is confirmed</title>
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
        Your laundry reservation {{ $reservation->reservation_code }} is
        confirmed.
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
                        ">Reservation confirmed</p>
                    <h1
                        style="
                            margin: 0;
                            color: #18352c;
                            font-size: 26px;
                            line-height: 1.25;
                        "
                    >
                        You’re all reserved, {{ $reservation->customer_name }}!
                    </h1>
                    <p style="
                            margin: 10px 0 0;
                            color: #557268;
                            font-size: 14px;
                            line-height: 1.6;
                        ">We’ve confirmed your laundry reservation. Here are the details to keep handy.</p>
                </div>
                <div style="padding: 28px 36px 34px">
                    <div
                        style="
                            margin: 0 0 22px;
                            padding: 17px 18px;
                            border-radius: 12px;
                            background: #f4f8f5;
                            text-align: center;
                        "
                    >
                        <div
                            style="
                                color: #71867e;
                                font-size: 11px;
                                letter-spacing: 1.4px;
                                font-weight: bold;
                            "
                        >
                            RESERVATION CODE
                        </div>
                        <div
                            style="
                                margin-top: 7px;
                                color: #18352c;
                                font-size: 22px;
                                font-weight: bold;
                                letter-spacing: 1px;
                            "
                        >
                            {{ $reservation->reservation_code }}
                        </div>
                    </div>
                    <table
                        role="presentation"
                        width="100%"
                        cellspacing="0"
                        cellpadding="0"
                        style="font-size: 14px"
                    >
                        <tr>
                            <td
                                style="
                                    padding: 12px 0;
                                    border-bottom: 1px solid #e8eeea;
                                    color: #71867e;
                                "
                            >
                                Customer
                            </td>
                            <td
                                style="
                                    padding: 12px 0;
                                    border-bottom: 1px solid #e8eeea;
                                    text-align: right;
                                    color: #18352c;
                                    font-weight: bold;
                                "
                            >
                                {{ $reservation->customer_name }}
                            </td>
                        </tr>
                        <tr>
                            <td
                                style="
                                    padding: 12px 0;
                                    border-bottom: 1px solid #e8eeea;
                                    color: #71867e;
                                "
                            >
                                Date
                            </td>
                            <td
                                style="
                                    padding: 12px 0;
                                    border-bottom: 1px solid #e8eeea;
                                    text-align: right;
                                    color: #18352c;
                                    font-weight: bold;
                                "
                            >
                                {{ \Illuminate\Support\Carbon::parse($reservation->slot_date ?? $reservation->reservation_date)->format('l, M j, Y') }}
                            </td>
                        </tr>
                        @if ($reservation->slot_number)
                            <tr>
                                <td
                                    style="
                                        padding: 12px 0;
                                        border-bottom: 1px solid #e8eeea;
                                        color: #71867e;
                                    "
                                >
                                    Daily slot number
                                </td>
                                <td
                                    style="
                                        padding: 12px 0;
                                        border-bottom: 1px solid #e8eeea;
                                        text-align: right;
                                        color: #18352c;
                                        font-weight: bold;
                                    "
                                >
                                    #{{ $reservation->slot_number }}
                                </td>
                            </tr>
                        @endif
                        @if (\Illuminate\Support\Str::contains($reservation->notes ?? '', 'Laundry type:'))
                            <tr>
                                <td
                                    style="
                                        padding: 12px 0;
                                        border-bottom: 1px solid #e8eeea;
                                        color: #71867e;
                                    "
                                >
                                    Type of laundry
                                </td>
                                <td
                                    style="
                                        padding: 12px 0;
                                        border-bottom: 1px solid #e8eeea;
                                        text-align: right;
                                        color: #18352c;
                                        font-weight: bold;
                                    "
                                >
                                    {{ \Illuminate\Support\Str::before(\Illuminate\Support\Str::after($reservation->notes, 'Laundry type: '), "\n") }}
                                </td>
                            </tr>
                        @endif
                        @if ($reservation->service_name_snapshot)
                            <tr>
                                <td
                                    style="
                                        padding: 12px 0;
                                        border-bottom: 1px solid #e8eeea;
                                        color: #71867e;
                                    "
                                >
                                    Laundry service
                                </td>
                                <td
                                    style="
                                        padding: 12px 0;
                                        border-bottom: 1px solid #e8eeea;
                                        text-align: right;
                                        color: #18352c;
                                        font-weight: bold;
                                    "
                                >
                                    {{ $reservation->service_name_snapshot }}
                                </td>
                            </tr>
                        @endif
                        @if ($reservation->weight_kg)
                            <tr>
                                <td
                                    style="
                                        padding: 12px 0;
                                        border-bottom: 1px solid #e8eeea;
                                        color: #71867e;
                                    "
                                >
                                    Weight
                                </td>
                                <td
                                    style="
                                        padding: 12px 0;
                                        border-bottom: 1px solid #e8eeea;
                                        text-align: right;
                                        color: #18352c;
                                        font-weight: bold;
                                    "
                                >
                                    {{ number_format((float)$reservation->weight_kg,2) }} kg
                                </td>
                            </tr>
                        @endif
                        @if ($reservation->service_price !== null)
                            <tr>
                                <td
                                    style="
                                        padding: 12px 0;
                                        border-bottom: 1px solid #e8eeea;
                                        color: #71867e;
                                    "
                                >
                                    Service price
                                </td>
                                <td
                                    style="
                                        padding: 12px 0;
                                        border-bottom: 1px solid #e8eeea;
                                        text-align: right;
                                        color: #18352c;
                                        font-weight: bold;
                                    "
                                >
                                    ₱{{ number_format((float)$reservation->service_price,2) }}
                                </td>
                            </tr>
                        @endif
                        @if ((float)$reservation->rush_charge > 0)
                            <tr>
                                <td
                                    style="
                                        padding: 12px 0;
                                        border-bottom: 1px solid #e8eeea;
                                        color: #71867e;
                                    "
                                >
                                    Rush Service
                                </td>
                                <td
                                    style="
                                        padding: 12px 0;
                                        border-bottom: 1px solid #e8eeea;
                                        text-align: right;
                                        color: #18352c;
                                        font-weight: bold;
                                    "
                                >
                                    ₱{{ number_format((float)$reservation->rush_charge,2) }}
                                </td>
                            </tr>
                        @endif
                        @if ($reservation->total_price !== null)
                            <tr>
                                <td
                                    style="
                                        padding: 14px 0;
                                        color: #18352c;
                                        font-weight: bold;
                                    "
                                >
                                    TOTAL TO PAY
                                </td>
                                <td
                                    style="
                                        padding: 14px 0;
                                        text-align: right;
                                        color: #18352c;
                                        font-size: 18px;
                                        font-weight: bold;
                                    "
                                >
                                    ₱{{ number_format((float)$reservation->total_price,2) }}
                                </td>
                            </tr>
                        @endif
                        @if ($reservation->start_time)
                            <tr>
                                <td
                                    style="
                                        padding: 12px 0;
                                        border-bottom: 1px solid #e8eeea;
                                        color: #71867e;
                                    "
                                >
                                    Time
                                </td>
                                <td
                                    style="
                                        padding: 12px 0;
                                        border-bottom: 1px solid #e8eeea;
                                        text-align: right;
                                        color: #18352c;
                                        font-weight: bold;
                                    "
                                >
                                    {{ \Illuminate\Support\Carbon::parse($reservation->start_time)->format('g:i A') }}
                                    @if ($reservation->end_time) –{{ \Illuminate\Support\Carbon::parse($reservation->end_time)->format('g:i A') }}@endif
                                </td>
                            </tr>
                        @endif
                        <tr>
                            <td style="padding: 12px 0; color: #71867e">
                                Status
                            </td>
                            <td
                                style="
                                    padding: 12px 0;
                                    text-align: right;
                                    color: #28704e;
                                    font-weight: bold;
                                "
                            >
                                Confirmed
                            </td>
                        </tr>
                    </table>
                    @if ($reservation->notes)
                        <div
                            style="
                                margin-top: 20px;
                                padding: 15px 16px;
                                border-radius: 10px;
                                background: #f8faf8;
                                color: #557268;
                                font-size: 13px;
                                line-height: 1.7;
                                white-space: pre-line;
                            "
                        >
                            {{ $reservation->notes }}
                        </div>
                    @endif
                    <p style="margin: 24px 0 0; color: #71867e; font-size: 12px; line-height: 1.6; text-align: center">Need to make a change? Contact Mang TV Laundry Shop and share your reservation code.</p>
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
