import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';

export type PageLink = { url: string | null; label: string; active: boolean };

const text = (label: string) =>
    label.replace('&laquo;', '«').replace('&raquo;', '»');

export function Pagination({ links }: { links: PageLink[] }) {
    if (links.length <= 3) {
        return null;
    }

    return (
        <nav className="flex flex-wrap gap-2" aria-label="Pages">
            {links.map((link, index) =>
                link.url ? (
                    <Button
                        key={index}
                        size="sm"
                        variant={link.active ? 'default' : 'outline'}
                        asChild
                    >
                        <Link href={link.url}>{text(link.label)}</Link>
                    </Button>
                ) : (
                    <Button key={index} size="sm" variant="outline" disabled>
                        {text(link.label)}
                    </Button>
                ),
            )}
        </nav>
    );
}
