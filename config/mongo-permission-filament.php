<?php

return [
    // Team mode with no active team is denied unless an application explicitly
    // enables global catalog management and authorizes it through its policies.
    'allow_global_management' => false,

    // Team operators can select only team-owned catalog entries by default.
    // Reusable global definitions additionally require an explicit assign policy.
    'allow_global_selection' => false,

    // Permission guard managed by this panel. Null uses the panel's auth guard.
    'guard' => null,

    // Optional trusted callable (): string for applications with multiple panels.
    // Never select the scope directly from unvalidated form or request input.
    'guard_resolver' => null,
];
