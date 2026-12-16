import { Head, router, useForm } from '@inertiajs/react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { DataTable, type DataTableColumn } from '@/components/ui/data-table';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { PageHeader } from '@/components/ui/page-header';
import { usePermissions } from '@/hooks/use-permissions';
import { formatPhp } from '@/lib/format';

export default function ExpensesAssetsBudgetsPage({
    expenses,
    expenseCategories,
    assets,
    assetCategories,
    budgets,
    periods,
    fiscalYears,
    departments,
    expenseAccounts,
}: {
    expenses: Array<any>;
    expenseCategories: Array<any>;
    assets: Array<any>;
    assetCategories: Array<any>;
    budgets: Array<any>;
    periods: Array<any>;
    fiscalYears: Array<any>;
    departments: Array<any>;
    expenseAccounts: Array<any>;
}) {
    const { can } = usePermissions();
    const expForm = useForm({ expense_category_id: expenseCategories[0]?.id ? String(expenseCategories[0].id) : '', department_id: '', expense_date: new Date().toISOString().slice(0, 10), amount: '', description: '' });
    const assetForm = useForm({ name: '', asset_category_id: assetCategories[0]?.id ? String(assetCategories[0].id) : '', department_id: '', location: '', acquisition_date: new Date().toISOString().slice(0, 10), acquisition_cost: '', residual_value: '0', useful_life_months: '36' });
    const depForm = useForm({ accounting_period_id: periods[0]?.id ? String(periods[0].id) : '' });
    const budgetForm = useForm({ name: '', fiscal_year_id: fiscalYears[0]?.id ? String(fiscalYears[0].id) : '', department_id: '', chart_of_account_id: expenseAccounts[0]?.id ? String(expenseAccounts[0].id) : '', allocated_amount: '' });

    return (
        <PageContainer width="full" className="space-y-6 p-6">
            <Head title="Expenses, Assets & Budgets" />
            <PageHeader
                title="Operating Expenses, Fixed Assets & Budgets"
                description="Track department expenses, fixed asset depreciation schedules, and budget allocations."
            />

            <div className="grid gap-6 lg:grid-cols-2">
                {can('accounting.transactions.create') && (
                    <Card>
                        <CardHeader><CardTitle className="text-base">Submit Operating Expense</CardTitle></CardHeader>
                        <CardContent>
                            <form onSubmit={(e) => { e.preventDefault(); expForm.post('/accounting/expenses', { onSuccess: () => expForm.reset('amount', 'description') }); }} className="grid gap-2 sm:grid-cols-2">
                                <div>
                                    <Label className="text-xs">Category</Label>
                                    <select value={expForm.data.expense_category_id} onChange={(e) => expForm.setData('expense_category_id', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs">
                                        {expenseCategories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
                                    </select>
                                </div>
                                <div>
                                    <Label className="text-xs">Department</Label>
                                    <select value={expForm.data.department_id} onChange={(e) => expForm.setData('department_id', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs">
                                        <option value="">Corporate / Shared</option>
                                        {departments.map((d) => <option key={d.id} value={d.id}>{d.name}</option>)}
                                    </select>
                                </div>
                                <div><Label className="text-xs">Date</Label><Input type="date" value={expForm.data.expense_date} onChange={(e) => expForm.setData('expense_date', e.target.value)} required /></div>
                                <div><Label className="text-xs">Amount (PHP)</Label><Input type="number" step="0.01" value={expForm.data.amount} onChange={(e) => expForm.setData('amount', e.target.value)} required /></div>
                                <div className="sm:col-span-2"><Label className="text-xs">Description</Label><Input value={expForm.data.description} onChange={(e) => expForm.setData('description', e.target.value)} required /></div>
                                <div className="sm:col-span-2"><Button type="submit" size="sm" disabled={expForm.processing}>Submit Expense</Button></div>
                            </form>
                        </CardContent>
                    </Card>
                )}

                {can('accounting.assets.manage') && (
                    <Card>
                        <CardHeader><CardTitle className="text-base">Register Fixed Asset &amp; Run Depreciation</CardTitle></CardHeader>
                        <CardContent className="space-y-4">
                            <form onSubmit={(e) => { e.preventDefault(); assetForm.post('/accounting/fixed-assets', { onSuccess: () => assetForm.reset('name', 'acquisition_cost') }); }} className="grid gap-2 sm:grid-cols-2">
                                <div><Label className="text-xs">Asset Name</Label><Input value={assetForm.data.name} onChange={(e) => assetForm.setData('name', e.target.value)} required /></div>
                                <div>
                                    <Label className="text-xs">Category</Label>
                                    <select value={assetForm.data.asset_category_id} onChange={(e) => assetForm.setData('asset_category_id', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs">
                                        {assetCategories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
                                    </select>
                                </div>
                                <div><Label className="text-xs">Acquisition Cost</Label><Input type="number" step="0.01" value={assetForm.data.acquisition_cost} onChange={(e) => assetForm.setData('acquisition_cost', e.target.value)} required /></div>
                                <div><Label className="text-xs">Useful Life (Months)</Label><Input type="number" value={assetForm.data.useful_life_months} onChange={(e) => assetForm.setData('useful_life_months', e.target.value)} required /></div>
                                <div className="sm:col-span-2"><Button type="submit" size="sm" disabled={assetForm.processing}>Register Asset</Button></div>
                            </form>

                            <form onSubmit={(e) => { e.preventDefault(); depForm.post('/accounting/depreciation/run'); }} className="flex items-end gap-2 border-t pt-3">
                                <div className="flex-1">
                                    <Label className="text-xs">Run Monthly Depreciation for Period</Label>
                                    <select value={depForm.data.accounting_period_id} onChange={(e) => depForm.setData('accounting_period_id', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs">
                                        {periods.map((p) => <option key={p.id} value={p.id}>{p.code} — {p.name} ({p.status})</option>)}
                                    </select>
                                </div>
                                <Button type="submit" size="sm" variant="outline" disabled={depForm.processing}>Run Depreciation</Button>
                            </form>
                        </CardContent>
                    </Card>
                )}
            </div>

            <DataTable
                title="Fixed Assets Register"
                data={assets}
                rowKey={(a: any) => a.id}
                searchPlaceholder="Search asset code or name..."
                searchValue={(a: any) => `${a.asset_code} ${a.name} ${a.category?.name ?? ''}`}
                columns={[
                    { key: 'asset_code', header: 'Code', render: (a: any) => <span className="font-mono text-xs">{a.asset_code}</span> },
                    { key: 'name', header: 'Asset', render: (a: any) => a.name },
                    { key: 'acquisition_cost', header: 'Cost', align: 'right', render: (a: any) => <span className="tabular-nums">{formatPhp(a.acquisition_cost)}</span> },
                    { key: 'accumulated_depreciation', header: 'Accum. Dep.', align: 'right', render: (a: any) => <span className="tabular-nums">{formatPhp(a.accumulated_depreciation)}</span> },
                    { key: 'net_book_value', header: 'NBV', align: 'right', render: (a: any) => <span className="font-semibold tabular-nums">{formatPhp(a.net_book_value)}</span> },
                    { key: 'status', header: 'Status', render: (a: any) => <div className="flex items-center gap-2"><Badge variant="outline">{a.status}</Badge>{can('accounting.assets.manage') && a.status === 'active' && <Button size="sm" variant="ghost" onClick={() => { const reason = window.prompt('Reason for asset retirement'); if (reason) router.post(`/accounting/fixed-assets/${a.id}/retire`, { reason }); }}>Retire</Button>}</div> },
                ] satisfies DataTableColumn<any>[]}
                printable
            />

            <DataTable
                title="Operating Expenses"
                data={expenses}
                rowKey={(e: any) => e.id}
                columns={[
                    { key: 'expense_number', header: 'Expense #', render: (e: any) => <span className="font-mono text-xs">{e.expense_number}</span> },
                    { key: 'category', header: 'Category', render: (e: any) => e.category?.name ?? '—' },
                    { key: 'department', header: 'Department', render: (e: any) => e.department?.name ?? 'Corporate' },
                    { key: 'expense_date', header: 'Date', render: (e: any) => String(e.expense_date ?? '').slice(0, 10) },
                    { key: 'amount', header: 'Amount', align: 'right', render: (e: any) => <span className="font-semibold tabular-nums">{formatPhp(e.amount)}</span> },
                    { key: 'status', header: 'Status', render: (e: any) => <div className="flex items-center gap-2"><Badge variant="outline">{e.status}</Badge>{can('accounting.transactions.approve') && e.status === 'submitted' && <><Button size="sm" variant="ghost" onClick={() => router.post(`/accounting/expenses/${e.id}/decision`, { decision: 'rejected' })}>Reject</Button><Button size="sm" variant="outline" onClick={() => router.post(`/accounting/expenses/${e.id}/decision`, { decision: 'approved' })}>Approve</Button></>}</div> },
                ] satisfies DataTableColumn<any>[]}
                printable
            />

            {(can('accounting.budgets.manage') || can('accounting.transactions.approve')) && (
                <Card>
                    <CardHeader><CardTitle className="text-base">Department &amp; Account Budgets ({budgets.length})</CardTitle></CardHeader>
                    <CardContent className="space-y-3">
                        {can('accounting.budgets.manage') && <form onSubmit={(e) => { e.preventDefault(); budgetForm.post('/accounting/budgets', { onSuccess: () => budgetForm.reset('name', 'allocated_amount') }); }} className="grid gap-2 sm:grid-cols-4">
                            <Input placeholder="Budget name" value={budgetForm.data.name} onChange={(e) => budgetForm.setData('name', e.target.value)} required />
                            <select value={budgetForm.data.department_id} onChange={(e) => budgetForm.setData('department_id', e.target.value)} className="h-9 rounded-md border border-input bg-background px-2 text-xs">
                                <option value="">All Departments</option>
                                {departments.map((d) => <option key={d.id} value={d.id}>{d.name}</option>)}
                            </select>
                            <Input type="number" step="0.01" placeholder="Allocated (PHP)" value={budgetForm.data.allocated_amount} onChange={(e) => budgetForm.setData('allocated_amount', e.target.value)} required />
                            <Button type="submit" size="sm" disabled={budgetForm.processing}>Create Budget</Button>
                        </form>}
                        {budgets.map((b) => (
                            <div key={b.id} className="flex items-center justify-between rounded border px-3 py-2 text-xs">
                                <span><strong>{b.budget_code}</strong> — {b.name} ({b.department?.name ?? 'Corporate'})</span>
                                <span className="flex items-center gap-2"><Badge variant="outline">{b.status}</Badge><span className="font-semibold tabular-nums">{formatPhp(b.total_allocated)}</span>{can('accounting.transactions.approve') && b.status === 'draft' && <Button size="sm" variant="outline" onClick={() => router.post(`/accounting/budgets/${b.id}/approve`)}>Approve</Button>}</span>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            )}
        </PageContainer>
    );
}
