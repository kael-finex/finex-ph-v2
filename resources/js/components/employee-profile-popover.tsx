import { useState } from 'react';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';

type EmployeeSummary = {
    id: number;
    name: string;
    avatar?: string | null;
};

type EmployeeDetails = EmployeeSummary & {
    email?: string | null;
    employee_code?: string | null;
    display_title?: string | null;
    department?: string | null;
    position?: string | null;
    roles?: string[];
};

function initials(name: string): string {
    return name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase() ?? '')
        .join('');
}

export function EmployeeProfilePopover({
    employee,
    className,
}: {
    employee: EmployeeSummary;
    className?: string;
}) {
    const [open, setOpen] = useState(false);
    const [loading, setLoading] = useState(false);
    const [details, setDetails] = useState<EmployeeDetails | null>(null);

    const loadDetails = async () => {
        if (details || loading) return;
        setLoading(true);
        try {
            const response = await fetch(`/directory/employees/${employee.id}`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (response.ok) {
                const payload = await response.json();
                setDetails(payload.employee);
            }
        } finally {
            setLoading(false);
        }
    };

    return (
        <span className={cn('relative inline-flex', className)}>
            <button
                type="button"
                className="inline-flex items-center gap-1.5 rounded-md text-left hover:bg-muted/70 focus:outline-none focus:ring-2 focus:ring-ring"
                aria-expanded={open}
                aria-label={`Open profile for ${employee.name}`}
                onClick={() => {
                    const next = !open;
                    setOpen(next);
                    if (next) void loadDetails();
                }}
            >
                <Avatar className="h-6 w-6">
                    {employee.avatar && <AvatarImage src={employee.avatar} alt="" />}
                    <AvatarFallback className="text-[10px]">{initials(employee.name)}</AvatarFallback>
                </Avatar>
                <span className="max-w-40 truncate">{employee.name}</span>
            </button>

            {open && (
                <div className="absolute right-0 top-8 z-50 w-64 rounded-lg border bg-popover p-3 text-popover-foreground shadow-lg">
                    {loading && <p className="text-xs text-muted-foreground">Loading profile…</p>}
                    {!loading && details && (
                        <div className="space-y-2">
                            <div className="flex items-center gap-2">
                                <Avatar className="h-10 w-10">
                                    {details.avatar && <AvatarImage src={details.avatar} alt="" />}
                                    <AvatarFallback>{initials(details.name)}</AvatarFallback>
                                </Avatar>
                                <div className="min-w-0">
                                    <p className="truncate text-sm font-semibold">{details.name}</p>
                                    <p className="truncate text-xs text-muted-foreground">
                                        {details.display_title ?? details.position ?? 'Employee'}
                                    </p>
                                </div>
                            </div>
                            <dl className="space-y-1 text-xs">
                                {details.department && <div className="flex justify-between gap-2"><dt className="text-muted-foreground">Department</dt><dd className="text-right">{details.department}</dd></div>}
                                {details.employee_code && <div className="flex justify-between gap-2"><dt className="text-muted-foreground">Employee ID</dt><dd className="text-right font-mono">{details.employee_code}</dd></div>}
                                {details.email && <div className="flex justify-between gap-2"><dt className="text-muted-foreground">Email</dt><dd className="max-w-36 truncate text-right">{details.email}</dd></div>}
                            </dl>
                            <div className="flex flex-wrap gap-1">
                                {(details.roles ?? []).map((role) => <Badge key={role} variant="outline" className="text-[10px]">{role}</Badge>)}
                            </div>
                        </div>
                    )}
                    {!loading && !details && <p className="text-xs text-muted-foreground">Profile unavailable.</p>}
                </div>
            )}
        </span>
    );
}
