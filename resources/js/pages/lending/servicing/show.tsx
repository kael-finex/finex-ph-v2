import { Head, Link, useForm } from '@inertiajs/react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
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

            <Card>
                <CardHeader>
                    <CardTitle className="text-base">Repayment Schedule</CardTitle>
                </CardHeader>
                <CardContent className="overflow-x-auto">
                    <table className="w-full text-left text-xs">
                        <thead className="border-b text-muted-foreground">
                            <tr>
                                <th className="py-2">#</th>
                                <th>Due Date</th>
                                <th>Principal</th>
                                <th>Interest</th>
                                <th>Total Due</th>
                                <th>Paid (P+I)</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {(account.installments ?? []).map((inst: any) => (
                                <tr key={inst.id}>
                                    <td className="py-2 tabular-nums">{inst.installment_no}</td>
                                    <td>{inst.due_date?.slice(0, 10)}</td>
                                    <td className="tabular-nums">{formatPhp(inst.principal_due)}</td>
                                    <td className="tabular-nums">{formatPhp(inst.interest_due)}</td>
                                    <td className="font-medium tabular-nums">{formatPhp(inst.total_due)}</td>
                                    <td className="tabular-nums">{formatPhp(Number(inst.principal_paid) + Number(inst.interest_paid))}</td>
                                    <td><Badge variant="outline">{inst.status}</Badge></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </CardContent>
            </Card>
        </PageContainer>
    );
}
