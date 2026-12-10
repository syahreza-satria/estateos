export type AuthUser = {
    id: number;
    name: string;
    email: string;
    role: 'owner' | 'resepsionis' | null;
    is_owner: boolean;
};

export type Auth = {
    user: AuthUser | null;
};
