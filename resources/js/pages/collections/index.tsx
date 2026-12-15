import { Head, router, useForm } from '@inertiajs/react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { PageHeader } from '@/components/ui/page-header';
import { usePermissions } from '@/hooks/use-permissions';
import { formatPhp } from '@/lib/format';

export default function CollectionsIndex({ cheques, projections, extensions, cases }: any) {
    const { can } = usePermissions();
    const projForm = useForm({
        cycle_day: '2',
        cycle_month: new Date().toISOString().slice(0, 7),
    });

    return (
        <PageContainer width="wide" className="space-y-6 p-6">
            <Head title="Collections, PDCs & Extensions" />

            <PageHeader
                title="Collections, PDC Register & Extensions"
                description="4 monthly deposit cycles (2nd, 10th, 17th, 25th), dual-signature AR projections, E1–E9 extensions, and Track A/B post-due recovery."
            />

            {can('collections.manage') && (
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Generate AR Projection Cycle</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                projForm.post('/collections/projections');
                            }}
                            className="flex flex-wrap items-center gap-2"
                        >
                            <select value={projForm.data.cycle_day} onChange={(e) => projForm.setData('cycle_day', e.target.value)} className="h-9 rounded-md border border-input bg-background px-3 text-sm">
                                <option value="2">2nd Deposit Cycle (20th prev mo)</option>
                                <option value="10">10th Deposit Cycle (28th prev mo)</option>
                                <option value="17">17th Deposit Cycle (5th current mo)</option>
                                <option value="25">25th Deposit Cycle (12th current mo)</option>
                            </select>
                            <input
                                type="month"
                                value={projForm.data.cycle_month}
                                onChange={(e) => projForm.setData('cycle_month', e.target.value)}
                                className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                            />
                            <Button type="submit" size="sm">Generate AR Projection</Button>
                        </form>
                    </CardContent>
                </Card>
            )}

            <div className="grid gap-4 md:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">AR Projections & Deposit Requests</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {projections.length === 0 ? (
                            <p className="text-muted-foreground">No AR projections generated yet.</p>
                        ) : (
                            projections.map((p: any) => (
                                <div key={p.id} className="flex items-center justify-between rounded border p-2">
                                    <div>
                                        <div className="font-semibold">{p.projection_no} (Cycle {p.cycle_day})</div>
                                        <div className="text-xs text-muted-foreground">Deposit: {p.deposit_date?.slice(0, 10)} • {p.items_count} cheques</div>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <Badge variant="outline">{p.status}</Badge>
                                        {p.status === 'draft' && can('cheques.countersign') && (
                                            <Button size="sm" variant="outline" onClick={() => router.post(`/collections/projections/${p.id}/countersign`)}>
                                                Countersign
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Extension Requests (E1–E9)</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {extensions.length === 0 ? (
                            <p className="text-muted-foreground">No extension requests logged.</p>
                        ) : (
                            extensions.map((ext: any) => (
                                <div key={ext.id} className="flex items-center justify-between rounded border p-2">
                                    <div>
                                        <div className="font-semibold">{ext.request_no} — Cheque {ext.cheque?.cheque_number}</div>
                                        <div className="text-xs text-muted-foreground">Eligibility: {ext.eligibility_status}</div>
                                    </div>
                                    <Badge variant="outline">{ext.status}</Badge>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Master PDC & Cheque Register</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {cheques.length === 0 ? (
                            <p className="text-muted-foreground">No cheques registered.</p>
                        ) : (
                            cheques.map((c: any) => (
                                <div key={c.id} className="flex items-center justify-between rounded border p-2">
                                    <div>
                                        <div className="font-medium">{c.bank_name} • #{c.cheque_number}</div>
                                        <div className="text-xs text-muted-foreground">{formatPhp(c.amount)} • Deposit: {c.current_deposit_date?.slice(0, 10)}</div>
                                    </div>
                                    <Badge variant="outline">{c.status}</Badge>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Post-Due Collection Cases (Track A / Track B)</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {cases.length === 0 ? (
                            <p className="text-muted-foreground">No post-due collection cases.</p>
                        ) : (
                            cases.map((cs: any) => (
                                <div key={cs.id} className="flex items-center justify-between rounded border p-2">
                                    <div>
                                        <div className="font-semibold">{cs.case_no} ({cs.track.toUpperCase()})</div>
                                        <div className="text-xs text-muted-foreground">Bounces: {cs.bounce_count} • {cs.loan_account?.primary_client?.display_name}</div>
                                    </div>
                                    <Badge variant="outline">{cs.status}</Badge>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            </div>
        </PageContainer>
    );
}
