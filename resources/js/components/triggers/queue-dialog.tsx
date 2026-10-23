import { PersonAvatar } from '@/components/person-avatar';
import { PriorityBadge } from '@/components/priority-badge';
import {
    Command,
    CommandEmpty,
    CommandInput,
    CommandItem,
    CommandList,
} from '@/components/ui/command';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { QueueEntry } from '@/types';

export function QueueDialog({
    open,
    queue,
    onOpenChange,
    onSelect,
}: {
    open: boolean;
    queue: QueueEntry[];
    onOpenChange: (open: boolean) => void;
    onSelect: (entry: QueueEntry) => void;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle>Todos na fila</DialogTitle>
                    <DialogDescription>
                        {queue.length}{' '}
                        {queue.length === 1 ? 'pessoa' : 'pessoas'} com
                        contribuições para reconhecer
                    </DialogDescription>
                </DialogHeader>
                <Command
                    className="rounded-lg border"
                    filter={(value, search) =>
                        normalize(value).includes(normalize(search)) ? 1 : 0
                    }
                >
                    <CommandInput placeholder="Digite o nome…" />
                    <CommandList className="max-h-96">
                        <CommandEmpty>
                            Nenhum colaborador encontrado.
                        </CommandEmpty>
                        {queue.map((entry) => (
                            <CommandItem
                                key={entry.person.id}
                                value={entry.person.name}
                                onSelect={() => onSelect(entry)}
                                className="gap-3 py-2.5"
                            >
                                <PersonAvatar
                                    person={entry.person}
                                    className="size-9"
                                />
                                <div className="min-w-0 flex-1">
                                    <div className="truncate font-bold">
                                        {entry.person.name}
                                    </div>
                                    <div className="truncate text-xs text-muted-foreground">
                                        {entry.triggers[0].title}
                                    </div>
                                </div>
                                {entry.deferred ? (
                                    <span className="text-xs text-muted-foreground">
                                        Adiado
                                    </span>
                                ) : (
                                    <PriorityBadge
                                        occasion={
                                            entry.triggers[0].date_sensitive
                                        }
                                    >
                                        {entry.triggers[0].tag}
                                    </PriorityBadge>
                                )}
                            </CommandItem>
                        ))}
                    </CommandList>
                </Command>
            </DialogContent>
        </Dialog>
    );
}

function normalize(text: string): string {
    return text
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .toLowerCase();
}
