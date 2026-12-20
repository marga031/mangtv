<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Password reset code</title>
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
    <table
        role="presentation"
        width="100%"
        cellspacing="0"
        cellpadding="0"
        style="
            max-width: 560px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #e3ebe6;
            border-radius: 16px;
        "
    >
        <tr>
            <td style="padding: 34px; text-align: center">
                <p style="
                        margin: 0 0 12px;
                        color: #557268;
                        font-size: 12px;
                        letter-spacing: 2px;
                        font-weight: bold;
                    ">MANG TV LAUNDRY SHOP</p>
                <h1 style="margin: 0 0 12px; font-size: 24px">
                    Password reset code
                </h1>
                <p style="
                        color: #557268;
                        line-height: 1.6;
                    ">Enter this code in the password recovery form. It expires in 10 minutes.</p>
                <p style="
                        margin: 24px 0;
                        padding: 18px;
                        border-radius: 10px;
                        background: #f4f8f5;
                        font-size: 30px;
                        font-weight: bold;
                        letter-spacing: 8px;
                    ">{{ $otp }}</p>
                <p style="
                        margin: 0;
                        color: #71867e;
                        font-size: 12px;
                        line-height: 1.6;
                    ">If you did not request a password reset, you can ignore this email.</p>
            </td>
        </tr>
    </table>
</body>
</html>
