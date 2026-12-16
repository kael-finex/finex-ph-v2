import { Head, router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { DataTable, type DataTableColumn } from '@/components/ui/data-table';
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { PageHeader } from '@/components/ui/page-header';
import { usePermissions } from '@/hooks/use-permissions';
import { formatPhp } from '@/lib/format';

type EditableInvoice = { id: number; invoice_number: string; invoice_date: string; due_date: string; total_amount: string | number; lines?: Array<{ description?: string; quantity?: string | number; unit_price?: string | number; tax_rate?: string | number }> };

function InvoiceEditDialog({ invoice, onClose }: { invoice: EditableInvoice; onClose: () => void }) {
    const line = invoice.lines?.[0];
    const form = useForm({ invoice_date: String(invoice.invoice_date).slice(0, 10), due_date: String(invoice.due_date).slice(0, 10), description: line?.description ?? '', quantity: String(line?.quantity ?? '1'), unit_price: String(line?.unit_price ?? invoice.total_amount ?? ''), tax_rate: String(line?.tax_rate ?? '0') });

    return <Dialog open onOpenChange={(open) => !open && onClose()}>
        <DialogContent>
            <DialogHeader><DialogTitle>Edit Draft Invoice {invoice.invoice_number}</DialogTitle></DialogHeader>
            <form onSubmit={(event) => { event.preventDefault(); form.patch(`/accounting/invoices/${invoice.id}`, { onSuccess: onClose }); }} className="space-y-3">
                <div className="grid grid-cols-2 gap-2"><div><Label className="text-xs">Invoice Date</Label><Input type="date" value={form.data.invoice_date} onChange={(event) => form.setData('invoice_date', event.target.value)} required /></div><div><Label className="text-xs">Due Date</Label><Input type="date" value={form.data.due_date} onChange={(event) => form.setData('due_date', event.target.value)} required /></div></div>
                <div><Label className="text-xs">Description</Label><Input value={form.data.description} onChange={(event) => form.setData('description', event.target.value)} required /></div>
                <div className="grid grid-cols-3 gap-2"><Input type="number" step="0.01" value={form.data.quantity} onChange={(event) => form.setData('quantity', event.target.value)} required /><Input type="number" step="0.01" value={form.data.unit_price} onChange={(event) => form.setData('unit_price', event.target.value)} required /><Input type="number" step="0.01" value={form.data.tax_rate} onChange={(event) => form.setData('tax_rate', event.target.value)} /></div>
                <Button type="submit" disabled={form.processing}>Save invoice</Button>
            </form>
        </DialogContent>
    </Dialog>;
}

export default function ReceivablesPage({
    customers,
    invoices,
    bankAccounts,
    loanReceivables,
    incomeAccounts,
}: {
    customers: Array<any>;
    invoices: Array<any>;
    bankAccounts: Array<any>;
    loanReceivables: Array<any>;
    incomeAccounts: Array<any>;
}) {
    const { can } = usePermissions();
    const [custOpen, setCustOpen] = useState(false);
    const [invOpen, setInvOpen] = useState(false);
    const [editingInvoice, setEditingInvoice] = useState<any | null>(null);
    const [paymentOpen, setPaymentOpen] = useState(false);

    const custForm = useForm({ name: '', tin: '', email: '', phone: '', billing_address: '' });
    const invForm = useForm({
        accounting_customer_id: customers[0]?.id ? String(customers[0].id) : '',
        invoice_date: new Date().toISOString().slice(0, 10),
        due_date: new Date(Date.now() + 30 * 86400000).toISOString().slice(0, 10),
        chart_of_account_id: incomeAccounts[0]?.id ? String(incomeAccounts[0].id) : '',
        description: '',
        quantity: '1',
        unit_price: '',
        tax_rate: '0',
    });
    const paymentForm = useForm({ direction: 'inflow', payment_category: 'customer_receipt', counterparty_name: '', payment_date: new Date().toISOString().slice(0, 10), payment_method: 'bank_transfer', bank_account_id: '', amount: '', allocatable_type: 'customer_invoice', allocatable_id: '', idempotency_key: `ar-${Date.now()}`, notes: '' });

    return (
        <PageContainer width="full" className="space-y-6 p-6">
            <Head title="Accounts Receivable" />
            <PageHeader
                title="Accounts Receivable & Customer Invoices"
                description="Manage customers, invoices, loan receivables, and collection allocations."
                actions={
                    can('accounting.transactions.create') ? (
                        <div className="flex flex-wrap gap-2">
                            <Dialog open={custOpen} onOpenChange={setCustOpen}>
                                <DialogTrigger asChild>
                                    <Button variant="outline" size="sm" className="gap-1"><Plus className="h-4 w-4" /> Customer</Button>
                                </DialogTrigger>
                                <DialogContent>
                                    <DialogHeader><DialogTitle>New Customer</DialogTitle></DialogHeader>
                                    <form onSubmit={(e) => { e.preventDefault(); custForm.post('/accounting/customers', { onSuccess: () => { custForm.reset(); setCustOpen(false); } }); }} className="space-y-3 pt-2">
                                        <div><Label className="text-xs">Name</Label><Input value={custForm.data.name} onChange={(e) => custForm.setData('name', e.target.value)} required /></div>
                                        <div><Label className="text-xs">TIN</Label><Input value={custForm.data.tin} onChange={(e) => custForm.setData('tin', e.target.value)} /></div>
                                        <div><Label className="text-xs">Email</Label><Input type="email" value={custForm.data.email} onChange={(e) => custForm.setData('email', e.target.value)} /></div>
                                        <Button type="submit" size="sm" disabled={custForm.processing}>Create Customer</Button>
                                    </form>
                                </DialogContent>
                            </Dialog>

                            <Dialog open={invOpen} onOpenChange={setInvOpen}>
                                <DialogTrigger asChild>
                                    <Button size="sm" className="gap-1"><Plus className="h-4 w-4" /> Invoice</Button>
                                </DialogTrigger>
                                <DialogContent>
                                    <DialogHeader><DialogTitle>Create Customer Invoice</DialogTitle></DialogHeader>
                                    <form onSubmit={(e) => { e.preventDefault(); invForm.post('/accounting/invoices', { onSuccess: () => { invForm.reset('description', 'unit_price'); setInvOpen(false); } }); }} className="space-y-3 pt-2">
                                        <div>
                                            <Label className="text-xs">Customer</Label>
                                            <select value={invForm.data.accounting_customer_id} onChange={(e) => invForm.setData('accounting_customer_id', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs" required>
                                                <option value="">Select customer...</option>
                                                {customers.map((c) => <option key={c.id} value={c.id}>{c.customer_code} — {c.name}</option>)}
                                            </select>
                                        </div>
                                        <div className="grid grid-cols-2 gap-2">
                                            <div><Label className="text-xs">Invoice Date</Label><Input type="date" value={invForm.data.invoice_date} onChange={(e) => invForm.setData('invoice_date', e.target.value)} required /></div>
                                            <div><Label className="text-xs">Due Date</Label><Input type="date" value={invForm.data.due_date} onChange={(e) => invForm.setData('due_date', e.target.value)} required /></div>
                                        </div>
                                        <div>
                                            <Label className="text-xs">Income Account</Label>
                                            <select value={invForm.data.chart_of_account_id} onChange={(e) => invForm.setData('chart_of_account_id', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs" required>
                                                {incomeAccounts.map((a) => <option key={a.id} value={a.id}>{a.account_code} — {a.account_name}</option>)}
                                            </select>
                                        </div>
                                        <div><Label className="text-xs">Description</Label><Input value={invForm.data.description} onChange={(e) => invForm.setData('description', e.target.value)} required /></div>
                                        <div className="grid grid-cols-3 gap-2">
                                            <div><Label className="text-xs">Qty</Label><Input type="number" step="0.01" value={invForm.data.quantity} onChange={(e) => invForm.setData('quantity', e.target.value)} required /></div>
                                            <div><Label className="text-xs">Unit Price</Label><Input type="number" step="0.01" value={invForm.data.unit_price} onChange={(e) => invForm.setData('unit_price', e.target.value)} required /></div>
                                            <div><Label className="text-xs">Tax %</Label><Input type="number" step="0.01" value={invForm.data.tax_rate} onChange={(e) => invForm.setData('tax_rate', e.target.value)} /></div>
                                        </div>
                                        <Button type="submit" size="sm" disabled={invForm.processing}>Save Draft Invoice</Button>
                                    </form>
                                </DialogContent>
                            </Dialog>
                            <Dialog open={paymentOpen} onOpenChange={setPaymentOpen}><DialogTrigger asChild><Button variant="outline" size="sm">Record payment</Button></DialogTrigger><DialogContent><DialogHeader><DialogTitle>Allocate Customer Payment</DialogTitle></DialogHeader><form className="space-y-3" onSubmit={(e) => { e.preventDefault(); paymentForm.post('/accounting/payments', { onSuccess: () => { paymentForm.reset('amount', 'notes'); paymentForm.setData('idempotency_key', `ar-${Date.now()}-${Math.random().toString(36).slice(2)}`); setPaymentOpen(false); } }); }}><select value={paymentForm.data.allocatable_id} onChange={(e) => paymentForm.setData('allocatable_id', e.target.value)} className="h-9 w-full rounded border px-2 text-sm" required><option value="">Select outstanding invoice</option>{invoices.filter((i) => Number(i.balance_due) > 0 && ['approved', 'partially_paid'].includes(i.status)).map((i) => <option key={i.id} value={i.id}>{i.invoice_number} — {formatPhp(i.balance_due)}</option>)}</select><select value={paymentForm.data.bank_account_id} onChange={(e) => paymentForm.setData('bank_account_id', e.target.value)} className="h-9 w-full rounded border px-2 text-sm" required><option value="">Select bank account</option>{bankAccounts.map((b) => <option key={b.id} value={b.id}>{b.bank_name} — {b.account_number_masked}</option>)}</select><Input type="date" value={paymentForm.data.payment_date} onChange={(e) => paymentForm.setData('payment_date', e.target.value)} required /><Input placeholder="Counterparty" value={paymentForm.data.counterparty_name} onChange={(e) => paymentForm.setData('counterparty_name', e.target.value)} required /><Input type="number" step="0.01" placeholder="Amount" value={paymentForm.data.amount} onChange={(e) => paymentForm.setData('amount', e.target.value)} required /><Button type="submit" disabled={paymentForm.processing}>Save allocation</Button></form></DialogContent></Dialog>
                        </div>
                    ) : undefined
                }
            />

            <DataTable
                title="Customer Statements"
                data={customers}
                rowKey={(customer: any) => customer.id}
                searchPlaceholder="Search customer..."
                searchValue={(customer: any) => `${customer.customer_code} ${customer.name}`}
                columns={[
                    { key: 'customer_code', header: 'Code', render: (customer: any) => customer.customer_code },
                    { key: 'name', header: 'Customer', sortable: true, sortValue: (customer: any) => customer.name, render: (customer: any) => customer.name },
                    { key: 'statement', header: 'Statement', align: 'right', render: (customer: any) => <Button asChild size="sm" variant="outline"><a href={`/accounting/customers/${customer.id}/statement.csv`}>Download CSV</a></Button> },
                ] satisfies DataTableColumn<any>[]}
            />

            {editingInvoice && <InvoiceEditDialog key={editingInvoice.id} invoice={editingInvoice} onClose={() => setEditingInvoice(null)} />}

            <DataTable
                title="Customer Invoices"
                data={invoices}
                rowKey={(i: any) => i.id}
                searchPlaceholder="Search invoice # or customer..."
                searchValue={(i: any) => `${i.invoice_number} ${i.customer?.name ?? ''} ${i.status}`}
                columns={[
                    { key: 'invoice_number', header: 'Invoice #', sortable: true, sortValue: (i: any) => i.invoice_number, render: (i: any) => <span className="font-mono text-xs">{i.invoice_number}</span> },
                    { key: 'customer', header: 'Customer', sortable: true, sortValue: (i: any) => i.customer?.name ?? '', render: (i: any) => i.customer?.name ?? '—' },
                    { key: 'due_date', header: 'Due Date', sortable: true, sortValue: (i: any) => i.due_date, render: (i: any) => String(i.due_date ?? '').slice(0, 10) },
                    { key: 'total_amount', header: 'Total', align: 'right', sortable: true, sortValue: (i: any) => Number(i.total_amount), render: (i: any) => <span className="tabular-nums">{formatPhp(i.total_amount)}</span> },
                    { key: 'balance_due', header: 'Balance Due', align: 'right', sortable: true, sortValue: (i: any) => Number(i.balance_due), render: (i: any) => <span className="font-semibold tabular-nums">{formatPhp(i.balance_due)}</span> },
                    { key: 'status', header: 'Status', render: (i: any) => <Badge variant="outline" className="capitalize">{i.status.replace(/_/g, ' ')}</Badge> },
                    {
                        key: 'actions',
                        header: 'Actions',
                        align: 'right',
                        render: (i: any) => <div className="flex justify-end gap-2">{i.status === 'draft' && can('accounting.transactions.create') && <Button size="sm" variant="ghost" onClick={() => setEditingInvoice(i)}>Edit</Button>}{i.status === 'draft' && can('accounting.transactions.approve') && <Button size="sm" variant="outline" onClick={() => router.post(`/accounting/invoices/${i.id}/approve`)}>Approve</Button>}{!['void', 'paid'].includes(i.status) && can('accounting.transactions.create') && <Button size="sm" variant="ghost" onClick={() => { const amount = window.prompt('Credit note amount', String(i.balance_due)); const reason = amount && window.prompt('Reason'); if (amount && reason) router.post(`/accounting/invoices/${i.id}/credit-note`, { note_date: new Date().toISOString().slice(0, 10), amount, reason }); }}>Credit note</Button>}{!['void', 'paid'].includes(i.status) && can('accounting.transactions.approve') && <Button size="sm" variant="ghost" onClick={() => { const reason = window.prompt('Cancellation reason'); if (reason) router.post(`/accounting/invoices/${i.id}/cancel`, { reason }); }}>Cancel</Button>}</div>,
                    },
                ] satisfies DataTableColumn<any>[]}
                printable
            />

            <DataTable
                title="Loan Portfolio Receivables"
                data={loanReceivables}
                rowKey={(l: any) => l.id}
                searchPlaceholder="Search loan account or borrower..."
                searchValue={(l: any) => `${l.account_no} ${l.primary_client?.display_name ?? ''} ${l.operational_status}`}
                columns={[
                    { key: 'account_no', header: 'Loan #', sortable: true, sortValue: (l: any) => l.account_no, render: (l: any) => <span className="font-mono text-xs">{l.account_no}</span> },
                    { key: 'client', header: 'Borrower', sortable: true, sortValue: (l: any) => l.primary_client?.display_name ?? '', render: (l: any) => l.primary_client?.display_name ?? '—' },
                    { key: 'principal_outstanding', header: 'Principal O/S', align: 'right', render: (l: any) => <span className="tabular-nums">{formatPhp(l.principal_outstanding)}</span> },
                    { key: 'interest_outstanding', header: 'Interest O/S', align: 'right', render: (l: any) => <span className="tabular-nums">{formatPhp(l.interest_outstanding)}</span> },
                    { key: 'total_receivable_outstanding', header: 'Total O/S', align: 'right', render: (l: any) => <span className="font-semibold tabular-nums">{formatPhp(l.total_receivable_outstanding)}</span> },
                    { key: 'operational_status', header: 'Status', render: (l: any) => <Badge variant="outline">{l.operational_status}</Badge> },
                ] satisfies DataTableColumn<any>[]}
                printable
            />
        </PageContainer>
    );
}
