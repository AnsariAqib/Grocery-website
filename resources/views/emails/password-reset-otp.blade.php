<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reset Your Password</title>
</head>
<body style="margin:0;padding:0;background-color:#FAF5EE;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#2B1810;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="padding:32px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;background:#FFFFFF;border:1px solid #EAE0D5;border-radius:16px;overflow:hidden;">
          <tr>
            <td style="background:#2B1810;padding:24px 28px;text-align:center;">
              <div style="font-size:22px;font-weight:800;letter-spacing:0.1em;color:#FFFFFF;">VIZORA FOODS</div>
              <div style="font-size:12px;color:#E5D7C6;margin-top:4px;">Password Reset Verification</div>
            </td>
          </tr>
          <tr>
            <td style="padding:28px;">
              <p style="margin:0 0 12px;font-size:15px;line-height:1.5;">
                Hello <strong>{{ $customerName }}</strong>,
              </p>
              <p style="margin:0 0 22px;font-size:14.5px;line-height:1.6;color:#5C4838;">
                We received a request to reset your VIZORA FOODS password. Enter the 6-digit verification code below to set a new password:
              </p>

              <div style="background:#FAF5EE;border:1px dashed #C4A98B;border-radius:12px;padding:18px;text-align:center;margin-bottom:22px;">
                <span style="font-size:32px;font-weight:800;letter-spacing:8px;color:#2B1810;">{{ $otp }}</span>
              </div>

              <p style="margin:0 0 8px;font-size:13px;color:#7C6A5B;line-height:1.5;">
                This code is valid for <strong>10 minutes</strong>. Do not share this code with anyone.
              </p>
              <p style="margin:0;font-size:12.5px;color:#9C8A7A;">
                If you did not request a password reset, you can safely ignore this email.
              </p>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>

