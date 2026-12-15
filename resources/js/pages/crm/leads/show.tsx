import { Head, Link, router, useForm } from '@inertiajs/react';
import { AlertTriangle, ArrowRightCircle } from 'lucide-react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export default function CrmLeadShow({
    lead,
    stages,
    industries,
    users,
    potentialDuplicates,
    matchingClients,
    history,
}: any) {
    const form = useForm({
        company_or_name: lead.company_or_name ?? '',
        contact_person: lead.contact_person ?? '',
        email: lead.email ?? '',
        phone: lead.phone ?? '',
        business_address: lead.business_address ?? '',
        estimated_amount: lead.estimated_amount ?? '',
        loan_purpose: lead.loan_purpose ?? '',
        priority: lead.priority ?? 'normal',
        assigned_cro_id: lead.assigned_cro_id ? String(lead.assigned_cro_id) : '',
        first_call_notes: lead.first_call_notes ?? '',
    });

    return (
        <PageContainer width="wide" className="space-y-5 p-6">
            <Head title={`${lead.lead_code} — Lead`} />

            <div className="flex flex-wrap items-start justify-between gap-4 rounded-xl border bg-card p-5">
                <div className="space-y-1">
                    <div className="flex items-center gap-2">
                        <span className="font-mono text-sm font-semibold text-primary">{lead.lead_code}</span>
                        <Badge>{lead.stage}</Badge>
                        <Badge variant="outline">{lead.priority}</Badge>
                    </div>
                    <h1 className="text-xl font-bold">{lead.company_or_name}</h1>
                    <p className="text-xs text-muted-foreground">
                        Assigned CRO: {lead.assigned_cro?.name ?? 'Unassigned'} • Source: {lead.lead_source}
                    </p>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <select
                        aria-label="Lead stage"
                        value={lead.stage}
                        onChange={(e) => router.post(`/crm/leads/${lead.id}/stage`, { stage: e.target.value, version_lock: lead.version_lock })}
                        className="h-8 rounded-md border border-input bg-background px-2.5 text-xs"
                    >
                        {stages.map((s: any) => (
                            <option key={s.stage_key} value={s.stage_key}>{s.label}</option>
                        ))}
                    </select>

                    {lead.converted_opportunity ? (
                        <Link href={`/opportunities/${lead.converted_opportunity.id}`}>
                            <Button size="sm" variant="secondary">{lead.converted_opportunity.application_no}</Button>
                        </Link>
                    ) : (
                        <Button size="sm" className="gap-1.5" onClick={() => router.post(`/crm/leads/${lead.id}/convert-opportunity`)}>
                            <ArrowRightCircle className="h-4 w-4" /> Convert to Opportunity
                        </Button>
                    )}
                </div>
            </div>

            {(potentialDuplicates.length > 0 || matchingClients.length > 0) && (
                <Card className="border-amber-500/40 bg-amber-500/5">
                    <CardHeader className="pb-2">
                        <CardTitle className="flex items-center gap-2 text-sm text-amber-700 dark:text-amber-400">
                            <AlertTriangle className="h-4 w-4" /> Potential Duplicate Records Detected
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-1 text-xs">
                        {potentialDuplicates.map((d: any) => (
                            <p key={`dup-${d.id}`}>Lead <Link href={`/crm/leads/${d.id}`} className="font-mono underline">{d.lead_code}</Link>: {d.company_or_name} ({d.stage})</p>
                        ))}
                        {matchingClients.map((c: any) => (
                            <p key={`cli-${c.id}`}>Existing Client <Link href={`/lending/clients/${c.id}`} className="font-mono underline">{c.client_code}</Link>: {c.display_name}</p>
                        ))}
                    </CardContent>
                </Card>
            )}

            <div className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader><CardTitle className="text-sm">Lead Details &amp; Assignment</CardTitle></CardHeader>
                    <CardContent>
                        <form onSubmit={(e) => { e.preventDefault(); form.put(`/crm/leads/${lead.id}`); }} className="grid gap-3 sm:grid-cols-2">
                            <div className="sm:col-span-2"><Label>Company / Name</Label><Input value={form.data.company_or_name} onChange={(e) => form.setData('company_or_name', e.target.value)} required /></div>
                            <div><Label>Contact Person</Label><Input value={form.data.contact_person} onChange={(e) => form.setData('contact_person', e.target.value)} /></div>
                            <div><Label>Phone</Label><Input value={form.data.phone} onChange={(e) => form.setData('phone', e.target.value)} /></div>
                            <div><Label>Email</Label><Input type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} /></div>
                            <div><Label>Estimated Amount</Label><Input type="number" step="0.01" value={form.data.estimated_amount} onChange={(e) => form.setData('estimated_amount', e.target.value)} /></div>
                            <div className="sm:col-span-2"><Label>Business Address</Label><Input value={form.data.business_address} onChange={(e) => form.setData('business_address', e.target.value)} /></div>
                            <div><Label>Loan Purpose</Label><Input value={form.data.loan_purpose} onChange={(e) => form.setData('loan_purpose', e.target.value)} /></div>
                            <div>
                                <Label>Assigned CRO</Label>
                                <select value={form.data.assigned_cro_id} onChange={(e) => form.setData('assigned_cro_id', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs">
                                    {users.map((u: any) => <option key={u.id} value={u.id}>{u.name}</option>)}
                                </select>
                            </div>
                            <div className="sm:col-span-2"><Label>Notes</Label><Input value={form.data.first_call_notes} onChange={(e) => form.setData('first_call_notes', e.target.value)} /></div>
                            <div className="sm:col-span-2"><Button type="submit" disabled={form.processing}>Save Lead Changes</Button></div>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader><CardTitle className="text-sm">Audit &amp; Stage History ({history.length})</CardTitle></CardHeader>
                    <CardContent className="space-y-2 text-xs">
                        {history.map((h: any) => (
                            <div key={h.id} className="rounded border p-2">
                                <p className="font-medium">{h.action}</p>
                                <p className="text-muted-foreground">{h.actor?.name ?? 'System'} • {h.created_at}</p>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            </div>
        </PageContainer>
    );
}
