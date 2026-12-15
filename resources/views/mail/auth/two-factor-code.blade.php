<x-mail.layout
    :title="sprintf('Your %s verification code', $appName)"
    :app-name="$appName"
>
    <tr>
        <td style="padding: 0 0 6px 0; font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, Courier, monospace; font-size: 11px; letter-spacing: 1px; color: #737373;">
            <strong>TWO-FACTOR VERIFICATION</strong>
        </td>
    </tr>

    <tr>
        <td style="padding: 0 0 14px 0; font-size: 22px; line-height: 30px; color: #171717;">
            <strong>Verify your sign-in</strong>
        </td>
    </tr>

    <tr>
        <td style="padding: 0;">
            Hi {{ $userName }}, use the one-time verification code below to finish signing in to <strong style="color: #171717;">{{ $appName }}</strong>.
        </td>
    </tr>

    <x-mail.code-box :code="$code" />

    <tr>
        <td style="padding: 0; font-size: 14px; line-height: 22px;">
            This code expires in <strong style="color: #171717;">{{ $expiresInMinutes }} minutes</strong> and can only be used once. Do not share this code with anyone.
        </td>
    </tr>

    <x-mail.notice>
        If you did not attempt to sign in, you can safely ignore this email and consider updating your password right away.
    </x-mail.notice>
</x-mail.layout>
