import { Head, router, useForm } from '@inertiajs/react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';

interface LegalCase {
    id: number;
    case_number: string;
    case_type: string;
    status: string;
    demand_deadline_date: string | null;
    is_legal_hold: boolean;
    legal_notes: string | null;
    client?: { client_code: string; first_name?: string; last_name?: string; company_name?: string };
}

interface ClientOption {
    id: number;
    client_code: string;
    first_name?: string;
    last_name?: string;
    company_name?: string;
}

export default function LegalIndex({
    cases,
    clients,
    canManage,
}: {
    cases: LegalCase[];
    clients: ClientOption[];
    canManage: boolean;
}) {
    const form = useForm({
        client_id: clients[0]?.id ? String(clients[0].id) : '',
        case_type: 'formal_demand',
        demand_deadline_date: '',
        legal_notes: '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/legal/cases', { onSuccess: () => form.reset('legal_notes', 'demand_deadline_date') });
    };

    return (
        <AppLayout breadcrumbs={[{ title: 'Legal & Demand', href: '/legal' }]}>
            <Head title="Legal & Demand | FINEX.PH" />
            <PageContainer width="wide" className="space-y-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">Legal Endorsement &amp; Formal Demand</h1>
                    <p className="text-sm text-muted-foreground">
                        BP-004 Track B legal referrals, formal demand tracking, and active legal-hold locks.
                    </p>
                </div>

                {canManage && (
                    <Card>
                        <CardHeader><CardTitle>Endorse Legal Case</CardTitle></CardHeader>
                        <CardContent>
                            <form onSubmit={submit} className="grid gap-3 sm:grid-cols-3">
                                <div>
                                    <Label htmlFor="legal_client">Client</Label>
                                    <select id="legal_client" value={form.data.client_id} onChange={(e) => form.setData('client_id', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm" required>
                                        {clients.map((c) => (
                                            <option key={c.id} value={c.id}>
                                                {c.client_code} — {c.company_name || `${c.first_name ?? ''} ${c.last_name ?? ''}`}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <Label htmlFor="case_type">Case Type</Label>
                                    <select id="case_type" value={form.data.case_type} onChange={(e) => form.setData('case_type', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm">
                                        <option value="formal_demand">Formal Demand</option>
                                        <option value="bp22_bounced_cheque">BP 22 Bounced Cheque</option>
                                        <option value="small_claims">Small Claims</option>
                                        <option value="civil_collection">Civil Collection</option>
                                    </select>
                                </div>
                                <div>
                                    <Label htmlFor="demand_deadline">Demand Deadline</Label>
                                    <Input id="demand_deadline" type="date" value={form.data.demand_deadline_date} onChange={(e) => form.setData('demand_deadline_date', e.target.value)} />
                                </div>
                                <div className="sm:col-span-3">
                                    <Button type="submit" disabled={form.processing}>Endorse Case with Legal Hold</Button>
                                </div>
                            </form>
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardHeader><CardTitle>Active Legal Cases ({cases.length})</CardTitle></CardHeader>
                    <CardContent className="space-y-3">
                        {cases.map((c) => (
                            <div key={c.id} className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3 text-sm">
                                <div>
                                    <div className="flex items-center gap-2">
                                        <span className="font-semibold">{c.case_number}</span>
                                        <Badge variant="outline">{c.case_type}</Badge>
                                        <Badge>{c.status}</Badge>
                                        {c.is_legal_hold && <Badge variant="destructive">Legal Hold</Badge>}
                                    </div>
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        Client: {c.client?.client_code} {c.demand_deadline_date ? `• Deadline: ${c.demand_deadline_date}` : ''}
                                    </p>
                                </div>
                                {canManage && c.status === 'endorsed' && (
                                    <Button size="sm" variant="outline" onClick={() => router.patch(`/legal/cases/${c.id}`, { status: 'demand_sent', is_legal_hold: true })}>
                                        Mark Demand Sent
                                    </Button>
                                )}
                            </div>
                        ))}
                    </CardContent>
                </Card>
            </PageContainer>
        </AppLayout>
    );
}
