import type { LucideIcon } from 'lucide-react';
import { Check, Monitor, Moon, Sun } from 'lucide-react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { Appearance } from '@/hooks/use-appearance';
import { useAppearance } from '@/hooks/use-appearance';
import { cn } from '@/lib/utils';

interface AppearanceOption {
    value: Appearance;
    label: string;
    icon: LucideIcon;
}

const appearanceOptions: AppearanceOption[] = [
    { value: 'light', label: 'Terang', icon: Sun },
    { value: 'dark', label: 'Gelap', icon: Moon },
    { value: 'system', label: 'Sistem', icon: Monitor },
];

export default function AppearanceToggleDropdown({
    className,
}: {
    className?: string;
}) {
    const { appearance, resolvedAppearance, updateAppearance } =
        useAppearance();

    const ActiveIcon = resolvedAppearance === 'dark' ? Moon : Sun;

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <button
                    type="button"
                    aria-label="Ubah tema tampilan"
                    title="Ubah tema tampilan"
                    className={cn(
                        'inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-slate-200/80 text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500/50 dark:border-slate-800 dark:text-slate-300 dark:hover:bg-slate-900 dark:hover:text-white',
                        className,
                    )}
                >
                    <ActiveIcon className="h-4 w-4" />
                </button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-36 rounded-xl p-1">
                {appearanceOptions.map(({ value, label, icon: Icon }) => {
                    const isSelected = appearance === value;

                    return (
                        <DropdownMenuItem
                            key={value}
                            onClick={() => updateAppearance(value)}
                            className="flex cursor-pointer items-center justify-between rounded-lg px-2.5 py-2 text-xs font-medium"
                        >
                            <span className="flex items-center gap-2">
                                <Icon className="h-3.5 w-3.5" />
                                {label}
                            </span>
                            {isSelected && (
                                <Check className="h-3.5 w-3.5 text-blue-600 dark:text-blue-400" />
                            )}
                        </DropdownMenuItem>
                    );
                })}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
