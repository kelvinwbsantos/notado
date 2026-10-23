import { useHttp } from '@inertiajs/react';
import { Heart } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { destroy, store } from '@/routes/recognitions/celebrations';
import type { Recognition } from '@/types';

type CelebrationState = {
    celebrated: boolean;
    celebrations_count: number;
};

export function CelebrateButton({ recognition }: { recognition: Recognition }) {
    const [state, setState] = useState<CelebrationState>({
        celebrated: recognition.celebrated,
        celebrations_count: recognition.celebrations_count,
    });
    const http = useHttp<Record<string, never>, CelebrationState>(
        'post',
        store.url(recognition.id),
        {},
    );

    if (!recognition.can_celebrate) {
        return (
            <span className="inline-flex items-center gap-1.5">
                <Heart className="size-4" aria-hidden />
                {state.celebrations_count}{' '}
                {state.celebrations_count === 1 ? 'celebração' : 'celebrações'}
            </span>
        );
    }

    const toggle = () => {
        const previous = state;
        const celebrated = !previous.celebrated;

        setState({
            celebrated,
            celebrations_count:
                previous.celebrations_count + (celebrated ? 1 : -1),
        });

        const request = celebrated
            ? http.post(store.url(recognition.id))
            : http.delete(destroy.url(recognition.id));

        request.then(setState).catch(() => {
            setState(previous);
            toast.error('Não foi possível registrar a celebração.');
        });
    };

    return (
        <Button
            variant="ghost"
            size="sm"
            aria-pressed={state.celebrated}
            disabled={http.processing}
            onClick={toggle}
            className={cn(
                '-ml-3 text-muted-foreground',
                state.celebrated && 'font-bold text-brand-ink',
            )}
        >
            <Heart className={cn(state.celebrated && 'fill-current')} />
            Celebrar · {state.celebrations_count}
        </Button>
    );
}
