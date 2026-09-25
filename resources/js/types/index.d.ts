export interface User {
    id: string;
    name: string;
    email: string;
    email_verified_at?: string;
    role: 'owner' | 'admin' | 'manager' | 'member';
    totp_enabled: boolean;
    failed_login_attempts: number;
    locked_until?: string | null;
    last_login_at?: string | null;
}

export interface TenantSubscription {
    id: string;
    plan_tier: 'starter' | 'professional' | 'enterprise';
    seat_limit: number;
    status: string;
    renews_at: string | null;
}

export interface Tenant {
    id: string;
    name: string;
    subdomain: string;
    status: string;
    subscription?: TenantSubscription;
}

export interface Flash {
    message?: string;
    error?: string;
    status?: string;
}

export type PageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    auth: {
        user: User;
        mfa_pending?: boolean;
    };
    tenant: Tenant | null;
    flash: Flash;
};
