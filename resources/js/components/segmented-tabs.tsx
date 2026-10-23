import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';

export function SegmentedTabs<T extends string>({
    value,
    options,
    onChange,
    label,
}: {
    value: T;
    options: { value: T; label: string }[];
    onChange: (value: T) => void;
    label: string;
}) {
    return (
        <Tabs value={value} onValueChange={(next) => onChange(next as T)}>
            <TabsList aria-label={label} className="h-10 bg-transparent p-0">
                {options.map((option) => (
                    <TabsTrigger
                        key={option.value}
                        value={option.value}
                        className="h-10 px-3.5 text-muted-foreground data-[state=active]:bg-foreground data-[state=active]:text-background data-[state=active]:shadow-none dark:data-[state=active]:border-transparent dark:data-[state=active]:bg-primary dark:data-[state=active]:text-primary-foreground"
                    >
                        {option.label}
                    </TabsTrigger>
                ))}
            </TabsList>
        </Tabs>
    );
}
