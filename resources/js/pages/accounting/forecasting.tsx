import { Head, useForm } from '@inertiajs/react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { PageHeader } from '@/components/ui/page-header';
import { usePermissions } from '@/hooks/use-permissions';
import { formatPhp } from '@/lib/format';

export default function FinancialForecasting({
    forecasts,
    actuals,
}: {
    forecasts: Array<any>;
    actuals: { total_inflow: string; total_outflow: string; net_cash_flow: string };
}) {
    const { can } = usePermissions();
    const form = useForm({
        name: '',
        scenario: 'base',
        horizon: 'monthly',
        start_date: new Date().toISOString().slice(0, 10),
        end_date: new Date(Date.now() + 30 * 86400000).toISOString().slice(0, 10),
        assumptions: '',
        expected_collections: '0',
        expected_disbursements: '0',
        expected_supplier_payments: '0',
        expected_operating_expenses: '0',
        expected_tax_payments: '0',
    });

    return (
        <PageContainer width="full" className="space-y-6 p-6">
            <Head title="Financial Forecasting" />
            <PageHeader
                title="Financial Forecasting & Projections"
                description="Scenario-based cash flow and revenue projections. All forecasts are clearly separated from actual posted GL balances."
            />

            <div className="rounded-lg border border-amber-500/40 bg-amber-500/10 px-4 py-2.5 text-xs text-amber-800 dark:text-amber-200">
                <strong>Projection Notice:</strong> Forecasts are planning estimates only and do not create accounting journal entries. Actual posted cash flow: Inflow {formatPhp(actuals.total_inflow)} / Outflow {formatPhp(actuals.total_outflow)} / Net {formatPhp(actuals.net_cash_flow)}.
            </div>

            {can('accounting.transactions.create') && (
                <Card>
                    <CardHeader><CardTitle className="text-base">Create Scenario Projection</CardTitle></CardHeader>
                    <CardContent>
                        <form onSubmit={(e) => { e.preventDefault(); form.post('/accounting/forecasting', { onSuccess: () => form.reset() }); }} className="grid gap-3 sm:grid-cols-4">
                            <div><Label className="text-xs">Name</Label><Input value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} required /></div>
                            <div>
                                <Label className="text-xs">Scenario</Label>
                                <select value={form.data.scenario} onChange={(e) => form.setData('scenario', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs">
                                    <option value="base">Base</option><option value="optimistic">Optimistic</option><option value="conservative">Conservative</option>
                                </select>
                            </div>
                            <div><Label className="text-xs">Start Date</Label><Input type="date" value={form.data.start_date} onChange={(e) => form.setData('start_date', e.target.value)} required /></div>
                            <div><Label className="text-xs">End Date</Label><Input type="date" value={form.data.end_date} onChange={(e) => form.setData('end_date', e.target.value)} required /></div>
                            <div><Label className="text-xs">Expected Collections</Label><Input type="number" step="0.01" value={form.data.expected_collections} onChange={(e) => form.setData('expected_collections', e.target.value)} required /></div>
                            <div><Label className="text-xs">Expected Disbursements</Label><Input type="number" step="0.01" value={form.data.expected_disbursements} onChange={(e) => form.setData('expected_disbursements', e.target.value)} required /></div>
                            <div><Label className="text-xs">Expected Supplier Payments</Label><Input type="number" step="0.01" value={form.data.expected_supplier_payments} onChange={(e) => form.setData('expected_supplier_payments', e.target.value)} required /></div>
                            <div><Label className="text-xs">Expected OpEx</Label><Input type="number" step="0.01" value={form.data.expected_operating_expenses} onChange={(e) => form.setData('expected_operating_expenses', e.target.value)} required /></div>
                            <div className="sm:col-span-3"><Label className="text-xs">Key Assumptions</Label><Input value={form.data.assumptions} onChange={(e) => form.setData('assumptions', e.target.value)} placeholder="Collection efficiency rate, disbursement volume..." required /></div>
                            <div className="flex items-end"><Button type="submit" size="sm" className="w-full" disabled={form.processing}>Save Projection</Button></div>
                        </form>
                    </CardContent>
                </Card>
            )}

            <div className="grid gap-4 md:grid-cols-2">
                {forecasts.map((f) => (
                    <Card key={f.id}>
                        <CardHeader>
                            <div className="flex items-center justify-between gap-2">
                                <CardTitle className="text-base">{f.forecast_code} — {f.name}</CardTitle>
                                <div className="flex gap-1.5">
                                    <Badge variant="outline" className="capitalize">{f.scenario}</Badge>
                                    <Badge variant="secondary">Projection</Badge>
                                </div>
                            </div>
                            <CardDescription>Assumptions: {f.assumptions}</CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-2 text-xs">
                            {(f.lines ?? []).map((l: any) => (
                                <div key={l.id} className="flex items-center justify-between rounded border px-3 py-2">
                                    <span>{l.period_label} • Collections {formatPhp(l.expected_collections)}</span>
                                    <span className="font-semibold tabular-nums">Projected Net: {formatPhp(l.projected_net_cash_flow)}</span>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                ))}
            </div>
        </PageContainer>
    );
}
