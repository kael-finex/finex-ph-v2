import { Head, router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { DataTable, type DataTableColumn } from '@/components/ui/data-table';
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { PageHeader } from '@/components/ui/page-header';
import { usePermissions } from '@/hooks/use-permissions';
import { formatPhp } from '@/lib/format';

export default function TreasuryPage({
    bankAccounts,
    payments,
    transfers,
    glCashAccounts,
    bankTransactions,
    reconciliations,
    statementLines,
}: {
    bankAccounts: Array<any>;
    payments: Array<any>;
    transfers: Array<any>;
    glCashAccounts: Array<any>;
    bankTransactions: Array<any>;
    reconciliations: Array<any>;
    statementLines: Array<any>;
}) {
    const { can } = usePermissions();
    const [bankOpen, setBankOpen] = useState(false);
    const [payOpen, setPayOpen] = useState(false);
    const [reconOpen, setReconOpen] = useState(false);
    const [importOpen, setImportOpen] = useState(false);
    const [matchSelection, setMatchSelection] = useState<Record<number, string>>({});

    const bankForm = useForm({ bank_name: '', account_name: '', account_number: '', opening_balance: '0', gl_account_id: glCashAccounts[0]?.id ? String(glCashAccounts[0].id) : '' });
    const payForm = useForm({
        direction: 'inflow',
        payment_category: 'unapplied_receipt',
        counterparty_name: '',
        payment_date: new Date().toISOString().slice(0, 10),
        payment_method: 'bank_transfer',
        bank_account_id: bankAccounts[0]?.id ? String(bankAccounts[0].id) : '',
        amount: '',
        reference_no: '',
        notes: '',
        idempotency_key: `tr-${Date.now()}`,
    });
    const reconForm = useForm({ bank_account_id: bankAccounts[0]?.id ? String(bankAccounts[0].id) : '', statement_date: new Date().toISOString().slice(0, 10), statement_ending_balance: '' });
    const importForm = useForm<{ bank_account_id: string; statement_file: File | null }>({ bank_account_id: bankAccounts[0]?.id ? String(bankAccounts[0].id) : '', statement_file: null });

    return (
        <PageContainer width="full" className="space-y-6 p-6">
            <Head title="Cash, Bank & Treasury" />
            <PageHeader
                title="Cash, Bank & Treasury Management"
                description="Bank accounts (masked), cash inflows & outflows, internal fund transfers, and bank reconciliations."
                actions={
                    <div className="flex flex-wrap gap-2">
                        {can('accounting.configure') && (
                            <Dialog open={bankOpen} onOpenChange={setBankOpen}>
                                <DialogTrigger asChild><Button variant="outline" size="sm" className="gap-1"><Plus className="h-4 w-4" /> Bank Account</Button></DialogTrigger>
                                <DialogContent>
                                    <DialogHeader><DialogTitle>Add Bank Account</DialogTitle></DialogHeader>
                                    <form onSubmit={(e) => { e.preventDefault(); bankForm.post('/accounting/bank-accounts', { onSuccess: () => { bankForm.reset(); setBankOpen(false); } }); }} className="space-y-3 pt-2">
                                        <div><Label className="text-xs">Bank Name</Label><Input value={bankForm.data.bank_name} onChange={(e) => bankForm.setData('bank_name', e.target.value)} required /></div>
                                        <div><Label className="text-xs">Account Name</Label><Input value={bankForm.data.account_name} onChange={(e) => bankForm.setData('account_name', e.target.value)} required /></div>
                                        <div><Label className="text-xs">Account Number (encrypted at rest)</Label><Input value={bankForm.data.account_number} onChange={(e) => bankForm.setData('account_number', e.target.value)} required /></div>
                                        <div><Label className="text-xs">Opening Balance</Label><Input type="number" step="0.01" value={bankForm.data.opening_balance} onChange={(e) => bankForm.setData('opening_balance', e.target.value)} required /></div>
                                        <Button type="submit" size="sm" disabled={bankForm.processing}>Save Bank Account</Button>
                                    </form>
                                </DialogContent>
                            </Dialog>
                        )}
                        {can('accounting.transactions.create') && (
                            <Dialog open={payOpen} onOpenChange={setPayOpen}>
                                <DialogTrigger asChild><Button size="sm" className="gap-1"><Plus className="h-4 w-4" /> Record Cash Flow</Button></DialogTrigger>
                                <DialogContent>
                                    <DialogHeader><DialogTitle>Record Cash Inflow / Outflow</DialogTitle></DialogHeader>
                                    <form onSubmit={(e) => { e.preventDefault(); payForm.post('/accounting/payments', { onSuccess: () => { payForm.reset('counterparty_name', 'amount', 'reference_no', 'notes'); payForm.setData('idempotency_key', `tr-${Date.now()}-${Math.random().toString(36).slice(2)}`); setPayOpen(false); } }); }} className="space-y-3 pt-2">
                                        <div className="grid grid-cols-2 gap-2">
                                            <div>
                                                <Label className="text-xs">Direction</Label>
                                                <select value={payForm.data.direction} onChange={(e) => payForm.setData('direction', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs">
                                                    <option value="inflow">Cash Inflow</option>
                                                    {can('accounting.payments.release') && <option value="outflow">Cash Outflow</option>}
                                                </select>
                                            </div>
                                            <div><Label className="text-xs">Date</Label><Input type="date" value={payForm.data.payment_date} onChange={(e) => payForm.setData('payment_date', e.target.value)} required /></div>
                                        </div>
                                        <div><Label className="text-xs">Counterparty</Label><Input value={payForm.data.counterparty_name} onChange={(e) => payForm.setData('counterparty_name', e.target.value)} required /></div>
                                        <div className="grid grid-cols-2 gap-2">
                                            <div>
                                                <Label className="text-xs">Bank Account</Label>
                                                <select value={payForm.data.bank_account_id} onChange={(e) => payForm.setData('bank_account_id', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs" required>
                                                    <option value="">Select bank account</option>
                                                    {bankAccounts.map((b) => <option key={b.id} value={b.id}>{b.bank_name} ({b.account_number_masked})</option>)}
                                                </select>
                                            </div>
                                            <div><Label className="text-xs">Amount (PHP)</Label><Input type="number" step="0.01" value={payForm.data.amount} onChange={(e) => payForm.setData('amount', e.target.value)} required /></div>
                                        </div>
                                        <Button type="submit" size="sm" disabled={payForm.processing}>Record Payment</Button>
                                    </form>
                                </DialogContent>
                            </Dialog>
                        )}
                        {can('accounting.transactions.create') && <Dialog open={reconOpen} onOpenChange={setReconOpen}><DialogTrigger asChild><Button variant="outline" size="sm">Reconcile bank</Button></DialogTrigger><DialogContent><DialogHeader><DialogTitle>Bank Reconciliation</DialogTitle></DialogHeader><form className="space-y-3" onSubmit={(e) => { e.preventDefault(); reconForm.post('/accounting/reconciliations', { onSuccess: () => { reconForm.reset('statement_ending_balance'); setReconOpen(false); } }); }}><select value={reconForm.data.bank_account_id} onChange={(e) => reconForm.setData('bank_account_id', e.target.value)} className="h-9 w-full rounded-md border px-2 text-sm">{bankAccounts.map((b) => <option key={b.id} value={b.id}>{b.bank_name} — {b.account_number_masked}</option>)}</select><Input type="date" value={reconForm.data.statement_date} onChange={(e) => reconForm.setData('statement_date', e.target.value)} required /><Input type="number" step="0.01" placeholder="Statement ending balance" value={reconForm.data.statement_ending_balance} onChange={(e) => reconForm.setData('statement_ending_balance', e.target.value)} required /><Button type="submit" disabled={reconForm.processing}>Save reconciliation</Button></form></DialogContent></Dialog>}
                        {can('accounting.transactions.create') && <Dialog open={importOpen} onOpenChange={setImportOpen}><DialogTrigger asChild><Button variant="outline" size="sm">Import statement</Button></DialogTrigger><DialogContent><DialogHeader><DialogTitle>Import Bank CSV</DialogTitle></DialogHeader><form className="space-y-3" onSubmit={(e) => { e.preventDefault(); importForm.post('/accounting/bank-statements/import', { forceFormData: true, onSuccess: () => { importForm.reset(); setImportOpen(false); } }); }}><select value={importForm.data.bank_account_id} onChange={(e) => importForm.setData('bank_account_id', e.target.value)} className="h-9 w-full rounded-md border px-2 text-sm">{bankAccounts.map((b) => <option key={b.id} value={b.id}>{b.bank_name} — {b.account_number_masked}</option>)}</select><Input type="file" accept=".csv,.txt" onChange={(e) => importForm.setData('statement_file', e.target.files?.[0] ?? null)} required /><p className="text-xs text-muted-foreground">CSV columns: date, description, debit, credit; optional reference and balance.</p><Button type="submit" disabled={importForm.processing}>Import CSV</Button></form></DialogContent></Dialog>}
                    </div>
                }
            />

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                {bankAccounts.map((b) => (
                    <Card key={b.id}>
                        <CardHeader className="pb-2">
                            <div className="flex items-center justify-between"><CardTitle className="text-sm">{b.bank_name}</CardTitle><Badge variant="outline">{b.account_code}</Badge></div>
                            <p className="font-mono text-xs text-muted-foreground">{b.account_name} • {b.account_number_masked}</p>
                        </CardHeader>
                        <CardContent><p className="text-xl font-bold tabular-nums">{formatPhp(b.book_balance)}</p></CardContent>
                    </Card>
                ))}
            </div>

            <DataTable
                title="Bank Reconciliations"
                data={reconciliations}
                rowKey={(reconciliation: any) => reconciliation.id}
                columns={[
                    { key: 'number', header: 'Reference', render: (r: any) => r.reconciliation_number },
                    { key: 'bank', header: 'Bank', render: (r: any) => r.bank_account?.bank_name ?? '—' },
                    { key: 'date', header: 'Statement Date', render: (r: any) => String(r.statement_date).slice(0, 10) },
                    { key: 'statement', header: 'Statement Balance', align: 'right', render: (r: any) => formatPhp(r.statement_ending_balance) },
                    { key: 'book', header: 'Book Balance', align: 'right', render: (r: any) => formatPhp(r.book_ending_balance) },
                    { key: 'difference', header: 'Difference', align: 'right', render: (r: any) => formatPhp(r.difference) },
                    { key: 'status', header: 'Status', render: (r: any) => <Badge variant="outline">{r.status}</Badge> },
                ] satisfies DataTableColumn<any>[]}
                emptyMessage="No bank reconciliations recorded."
            />

            <DataTable
                title="Imported Bank Statement Lines"
                data={statementLines}
                rowKey={(line: any) => line.id}
                searchPlaceholder="Search statement reference or description..."
                searchValue={(line: any) => `${line.reference_no ?? ''} ${line.description}`}
                columns={[
                    { key: 'date', header: 'Date', render: (line: any) => String(line.line_date).slice(0, 10) },
                    { key: 'description', header: 'Description', render: (line: any) => line.description },
                    { key: 'debit', header: 'Debit', align: 'right', render: (line: any) => formatPhp(line.debit_amount) },
                    { key: 'credit', header: 'Credit', align: 'right', render: (line: any) => formatPhp(line.credit_amount) },
                    { key: 'status', header: 'Status', render: (line: any) => <Badge variant="outline">{line.match_status}</Badge> },
                    { key: 'match', header: 'Book Match', render: (line: any) => line.match_status === 'matched' || !can('accounting.transactions.approve') ? '—' : <div className="flex gap-2"><select aria-label={`Book transaction for statement line ${line.id}`} value={matchSelection[line.id] ?? ''} onChange={(e) => setMatchSelection((current) => ({ ...current, [line.id]: e.target.value }))} className="h-8 rounded border border-input bg-background px-2 text-xs"><option value="">Select transaction</option>{bankTransactions.filter((transaction) => transaction.bank_account_id === line.bank_account_id && !transaction.is_reconciled).map((transaction) => <option key={transaction.id} value={transaction.id}>{transaction.reference_no ?? transaction.id} — {formatPhp(transaction.amount)}</option>)}</select><Button size="sm" variant="outline" disabled={!matchSelection[line.id]} onClick={() => router.post(`/accounting/bank-statements/${line.id}/match`, { bank_transaction_id: matchSelection[line.id] })}>Match</Button></div> },
                ] satisfies DataTableColumn<any>[]}
                emptyMessage="No imported statement lines."
            />

            <DataTable
                title="Cash Inflows & Outflows"
                data={payments}
                rowKey={(p: any) => p.id}
                searchPlaceholder="Search payment #, counterparty, or category..."
                searchValue={(p: any) => `${p.payment_number} ${p.counterparty_name ?? ''} ${p.payment_category} ${p.direction}`}
                columns={[
                    { key: 'payment_number', header: 'Payment #', sortable: true, sortValue: (p: any) => p.payment_number, render: (p: any) => <span className="font-mono text-xs">{p.payment_number}</span> },
                    { key: 'direction', header: 'Direction', render: (p: any) => <Badge variant={p.direction === 'inflow' ? 'default' : 'secondary'} className="capitalize">{p.direction}</Badge> },
                    { key: 'payment_category', header: 'Category', render: (p: any) => <span className="text-xs capitalize">{String(p.payment_category).replace(/_/g, ' ')}</span> },
                    { key: 'counterparty_name', header: 'Counterparty', render: (p: any) => p.counterparty_name ?? '—' },
                    { key: 'payment_date', header: 'Date', render: (p: any) => String(p.payment_date ?? '').slice(0, 10) },
                    { key: 'amount', header: 'Amount', align: 'right', render: (p: any) => <span className="font-semibold tabular-nums">{formatPhp(p.amount)}</span> },
                    { key: 'actions', header: 'Actions', align: 'right', render: (p: any) => p.status === 'posted' && can('accounting.reverse') ? <Button size="sm" variant="ghost" onClick={() => { const reason = window.prompt('Payment reversal reason'); if (reason) router.post(`/accounting/payments/${p.id}/reverse`, { reason }); }}>Reverse</Button> : null },
                ] satisfies DataTableColumn<any>[]}
                printable
            />

            <DataTable
                title="Internal Transfers (Excluded from Company Cash Flow Totals)"
                data={transfers}
                rowKey={(t: any) => t.id}
                columns={[
                    { key: 'transfer_number', header: 'Transfer #', render: (t: any) => <span className="font-mono text-xs">{t.transfer_number}</span> },
                    { key: 'transfer_date', header: 'Date', render: (t: any) => String(t.transfer_date ?? '').slice(0, 10) },
                    { key: 'amount', header: 'Amount', align: 'right', render: (t: any) => <span className="tabular-nums">{formatPhp(t.amount)}</span> },
                    { key: 'memo', header: 'Memo', render: (t: any) => t.memo ?? '—' },
                ] satisfies DataTableColumn<any>[]}
                emptyMessage="No internal transfers recorded."
                printable
            />
        </PageContainer>
    );
}
