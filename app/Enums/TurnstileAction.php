<?php

namespace App\Enums;

enum TurnstileAction: string
{
    case Login = 'login';
    case ForgotPassword = 'forgot-password';
}
