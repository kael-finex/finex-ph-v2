import { router } from '@inertiajs/react';
import { CheckCircle2, Circle } from 'lucide-react';
import { useState } from 'react';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';

type MilestoneKey = 'physical_file_received' | 'cram_stacked' | 'insurance_quote_confirmed' | 'approval_notification_sent';

const MILESTONES: Array<{ key: MilestoneKey; label: string; description: string }> = [
    { key: 'physical_file_received', label: 'Physical file received', description: 'Confirm the physical file arrived at Credit.' },
    { key: 'cram_stacked', label: 'CRAM stacked', description: 'Confirm the Endorsement Pack is stacked in CRAM.' },
    { key: 'insurance_quote_confirmed', label: 'Insurance quote confirmed', description: 'Record the approved insurance quotation before contract processing.' },
    { key: 'approval_notification_sent', label: 'Internal approval notification sent', description: 'Record the same-day notification to the responsible CRO.' },
];

export function OpportunityWorkflowMilestones({ opportunity, canRecord }: { opportunity: any; canRecord: boolean }) {
    const [processing, setProcessing] = useState(false);

    const recordedAt: Record<MilestoneKey, string | null | undefined> = {
        physical_file_received: opportunity.physical_file_received_at,
        cram_stacked: opportunity.cram_stacked_at,
        insurance_quote_confirmed: opportunity.insurance_quote_confirmed_at,
        approval_notification_sent: opportunity.approval_notification_sent_at,
    };

    const record = (key: MilestoneKey) => {
        router.post(`/opportunities/${opportunity.id}/workflow-milestones`, { milestone: key }, {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
        });
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-sm">Workflow evidence</CardTitle>
                <CardDescription>Record operational evidence before advancing the Opportunity. Each milestone is immutable once recorded.</CardDescription>
            </CardHeader>
            <CardContent className="grid gap-2 sm:grid-cols-2">
                {MILESTONES.map((milestone) => {
                    const done = Boolean(recordedAt[milestone.key]);
                    return (
                        <div key={milestone.key} className="flex items-start justify-between gap-3 rounded-lg border p-3 text-xs">
                            <div className="flex min-w-0 gap-2">
                                {done ? <CheckCircle2 className="mt-0.5 h-4 w-4 shrink-0 text-emerald-600" /> : <Circle className="mt-0.5 h-4 w-4 shrink-0 text-muted-foreground" />}
                                <div>
                                    <p className="font-medium">{milestone.label}</p>
                                    <p className="mt-0.5 text-muted-foreground">{done ? `Recorded ${String(recordedAt[milestone.key]).slice(0, 16).replace('T', ' ')}` : milestone.description}</p>
                                </div>
                            </div>
                            {canRecord && !done && (
                                    <Button type="button" size="sm" variant="outline" className="h-7 shrink-0 text-[11px]" disabled={processing} onClick={() => record(milestone.key)}>
                                    Record
                                </Button>
                            )}
                        </div>
                    );
                })}
            </CardContent>
        </Card>
    );
}
