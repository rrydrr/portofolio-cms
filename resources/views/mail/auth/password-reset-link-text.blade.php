{{ $appName }} - PASSWORD RESET

Hi {{ $userName }},

We received a request to reset the password for your {{ $appName }} account. Use the one-time link below to choose a new password:

{{ $resetUrl }}

This link expires in {{ $expiresInMinutes }} minutes and can only be used once. Do not share this link with anyone.

If you did not request a password reset, you can safely ignore this email — your password will remain unchanged.

© {{ date('Y') }} {{ $appName }}. All rights reserved.
