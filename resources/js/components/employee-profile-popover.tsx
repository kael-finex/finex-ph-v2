import { useEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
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
        .replace(/\s*\([^)]*\)\s*$/, '')
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase() ?? '')
        .join('');
}

export function EmployeeProfilePopover({
    employee,
    className,
    avatarOnly = false,
}: {
    employee: EmployeeSummary;
    className?: string;
    avatarOnly?: boolean;
}) {
    const [open, setOpen] = useState(false);
    const [loading, setLoading] = useState(false);
    const [details, setDetails] = useState<EmployeeDetails | null>(null);
    const buttonRef = useRef<HTMLButtonElement>(null);
    const rootRef = useRef<HTMLSpanElement>(null);
    const popoverRef = useRef<HTMLDivElement>(null);
    const [popoverPosition, setPopoverPosition] = useState<{ top: number; left: number } | null>(null);

    useEffect(() => {
        if (!open) return;

        const closeOnOutsidePointer = (event: PointerEvent) => {
            const target = event.target as Node | null;
            if (target && (rootRef.current?.contains(target) || popoverRef.current?.contains(target))) return;
            setOpen(false);
        };
        const closeOnEscape = (event: KeyboardEvent) => {
            if (event.key === 'Escape') setOpen(false);
        };

        document.addEventListener('pointerdown', closeOnOutsidePointer);
        document.addEventListener('keydown', closeOnEscape);
        return () => {
            document.removeEventListener('pointerdown', closeOnOutsidePointer);
            document.removeEventListener('keydown', closeOnEscape);
        };
    }, [open]);

    useEffect(() => {
        if (!open) return;
        const reposition = () => {
            const rect = buttonRef.current?.getBoundingClientRect();
            if (!rect) return;
            const width = 256;
            const gap = 8;
            const left = Math.min(Math.max(gap, rect.right - width), window.innerWidth - width - gap);
            const top = rect.bottom + gap + 240 > window.innerHeight && rect.top > 248
                ? rect.top - 248
                : rect.bottom + gap;
            setPopoverPosition({ top: Math.max(gap, top), left });
        };
        reposition();
        window.addEventListener('resize', reposition);
        window.addEventListener('scroll', reposition, true);
        return () => {
            window.removeEventListener('resize', reposition);
            window.removeEventListener('scroll', reposition, true);
        };
    }, [open]);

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
        <span ref={rootRef} className={cn('relative inline-flex', className)}>
            <button
                type="button"
                ref={buttonRef}
                className="inline-flex items-center gap-1.5 rounded-md text-left hover:bg-muted/70 focus:outline-none focus:ring-2 focus:ring-ring"
                aria-expanded={open}
                aria-label={`Open profile for ${employee.name}`}
                onPointerDown={(event) => event.stopPropagation()}
                onClick={(event) => {
                    event.stopPropagation();
                    const next = !open;
                    setOpen(next);
                    if (next) void loadDetails();
                }}
            >
                <Avatar className={avatarOnly ? 'size-9' : 'h-6 w-6'}>
                    {employee.avatar && <AvatarImage src={employee.avatar} alt="" />}
                    <AvatarFallback className="text-[10px]">{initials(employee.name)}</AvatarFallback>
                </Avatar>
                {!avatarOnly && <span className="max-w-52 truncate">{employee.name}</span>}
            </button>

            {open && popoverPosition && typeof document !== 'undefined' && createPortal(
                <div ref={popoverRef} className="fixed z-[100] w-64 rounded-lg border bg-popover p-3 text-popover-foreground shadow-xl" style={{ top: popoverPosition.top, left: popoverPosition.left }}>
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
                </div>,
                document.body,
            )}
        </span>
    );
}
