import { Head, useForm } from '@inertiajs/react';
import { Sparkles } from 'lucide-react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import { ContributionEvidence } from '@/components/contribution-evidence';
import InputError from '@/components/input-error';
import { PageContainer } from '@/components/page-container';
import { PageHeading } from '@/components/page-heading';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { create, store, team } from '@/routes/recognitions';
import type {
    CultureValue,
    Option,
    Person,
    Trigger,
    Visibility,
} from '@/types';

type Props = {
    people: Person[];
    values: CultureValue[];
    visibilities: Option<Visibility>[];
    recipientId: number | null;
    trigger: Trigger | null;
};

type RecognitionForm = {
    recipient_id: string;
    title: string;
    message: string;
    values: number[];
    visibility: Visibility;
    trigger_id: number | null;
};

const DRAFT_KEY = 'notado-draft';
const MESSAGE_MAX = 2000;

function readDraft(): Partial<RecognitionForm> | null {
    try {
        const raw = localStorage.getItem(DRAFT_KEY);

        return raw ? (JSON.parse(raw) as Partial<RecognitionForm>) : null;
    } catch {
        return null;
    }
}

function forgetDraft(): void {
    try {
        localStorage.removeItem(DRAFT_KEY);
    } catch {
        // Storage may be unavailable (private mode); nothing to forget.
    }
}

export default function Create({
    people,
    values,
    visibilities,
    recipientId,
    trigger,
}: Props) {
    // Restore a saved draft only when the page wasn't opened for someone specific.
    const [draft] = useState(() =>
        recipientId === null && trigger === null ? readDraft() : null,
    );
    const form = useForm<RecognitionForm>({
        recipient_id: String(recipientId ?? people[0]?.id ?? ''),
        title: '',
        message: '',
        values: [],
        visibility: 'team',
        ...draft,
        trigger_id: trigger?.id ?? null,
    });

    useEffect(() => {
        if (draft) {
            toast.info('Rascunho restaurado.');
        }
    }, [draft]);

    const activeTrigger =
        trigger && form.data.trigger_id === trigger.id ? trigger : null;

    const changeRecipient = (value: string) => {
        form.setData((data) => ({
            ...data,
            recipient_id: value,
            trigger_id:
                trigger && String(trigger.person.id) === value
                    ? trigger.id
                    : null,
        }));
    };

    const saveDraft = () => {
        try {
            const { trigger_id: _trigger, ...draft } = form.data;
            localStorage.setItem(DRAFT_KEY, JSON.stringify(draft));
            toast.success('Rascunho salvo neste navegador.');
        } catch {
            toast.error('Não foi possível salvar o rascunho neste navegador.');
        }
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        form.submit(store(), { onSuccess: forgetDraft });
    };

    return (
        <>
            <Head title="Reconhecer alguém" />
            <PageContainer>
                <PageHeading
                    title="Faça alguém se sentir notado."
                    description="Conte o que aconteceu, por que fez a diferença e o que você valoriza."
                />
                <div className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_290px]">
                    <Card className="order-2 gap-6 p-6 lg:order-1">
                        <form onSubmit={submit} className="grid gap-6">
                            <div className="grid gap-2">
                                <Label htmlFor="recipient">
                                    Quem você quer reconhecer?
                                </Label>
                                <Select
                                    value={form.data.recipient_id}
                                    onValueChange={changeRecipient}
                                >
                                    <SelectTrigger
                                        id="recipient"
                                        className="h-11 w-full bg-card"
                                        aria-invalid={
                                            !!form.errors.recipient_id
                                        }
                                    >
                                        <SelectValue placeholder="Escolha uma pessoa" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {people.map((person) => (
                                            <SelectItem
                                                key={person.id}
                                                value={String(person.id)}
                                            >
                                                {person.name}
                                                {person.job_title &&
                                                    ` · ${person.job_title}`}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError
                                    message={form.errors.recipient_id}
                                />
                            </div>

                            {activeTrigger ? (
                                <ContributionEvidence
                                    contributions={activeTrigger.contributions}
                                    reason={activeTrigger.reason}
                                />
                            ) : (
                                <p className="-mt-2 text-sm text-muted-foreground">
                                    Escolha uma contribuição concreta. A
                                    mensagem será escrita por você.
                                </p>
                            )}
                            <InputError message={form.errors.trigger_id} />

                            <div className="grid gap-2">
                                <Label htmlFor="title">
                                    Título do reconhecimento{' '}
                                    <span className="font-normal text-muted-foreground">
                                        (opcional)
                                    </span>
                                </Label>
                                <Input
                                    id="title"
                                    className="h-11 bg-card"
                                    maxLength={100}
                                    placeholder="Ex.: Uma parceria que fez a diferença"
                                    value={form.data.title}
                                    onChange={(event) =>
                                        form.setData(
                                            'title',
                                            event.target.value,
                                        )
                                    }
                                />
                                <InputError message={form.errors.title} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="message">
                                    O que essa pessoa fez de especial?
                                </Label>
                                <Textarea
                                    id="message"
                                    required
                                    minLength={10}
                                    maxLength={MESSAGE_MAX}
                                    className="min-h-48 bg-card leading-relaxed"
                                    placeholder="Descreva uma atitude concreta e o impacto que ela teve…"
                                    aria-describedby="message-hint"
                                    aria-invalid={!!form.errors.message}
                                    value={form.data.message}
                                    onChange={(event) =>
                                        form.setData(
                                            'message',
                                            event.target.value,
                                        )
                                    }
                                />
                                <div
                                    id="message-hint"
                                    className="flex justify-between gap-4 text-xs text-muted-foreground"
                                >
                                    <span>
                                        Seja específico, sincero e escreva com a
                                        sua voz.
                                    </span>
                                    <span>
                                        {form.data.message.length}/{MESSAGE_MAX}
                                    </span>
                                </div>
                                <InputError message={form.errors.message} />
                            </div>

                            <fieldset className="grid gap-3">
                                <legend className="mb-3 text-sm font-medium">
                                    Quais valores aparecem nessa atitude?
                                </legend>
                                <ToggleGroup
                                    type="multiple"
                                    variant="outline"
                                    className="flex-wrap justify-start gap-2"
                                    value={form.data.values.map(String)}
                                    onValueChange={(selected) =>
                                        form.setData(
                                            'values',
                                            selected.map(Number),
                                        )
                                    }
                                >
                                    {values.map((value) => (
                                        <ToggleGroupItem
                                            key={value.id}
                                            value={String(value.id)}
                                            className="h-10 rounded-md! px-3.5 data-[state=on]:border-brand-ink data-[state=on]:bg-value data-[state=on]:text-value-foreground data-[variant=outline]:border-l"
                                        >
                                            ✦ {value.name}
                                        </ToggleGroupItem>
                                    ))}
                                </ToggleGroup>
                                <InputError message={form.errors.values} />
                            </fieldset>

                            <div className="grid gap-2">
                                <Label htmlFor="visibility">
                                    Quem pode ver?
                                </Label>
                                <Select
                                    value={form.data.visibility}
                                    onValueChange={(value) =>
                                        form.setData(
                                            'visibility',
                                            value as Visibility,
                                        )
                                    }
                                >
                                    <SelectTrigger
                                        id="visibility"
                                        className="h-11 w-full bg-card"
                                    >
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {visibilities.map((option) => (
                                            <SelectItem
                                                key={option.value}
                                                value={option.value}
                                            >
                                                {option.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError message={form.errors.visibility} />
                            </div>

                            <div className="flex flex-col-reverse justify-end gap-3 sm:flex-row">
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="lg"
                                    onClick={saveDraft}
                                >
                                    Salvar rascunho
                                </Button>
                                <Button
                                    type="submit"
                                    size="lg"
                                    className="font-bold"
                                    disabled={form.processing}
                                >
                                    Publicar reconhecimento →
                                </Button>
                            </div>
                        </form>
                    </Card>

                    <aside className="order-1 h-fit rounded-xl bg-cream p-6 lg:order-2">
                        <Sparkles
                            className="size-8 text-brand-ink"
                            aria-hidden
                        />
                        <h2 className="mt-4 text-lg font-bold">
                            Um reconhecimento que fica.
                        </h2>
                        <p className="mt-2 text-sm leading-relaxed text-muted-foreground">
                            Mais do que um elogio, mostre à pessoa que a
                            contribuição dela foi percebida.
                        </p>
                        <ol className="mt-4 list-decimal space-y-3 pl-5 text-sm leading-relaxed">
                            <li>
                                <b>Conte a situação</b>
                                <br />
                                Quando e onde aconteceu?
                            </li>
                            <li>
                                <b>Nomeie a atitude</b>
                                <br />O que a pessoa fez?
                            </li>
                            <li>
                                <b>Mostre o impacto</b>
                                <br />
                                Como isso ajudou você ou o time?
                            </li>
                        </ol>
                        <p className="mt-4 text-xs text-muted-foreground">
                            Os fatos dão contexto. Escolha o valor e escreva o
                            reconhecimento com a sua voz.
                        </p>
                    </aside>
                </div>
            </PageContainer>
        </>
    );
}

Create.layout = {
    breadcrumbs: [
        { title: 'Reconhecimentos', href: team() },
        { title: 'Novo reconhecimento', href: create() },
    ],
};
