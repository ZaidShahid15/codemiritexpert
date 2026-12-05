<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Following Up | Codemir IT Experts</title>
</head>
<body style="margin:0;padding:0;background-color:#03030F;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#E2E8F0;">
    <div style="width:100%;background-color:#03030F;padding:36px 15px;box-sizing:border-box;">
        <div style="max-width:580px;margin:0 auto;background-color:#0A0A16;border:1px solid rgba(255,255,255,0.08);border-radius:20px;overflow:hidden;">
            <div style="background:linear-gradient(135deg,#1E6BFF 0%,#0D0D1A 100%);padding:30px 28px;text-align:center;">
                <h1 style="margin:0;font-size:22px;font-weight:700;color:#FFFFFF;">Codemir IT Experts</h1>
                <p style="margin:6px 0 0 0;font-size:12px;color:#CBD5E1;text-transform:uppercase;letter-spacing:0.12em;">Project Follow-Up</p>
            </div>
            <div style="padding:30px 28px;">
                <p style="font-size:17px;font-weight:600;color:#FFFFFF;margin:0 0 14px 0;">
                    Hi {{ $lead['name'] ?? 'there' }},
                </p>
                <p style="font-size:15px;line-height:1.7;color:#94A3B8;margin:0 0 16px 0;">
                    We're checking in regarding your recent inquiry
                    @if(!empty($lead['service']))
                        for <strong style="color:#FFFFFF;">{{ $lead['service'] }}</strong>
                    @elseif(!empty($lead['business_type']))
                        for your <strong style="color:#FFFFFF;">{{ $lead['business_type'] }}</strong> website audit
                    @endif
                    submitted via <span style="color:#CBD5E1;">{{ $lead['form_source'] ?? 'our website' }}</span>.
                </p>
                <p style="font-size:15px;line-height:1.7;color:#94A3B8;margin:0 0 20px 0;">
                    If you'd like to discuss timeline, scope, or next steps, simply reply to this email or message us on WhatsApp at
                    <a href="https://wa.me/923268634963" style="color:#60A5FA;text-decoration:none;font-weight:600;">+92 326 8634963</a>.
                </p>
                <p style="font-size:14px;color:#94A3B8;margin:0;">
                    Best regards,<br>
                    <strong style="color:#FFFFFF;">Zaid Shahid &amp; The Codemir Team</strong>
                </p>
            </div>
            <div style="background-color:#050510;padding:18px 28px;text-align:center;border-top:1px solid rgba(255,255,255,0.05);font-size:12px;color:#64748B;">
                &copy; {{ date('Y') }} Codemir IT Experts &middot; <a href="https://codemiritexpert.online" style="color:#60A5FA;text-decoration:none;">codemiritexpert.online</a>
            </div>
        </div>
    </div>
</body>
</html>
