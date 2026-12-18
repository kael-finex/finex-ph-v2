import { Check } from 'lucide-react';

const STAGE_TO_TAB: Record<string, string> = {
    review: 'Requirements & Documents',
    verification: 'KYC & Compliance',
    for_schedule: 'Credit Investigation',
    scheduled: 'Credit Investigation',
    analysis_compliance: 'Financial Assessment',
    for_approval: 'Credit Approval',
    final_requirements: 'Requirements & Documents',
    processing_contract: 'Loan Documentation',
    processing_insurance: 'Insurance',
    disbursement: 'Disbursement',
    closeout: 'Loan Documentation',
    closed: 'Overview',
    lost: 'Overview',
};

export function OpportunityLifecycleStepper({
    stages,
    currentStage,
    onSelectSection,
}: {
    stages: Array<{ stage_key: string; label: string; sort_order: number }>;
    currentStage: string;
    onSelectSection: (tab: string) => void;
}) {
    const activeStages = stages.filter((s) => s.stage_key !== 'lost');
    const currentIndex = activeStages.findIndex((s) => s.stage_key === currentStage);
    const isLost = currentStage === 'lost';

    return (
        <div className="rounded-xl border border-border bg-card px-4 py-3">
            <div className="mb-2 flex items-center justify-between text-[11px] font-semibold tracking-wide text-muted-foreground uppercase">
                <span>Lending Lifecycle</span>
                {isLost && <span className="text-destructive">Terminal Outcome: Lost</span>}
            </div>
            <div className="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-7">
                {activeStages.map((stage, idx) => {
                    const isCompleted = !isLost && currentIndex > idx;
                    const isCurrent = !isLost && currentIndex === idx;
                    const targetTab = STAGE_TO_TAB[stage.stage_key] ?? 'Overview';

                    return (
                        <button
                            key={stage.stage_key}
                            type="button"
                            onClick={() => onSelectSection(targetTab)}
                            className={`group flex items-center gap-2 rounded-lg border px-2.5 py-2 text-left transition ${
                                isCurrent
                                    ? 'border-amber-500/60 bg-amber-500/10 text-foreground'
                                    : isCompleted
                                      ? 'border-primary/30 bg-primary-subtle/60 text-foreground hover:border-primary'
                                      : 'border-border/70 bg-muted/20 text-muted-foreground hover:border-border hover:text-foreground'
                            }`}
                        >
                            <span
                                className={`flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-semibold ${
                                    isCurrent
                                        ? 'bg-amber-500 text-white'
                                        : isCompleted
                                          ? 'bg-primary text-primary-foreground'
                                          : 'bg-muted text-muted-foreground'
                                }`}
                            >
                                {isCompleted ? <Check className="h-3.5 w-3.5" /> : idx + 1}
                            </span>
                            <span className="truncate text-xs font-medium">{stage.label}</span>
                        </button>
                    );
                })}
            </div>
        </div>
    );
}
