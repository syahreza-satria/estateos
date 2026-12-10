export type * from './auth';

export type PropertyOption = {
    id: number;
    name: string;
    type: 'hotel' | 'guesthouse';
};

export type Flash = {
    success?: string | null;
    error?: string | null;
};

export type Option = { value: string; label: string };
