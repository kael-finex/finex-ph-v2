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

export default function PayablesPage({
    suppliers,
    bills,
    expenseAccounts,
}: {
    suppliers: Array<any>;
    bills: Array<any>;
    expenseAccounts: Array<any>;
}) {
    const { can } = usePermissions();
    const [supOpen, setSupOpen] = useState(false);
    const [billOpen, setBillOpen] = useState(false);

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
                        render: (b: any) => can('accounting.transactions.approve') && b.status === 'draft' ? (
                            <Button size="sm" variant="outline" onClick={() => router.post(`/accounting/bills/${b.id}/approve`)}>Approve</Button>
                        ) : null,
                    },
                ] satisfies DataTableColumn<any>[]}
                printable
            />
        </PageContainer>
    );
}
