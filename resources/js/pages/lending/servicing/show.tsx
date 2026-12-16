import { Head, Link, useForm } from '@inertiajs/react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { DataTable, type DataTableColumn, type DataTableFilterDef } from '@/components/ui/data-table';
import { Input } from '@/components/ui/input';
import { PageHeader } from '@/components/ui/page-header';
import { formatPhp } from '@/lib/format';

export default function LoanServicingShow({ account, canRecordPayment }: { account: any; canRecordPayment: boolean }) {
    const payForm = useForm({
        amount: '',
        payment_date: new Date().toISOString().slice(0, 10),
        payment_method: 'cheque',
        idempotency_key: `PAY-${Date.now()}`,
        reference_no: '',
    });

    return (
        <PageContainer width="wide" className="space-y-6 p-6">
            <Head title={`${account.account_no} — Loan Account`} />

            <PageHeader
                title={`${account.account_no} — ${account.primary_client?.display_name}`}
                description={`Status: ${account.operational_status} • Principal O/S: ${formatPhp(account.principal_outstanding)} • Total Receivable O/S: ${formatPhp(account.total_receivable_outstanding)}`}
                actions={
                    <Button asChild variant="outline" size="sm">
                        <Link href="/lending/servicing">Back to Accounts</Link>
                    </Button>
                }
            />

            {canRecordPayment && (
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Post Payment Receipt</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                payForm.post(`/lending/servicing/${account.id}/payments`, {
                                    onSuccess: () => payForm.setData({ ...payForm.data, amount: '', reference_no: '', idempotency_key: `PAY-${Date.now()}` }),
                                });
                            }}
                            className="grid gap-2 sm:grid-cols-5"
                        >
                            <Input type="number" step="0.01" min="0.01" placeholder="Amount (PHP)" value={payForm.data.amount} onChange={(e) => payForm.setData('amount', e.target.value)} required />
                            <Input type="date" value={payForm.data.payment_date} onChange={(e) => payForm.setData('payment_date', e.target.value)} required />
                            <select value={payForm.data.payment_method} onChange={(e) => payForm.setData('payment_method', e.target.value)} className="h-9 rounded-md border border-input bg-background px-2 text-sm">
                                <option value="cheque">Cheque</option>
                                <option value="bank_transfer">Bank Transfer</option>
                                <option value="cash">Cash</option>
                            </select>
                            <Input placeholder="Reference #" value={payForm.data.reference_no} onChange={(e) => payForm.setData('reference_no', e.target.value)} />
                            <Button type="submit" size="sm" disabled={payForm.processing}>Post Payment</Button>
                        </form>
                    </CardContent>
                </Card>
            )}

            <DataTable
                title="Repayment Schedule"
                data={account.installments ?? []}
                rowKey={(inst: any) => inst.id}
                searchPlaceholder="Search installment #, date, or status..."
                searchValue={(inst: any) => `${inst.installment_no} ${inst.due_date ?? ''} ${inst.status ?? ''}`}
                filters={[
                    {
                        key: 'status',
                        label: 'Status',
                        options: Array.from(new Set((account.installments ?? []).map((i: any) => i.status).filter(Boolean))).map((s) => ({
                            value: String(s),
                            label: String(s),
                        })),
                        match: (i: any, val) => i.status === val,
                    } satisfies DataTableFilterDef<any>,
                ]}
                columns={[
                    {
                        key: 'installment_no',
                        header: '#',
                        sortable: true,
                        sortValue: (inst: any) => Number(inst.installment_no),
                        render: (inst: any) => <span className="tabular-nums">{inst.installment_no}</span>,
                    },
                    {
                        key: 'due_date',
                        header: 'Due Date',
                        sortable: true,
                        sortValue: (inst: any) => inst.due_date ?? '',
                        render: (inst: any) => inst.due_date?.slice(0, 10) ?? '—',
                    },
                    {
                        key: 'principal_due',
                        header: 'Principal',
                        align: 'right',
                        sortable: true,
                        sortValue: (inst: any) => Number(inst.principal_due),
                        render: (inst: any) => <span className="tabular-nums">{formatPhp(inst.principal_due)}</span>,
                    },
                    {
                        key: 'interest_due',
                        header: 'Interest',
                        align: 'right',
                        sortable: true,
                        sortValue: (inst: any) => Number(inst.interest_due),
                        render: (inst: any) => <span className="tabular-nums">{formatPhp(inst.interest_due)}</span>,
                    },
                    {
                        key: 'total_due',
                        header: 'Total Due',
                        align: 'right',
                        sortable: true,
                        sortValue: (inst: any) => Number(inst.total_due),
                        render: (inst: any) => <span className="font-medium tabular-nums">{formatPhp(inst.total_due)}</span>,
                    },
                    {
                        key: 'paid',
                        header: 'Paid (P+I)',
                        align: 'right',
                        sortable: true,
                        sortValue: (inst: any) => Number(inst.principal_paid) + Number(inst.interest_paid),
                        render: (inst: any) => (
                            <span className="tabular-nums">{formatPhp(Number(inst.principal_paid) + Number(inst.interest_paid))}</span>
                        ),
                    },
                    {
                        key: 'status',
                        header: 'Status',
                        sortable: true,
                        sortValue: (inst: any) => inst.status ?? '',
                        render: (inst: any) => <Badge variant="outline">{inst.status}</Badge>,
                    },
                ] satisfies DataTableColumn<any>[]}
                printable
            />
        </PageContainer>
    );
}
