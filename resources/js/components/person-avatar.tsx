import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { useInitials } from '@/hooks/use-initials';
import { cn } from '@/lib/utils';
import type { Person } from '@/types';

const tones = [
    'bg-[#e4dcce] text-[#534c3d] dark:bg-[#4a4334] dark:text-[#f1e9db]',
    'bg-[#f4dfd5] text-[#6b4a3d] dark:bg-[#4a3a33] dark:text-[#f4dfd5]',
    'bg-[#dde8dc] text-[#3f5a3d] dark:bg-[#33452f] dark:text-[#dde8dc]',
    'bg-[#e3dff2] text-[#4d4670] dark:bg-[#3d3852] dark:text-[#e3dff2]',
];

export function PersonAvatar({
    person,
    className,
}: {
    person: Pick<Person, 'id' | 'name' | 'avatar'>;
    className?: string;
}) {
    const getInitials = useInitials();

    return (
        <Avatar className={cn('size-10', className)}>
            {person.avatar && (
                <AvatarImage
                    src={person.avatar}
                    alt=""
                    className="object-cover"
                />
            )}
            <AvatarFallback
                className={cn('font-bold', tones[person.id % tones.length])}
            >
                {getInitials(person.name)}
            </AvatarFallback>
        </Avatar>
    );
}
