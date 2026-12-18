import '@fullcalendar/react/skeleton.css';
import '@fullcalendar/react/themes/breezy/theme.css';
import '@fullcalendar/react/themes/breezy/palettes/emerald.css';
import '@/../css/investigation-calendar.css';
import FullCalendar from '@fullcalendar/react';
import dayGridPlugin from '@fullcalendar/react/daygrid';
import interactionPlugin from '@fullcalendar/react/interaction';
import listPlugin from '@fullcalendar/react/list';
import breezyTheme from '@fullcalendar/react/themes/breezy';
import timeGridPlugin from '@fullcalendar/react/timegrid';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    AlertCircle,
    Calendar as CalendarIcon,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Clock,
    MapPin,
    PanelRightClose,
    PanelRightOpen,
    Plus,
    User as UserIcon,
    X,
} from 'lucide-react';
import { useMemo, useRef, useState } from 'react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type CalendarViewMode = 'month' | 'week' | 'day' | 'agenda';

const FC_VIEW_MAP: Record<CalendarViewMode, string> = {
    month: 'dayGridMonth',
    week: 'timeGridWeek',
    day: 'timeGridDay',
    agenda: 'listWeek',
};

const STATUS_COLORS: Record<string, { bg: string; border: string; text: string; label: string }> = {
    scheduled: { bg: '#0D9F80', border: '#0B856B', text: '#FFFFFF', label: 'Scheduled' },
    completed: { bg: '#2563EB', border: '#1D4ED8', text: '#FFFFFF', label: 'Completed' },
    rescheduled: { bg: '#D97706', border: '#B45309', text: '#FFFFFF', label: 'Rescheduled' },
    cancelled: { bg: '#DC2626', border: '#B91C1C', text: '#FFFFFF', label: 'Cancelled' },
};

function formatLocalYmd(dt: Date): string {
    const y = dt.getFullYear();
    const m = String(dt.getMonth() + 1).padStart(2, '0');
    const d = String(dt.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

function formatLocalHm(dt: Date): string {
    return `${String(dt.getHours()).padStart(2, '0')}:${String(dt.getMinutes()).padStart(2, '0')}`;
}

function addOneHourHm(hm: string): string {
    const [h, m] = hm.split(':').map(Number);
    const nextH = Math.min(23, (h || 9) + 1);
    return `${String(nextH).padStart(2, '0')}:${String(m || 0).padStart(2, '0')}`;
}

export default function ActivitiesIndex({
    activities,
    scope,
    timezone = 'Asia/Manila',
    todayManila,
    preferredView = 'month',
    investigations = [],
    todayAppointments = [],
    upcomingAppointments = [],
    investigators = [],
    opportunitiesForScheduling = [],
    canScheduleInvestigations = false,
    filters = { investigator_id: '', appointment_status: '', my_appointments: false },
}: any) {
    const pageProps = usePage<{ flash?: { error?: string; status?: string } }>().props;
    const calendarRef = useRef<any>(null);

    const [calendarView, setCalendarView] = useState<CalendarViewMode>(preferredView);
    const [calendarTitle, setCalendarTitle] = useState<string>('');
    const [sidePanelOpen, setSidePanelOpen] = useState<boolean>(false);
    const [scheduleOpen, setScheduleOpen] = useState(false);
    const [selectedAppointment, setSelectedAppointment] = useState<any | null>(null);
    const [rescheduleTarget, setRescheduleTarget] = useState<any | null>(null);
    const [cancelTarget, setCancelTarget] = useState<any | null>(null);
    const [completeTarget, setCompleteTarget] = useState<any | null>(null);
    const [calError, setCalError] = useState<string | null>(null);
    const [dismissedFlash, setDismissedFlash] = useState<string | null>(null);

    const activeError = calError ?? (pageProps.flash?.error && pageProps.flash.error !== dismissedFlash ? pageProps.flash.error : null);

    const defaultDay = todayManila || formatLocalYmd(new Date());

    const scheduleForm = useForm({
        opportunity_id: opportunitiesForScheduling[0]?.id ? String(opportunitiesForScheduling[0].id) : '',
        assigned_investigator_id: investigators[0]?.id ? String(investigators[0].id) : '',
        scheduled_date: defaultDay,
        start_time: '09:00',
        end_time: '10:00',
        visit_type: 'business',
        investigation_type: 'external',
        location: '',
        notes: '',
    });

    const rescheduleForm = useForm({
        assigned_investigator_id: '',
        scheduled_date: defaultDay,
        start_time: '09:00',
        end_time: '10:00',
        location: '',
        notes: '',
    });

    const cancelForm = useForm({ reason: '' });
    const completeForm = useForm<{ findings: string; bplo_barangay_verified: boolean; report_file: File | null }>({
        findings: '',
        bplo_barangay_verified: true,
        report_file: null,
    });

    const calendarEvents = useMemo(() => {
        return (investigations as any[]).map((inv) => {
            const dateStr = String(inv.scheduled_date ?? '').slice(0, 10);
            const startHm = String(inv.start_time ?? '09:00').slice(0, 5);
            const endHm = String(inv.end_time ?? '10:00').slice(0, 5);
            const status = String(inv.appointment_status ?? 'scheduled');
            const palette = STATUS_COLORS[status] ?? STATUS_COLORS.scheduled;
            const clientName = inv.loan_application?.primary_client?.display_name ?? inv.loan_application?.application_no ?? 'Investigation';

            return {
                id: String(inv.id),
                title: clientName,
                start: `${dateStr}T${startHm}:00`,
                end: `${dateStr}T${endHm}:00`,
                backgroundColor: palette.bg,
                borderColor: palette.border,
                textColor: palette.text,
                editable: canScheduleInvestigations && status === 'scheduled',
                durationEditable: canScheduleInvestigations && status === 'scheduled',
                extendedProps: {
                    inv,
                    status,
                    statusLabel: palette.label,
                    startHm,
                    endHm,
                    investigatorName: inv.investigator?.name ?? 'Unassigned',
                    visitType: inv.visit_type ?? 'business',
                    appNo: inv.loan_application?.application_no ?? '',
                },
            };
        });
    }, [investigations, canScheduleInvestigations]);

    const switchView = (mode: CalendarViewMode) => {
        setCalendarView(mode);
        calendarRef.current?.getApi().changeView(FC_VIEW_MAP[mode]);
        router.post(
            '/workflows/preferences',
            { module_key: 'investigation_calendar', default_view: mode },
            { preserveState: true, preserveScroll: true },
        );
    };

    const applyFilter = (next: Record<string, any>) => {
        router.get(
            '/workflows/activities',
            {
                scope,
                investigator_id: filters.investigator_id || undefined,
                appointment_status: filters.appointment_status || undefined,
                my_appointments: filters.my_appointments ? '1' : undefined,
                ...next,
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    const handleDateClick = (info: any) => {
        if (!canScheduleInvestigations || opportunitiesForScheduling.length === 0) return;
        const dayAttr = info.dayEl?.getAttribute?.('data-date');
        const ymd = dayAttr || (info.dateStr && !info.dateStr.includes('T')
            ? info.dateStr.slice(0, 10)
            : new Intl.DateTimeFormat('en-CA', { timeZone: timezone }).format(info.date));
        const hasTime = Boolean(info.dateStr?.includes('T')) && !info.allDay;
        const startHm = hasTime ? formatLocalHm(info.date) : '09:00';
        const endHm = hasTime ? addOneHourHm(startHm) : '10:00';

        scheduleForm.setData((prev) => ({
            ...prev,
            scheduled_date: ymd,
            start_time: startHm,
            end_time: endHm,
        }));
        setScheduleOpen(true);
    };

    const handleSelectSlot = (info: any) => {
        if (!canScheduleInvestigations || opportunitiesForScheduling.length === 0) return;
        // Only open from drag-selection in Week/Day timeGrid; Month single clicks are handled by dateClick
        if (info.allDay && calendarView === 'month') return;
        const ymd = info.startStr && !info.startStr.includes('T')
            ? info.startStr.slice(0, 10)
            : new Intl.DateTimeFormat('en-CA', { timeZone: timezone }).format(info.start);
        const hasTime = Boolean(info.startStr?.includes('T')) && !info.allDay;
        const startHm = hasTime ? formatLocalHm(info.start) : '09:00';
        const endHm = hasTime ? formatLocalHm(info.end) : '10:00';

        scheduleForm.setData((prev) => ({
            ...prev,
            scheduled_date: ymd,
            start_time: startHm,
            end_time: endHm,
        }));
        setScheduleOpen(true);
    };

    const handleEventClick = (info: any) => {
        const inv = info.event.extendedProps?.inv;
        if (inv) {
            setSelectedAppointment(inv);
        }
    };

    const handleEventMoveOrResize = (info: any) => {
        const inv = info.event.extendedProps?.inv;
        if (!inv || !info.event.start) {
            info.revert();
            return;
        }
        setCalError(null);
        const newDate = formatLocalYmd(info.event.start);
        const newStart = formatLocalHm(info.event.start);
        const newEnd = info.event.end ? formatLocalHm(info.event.end) : addOneHourHm(newStart);

        router.post(
            `/lending/investigations/${inv.id}/reschedule`,
            {
                assigned_investigator_id: String(inv.assigned_investigator_id),
                scheduled_date: newDate,
                start_time: newStart,
                end_time: newEnd,
                location: inv.location ?? '',
                notes: inv.notes ?? '',
            },
            {
                preserveScroll: true,
                preserveState: true,
                onError: (errors) => {
                    info.revert();
                    setCalError(Object.values(errors).flat().join(' ') || 'Unable to reschedule appointment.');
                },
                onSuccess: (page: any) => {
                    if (page?.props?.flash?.error) {
                        info.revert();
                        setCalError(page.props.flash.error);
                    }
                },
            },
        );
    };

    const openRescheduleModal = (inv: any) => {
        rescheduleForm.setData({
            assigned_investigator_id: String(inv.assigned_investigator_id ?? ''),
            scheduled_date: String(inv.scheduled_date ?? defaultDay).slice(0, 10),
            start_time: String(inv.start_time ?? '09:00').slice(0, 5),
            end_time: String(inv.end_time ?? '10:00').slice(0, 5),
            location: inv.location ?? '',
            notes: inv.notes ?? '',
        });
        setSelectedAppointment(null);
        setRescheduleTarget(inv);
    };

    const renderEventContent = (arg: any) => {
        const { startHm, endHm, investigatorName, visitType, status, statusLabel } = arg.event.extendedProps as any;
        const palette = STATUS_COLORS[status] ?? STATUS_COLORS.scheduled;
        const isCancelled = status === 'cancelled';
        return (
            <div
                className={`finex-cal-event w-full overflow-hidden rounded-md border leading-tight ${isCancelled ? 'opacity-80' : ''}`}
                style={{
                    backgroundColor: palette.bg,
                    borderColor: palette.border,
                    color: palette.text,
                }}
                title={`${startHm}–${endHm} • ${arg.event.title} (${visitType}) • ${investigatorName} [${statusLabel}]`}
            >
                <div className="flex items-center justify-between gap-1 truncate text-[11px] font-semibold">
                    <span className={`truncate ${isCancelled ? 'line-through' : ''}`}>
                        <span className="font-mono">{startHm}</span> {arg.event.title}
                    </span>
                    {isCancelled && (
                        <span className="shrink-0 rounded bg-black/25 px-1 text-[9px] uppercase">Cancelled</span>
                    )}
                </div>
                <div className="truncate text-[10px] opacity-90">
                    {visitType} • {investigatorName}
                </div>
            </div>
        );
    };

    return (
        <PageContainer width="full" className="flex flex-col space-y-3 px-6 pt-4 pb-3 lg:h-[calc(100dvh-4rem)] lg:overflow-hidden">
            <Head title="Investigation Calendar & Activities" />

            {activeError && (
                <div
                    role="alert"
                    data-testid="calendar-error-banner"
                    className="flex shrink-0 items-center justify-between gap-3 rounded-lg border border-destructive/40 bg-destructive/10 px-4 py-2 text-xs text-destructive"
                >
                    <span className="flex items-center gap-2 font-medium">
                        <AlertCircle className="h-4 w-4 shrink-0" />
                        {activeError}
                    </span>
                    <button
                        type="button"
                        onClick={() => {
                            setCalError(null);
                            setDismissedFlash(pageProps.flash?.error ?? null);
                        }}
                        aria-label="Dismiss calendar error"
                    >
                        <X className="h-3.5 w-3.5" />
                    </button>
                </div>
            )}

            {/* Calendar Toolbar */}
            <div className="flex shrink-0 flex-wrap items-center justify-between gap-2 rounded-xl border bg-card px-4 py-2.5">
                <div className="flex flex-wrap items-center gap-2">
                    <div className="flex items-center gap-2 pr-2">
                        <CalendarIcon className="h-4 w-4 text-primary" />
                        <h1 className="text-base font-bold tracking-tight">Investigation Calendar</h1>
                        <Badge variant="outline" className="font-mono text-[10px]">{timezone}</Badge>
                    </div>
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        className="h-7 px-2.5 text-xs"
                        onClick={() => calendarRef.current?.getApi().today()}
                        data-testid="calendar-today-btn"
                    >
                        Today
                    </Button>
                    <div className="inline-flex items-center">
                        <Button
                            type="button"
                            size="icon"
                            variant="ghost"
                            className="h-7 w-7"
                            onClick={() => calendarRef.current?.getApi().prev()}
                            aria-label="Previous period"
                            data-testid="calendar-prev-btn"
                        >
                            <ChevronLeft className="h-4 w-4" />
                        </Button>
                        <Button
                            type="button"
                            size="icon"
                            variant="ghost"
                            className="h-7 w-7"
                            onClick={() => calendarRef.current?.getApi().next()}
                            aria-label="Next period"
                            data-testid="calendar-next-btn"
                        >
                            <ChevronRight className="h-4 w-4" />
                        </Button>
                    </div>
                    <span className="text-sm font-semibold text-foreground" data-testid="calendar-period-title">
                        {calendarTitle}
                    </span>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <div className="inline-flex rounded-md border border-border bg-muted/30 p-0.5 text-xs">
                        {(['month', 'week', 'day', 'agenda'] as const).map((mode) => (
                            <button
                                key={mode}
                                type="button"
                                data-testid={`calendar-view-${mode}`}
                                onClick={() => switchView(mode)}
                                className={`rounded px-2.5 py-1 font-medium capitalize transition ${
                                    calendarView === mode ? 'bg-background text-foreground shadow-xs' : 'text-muted-foreground hover:text-foreground'
                                }`}
                            >
                                {mode}
                            </button>
                        ))}
                    </div>

                    {investigators.length > 0 && (
                        <select
                            aria-label="Filter by investigator"
                            value={filters.investigator_id ?? ''}
                            onChange={(e) => applyFilter({ investigator_id: e.target.value || undefined })}
                            className="h-7 rounded-md border border-input bg-background px-2 text-xs"
                        >
                            <option value="">All Investigators</option>
                            {investigators.map((u: any) => (
                                <option key={u.id} value={String(u.id)}>{u.name}</option>
                            ))}
                        </select>
                    )}

                    <select
                        aria-label="Filter by appointment status"
                        value={filters.appointment_status ?? ''}
                        onChange={(e) => applyFilter({ appointment_status: e.target.value || undefined })}
                        className="h-7 rounded-md border border-input bg-background px-2 text-xs"
                    >
                        <option value="">All Statuses</option>
                        <option value="scheduled">Scheduled</option>
                        <option value="completed">Completed</option>
                        <option value="rescheduled">Rescheduled</option>
                        <option value="cancelled">Cancelled</option>
                    </select>

                    <Button
                        type="button"
                        size="sm"
                        variant={filters.my_appointments ? 'secondary' : 'outline'}
                        className="h-7 px-2.5 text-xs"
                        onClick={() => applyFilter({ my_appointments: filters.my_appointments ? undefined : '1' })}
                    >
                        My Appointments
                    </Button>

                    {canScheduleInvestigations && opportunitiesForScheduling.length > 0 && (
                        <Dialog open={scheduleOpen} onOpenChange={setScheduleOpen}>
                            <DialogTrigger asChild>
                                <Button size="sm" className="h-7 gap-1 text-xs" data-testid="schedule-investigation-btn">
                                    <Plus className="h-3.5 w-3.5" /> Schedule
                                </Button>
                            </DialogTrigger>
                            <DialogContent className="max-w-lg">
                                <DialogHeader>
                                    <DialogTitle>Schedule Credit Investigation</DialogTitle>
                                    <DialogDescription>
                                        Assign an investigator and time slot ({timezone}).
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

                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        className="h-7 gap-1 px-2 text-xs"
                        onClick={() => setSidePanelOpen((v) => !v)}
                        aria-label="Toggle summary side panel"
                    >
                        {sidePanelOpen ? <PanelRightClose className="h-3.5 w-3.5" /> : <PanelRightOpen className="h-3.5 w-3.5" />}
                        <span className="hidden sm:inline">Summary ({todayAppointments.length + upcomingAppointments.length})</span>
                    </Button>
                </div>
            </div>

            {/* Status Legend */}
            <div className="flex shrink-0 flex-wrap items-center gap-3 px-1 text-[11px] text-muted-foreground">
                {Object.entries(STATUS_COLORS).map(([k, v]) => (
                    <span key={k} className="inline-flex items-center gap-1.5">
                        <span className="h-2.5 w-2.5 rounded-full" style={{ backgroundColor: v.bg }} />
                        {v.label}
                    </span>
                ))}
            </div>

            {/* Main Visual Calendar + Optional Compact Side Panel */}
            <div className="flex min-h-[34rem] flex-1 gap-4 overflow-hidden lg:min-h-0">
                <div className="finex-fc min-h-[34rem] min-w-0 flex-1 overflow-auto rounded-xl border bg-card p-3 lg:min-h-0">
                    <FullCalendar
                        ref={calendarRef}
                        plugins={[breezyTheme, dayGridPlugin, timeGridPlugin, listPlugin, interactionPlugin]}
                        initialView={FC_VIEW_MAP[calendarView]}
                        initialDate={defaultDay}
                        headerToolbar={false}
                        height="100%"
                        fixedWeekCount={false}
                        timeZone={timezone}
                        nowIndicator
                        dayMaxEvents={3}
                        selectable={canScheduleInvestigations && opportunitiesForScheduling.length > 0}
                        editable={canScheduleInvestigations}
                        events={calendarEvents}
                        eventDisplay="block"
                        eventContent={renderEventContent}
                        dateClick={handleDateClick}
                        select={handleSelectSlot}
                        eventClick={handleEventClick}
                        eventDrop={handleEventMoveOrResize}
                        eventResize={handleEventMoveOrResize}
                        datesSet={(arg: any) => setCalendarTitle(arg.view.title)}
                        slotMinTime="07:00:00"
                        slotMaxTime="20:00:00"
                    />
                </div>

                {sidePanelOpen && (
                    <aside className="flex w-80 shrink-0 flex-col gap-3 overflow-y-auto pr-1">
                        <Card>
                            <CardHeader className="pb-2">
                                <CardTitle className="flex items-center justify-between text-xs">
                                    <span>Today ({defaultDay})</span>
                                    <Badge variant="secondary">{todayAppointments.length}</Badge>
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-1.5 text-xs">
                                {todayAppointments.length === 0 ? (
                                    <p className="text-muted-foreground">No appointments today.</p>
                                ) : (
                                    todayAppointments.map((inv: any) => (
                                        <button
                                            key={inv.id}
                                            type="button"
                                            onClick={() => setSelectedAppointment(inv)}
                                            className="w-full rounded border p-2 text-left hover:bg-muted/40"
                                        >
                                            <p className="font-semibold">{inv.loan_application?.primary_client?.display_name ?? inv.loan_application?.application_no}</p>
                                            <p className="text-[11px] text-muted-foreground">{String(inv.start_time ?? '').slice(0, 5)}–{String(inv.end_time ?? '').slice(0, 5)} • {inv.investigator?.name}</p>
                                        </button>
                                    ))
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader className="pb-2">
                                <CardTitle className="flex items-center justify-between text-xs">
                                    <span>Upcoming</span>
                                    <Badge variant="secondary">{upcomingAppointments.length}</Badge>
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-1.5 text-xs">
                                {upcomingAppointments.length === 0 ? (
                                    <p className="text-muted-foreground">No upcoming appointments.</p>
                                ) : (
                                    upcomingAppointments.slice(0, 8).map((inv: any) => (
                                        <button
                                            key={inv.id}
                                            type="button"
                                            onClick={() => setSelectedAppointment(inv)}
                                            className="w-full rounded border p-2 text-left hover:bg-muted/40"
                                        >
                                            <p className="font-semibold">{inv.loan_application?.primary_client?.display_name ?? inv.loan_application?.application_no}</p>
                                            <p className="text-[11px] text-muted-foreground">{String(inv.scheduled_date ?? '').slice(0, 10)} {String(inv.start_time ?? '').slice(0, 5)} • {inv.investigator?.name}</p>
                                        </button>
                                    ))
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader className="pb-2">
                                <CardTitle className="flex items-center justify-between text-xs">
                                    <span>Follow-Up Activities</span>
                                    <Badge variant="outline">{activities.data.length}</Badge>
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-1.5 text-xs">
                                {activities.data.length === 0 ? (
                                    <p className="text-muted-foreground">No follow-up activities.</p>
                                ) : (
                                    activities.data.map((a: any) => (
                                        <div key={a.id} className="flex items-center justify-between gap-2 rounded border p-2">
                                            <div className="min-w-0">
                                                <p className="truncate font-medium">{a.summary ?? a.activity_type}</p>
                                                <p className="text-[11px] text-muted-foreground">{String(a.scheduled_date ?? '').slice(0, 10)}</p>
                                            </div>
                                            {a.status !== 'done' && (
                                                <Button size="sm" variant="ghost" className="h-6 px-2 text-[11px]" onClick={() => router.post(`/workflows/activities/${a.id}/complete`)}>
                                                    <CheckCircle2 className="h-3.5 w-3.5" />
                                                </Button>
                                            )}
                                        </div>
                                    ))
                                )}
                            </CardContent>
                        </Card>
                    </aside>
                )}
            </div>

            {/* Appointment Details Modal */}
            <Dialog open={!!selectedAppointment} onOpenChange={(o) => !o && setSelectedAppointment(null)}>
                <DialogContent className="max-w-lg" data-testid="appointment-details-modal">
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2">
                            <span>{selectedAppointment?.loan_application?.primary_client?.display_name ?? 'Investigation Appointment'}</span>
                            <Badge>{selectedAppointment?.appointment_status}</Badge>
                        </DialogTitle>
                        <DialogDescription>
                            Opportunity: <span className="font-mono">{selectedAppointment?.loan_application?.application_no}</span> • {selectedAppointment?.visit_type} verification
                        </DialogDescription>
                    </DialogHeader>
                    {selectedAppointment && (
                        <div className="space-y-3 text-xs">
                            <div className="grid gap-2 rounded-lg border bg-muted/20 p-3 sm:grid-cols-2">
                                <p className="flex items-center gap-1.5"><UserIcon className="h-3.5 w-3.5 text-primary" /> {selectedAppointment.investigator?.name ?? 'Unassigned'}</p>
                                <p className="flex items-center gap-1.5"><Clock className="h-3.5 w-3.5 text-primary" /> {String(selectedAppointment.scheduled_date ?? '').slice(0, 10)} {String(selectedAppointment.start_time ?? '').slice(0, 5)}–{String(selectedAppointment.end_time ?? '').slice(0, 5)} ({timezone})</p>
                                <p className="flex items-center gap-1.5 sm:col-span-2"><MapPin className="h-3.5 w-3.5 text-primary" /> {selectedAppointment.location ?? '—'}</p>
                                {selectedAppointment.notes && (
                                    <p className="text-muted-foreground sm:col-span-2">Notes: {selectedAppointment.notes}</p>
                                )}
                            </div>

                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <Link href={`/opportunities/${selectedAppointment.loan_application_id}`}>
                                    <Button size="sm" variant="outline">Open Opportunity</Button>
                                </Link>
                                {canScheduleInvestigations && selectedAppointment.appointment_status === 'scheduled' && (
                                    <div className="flex flex-wrap gap-1.5">
                                        <Button size="sm" variant="outline" onClick={() => openRescheduleModal(selectedAppointment)}>Reschedule</Button>
                                        <Button size="sm" variant="destructive" onClick={() => { setSelectedAppointment(null); setCancelTarget(selectedAppointment); }}>Cancel</Button>
                                        <Button size="sm" onClick={() => { setSelectedAppointment(null); setCompleteTarget(selectedAppointment); }}>Complete</Button>
                                    </div>
                                )}
                            </div>
                        </div>
                    )}
                </DialogContent>
            </Dialog>

            {/* Reschedule Modal */}
            <Dialog open={!!rescheduleTarget} onOpenChange={(o) => !o && setRescheduleTarget(null)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Reschedule Investigation</DialogTitle>
                        <DialogDescription>Select new date, time window ({timezone}), or investigator.</DialogDescription>
                    </DialogHeader>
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
                        <div className="sm:col-span-2">
                            <Label>Investigator</Label>
                            <select value={rescheduleForm.data.assigned_investigator_id} onChange={(e) => rescheduleForm.setData('assigned_investigator_id', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs">
                                {investigators.map((u: any) => <option key={u.id} value={String(u.id)}>{u.name}</option>)}
                            </select>
                        </div>
                        <div><Label>Date</Label><Input type="date" value={rescheduleForm.data.scheduled_date} onChange={(e) => rescheduleForm.setData('scheduled_date', e.target.value)} required /></div>
                        <div><Label>Location</Label><Input value={rescheduleForm.data.location} onChange={(e) => rescheduleForm.setData('location', e.target.value)} required /></div>
                        <div><Label>Start Time</Label><Input type="time" value={rescheduleForm.data.start_time} onChange={(e) => rescheduleForm.setData('start_time', e.target.value)} required /></div>
                        <div><Label>End Time</Label><Input type="time" value={rescheduleForm.data.end_time} onChange={(e) => rescheduleForm.setData('end_time', e.target.value)} required /></div>
                        <div className="sm:col-span-2"><Button type="submit" className="w-full" disabled={rescheduleForm.processing}>Confirm Reschedule</Button></div>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Cancel Modal */}
            <Dialog open={!!cancelTarget} onOpenChange={(o) => !o && setCancelTarget(null)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Cancel Investigation Appointment</DialogTitle>
                        <DialogDescription>A cancellation reason is required for the audit trail.</DialogDescription>
                    </DialogHeader>
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            if (!cancelTarget) return;
                            cancelForm.post(`/lending/investigations/${cancelTarget.id}/cancel`, {
                                onSuccess: () => { setCancelTarget(null); cancelForm.reset(); },
                            });
                        }}
                        className="space-y-3"
                    >
                        <Input value={cancelForm.data.reason} onChange={(e) => cancelForm.setData('reason', e.target.value)} placeholder="Cancellation reason..." required />
                        <Button type="submit" variant="destructive" className="w-full" disabled={cancelForm.processing}>Confirm Cancel</Button>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Complete Investigation Modal */}
            <Dialog open={!!completeTarget} onOpenChange={(o) => !o && setCompleteTarget(null)}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Complete Investigation &amp; Upload CI Report</DialogTitle>
                        <DialogDescription>Record field findings and optionally attach the signed CI report to MinIO.</DialogDescription>
                    </DialogHeader>
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            if (!completeTarget) return;
                            completeForm.post(`/lending/investigations/${completeTarget.id}/complete`, {
                                forceFormData: true,
                                onSuccess: () => { setCompleteTarget(null); completeForm.reset(); },
                            });
                        }}
                        className="space-y-3"
                    >
                        <div><Label>Field Findings</Label><Input value={completeForm.data.findings} onChange={(e) => completeForm.setData('findings', e.target.value)} placeholder="Summary of site/residence verification..." required /></div>
                        <label className="flex items-center gap-2 text-xs">
                            <input type="checkbox" checked={completeForm.data.bplo_barangay_verified} onChange={(e) => completeForm.setData('bplo_barangay_verified', e.target.checked)} />
                            <span>BPLO &amp; Barangay verification confirmed</span>
                        </label>
                        <div><Label>Investigation Report Attachment</Label><Input type="file" onChange={(e) => completeForm.setData('report_file', e.target.files?.[0] ?? null)} /></div>
                        <Button type="submit" className="w-full" disabled={completeForm.processing}>Complete Investigation</Button>
                    </form>
                </DialogContent>
            </Dialog>
        </PageContainer>
    );
}
