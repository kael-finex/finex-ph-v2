import { Head, Link, router, useForm } from '@inertiajs/react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { PageHeader } from '@/components/ui/page-header';
import { usePermissions } from '@/hooks/use-permissions';
import { formatPhp } from '@/lib/format';

const STAGES = [
    ['new', 'New Leads'],
    ['contacted', 'Contacted'],
    ['qualified', 'Qualified'],
    ['interview_completed', 'First Call Done'],
    ['converted', 'Converted'],
];

export default function CrmLeadsIndex({ leads, industries }: any) {
    const { can } = usePermissions();
    const form = useForm({
        company_or_name: '',
        contact_person: '',
        email: '',
        phone: '',
        lead_source: 'referral',
        referring_agent_name: '',
        industry_id: industries[0]?.id ? String(industries[0].id) : '',
        estimated_amount: '',
        first_call_notes: '',
    });

    const items = leads?.data ?? [];

    return (
        <PageContainer width="full" className="space-y-6 p-6">
            <Head title="CRM & Sales Pipeline" />

            <PageHeader
                title="CRM & Sales Pipeline"
                description="Lead acquisition, referring agents, First Call / Interview notes, and client conversion."
            />

            {can('crm.create') && (
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Register New Lead / Prospect</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                form.post('/crm/leads', { onSuccess: () => form.reset() });
                            }}
                            className="grid gap-3 sm:grid-cols-4"
                        >
                            <Input placeholder="Company or Prospect Name *" value={form.data.company_or_name} onChange={(e) => form.setData('company_or_name', e.target.value)} required />
                            <Input placeholder="Contact Person" value={form.data.contact_person} onChange={(e) => form.setData('contact_person', e.target.value)} />
                            <Input placeholder="Referring Loan Agent" value={form.data.referring_agent_name} onChange={(e) => form.setData('referring_agent_name', e.target.value)} />
                            <Input type="number" step="0.01" placeholder="Estimated Amount (PHP)" value={form.data.estimated_amount} onChange={(e) => form.setData('estimated_amount', e.target.value)} />
                            <Input placeholder="First Call / Interview Report notes..." value={form.data.first_call_notes} onChange={(e) => form.setData('first_call_notes', e.target.value)} className="sm:col-span-3" />
                            <Button type="submit" size="sm" disabled={form.processing}>Create Lead</Button>
                        </form>
                    </CardContent>
                </Card>
            )}

            <div className="flex gap-4 overflow-x-auto pb-4">
                {STAGES.map(([code, label]) => {
                    const col = items.filter((l: any) => l.stage === code);
                    return (
                        <div key={code} className="flex w-72 shrink-0 flex-col rounded-xl border border-border bg-muted/30 p-3">
                            <div className="mb-3 flex items-center justify-between">
                                <span className="text-xs font-semibold uppercase">{label}</span>
                                <Badge variant="secondary">{col.length}</Badge>
                            </div>
                            <div className="flex flex-col gap-2.5">
                                {col.map((lead: any) => (
                                    <div key={lead.id} className="rounded-lg border border-border bg-card p-3 text-sm">
                                        <div className="flex items-center justify-between">
                                            <span className="text-xs font-semibold text-primary">{lead.lead_code}</span>
                                            <Badge variant="outline" className="text-[10px]">{lead.lead_source}</Badge>
                                        </div>
                                        <div className="mt-1 font-medium">{lead.company_or_name}</div>
                                        {lead.estimated_amount && (
                                            <div className="mt-1 text-xs tabular-nums text-muted-foreground">{formatPhp(lead.estimated_amount)}</div>
                                        )}
                                        <div className="mt-2 flex flex-wrap gap-1.5">
                                            {lead.converted_client ? (
                                                <Link href={`/lending/clients/${lead.converted_client.id}`} className="text-xs text-primary underline">
                                                    Client: {lead.converted_client.client_code}
                                                </Link>
                                            ) : (
                                                can('crm.convert') && (
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        className="h-7 text-xs"
                                                        onClick={() => router.post(`/crm/leads/${lead.id}/convert`)}
                                                    >
                                                        Convert to Client
                                                    </Button>
                                                )
                                            )}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>
                    );
                })}
            </div>
        </PageContainer>
    );
}
