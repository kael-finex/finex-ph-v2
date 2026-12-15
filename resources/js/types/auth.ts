export type User = {
    id: number;
    uuid?: string;
    name: string;
    email: string;
    avatar?: string;
    account_status?: string;
    must_change_password?: boolean;
    mfa_enforced?: boolean;
    has_mfa?: boolean;
    email_verified_at?: string | null;
    two_factor_enabled?: boolean;
    created_at?: string;
    updated_at?: string;
    [key: string]: unknown;
};

export type DepartmentContext = {
    id: number;
    code: string;
    name: string;
    position?: string | null;
};

export type ServerAppRegistration = {
    id: string;
    name: string;
    description: string;
    icon: string;
    route: string;
    group: string;
    requiredPermission: string | null;
    departmentScope: string | null;
    availableViews: string[];
    defaultView: string;
    available: boolean;
    order: number;
};

export type Auth = {
    user: User | null;
    roles?: string[];
    primary_role?: string | null;
    default_dashboard?: string;
    permissions?: string[];
    applications?: ServerAppRegistration[];
    sod_restrictions?: string[];
    department?: DepartmentContext | null;
    departments?: DepartmentContext[];
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
