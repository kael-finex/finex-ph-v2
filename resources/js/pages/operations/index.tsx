import { Head, useForm } from '@inertiajs/react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';

interface HrRecord { id: number; employee_code: string; employment_status: string; user?: { name: string }; department?: { name: string } }
interface Campaign { id: number; campaign_code: string; name: string; channel: string; status: string; budget_amount: string }
interface Ticket { id: number; ticket_number: string; title: string; category: string; priority: string; status: string }
interface CommLog { id: number; channel: string; direction: string; summary: string; logged_at: string; logger?: { name: string } }

export default function OperationsIndex({
    hrRecords,
    campaigns,
    tickets,
    communicationLogs,
    capabilities,
}: {
    hrRecords: HrRecord[];
    campaigns: Campaign[];
    tickets: Ticket[];
    communicationLogs: CommLog[];
    capabilities: { hr: boolean; marketing: boolean; it: boolean };
}) {
    const ticketForm = useForm({ title: '', category: 'access_support', priority: 'normal' });
    const commForm = useForm({ channel: 'phone', direction: 'outbound', summary: '' });

    return (
        <AppLayout breadcrumbs={[{ title: 'Enterprise Operations', href: '/operations' }]}>
            <Head title="Enterprise Operations | FINEX.PH" />
            <PageContainer width="wide" className="space-y-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">Enterprise Operations &amp; Support</h1>
                    <p className="text-sm text-muted-foreground">
                        HR employee lifecycle, Marketing campaigns, IT service desk, and centralized client communication logs.
                    </p>
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader><CardTitle>Submit IT Support Ticket ({tickets.length})</CardTitle></CardHeader>
                        <CardContent className="space-y-4">
                            {capabilities.it && (
                                <form onSubmit={(e) => { e.preventDefault(); ticketForm.post('/operations/tickets', { onSuccess: () => ticketForm.reset('title') }); }} className="grid gap-2">
                                    <Label htmlFor="ticket_title">Issue Summary</Label>
                                    <Input id="ticket_title" value={ticketForm.data.title} onChange={(e) => ticketForm.setData('title', e.target.value)} required />
                                    <Button type="submit" size="sm" disabled={ticketForm.processing}>Submit Ticket</Button>
                                </form>
                            )}
                            <div className="space-y-2 text-sm">
                                {tickets.map((t) => (
                                    <div key={t.id} className="flex items-center justify-between rounded border p-2">
                                        <span>{t.ticket_number}: {t.title}</span>
                                        <Badge variant="outline">{t.status}</Badge>
                                    </div>
                                ))}
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader><CardTitle>Communication Logs ({communicationLogs.length})</CardTitle></CardHeader>
                        <CardContent className="space-y-4">
                            <form onSubmit={(e) => { e.preventDefault(); commForm.post('/operations/communications', { onSuccess: () => commForm.reset('summary') }); }} className="grid gap-2">
                                <Label htmlFor="comm_summary">Log Interaction</Label>
                                <Input id="comm_summary" value={commForm.data.summary} onChange={(e) => commForm.setData('summary', e.target.value)} placeholder="Call / SMS / Email summary" required />
                                <Button type="submit" size="sm" disabled={commForm.processing}>Log Communication</Button>
                            </form>
                            <div className="space-y-2 text-sm">
                                {communicationLogs.slice(0, 8).map((l) => (
                                    <div key={l.id} className="rounded border p-2">
                                        <div className="flex items-center justify-between text-xs text-muted-foreground">
                                            <span className="uppercase">{l.channel} ({l.direction})</span>
                                            <span>{l.logger?.name}</span>
                                        </div>
                                        <p className="mt-1">{l.summary}</p>
                                    </div>
                                ))}
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader><CardTitle>HR Employee Directory ({hrRecords.length})</CardTitle></CardHeader>
                        <CardContent className="space-y-2 text-sm">
                            {hrRecords.map((h) => (
                                <div key={h.id} className="flex items-center justify-between rounded border p-2">
                                    <span>{h.employee_code} — {h.user?.name}</span>
                                    <Badge variant="secondary">{h.employment_status}</Badge>
                                </div>
                            ))}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader><CardTitle>Marketing Campaigns ({campaigns.length})</CardTitle></CardHeader>
                        <CardContent className="space-y-2 text-sm">
                            {campaigns.map((c) => (
                                <div key={c.id} className="flex items-center justify-between rounded border p-2">
                                    <span>{c.campaign_code} — {c.name}</span>
                                    <Badge variant="outline">{c.status}</Badge>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                </div>
            </PageContainer>
        </AppLayout>
    );
}
