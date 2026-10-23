import { Moon, Sun } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useAppearance } from '@/hooks/use-appearance';

export function ThemeToggle() {
    const { resolvedAppearance, updateAppearance } = useAppearance();
    const isDark = resolvedAppearance === 'dark';

    return (
        <Button
            variant="outline"
            size="sm"
            aria-pressed={isDark}
            aria-label={isDark ? 'Ativar modo claro' : 'Ativar modo escuro'}
            onClick={() => updateAppearance(isDark ? 'light' : 'dark')}
        >
            {isDark ? <Sun /> : <Moon />}
            <span className="hidden sm:inline">
                {isDark ? 'Modo claro' : 'Modo escuro'}
            </span>
        </Button>
    );
}
