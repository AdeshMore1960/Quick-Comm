<!DOCTYPE html>
<html>
<body>
    <h2>Password Reset Request</h2>
    <p>Hello {{ $user->name }},</p>
    <p>You requested to reset your password. Click the link below:</p>
    <p>
        <a href="{{ config('app.url') }}/reset-password/{{ $token }}">
            Reset Password
        </a>
    </p>
    <p>If you didn’t request this, ignore this email.</p>
</body>
</html>
