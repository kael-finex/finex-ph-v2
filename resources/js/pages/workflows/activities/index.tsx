import { Head, Link, router, useForm } from '@inertiajs/react';
import { Calendar as CalendarIcon, Clock, MapPin, Plus, User as UserIcon } from 'lucide-react';
import { useMemo, useState } from 'react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type CalendarViewMode = 'month' | 'week' | 'day' | 'agenda';

export default function ActivitiesIndex({
    activities,
    scope,
    timezone = 'Asia/Manila',
    todayManila,
    investigations = [],
    todayAppointments = [],
    upcomingAppointments = [],
    investigators = [],
    opportunitiesForScheduling = [],
    canScheduleInvestigations = false,
    filters = { investigator_id: '', appointment_status: '' },
}: any) {
    const [calendarView, setCalendarView] = useState<CalendarViewMode>('agenda');
    const [scheduleOpen, setScheduleOpen] = useState(false);
    const [rescheduleTarget, setRescheduleTarget] = useState<any | null>(null);
    const [cancelTarget, setCancelTarget] = useState<any | null>(null);
    const [cancelReason, setCancelReason] = useState('');

    const scheduleForm = useForm({
        opportunity_id: opportunitiesForScheduling[0]?.id ? String(opportunitiesForScheduling[0].id) : '',
        assigned_investigator_id: investigators[0]?.id ? String(investigators[0].id) : '',
        scheduled_date: todayManila || new Date().toISOString().slice(0, 10),
        start_time: '09:00',
        end_time: '10:00',
        visit_type: 'business',
        investigation_type: 'external',
        location: '',
        notes: '',
    });

    const rescheduleForm = useForm({
        scheduled_date: todayManila || new Date().toISOString().slice(0, 10),
        start_time: '10:00',
        end_time: '11:00',
        location: '',
        notes: '',
    });

    const formatLocalYmd = (dt: Date): string => {
        const y = dt.getFullYear();
        const m = String(dt.getMonth() + 1).padStart(2, '0');
        const d = String(dt.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    };

    const parseYmdLocal = (ymd: string): Date => {
        const [y, m, d] = ymd.split('-').map(Number);
        return new Date(y, (m || 1) - 1, d || 1);
    };

    const selectedDay = todayManila || formatLocalYmd(new Date());

    const monthDays = useMemo(() => {
        const base = parseYmdLocal(selectedDay);
        const year = base.getFullYear();
        const month = base.getMonth();
        const daysInMonth = new Date(year, month + 1, 0).getDate();
        return Array.from({ length: daysInMonth }, (_, i) => {
            const d = String(i + 1).padStart(2, '0');
            const m = String(month + 1).padStart(2, '0');
            return `${year}-${m}-${d}`;
        });
    }, [selectedDay]);

    const weekDays = useMemo(() => {
        const base = parseYmdLocal(selectedDay);
        const dayOfWeek = base.getDay();
        return Array.from({ length: 7 }, (_, i) => {
            const dt = new Date(base.getFullYear(), base.getMonth(), base.getDate() - dayOfWeek + i);
            return formatLocalYmd(dt);
        });
    }, [selectedDay]);

    const appointmentsByDate = useMemo(() => {
        const map = new Map<string, any[]>();
        for (const inv of investigations as any[]) {
            const key = String(inv.scheduled_date ?? '').slice(0, 10);
            if (!key) continue;
            const arr = map.get(key) ?? [];
            arr.push(inv);
            map.set(key, arr);
        }
        return map;
    }, [investigations]);

    return (
        <PageContainer width="full" className="space-y-4 p-6">
            <Head title="Investigation Calendar & Activities" />

            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div className="flex items-center gap-2">
                        <CalendarIcon className="h-5 w-5 text-primary" />
                        <h1 className="text-2xl font-bold tracking-tight">Investigation Calendar</h1>
                        <Badge variant="outline" className="font-mono text-[11px]">{timezone}</Badge>
                    </div>
                    <p className="text-xs text-muted-foreground">
                        Schedule credit investigation appointments, manage reschedules, and track follow-ups.
                    </p>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <div className="inline-flex rounded-md border border-border bg-muted/30 p-0.5 text-xs">
                        {(['month', 'week', 'day', 'agenda'] as const).map((mode) => (
                            <button
                                key={mode}
                                type="button"
                                data-testid={`calendar-view-${mode}`}
                                onClick={() => setCalendarView(mode)}
                                className={`rounded px-2.5 py-1 font-medium capitalize transition ${
                                    calendarView === mode ? 'bg-background text-foreground shadow-xs' : 'text-muted-foreground hover:text-foreground'
                                }`}
                            >
                                {mode}
                            </button>
                        ))}
                    </div>

                    <select
                        aria-label="Filter by investigator"
                        value={filters.investigator_id ?? ''}
                        onChange={(e) =>
                            router.get('/workflows/activities', {
                                scope,
                                investigator_id: e.target.value || undefined,
                                appointment_status: filters.appointment_status || undefined,
                            }, { preserveState: true })
                        }
                        className="h-8 rounded-md border border-input bg-background px-2 text-xs"
                    >
                        <option value="">All Investigators</option>
                        {investigators.map((u: any) => (
                            <option key={u.id} value={String(u.id)}>{u.name}</option>
                        ))}
                    </select>

                    <select
                        aria-label="Filter by appointment status"
                        value={filters.appointment_status ?? ''}
                        onChange={(e) =>
                            router.get('/workflows/activities', {
                                scope,
                                investigator_id: filters.investigator_id || undefined,
                                appointment_status: e.target.value || undefined,
                            }, { preserveState: true })
                        }
                        className="h-8 rounded-md border border-input bg-background px-2 text-xs"
                    >
                        <option value="">All Statuses</option>
                        <option value="scheduled">Scheduled</option>
                        <option value="completed">Completed</option>
                        <option value="rescheduled">Rescheduled</option>
                        <option value="cancelled">Cancelled</option>
                    </select>

                    {canScheduleInvestigations && opportunitiesForScheduling.length > 0 && (
                        <Dialog open={scheduleOpen} onOpenChange={setScheduleOpen}>
                            <DialogTrigger asChild>
                                <Button size="sm" className="h-8 gap-1.5" data-testid="schedule-investigation-btn">
                                    <Plus className="h-3.5 w-3.5" /> Schedule Investigation
                                </Button>
                            </DialogTrigger>
                            <DialogContent className="max-w-lg">
                                <DialogHeader>
                                    <DialogTitle>Schedule Credit Investigation</DialogTitle>
                                    <DialogDescription>
                                        Assign an investigator and time slot ({timezone}). Moves For Schedule opportunities to Scheduled.
                                    </DialogDescription>
                                </DialogHeader>
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        scheduleForm.post(`/lending/applications/${scheduleForm.data.opportunity_id}/investigations/schedule`, {
                                            onSuccess: () => {
                                                setScheduleOpen(false);
                                                scheduleForm.reset('location', 'notes');
                                            },
                                        });
                                    }}
                                    className="grid gap-3 sm:grid-cols-2"
                                >
                                    <div className="sm:col-span-2">
                                        <Label>Opportunity</Label>
                                        <select
                                            value={scheduleForm.data.opportunity_id}
                                            onChange={(e) => scheduleForm.setData('opportunity_id', e.target.value)}
                                            className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs"
                                            required
                                        >
                                            {opportunitiesForScheduling.map((o: any) => (
                                                <option key={o.id} value={String(o.id)}>
                                                    {o.application_no} — {o.primary_client?.display_name ?? 'Client'}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                    <div className="sm:col-span-2">
                                        <Label>Assigned Investigator</Label>
                                        <select
                                            value={scheduleForm.data.assigned_investigator_id}
                                            onChange={(e) => scheduleForm.setData('assigned_investigator_id', e.target.value)}
                                            className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs"
                                            required
                                        >
                                            {investigators.map((u: any) => (
                                                <option key={u.id} value={String(u.id)}>{u.name}</option>
                                            ))}
                                        </select>
                                    </div>
                                    <div>
                                        <Label>Date ({timezone})</Label>
                                        <Input type="date" value={scheduleForm.data.scheduled_date} onChange={(e) => scheduleForm.setData('scheduled_date', e.target.value)} required />
                                    </div>
                                    <div>
                                        <Label>Visit Type</Label>
                                        <select value={scheduleForm.data.visit_type} onChange={(e) => scheduleForm.setData('visit_type', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs">
                                            <option value="business">Business Verification</option>
                                            <option value="residence">Residence Verification</option>
                                        </select>
                                    </div>
                                    <div>
                                        <Label>Start Time</Label>
                                        <Input type="time" value={scheduleForm.data.start_time} onChange={(e) => scheduleForm.setData('start_time', e.target.value)} required />
                                    </div>
                                    <div>
                                        <Label>End Time</Label>
                                        <Input type="time" value={scheduleForm.data.end_time} onChange={(e) => scheduleForm.setData('end_time', e.target.value)} required />
                                    </div>
                                    <div className="sm:col-span-2">
                                        <Label>Appointment Location</Label>
                                        <Input value={scheduleForm.data.location} onChange={(e) => scheduleForm.setData('location', e.target.value)} placeholder="Site address..." required />
                                    </div>
                                    <div className="sm:col-span-2">
                                        <Label>Notes</Label>
                                        <Input value={scheduleForm.data.notes} onChange={(e) => scheduleForm.setData('notes', e.target.value)} />
                                    </div>
                                    <div className="sm:col-span-2">
                                        <Button type="submit" className="w-full" disabled={scheduleForm.processing}>
                                            Save Appointment
                                        </Button>
                                    </div>
                                </form>
                            </DialogContent>
                        </Dialog>
                    )}
                </div>
            </div>

            <div className="grid gap-4 md:grid-cols-2">
                <Card>
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm">Today&apos;s Appointments ({todayAppointments.length})</CardTitle>
                        <CardDescription>{selectedDay} ({timezone})</CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-2 text-xs">
                        {todayAppointments.length === 0 ? (
                            <p className="text-muted-foreground">No appointments scheduled for today.</p>
                        ) : (
                            todayAppointments.map((inv: any) => (
                                <Link key={inv.id} href={`/opportunities/${inv.loan_application_id}`} className="flex items-center justify-between rounded-md border p-2.5 hover:border-primary">
                                    <div>
                                        <p className="font-semibold">{inv.loan_application?.application_no} — {inv.loan_application?.primary_client?.display_name}</p>
                                        <p className="text-muted-foreground">{inv.start_time}–{inv.end_time} • {inv.visit_type} • {inv.location}</p>
                                    </div>
                                    <Badge variant="outline">{inv.investigator?.name}</Badge>
                                </Link>
                            ))
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="pb-2">
                        <CardTitle className="text-sm">Upcoming Appointments ({upcomingAppointments.length})</CardTitle>
                        <CardDescription>Next scheduled field &amp; residence visits</CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-2 text-xs">
                        {upcomingAppointments.length === 0 ? (
                            <p className="text-muted-foreground">No upcoming scheduled appointments.</p>
                        ) : (
                            upcomingAppointments.slice(0, 5).map((inv: any) => (
                                <Link key={inv.id} href={`/opportunities/${inv.loan_application_id}`} className="flex items-center justify-between rounded-md border p-2.5 hover:border-primary">
                                    <div>
                                        <p className="font-semibold">{inv.loan_application?.application_no} — {inv.loan_application?.primary_client?.display_name}</p>
                                        <p className="text-muted-foreground">{String(inv.scheduled_date).slice(0, 10)} {inv.start_time}–{inv.end_time} • {inv.location}</p>
                                    </div>
                                    <Badge variant="outline">{inv.investigator?.name}</Badge>
                                </Link>
                            ))
                        )}
                    </CardContent>
                </Card>
            </div>

            {calendarView === 'month' && (
                <Card>
                    <CardHeader className="pb-2"><CardTitle className="text-sm">Month Grid ({selectedDay.slice(0, 7)})</CardTitle></CardHeader>
                    <CardContent className="grid grid-cols-2 gap-2 sm:grid-cols-4 md:grid-cols-7">
                        {monthDays.map((dateStr) => {
                            const dayAppts = appointmentsByDate.get(dateStr) ?? [];
                            return (
                                <div key={dateStr} className={`min-h-24 rounded-md border p-2 text-xs ${dateStr === selectedDay ? 'border-primary bg-primary/5' : ''}`}>
                                    <p className="mb-1 font-mono text-[11px] font-semibold">{dateStr.slice(8)}</p>
                                    <div className="space-y-1">
                                        {dayAppts.map((inv: any) => (
                                            <Link key={inv.id} href={`/opportunities/${inv.loan_application_id}`} className="block truncate rounded bg-primary/15 px-1.5 py-0.5 text-[10px] font-medium text-primary hover:underline">
                                                {inv.start_time} {inv.loan_application?.application_no}
                                            </Link>
                                        ))}
                                    </div>
                                </div>
                            );
                        })}
                    </CardContent>
                </Card>
            )}

            {calendarView === 'week' && (
                <Card>
                    <CardHeader className="pb-2"><CardTitle className="text-sm">Week View</CardTitle></CardHeader>
                    <CardContent className="grid gap-2 md:grid-cols-7">
                        {weekDays.map((dateStr) => {
                            const dayAppts = appointmentsByDate.get(dateStr) ?? [];
                            return (
                                <div key={dateStr} className={`min-h-36 rounded-md border p-2 text-xs ${dateStr === selectedDay ? 'border-primary bg-primary/5' : ''}`}>
                                    <p className="mb-2 font-mono text-[11px] font-semibold">{dateStr}</p>
                                    <div className="space-y-1.5">
                                        {dayAppts.map((inv: any) => (
                                            <Link key={inv.id} href={`/opportunities/${inv.loan_application_id}`} className="block rounded border bg-card p-1.5 text-[11px] hover:border-primary">
                                                <p className="font-semibold">{inv.start_time}–{inv.end_time}</p>
                                                <p className="truncate">{inv.loan_application?.application_no}</p>
                                                <p className="truncate text-muted-foreground">{inv.investigator?.name}</p>
                                            </Link>
                                        ))}
                                    </div>
                                </div>
                            );
                        })}
                    </CardContent>
                </Card>
            )}

            {calendarView === 'day' && (
                <Card>
                    <CardHeader className="pb-2"><CardTitle className="text-sm">Day Schedule ({selectedDay})</CardTitle></CardHeader>
                    <CardContent className="space-y-2 text-xs">
                        {(appointmentsByDate.get(selectedDay) ?? []).length === 0 ? (
                            <p className="text-muted-foreground">No appointments on {selectedDay}.</p>
                        ) : (
                            (appointmentsByDate.get(selectedDay) ?? []).map((inv: any) => (
                                <Link key={inv.id} href={`/opportunities/${inv.loan_application_id}`} className="flex items-center justify-between rounded-md border p-3 hover:border-primary">
                                    <div>
                                        <p className="font-semibold">{inv.start_time}–{inv.end_time} • {inv.loan_application?.application_no} ({inv.visit_type})</p>
                                        <p className="text-muted-foreground">{inv.location}</p>
                                    </div>
                                    <Badge>{inv.appointment_status}</Badge>
                                </Link>
                            ))
                        )}
                    </CardContent>
                </Card>
            )}

            {calendarView === 'agenda' && (
                <Card>
                    <CardHeader><CardTitle className="text-base">Investigation Appointments ({investigations.length})</CardTitle></CardHeader>
                    <CardContent className="space-y-2 text-xs">
                        {investigations.length === 0 ? (
                            <p className="text-muted-foreground">No investigation appointments scheduled yet.</p>
                        ) : (
                            investigations.map((inv: any) => (
                                <div key={inv.id} className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3">
                                    <div className="space-y-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <Link href={`/opportunities/${inv.loan_application_id}`} className="font-mono font-semibold text-primary hover:underline">
                                                {inv.loan_application?.application_no}
                                            </Link>
                                            <span className="font-medium">{inv.loan_application?.primary_client?.display_name}</span>
                                            <Badge variant="outline" className="capitalize">{inv.visit_type}</Badge>
                                            <Badge variant={inv.appointment_status === 'completed' ? 'default' : 'secondary'} className="capitalize">
                                                {inv.appointment_status}
                                            </Badge>
                                        </div>
                                        <div className="flex flex-wrap items-center gap-3 text-muted-foreground">
                                            <span className="inline-flex items-center gap-1"><Clock className="h-3 w-3" /> {String(inv.scheduled_date).slice(0, 10)} {inv.start_time}–{inv.end_time}</span>
                                            <span className="inline-flex items-center gap-1"><MapPin className="h-3 w-3" /> {inv.location}</span>
                                            <span className="inline-flex items-center gap-1"><UserIcon className="h-3 w-3" /> {inv.investigator?.name}</span>
                                        </div>
                                    </div>

                                    {canScheduleInvestigations && inv.appointment_status === 'scheduled' && (
                                        <div className="flex flex-wrap items-center gap-1.5">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                className="h-7 text-xs"
                                                onClick={() => router.post(`/lending/investigations/${inv.id}/complete`, { findings: 'Completed via calendar' })}
                                            >
                                                Complete
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                className="h-7 text-xs"
                                                onClick={() => {
                                                    setRescheduleTarget(inv);
                                                    rescheduleForm.setData({
                                                        scheduled_date: String(inv.scheduled_date).slice(0, 10),
                                                        start_time: inv.start_time || '10:00',
                                                        end_time: inv.end_time || '11:00',
                                                        location: inv.location || '',
                                                        notes: inv.notes || '',
                                                    });
                                                }}
                                            >
                                                Reschedule
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                className="h-7 text-xs text-destructive"
                                                onClick={() => {
                                                    setCancelTarget(inv);
                                                    setCancelReason('');
                                                }}
                                            >
                                                Cancel
                                            </Button>
                                        </div>
                                    )}
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            )}

            <Card>
                <CardHeader className="flex flex-row items-center justify-between pb-2">
                    <CardTitle className="text-base">Follow-Up Activities ({activities.data.length})</CardTitle>
                    <div className="flex gap-1.5">
                        {['my', 'all', 'overdue'].map((s) => (
                            <Button key={s} size="sm" variant={scope === s ? 'default' : 'outline'} className="h-7 text-xs capitalize" onClick={() => router.get('/workflows/activities', { scope: s })}>
                                {s}
                            </Button>
                        ))}
                    </div>
                </CardHeader>
                <CardContent>
                    <table className="w-full text-left text-sm">
                        <thead><tr className="border-b text-muted-foreground"><th className="py-2">Date</th><th>Type</th><th>Summary</th><th>Assignee</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            {activities.data.map((a: any) => (
                                <tr key={a.id} className="border-b last:border-0">
                                    <td className="py-2 text-xs">{a.scheduled_date}</td>
                                    <td><Badge variant="outline">{a.activity_type}</Badge></td>
                                    <td className="font-medium">{a.summary}</td>
                                    <td>{a.assignee?.name ?? '—'}</td>
                                    <td><Badge variant={a.status === 'done' ? 'default' : 'secondary'}>{a.status}</Badge></td>
                                    <td className="text-right">
                                        {a.status === 'planned' && (
                                            <Button size="sm" variant="outline" onClick={() => router.post(`/workflows/activities/${a.id}/complete`)}>Complete</Button>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </CardContent>
            </Card>

            <Dialog open={!!rescheduleTarget} onOpenChange={(o) => !o && setRescheduleTarget(null)}>
                <DialogContent>
                    <DialogHeader><DialogTitle>Reschedule Investigation</DialogTitle></DialogHeader>
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            if (!rescheduleTarget) return;
                            rescheduleForm.post(`/lending/investigations/${rescheduleTarget.id}/reschedule`, {
                                onSuccess: () => setRescheduleTarget(null),
                            });
                        }}
                        className="grid gap-3 sm:grid-cols-2"
                    >
                        <div className="sm:col-span-2"><Label>New Date</Label><Input type="date" value={rescheduleForm.data.scheduled_date} onChange={(e) => rescheduleForm.setData('scheduled_date', e.target.value)} required /></div>
                        <div><Label>Start Time</Label><Input type="time" value={rescheduleForm.data.start_time} onChange={(e) => rescheduleForm.setData('start_time', e.target.value)} required /></div>
                        <div><Label>End Time</Label><Input type="time" value={rescheduleForm.data.end_time} onChange={(e) => rescheduleForm.setData('end_time', e.target.value)} required /></div>
                        <div className="sm:col-span-2"><Label>Location</Label><Input value={rescheduleForm.data.location} onChange={(e) => rescheduleForm.setData('location', e.target.value)} required /></div>
                        <Button type="submit" className="sm:col-span-2" disabled={rescheduleForm.processing}>Confirm Reschedule</Button>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog open={!!cancelTarget} onOpenChange={(o) => !o && setCancelTarget(null)}>
                <DialogContent>
                    <DialogHeader><DialogTitle>Cancel Investigation Appointment</DialogTitle></DialogHeader>
                    <div className="space-y-3">
                        <Input value={cancelReason} onChange={(e) => setCancelReason(e.target.value)} placeholder="Cancellation reason..." required />
                        <Button
                            variant="destructive"
                            className="w-full"
                            onClick={() => {
                                if (!cancelTarget) return;
                                router.post(`/lending/investigations/${cancelTarget.id}/cancel`, { cancellation_reason: cancelReason }, { onSuccess: () => setCancelTarget(null) });
                            }}
                        >
                            Confirm Cancellation
                        </Button>
                    </div>
                </DialogContent>
            </Dialog>
        </PageContainer>
    );
}
