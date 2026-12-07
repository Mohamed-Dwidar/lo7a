<?php

namespace Modules\UserModule\app\Contracts;

/**
 * Implemented by every model that owns a login in the users table (users.userable morph: Student, Admin).
 * A new customer type later = a new table + model implementing this (with HasUserAccount).
 */
interface Userable
{
    const STATUS_ACTIVE = 'active';
    const STATUS_INACTIVE = 'inactive';

    const STATUSES = [self::STATUS_ACTIVE, self::STATUS_INACTIVE];

    // route name to land on after login
    public function homeRoute(): string;

    // can he log in (status)
    public function isActive(): bool;
}
