<?php

declare(strict_types=1);

/**
 * Iteration 2 stub. s.
 */
function require_role(array $allowedRoles): void
{
    // Intentionally does not block access during the local development phase.
   
}

/** Return the configured placeholder user id until real login is implemented. */
function current_user_id(): int
{
    $userId = app_config()['dev_user_id'] ?? 1;
    return max(1, (int) $userId);
}
