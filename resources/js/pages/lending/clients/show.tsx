import { Head, Link, router } from '@inertiajs/react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { PageHeader } from '@/components/ui/page-header';
import { usePermissions } from '@/hooks/use-permissions';
import { formatPhp } from '@/lib/format';

export default function ClientShow({ client }: { client: any }) {
    const { can } = usePermissions();

    return (
        <PageContainer width="standard" className="space-y-6 p-6">
            <Head title={`${client.client_code} — ${client.display_name}`} />

            <PageHeader
                title={`${client.client_code} — ${client.display_name}`}
                description={`Client Type: ${client.client_type} • Status: ${client.status}`}
                actions={
                    <Button asChild variant="outline" size="sm">
                        <Link href="/lending/clients">Back to Clients</Link>
                    </Button>
                }
            />

            {client.duplicate_review_status === 'pending_review' && (
                <Card className="border-amber-500/50 bg-amber-500/5">
                    <CardHeader>
                        <CardTitle className="text-sm">Potential Duplicate Client Detected</CardTitle>
                    </CardHeader>
                    <CardContent className="flex flex-wrap items-center justify-between gap-3 text-sm">
                        <span>
                            Matches existing client {client.duplicate_of?.client_code} ({client.duplicate_of?.display_name}).
                        </span>
                        {can('clients.review-duplicates') && (
                            <div className="flex gap-2">
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={() => router.post(`/lending/clients/${client.id}/review-duplicate`, { decision: 'confirmed_unique' })}
                                >
                                    Confirm Unique
                                </Button>
                                <Button
                                    size="sm"
                                    variant="destructive"
                                    onClick={() => router.post(`/lending/clients/${client.id}/review-duplicate`, { decision: 'merged', duplicate_of_client_id: client.duplicate_of_client_id })}
                                >
                                    Mark Merged (Deactivate)
                                </Button>
                            </div>
                        )}
                    </CardContent>
                </Card>
            )}

            <div className="grid gap-4 md:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Profile Summary</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        <div><span className="text-muted-foreground">Email:</span> {client.email ?? '—'}</div>
                        <div><span className="text-muted-foreground">Phone:</span> {client.phone ?? '—'}</div>
                        <div><span className="text-muted-foreground">Assigned CRO:</span> {client.assigned_cro?.name ?? 'Unassigned'}</div>
                        {client.individual_borrower && (
                            <>
                                <div><span className="text-muted-foreground">ID (Masked):</span> {client.individual_borrower.id_number_masked ?? '—'}</div>
                                <div><span className="text-muted-foreground">Employment:</span> {client.individual_borrower.employment_status ?? '—'}</div>
                            </>
                        )}
                        {client.corporate_client && (
                            <>
                                <div><span className="text-muted-foreground">Trade Name:</span> {client.corporate_client.trade_name ?? '—'}</div>
                                <div><span className="text-muted-foreground">Registration (Masked):</span> {client.corporate_client.registration_number_masked ?? '—'}</div>
                                <div><span className="text-muted-foreground">Industry Code:</span> {client.corporate_client.industry_code ?? '—'}</div>
                            </>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Loan Applications</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {(client.loan_applications ?? []).length === 0 ? (
                            <p className="text-muted-foreground">No loan applications yet.</p>
                        ) : (
                            client.loan_applications.map((app: any) => (
                                <div key={app.id} className="flex items-center justify-between rounded border p-2">
                                    <Link href={`/lending/applications/${app.id}`} className="font-medium text-primary hover:underline">
                                        {app.application_no}
                                    </Link>
                                    <div className="flex items-center gap-2">
                                        <span className="tabular-nums">{formatPhp(app.requested_amount)}</span>
                                        <Badge variant="outline">{app.status}</Badge>
                                    </div>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            </div>
        </PageContainer>
    );
}
