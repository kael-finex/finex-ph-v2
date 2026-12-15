import { Head, Link } from '@inertiajs/react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { PageHeader } from '@/components/ui/page-header';
import { formatPhp } from '@/lib/format';

export default function LoanServicingIndex({ accounts }: { accounts: { data: any[] } }) {
    const items = accounts?.data ?? [];

    return (
        <PageContainer width="standard" className="space-y-6 p-6">
            <Head title="Loan Servicing & Accounts" />

            <PageHeader
                title="Loan Servicing & Active Accounts"
                description="Booked loan accounts, payment schedules, principal/interest balances, and payment receipts."
            />

            <Card>
                <CardContent className="pt-6">
                    {items.length === 0 ? (
                        <p className="text-sm text-muted-foreground">No loan accounts booked yet.</p>
                    ) : (
                        <div className="divide-y divide-border text-sm">
                            {items.map((acc) => (
                                <div key={acc.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
                                    <div>
                                        <Link href={`/lending/servicing/${acc.id}`} className="font-semibold text-primary hover:underline">
                                            {acc.account_no}
                                        </Link>
                                        <span className="ml-2">{acc.primary_client?.display_name}</span>
                                        <div className="text-xs text-muted-foreground">
                                            Principal: {formatPhp(acc.principal_amount)} • Receivable O/S: {formatPhp(acc.total_receivable_outstanding)}
                                        </div>
                                    </div>
                                    <Badge variant="outline">{acc.operational_status}</Badge>
                                </div>
                            ))}
                        </div>
                    )}
                </CardContent>
            </Card>
        </PageContainer>
    );
}
