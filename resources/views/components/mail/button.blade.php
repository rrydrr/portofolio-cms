@props([
    'url',
])
<tr>
    <td align="left" style="padding: 24px 0;">
        <table role="presentation" border="0" cellpadding="0" cellspacing="0">
            <tr>
                <td align="center" bgcolor="#171717" style="background-color: #171717; padding: 14px 28px;">
                    <a href="{{ $url }}" target="_blank" style="color: #ffffff; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size: 14px; text-decoration: none;">
                        <strong>{{ $slot }}</strong>
                    </a>
                </td>
            </tr>
        </table>
    </td>
</tr>
