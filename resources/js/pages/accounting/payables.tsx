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

type EditableBill = { id: number; bill_number: string; supplier_invoice_no?: string; bill_date: string; due_date: string; total_amount: string | number; lines?: Array<{ description?: string; quantity?: string | number; unit_price?: string | number; tax_rate?: string | number }> };

function BillEditDialog({ bill, onClose }: { bill: EditableBill; onClose: () => void }) {
    const line = bill.lines?.[0];
    const form = useForm({ supplier_invoice_no: String(bill.supplier_invoice_no ?? ''), bill_date: String(bill.bill_date).slice(0, 10), due_date: String(bill.due_date).slice(0, 10), description: line?.description ?? '', quantity: String(line?.quantity ?? '1'), unit_price: String(line?.unit_price ?? bill.total_amount ?? ''), tax_rate: String(line?.tax_rate ?? '0') });

    return <Dialog open onOpenChange={(open) => !open && onClose()}>
        <DialogContent>
            <DialogHeader><DialogTitle>Edit Draft Bill {bill.bill_number}</DialogTitle></DialogHeader>
            <form onSubmit={(event) => { event.preventDefault(); form.patch(`/accounting/bills/${bill.id}`, { onSuccess: onClose }); }} className="space-y-3">
                <Input placeholder="Supplier invoice #" value={form.data.supplier_invoice_no} onChange={(event) => form.setData('supplier_invoice_no', event.target.value)} />
                <div className="grid grid-cols-2 gap-2"><Input type="date" value={form.data.bill_date} onChange={(event) => form.setData('bill_date', event.target.value)} required /><Input type="date" value={form.data.due_date} onChange={(event) => form.setData('due_date', event.target.value)} required /></div>
                <Input placeholder="Description" value={form.data.description} onChange={(event) => form.setData('description', event.target.value)} required />
                <div className="grid grid-cols-3 gap-2"><Input type="number" step="0.01" value={form.data.quantity} onChange={(event) => form.setData('quantity', event.target.value)} required /><Input type="number" step="0.01" value={form.data.unit_price} onChange={(event) => form.setData('unit_price', event.target.value)} required /><Input type="number" step="0.01" value={form.data.tax_rate} onChange={(event) => form.setData('tax_rate', event.target.value)} /></div>
                <Button type="submit" disabled={form.processing}>Save bill</Button>
            </form>
        </DialogContent>
    </Dialog>;
}

export default function PayablesPage({
    suppliers,
    bills,
    bankAccounts,
    expenseAccounts,
}: {
    suppliers: Array<any>;
    bills: Array<any>;
    bankAccounts: Array<any>;
    expenseAccounts: Array<any>;
}) {
    const { can } = usePermissions();
    const [supOpen, setSupOpen] = useState(false);
    const [billOpen, setBillOpen] = useState(false);
    const [editingBill, setEditingBill] = useState<any | null>(null);
    const [paymentOpen, setPaymentOpen] = useState(false);

    const supForm = useForm({ name: '', tin: '', tax_classification: 'vat_registered', email: '', phone: '', address: '' });
    const billForm = useForm({
        accounting_supplier_id: suppliers[0]?.id ? String(suppliers[0].id) : '',
        supplier_invoice_no: '',
        bill_date: new Date().toISOString().slice(0, 10),
        due_date: new Date(Date.now() + 30 * 86400000).toISOString().slice(0, 10),
        chart_of_account_id: expenseAccounts[0]?.id ? String(expenseAccounts[0].id) : '',
        description: '',
        quantity: '1',
        unit_price: '',
        tax_rate: '0',
        ewt_rate: '0',
    });
    const paymentForm = useForm({ direction: 'outflow', payment_category: 'supplier_payment', counterparty_name: '', payment_date: new Date().toISOString().slice(0, 10), payment_method: 'bank_transfer', bank_account_id: '', amount: '', allocatable_type: 'supplier_bill', allocatable_id: '', idempotency_key: `ap-${Date.now()}`, notes: '' });

    return (
        <PageContainer width="full" className="space-y-6 p-6">
            <Head title="Accounts Payable" />
            <PageHeader
                title="Accounts Payable & Supplier Bills"
                description="Manage suppliers, duplicate-protected vendor bills, withholding taxes, and payment approvals."
                actions={
                    can('accounting.transactions.create') ? (
                        <div className="flex flex-wrap gap-2">
                            <Dialog open={supOpen} onOpenChange={setSupOpen}>
                                <DialogTrigger asChild>
                                    <Button variant="outline" size="sm" className="gap-1"><Plus className="h-4 w-4" /> Supplier</Button>
                                </DialogTrigger>
                                <DialogContent>
                                    <DialogHeader><DialogTitle>New Supplier</DialogTitle></DialogHeader>
                                    <form onSubmit={(e) => { e.preventDefault(); supForm.post('/accounting/suppliers', { onSuccess: () => { supForm.reset(); setSupOpen(false); } }); }} className="space-y-3 pt-2">
                                        <div><Label className="text-xs">Supplier Name</Label><Input value={supForm.data.name} onChange={(e) => supForm.setData('name', e.target.value)} required /></div>
                                        <div><Label className="text-xs">TIN</Label><Input value={supForm.data.tin} onChange={(e) => supForm.setData('tin', e.target.value)} /></div>
                                        <div>
                                            <Label className="text-xs">Tax Classification</Label>
                                            <select value={supForm.data.tax_classification} onChange={(e) => supForm.setData('tax_classification', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs">
                                                <option value="vat_registered">VAT Registered</option><option value="non_vat">Non-VAT</option><option value="exempt">Exempt</option>
                                            </select>
                                        </div>
                                        <Button type="submit" size="sm" disabled={supForm.processing}>Create Supplier</Button>
                                    </form>
                                </DialogContent>
                            </Dialog>
                            {can('accounting.payments.release') && <Dialog open={paymentOpen} onOpenChange={setPaymentOpen}><DialogTrigger asChild><Button variant="outline" size="sm">Record payment</Button></DialogTrigger><DialogContent><DialogHeader><DialogTitle>Allocate Supplier Payment</DialogTitle></DialogHeader><form className="space-y-3" onSubmit={(e) => { e.preventDefault(); paymentForm.post('/accounting/payments', { onSuccess: () => { paymentForm.reset('amount', 'notes'); paymentForm.setData('idempotency_key', `ap-${Date.now()}-${Math.random().toString(36).slice(2)}`); setPaymentOpen(false); } }); }}><select value={paymentForm.data.allocatable_id} onChange={(e) => paymentForm.setData('allocatable_id', e.target.value)} className="h-9 w-full rounded border px-2 text-sm" required><option value="">Select outstanding bill</option>{bills.filter((b) => Number(b.balance_due) > 0 && ['for_payment', 'partially_paid'].includes(b.status)).map((b) => <option key={b.id} value={b.id}>{b.bill_number} — {formatPhp(b.balance_due)}</option>)}</select><select value={paymentForm.data.bank_account_id} onChange={(e) => paymentForm.setData('bank_account_id', e.target.value)} className="h-9 w-full rounded border px-2 text-sm" required><option value="">Select bank account</option>{bankAccounts.map((b) => <option key={b.id} value={b.id}>{b.bank_name} — {b.account_number_masked}</option>)}</select><Input type="date" value={paymentForm.data.payment_date} onChange={(e) => paymentForm.setData('payment_date', e.target.value)} required /><Input placeholder="Counterparty" value={paymentForm.data.counterparty_name} onChange={(e) => paymentForm.setData('counterparty_name', e.target.value)} required /><Input type="number" step="0.01" placeholder="Amount" value={paymentForm.data.amount} onChange={(e) => paymentForm.setData('amount', e.target.value)} required /><Button type="submit" disabled={paymentForm.processing}>Save allocation</Button></form></DialogContent></Dialog>}

                            <Dialog open={billOpen} onOpenChange={setBillOpen}>
                                <DialogTrigger asChild>
                                    <Button size="sm" className="gap-1"><Plus className="h-4 w-4" /> Supplier Bill</Button>
                                </DialogTrigger>
                                <DialogContent>
                                    <DialogHeader><DialogTitle>Record Supplier Bill</DialogTitle></DialogHeader>
                                    <form onSubmit={(e) => { e.preventDefault(); billForm.post('/accounting/bills', { onSuccess: () => { billForm.reset('supplier_invoice_no', 'description', 'unit_price'); setBillOpen(false); } }); }} className="space-y-3 pt-2">
                                        <div>
                                            <Label className="text-xs">Supplier</Label>
                                            <select value={billForm.data.accounting_supplier_id} onChange={(e) => billForm.setData('accounting_supplier_id', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs" required>
                                                <option value="">Select supplier...</option>
                                                {suppliers.map((s) => <option key={s.id} value={s.id}>{s.supplier_code} — {s.name}</option>)}
                                            </select>
                                        </div>
                                        <div><Label className="text-xs">Supplier Invoice #</Label><Input value={billForm.data.supplier_invoice_no} onChange={(e) => billForm.setData('supplier_invoice_no', e.target.value)} /></div>
                                        <div className="grid grid-cols-2 gap-2">
                                            <div><Label className="text-xs">Bill Date</Label><Input type="date" value={billForm.data.bill_date} onChange={(e) => billForm.setData('bill_date', e.target.value)} required /></div>
                                            <div><Label className="text-xs">Due Date</Label><Input type="date" value={billForm.data.due_date} onChange={(e) => billForm.setData('due_date', e.target.value)} required /></div>
                                        </div>
                                        <div>
                                            <Label className="text-xs">Expense / Asset Account</Label>
                                            <select value={billForm.data.chart_of_account_id} onChange={(e) => billForm.setData('chart_of_account_id', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs" required>
                                                {expenseAccounts.map((a) => <option key={a.id} value={a.id}>{a.account_code} — {a.account_name}</option>)}
                                            </select>
                                        </div>
                                        <div><Label className="text-xs">Description</Label><Input value={billForm.data.description} onChange={(e) => billForm.setData('description', e.target.value)} required /></div>
                                        <div className="grid grid-cols-3 gap-2">
                                            <div><Label className="text-xs">Qty</Label><Input type="number" step="0.01" value={billForm.data.quantity} onChange={(e) => billForm.setData('quantity', e.target.value)} required /></div>
                                            <div><Label className="text-xs">Unit Price</Label><Input type="number" step="0.01" value={billForm.data.unit_price} onChange={(e) => billForm.setData('unit_price', e.target.value)} required /></div>
                                            <div><Label className="text-xs">EWT %</Label><Input type="number" step="0.01" value={billForm.data.ewt_rate} onChange={(e) => billForm.setData('ewt_rate', e.target.value)} /></div>
                                        </div>
                                        <Button type="submit" size="sm" disabled={billForm.processing}>Save Draft Bill</Button>
                                    </form>
                                </DialogContent>
                            </Dialog>
                        </div>
                    ) : undefined
                }
            />

            <DataTable
                title="Supplier Statements"
                data={suppliers}
                rowKey={(supplier: any) => supplier.id}
                searchPlaceholder="Search supplier..."
                searchValue={(supplier: any) => `${supplier.supplier_code} ${supplier.name}`}
                columns={[
                    { key: 'supplier_code', header: 'Code', render: (supplier: any) => supplier.supplier_code },
                    { key: 'name', header: 'Supplier', sortable: true, sortValue: (supplier: any) => supplier.name, render: (supplier: any) => supplier.name },
                    { key: 'statement', header: 'Statement', align: 'right', render: (supplier: any) => <Button asChild size="sm" variant="outline"><a href={`/accounting/suppliers/${supplier.id}/statement.csv`}>Download CSV</a></Button> },
                ] satisfies DataTableColumn<any>[]}
            />

            {editingBill && <BillEditDialog key={editingBill.id} bill={editingBill} onClose={() => setEditingBill(null)} />}

            <DataTable
                title="Supplier Bills"
                data={bills}
                rowKey={(b: any) => b.id}
                searchPlaceholder="Search bill # or supplier..."
                searchValue={(b: any) => `${b.bill_number} ${b.supplier_invoice_no ?? ''} ${b.supplier?.name ?? ''} ${b.status}`}
                columns={[
                    { key: 'bill_number', header: 'Bill #', sortable: true, sortValue: (b: any) => b.bill_number, render: (b: any) => <span className="font-mono text-xs">{b.bill_number}</span> },
                    { key: 'supplier', header: 'Supplier', sortable: true, sortValue: (b: any) => b.supplier?.name ?? '', render: (b: any) => b.supplier?.name ?? '—' },
                    { key: 'due_date', header: 'Due Date', render: (b: any) => String(b.due_date ?? '').slice(0, 10) },
                    { key: 'total_amount', header: 'Total', align: 'right', render: (b: any) => <span className="tabular-nums">{formatPhp(b.total_amount)}</span> },
                    { key: 'balance_due', header: 'Balance Due', align: 'right', render: (b: any) => <span className="font-semibold tabular-nums">{formatPhp(b.balance_due)}</span> },
                    { key: 'status', header: 'Status', render: (b: any) => <Badge variant="outline" className="capitalize">{b.status.replace(/_/g, ' ')}</Badge> },
                    {
                        key: 'actions',
                        header: 'Actions',
                        align: 'right',
                        render: (b: any) => <div className="flex justify-end gap-2">{b.status === 'draft' && can('accounting.transactions.create') && <Button size="sm" variant="ghost" onClick={() => setEditingBill(b)}>Edit</Button>}{b.status === 'draft' && can('accounting.transactions.approve') && <Button size="sm" variant="outline" onClick={() => router.post(`/accounting/bills/${b.id}/approve`)}>Approve</Button>}{!['cancelled', 'paid'].includes(b.status) && can('accounting.transactions.create') && <Button size="sm" variant="ghost" onClick={() => { const amount = window.prompt('Debit note amount', String(b.balance_due)); const reason = amount && window.prompt('Reason'); if (amount && reason) router.post(`/accounting/bills/${b.id}/debit-note`, { note_date: new Date().toISOString().slice(0, 10), amount, reason }); }}>Debit note</Button>}{!['cancelled', 'paid'].includes(b.status) && can('accounting.transactions.approve') && <Button size="sm" variant="ghost" onClick={() => { const reason = window.prompt('Cancellation reason'); if (reason) router.post(`/accounting/bills/${b.id}/cancel`, { reason }); }}>Cancel</Button>}</div>,
                    },
                ] satisfies DataTableColumn<any>[]}
                printable
            />
        </PageContainer>
    );
}
