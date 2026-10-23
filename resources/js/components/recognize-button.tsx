import { Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { create } from '@/routes/recognitions';

export function RecognizeButton() {
    return (
        <Button asChild size="lg" className="font-bold">
            <Link href={create()}>
                <Plus /> Fazer um reconhecimento
            </Link>
        </Button>
    );
}
