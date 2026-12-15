@props([
    'code',
    'label' => 'VERIFICATION CODE',
])
<tr>
    <td style="padding: 24px 0;">
        <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" bgcolor="#fafafa" style="background-color: #fafafa; border: 1px solid #e5e5e5;">
            <tr>
                <td align="center" style="padding: 18px 16px 6px 16px; font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, Courier, monospace; font-size: 11px; letter-spacing: 1px; color: #737373;">
                    <strong>{{ strtoupper($label) }}</strong>
                </td>
            </tr>
            <tr>
                <td align="center" style="padding: 4px 16px 20px 24px; font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, Courier, monospace; font-size: 32px; letter-spacing: 8px; color: #171717;">
                    <strong>{{ $code }}</strong>
                </td>
            </tr>
        </table>
    </td>
</tr>
