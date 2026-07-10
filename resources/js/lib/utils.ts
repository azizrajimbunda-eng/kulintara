import { clsx, type ClassValue } from 'clsx';
import { twMerge } from 'tailwind-merge';

export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

export function peso(v: number | string): string {
    return new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(+v);
}
