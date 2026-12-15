<x-mail.layout
    :title="sprintf('Reset your %s password', $appName)"
    :app-name="$appName"
>
    <tr>
        <td style="padding: 0 0 6px 0; font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, Courier, monospace; font-size: 11px; letter-spacing: 1px; color: #737373;">
            <strong>PASSWORD RESET</strong>
        </td>
    </tr>

    <tr>
        <td style="padding: 0 0 14px 0; font-size: 22px; line-height: 30px; color: #171717;">
            <strong>Reset your password</strong>
        </td>
    </tr>

    <tr>
        <td style="padding: 0;">
            Hi {{ $userName }}, we received a request to reset the password for your <strong style="color: #171717;">{{ $appName }}</strong> account. Use the one-time button below to set a new password.
        </td>
    </tr>

    <x-mail.button :url="$resetUrl">
        Reset Password
    </x-mail.button>

    <tr>
        <td style="padding: 0; font-size: 14px; line-height: 22px;">
            This link expires in <strong style="color: #171717;">{{ $expiresInMinutes }} minutes</strong> and can only be used once. Do not share this link with anyone.
        </td>
    </tr>

    <x-mail.notice>
        If you did not request a password reset, you can safely ignore this email — your password will remain unchanged. If the button above does not work, copy and paste this link into your browser:<br><br>
        <span style="font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, Courier, monospace; font-size: 12px; color: #171717;">{{ $resetUrl }}</span>
    </x-mail.notice>
</x-mail.layout>
