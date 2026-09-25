<?php

namespace App\Models;

use App\Models\Tenant\User as TenantUser;

class User extends TenantUser
{
    // Inherits all multi-tenant attributes, Argon2id, lockout, 2FA, and RBAC
}
