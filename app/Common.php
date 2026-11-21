<?php

/**
 * The goal of this file is to allow developers a location
 * where they can overwrite core procedural functions and
 * replace them with their own. This file is loaded during
 * the bootstrap process and is called during the framework's
 * execution.
 *
 * This can be looked at as a `master helper` file that is
 * loaded early on, and may also contain additional functions
 * that you'd like to use throughout your entire application
 *
 * @see: https://codeigniter.com/user_guide/extending/common.html
 */

if (! function_exists('avatar_url')) {
    /**
     * Return valid absolute avatar URL.
     * Supports Google OAuth / external avatars (starting with http)
     * as well as locally uploaded avatar filenames.
     */
    function avatar_url(?string $avatar): ?string
    {
        if (empty($avatar)) {
            return null;
        }
        $avatar = trim($avatar);
        if (str_starts_with($avatar, 'http://') || str_starts_with($avatar, 'https://')) {
            return $avatar;
        }
        return rtrim(site_url('/uploads/avatars'), '/') . '/' . $avatar;
    }
}

