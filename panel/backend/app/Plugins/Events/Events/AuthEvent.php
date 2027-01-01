<?php

/*
 * This file is part of AegisOne.
 *
 * Copyright (C) 2025 MythicalSystems Studios
 * Copyright (C) 2025 AegisOne Contributors
 * Copyright (C) 2025 Cassian Gherman (aka NaysKutzu)
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published
 * by the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * See the LICENSE file or <https://www.gnu.org/licenses/>.
 */

namespace App\Plugins\Events\Events;

use App\Plugins\Events\PluginEvent;

class AuthEvent implements PluginEvent
{
    /**
     * Callback: array user info.
     */
    public static function onAuthLoginSuccess(): string
    {
        return 'aegisone:auth:login:success';
    }

    /**
     * Callback: positional values from the emitted payload in key insertion order (see PluginEvents::emit).
     * Possible keys across emitters: email, error, ip_address, provider, reason, user, username, username_or_email.
     */
    public static function onAuthLoginFailed(): string
    {
        return 'aegisone:auth:login:failed';
    }

    /**
     * Callback: array user info.
     */
    public static function onAuthLogout(): string
    {
        return 'aegisone:auth:logout';
    }

    /**
     * Callback: array user info.
     */
    public static function onAuthRegisterSuccess(): string
    {
        return 'aegisone:auth:register:success';
    }

    /**
     * Callback: array user info, string reset_url, string reset_token.
     */
    public static function onAuthForgotPassword(): string
    {
        return 'aegisone:auth:forgot:password';
    }

    /**
     * Callback: array user info.
     */
    public static function onAuthResetPasswordSuccess(): string
    {
        return 'aegisone:auth:reset:password:success';
    }

    /**
     * Callback: array user info.
     */
    public static function onAuth2FASetup(): string
    {
        return 'aegisone:auth:2fa:setup';
    }

    /**
     * Callback: array user info.
     */
    public static function onAuth2FAEnabled(): string
    {
        return 'aegisone:auth:2fa:enabled';
    }

    /**
     * Callback: array user info.
     */
    public static function onAuth2FAVerified(): string
    {
        return 'aegisone:auth:2fa:verified';
    }

    /**
     * Callback: array user info.
     */
    public static function onAuth2FAFailed(): string
    {
        return 'aegisone:auth:2fa:failed';
    }

    /**
     * Callback: array user info.
     */
    public static function onAuthPasswordChanged(): string
    {
        return 'aegisone:auth:password:changed';
    }

    /**
     * Callback: array user info, string email.
     */
    public static function onAuthEmailChanged(): string
    {
        return 'aegisone:auth:email:changed';
    }

    /**
     * Callback: array user info.
     */
    public static function onAuthAccountLocked(): string
    {
        return 'aegisone:auth:account:locked';
    }

    /**
     * Callback: array user info.
     */
    public static function onAuthAccountUnlocked(): string
    {
        return 'aegisone:auth:account:unlocked';
    }

    /**
     * Callback: string email, string reason.
     */
    public static function onAuthRegistrationFailed(): string
    {
        return 'aegisone:auth:registration:failed';
    }

    /**
     * Callback: string email, string reason.
     */
    public static function onAuthPasswordResetFailed(): string
    {
        return 'aegisone:auth:password:reset:failed';
    }

    /**
     * Callback: string email, string reason.
     */
    public static function onAuthForgotPasswordFailed(): string
    {
        return 'aegisone:auth:forgot:password:failed';
    }

    /**
     * Callback: array user info, string ip_address.
     */
    public static function onAuthEmailLoginCodeRequested(): string
    {
        return 'aegisone:auth:email:login:code:requested';
    }
}
