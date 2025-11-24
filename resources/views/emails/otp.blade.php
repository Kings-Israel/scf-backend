<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Your OTP Code</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f7f7f7;
            margin: 0;
            padding: 0;
            color: #333;
        }
        .container {
            max-width: 600px;
            margin: 20px auto;
            background-color: #ffffff;
            padding: 20px;
            border-radius: 5px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        .header {
            text-align: center;
            border-bottom: 1px solid #dddddd;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .header img {
            max-width: 100px;
        }
        .content {
            font-size: 16px;
            line-height: 1.5;
        }
        .otp {
            font-size: 20px;
            font-weight: bold;
            color: #4CAF50;
            text-align: center;
            margin: 20px 0;
        }
        .footer {
            text-align: center;
            font-size: 14px;
            color: #777777;
            margin-top: 20px;
            border-top: 1px solid #dddddd;
            padding-top: 10px;
        }
    </style>
</head>
<body>
    <div class="container">

        <div class="content">
            <p>Hello,</p>
            <p>We have received a request to access your account using One-Time Password (OTP). Please use the OTP below to proceed with your login. For your security, this OTP will expire in 2 minutes.</p>
            <div class="otp">{{ $otp }}</div>
            <p>If you did not request this OTP, please ignore this email and ensure your account security by updating your password.</p>
            <p>Thank you,<br>Yofinvoice Team</p>
        </div>
        <div class="footer">
            <p>© {{ date('Y') }} Yofinvoice. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
