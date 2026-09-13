<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New support reply</title>
</head>
<body style="margin:0;background:#f4f6f8;font-family:Arial,sans-serif;color:#1f2937;">
    <div style="max-width:640px;margin:0 auto;padding:28px 16px;">
        <div style="background:#ffffff;border:1px solid #e5e7eb;border-radius:10px;padding:28px;">
            <h1 style="font-size:22px;margin:0 0 18px;">You have a new reply from {{ $organization->name }}</h1>

            @if($conversation->visitor_name)
                <p style="margin:0 0 16px;">Hello {{ $conversation->visitor_name }},</p>
            @endif

            <div style="border-left:4px solid #0ea5b7;background:#f8fafc;padding:16px;margin:0 0 18px;white-space:pre-wrap;line-height:1.5;">{{ $agent_message->message }}</div>

            <p style="margin:0 0 18px;color:#64748b;font-size:13px;">
                Reply from {{ $agent_message->sender_name ?: 'Support Agent' }}
            </p>

            @if($organization->website)
                <p style="margin:0 0 18px;">
                    <a href="{{ $organization->website }}" style="display:inline-block;background:#0ea5b7;color:#fff;text-decoration:none;padding:11px 18px;border-radius:6px;">Return to {{ $organization->name }}</a>
                </p>
            @endif

            <p style="font-size:12px;color:#64748b;margin:20px 0 0;">This transactional email was sent because you provided this email address during your chat.</p>
        </div>
    </div>
</body>
</html>
