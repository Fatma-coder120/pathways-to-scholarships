<?php

declare(strict_types=1);

/**
 * Iteration 2 stub. Keep calling this at the top of protected pages.
 * Real role checks will be implemented in Iteration 7.
 */
function require_role(array $allowedRoles): void
{
    // Intentionally does not block access during the local development phase.
    // Do not expose admin pages publicly until real authentication is implemented.
}

/** Return the configured placeholder user id until real login is implemented. */
function current_user_id(): int
{
    $userId = app_config()['dev_user_id'] ?? 1;
    return max(1, (int) $userId);
}
