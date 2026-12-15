import { Head, useForm } from '@inertiajs/react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';

interface RegulatoryReport {
    id: number;
    report_code: string;
    report_type: string;
    period_label: string;
    status: string;
    config_status: string;
    record_count: number;
    total_amount: string;
}

interface PrivacyRequest {
    id: number;
    request_number: string;
    request_type: string;
    status: string;
    legal_hold_blocked: boolean;
}

interface ClientOption {
    id: number;
    client_code: string;
    first_name?: string;
    last_name?: string;
    company_name?: string;
}

export default function ComplianceIndex({
    reports,
    privacyRequests,
    clients,
    canManage,
}: {
    reports: RegulatoryReport[];
    privacyRequests: PrivacyRequest[];
    clients: ClientOption[];
    canManage: boolean;
}) {
    const reportForm = useForm({
        report_type: 'AMLA_CTR',
        period_label: '2026-12',
        record_count: '0',
        total_amount: '0.00',
    });

    const privacyForm = useForm({
        client_id: clients[0]?.id ? String(clients[0].id) : '',
        request_type: 'access',
    });

    return (
        <AppLayout breadcrumbs={[{ title: 'Compliance & Privacy', href: '/compliance' }]}>
            <Head title="Compliance & Privacy | FINEX.PH" />
            <PageContainer width="wide" className="space-y-6">
                <div>
                    <h1 className="text-2xl font-bold tracking-tight">Compliance, Regulatory &amp; Data Privacy</h1>
                    <p className="text-sm text-muted-foreground">
                        AMLA CTR/STR, CIC, BIR DST reporting drafts and Data Privacy Officer (DPO) requests with automatic legal-hold checks.
                    </p>
                </div>

                {canManage && (
                    <div className="grid gap-6 lg:grid-cols-2">
                        <Card>
                            <CardHeader><CardTitle>Draft Regulatory Report</CardTitle></CardHeader>
                            <CardContent>
                                <form onSubmit={(e) => { e.preventDefault(); reportForm.post('/compliance/reports'); }} className="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <Label htmlFor="report_type">Report Type</Label>
                                        <select id="report_type" value={reportForm.data.report_type} onChange={(e) => reportForm.setData('report_type', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm">
                                            <option value="AMLA_CTR">AMLA CTR</option>
                                            <option value="AMLA_STR">AMLA STR</option>
                                            <option value="CIC_SUBMISSION">CIC Submission</option>
                                            <option value="BIR_DST">BIR DST</option>
                                        </select>
                                    </div>
                                    <div>
                                        <Label htmlFor="period_label">Period</Label>
                                        <Input id="period_label" value={reportForm.data.period_label} onChange={(e) => reportForm.setData('period_label', e.target.value)} required />
                                    </div>
                                    <div>
                                        <Label htmlFor="record_count">Record Count</Label>
                                        <Input id="record_count" type="number" value={reportForm.data.record_count} onChange={(e) => reportForm.setData('record_count', e.target.value)} required />
                                    </div>
                                    <div>
                                        <Label htmlFor="total_amount">Total Amount</Label>
                                        <Input id="total_amount" type="number" step="0.01" value={reportForm.data.total_amount} onChange={(e) => reportForm.setData('total_amount', e.target.value)} required />
                                    </div>
                                    <div className="sm:col-span-2">
                                        <Button type="submit" disabled={reportForm.processing}>Create Report Draft</Button>
                                    </div>
                                </form>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader><CardTitle>Log Data Privacy Request</CardTitle></CardHeader>
                            <CardContent>
                                <form onSubmit={(e) => { e.preventDefault(); privacyForm.post('/compliance/privacy-requests'); }} className="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <Label htmlFor="priv_client">Client</Label>
                                        <select id="priv_client" value={privacyForm.data.client_id} onChange={(e) => privacyForm.setData('client_id', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm">
                                            <option value="">General / Non-client</option>
                                            {clients.map((c) => <option key={c.id} value={c.id}>{c.client_code}</option>)}
                                        </select>
                                    </div>
                                    <div>
                                        <Label htmlFor="priv_type">Request Type</Label>
                                        <select id="priv_type" value={privacyForm.data.request_type} onChange={(e) => privacyForm.setData('request_type', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm">
                                            <option value="access">Access</option>
                                            <option value="rectification">Rectification</option>
                                            <option value="erasure">Erasure</option>
                                            <option value="retention_review">Retention Review</option>
                                        </select>
                                    </div>
                                    <div className="sm:col-span-2">
                                        <Button type="submit" disabled={privacyForm.processing}>Log DPO Request</Button>
                                    </div>
                                </form>
                            </CardContent>
                        </Card>
                    </div>
                )}

                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader><CardTitle>Regulatory Reports ({reports.length})</CardTitle></CardHeader>
                        <CardContent className="space-y-2 text-sm">
                            {reports.map((r) => (
                                <div key={r.id} className="flex items-center justify-between rounded-lg border p-3">
                                    <div>
                                        <p className="font-semibold">{r.report_code}</p>
                                        <p className="text-xs text-muted-foreground">{r.report_type} • {r.period_label} • {r.record_count} records</p>
                                    </div>
                                    <Badge variant="outline">{r.config_status}</Badge>
                                </div>
                            ))}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader><CardTitle>Data Privacy Requests ({privacyRequests.length})</CardTitle></CardHeader>
                        <CardContent className="space-y-2 text-sm">
                            {privacyRequests.map((p) => (
                                <div key={p.id} className="flex items-center justify-between rounded-lg border p-3">
                                    <div>
                                        <p className="font-semibold">{p.request_number}</p>
                                        <p className="text-xs text-muted-foreground capitalize">{p.request_type}</p>
                                    </div>
                                    <Badge variant={p.legal_hold_blocked ? 'destructive' : 'secondary'}>{p.status}</Badge>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                </div>
            </PageContainer>
        </AppLayout>
    );
}
