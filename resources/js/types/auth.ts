export type User = {
    id: string;
    facility_id: string;
    role_id: string;
    username: string;
    name: string;
    email: string | null;
    is_active: boolean;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
    canRegisterPatients: boolean;
    canStartVisits: boolean;
    canAddCharges: boolean;
    canViewPatients: boolean;
    canViewQueue: boolean;
    canViewTriage: boolean;
    canViewConsultations: boolean;
    canViewLaboratory: boolean;
    canViewBilling: boolean;
    canViewPharmacy: boolean;
    isAdmin: boolean;
    canViewUsers: boolean;
};
