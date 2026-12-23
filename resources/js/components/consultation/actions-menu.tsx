import { Link } from '@inertiajs/react';
import { ChevronDown } from 'lucide-react';
import VisitSummaryController from '@/actions/App/Http/Controllers/VisitSummaryController';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

export function ActionsMenu({
    visitId,
    canOrderTests,
    canPrescribe,
}: {
    visitId: string;
    canOrderTests: boolean;
    canPrescribe: boolean;
}) {
    const jumpTo = (id: string) =>
        document.getElementById(id)?.scrollIntoView({ behavior: 'smooth' });

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button>
                    Actions <ChevronDown />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                <DropdownMenuItem asChild>
                    <Link href={VisitSummaryController.show(visitId)}>
                        Visit summary
                    </Link>
                </DropdownMenuItem>
                <DropdownMenuItem
                    disabled={!canOrderTests}
                    onSelect={() => jumpTo('lab-request')}
                >
                    Lab request
                    {!canOrderTests && ' (finish consultation first)'}
                </DropdownMenuItem>
                <DropdownMenuItem
                    disabled={!canPrescribe}
                    onSelect={() => jumpTo('prescription')}
                >
                    Prescription
                    {!canPrescribe && ' (finish consultation first)'}
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
