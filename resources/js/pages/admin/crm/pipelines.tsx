import { Head, router } from '@inertiajs/react';
import { ArchiveRestore, ArrowDown, ArrowUp, Plus, ShieldCheck, SlidersHorizontal, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { PageContainer } from '@/components/page-container';
import { StageConfigurationModal, type PipelineStageConfig } from '@/components/pipeline/StageConfigurationModal';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

export default function Pipelines({
    stages,
    history,
}: {
    stages: PipelineStageConfig[];
    history: { id: number; action: string; resource_id: number; created_at: string }[];
}) {
    const [modalState, setModalState] = useState<{
        open: boolean;
        pipelineKey: 'leads_provisional' | 'opportunities';
        stage: PipelineStageConfig | null;
        mode: 'create' | 'edit' | 'archive';
    }>({
        open: false,
        pipelineKey: 'leads_provisional',
        stage: null,
        mode: 'create',
    });

    const moveStageOrder = (pipelineKey: 'leads_provisional' | 'opportunities', stageId: number, direction: -1 | 1) => {
        const activeStages = stages
            .filter((s) => s.pipeline_key === pipelineKey && !s.archived_at && s.is_active !== false)
            .sort((a, b) => a.sort_order - b.sort_order);
        const index = activeStages.findIndex((s) => s.id === stageId);
        const swapIndex = index + direction;
        if (index === -1 || swapIndex < 0 || swapIndex >= activeStages.length) return;

        const reordered = [...activeStages];
        const [moved] = reordered.splice(index, 1);
        reordered.splice(swapIndex, 0, moved);

        router.post(
            '/crm/pipeline-stages/reorder',
            {
                pipeline_key: pipelineKey,
                ordered_ids: reordered.map((s) => s.id),
            },
            { preserveScroll: true },
        );
    };

    return (
        <PageContainer width="wide" className="space-y-6 py-6">
            <Head title="CRM Pipelines" />
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="text-2xl font-bold">CRM Pipelines</h1>
                    <p className="text-sm text-muted-foreground">
                        Developer-only organizational pipeline configuration. Business-stage authorization remains separate.
                    </p>
                </div>
            </div>

            {(['leads_provisional', 'opportunities'] as const).map((pipeline) => {
                const pipelineStages = stages
                    .filter((s) => s.pipeline_key === pipeline)
                    .sort((a, b) => a.sort_order - b.sort_order);
                const activeCount = pipelineStages.filter((s) => !s.archived_at && s.is_active !== false).length;

                return (
                    <Card key={pipeline}>
                        <CardHeader className="flex flex-row items-center justify-between gap-3">
                            <CardTitle>{pipeline === 'leads_provisional' ? 'Leads' : 'Opportunities'}</CardTitle>
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                className="gap-1.5"
                                onClick={() =>
                                    setModalState({
                                        open: true,
                                        pipelineKey: pipeline,
                                        stage: null,
                                        mode: 'create',
                                    })
                                }
                            >
                                <Plus className="h-3.5 w-3.5" /> Add Stage
                            </Button>
                        </CardHeader>
                        <CardContent className="space-y-2">
                            {pipelineStages.map((stage, idx) => (
                                <div
                                    key={stage.id}
                                    className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3"
                                >
                                    <div className="flex items-center gap-3">
                                        <span className="h-3 w-3 shrink-0 rounded-full" style={{ backgroundColor: stage.color }} />
                                        <div>
                                            <p className="font-medium">{stage.label}</p>
                                            <p className="text-xs text-muted-foreground">
                                                {stage.stage_key} · {stage.record_count ?? stage.records_count ?? 0} record(s)
                                            </p>
                                        </div>
                                    </div>
                                    <div className="flex flex-wrap items-center gap-1.5">
                                        {stage.is_protected && (
                                            <Badge variant="outline">
                                                <ShieldCheck className="mr-1 h-3 w-3" />
                                                Protected
                                            </Badge>
                                        )}
                                        {stage.archived_at && <Badge variant="secondary">Archived</Badge>}

                                        {!stage.archived_at && (
                                            <>
                                                <Button
                                                    type="button"
                                                    size="icon"
                                                    variant="ghost"
                                                    className="h-7 w-7"
                                                    aria-label={`Move ${stage.label} up`}
                                                    disabled={idx === 0}
                                                    onClick={() => moveStageOrder(pipeline, stage.id, -1)}
                                                >
                                                    <ArrowUp className="h-3.5 w-3.5" />
                                                </Button>
                                                <Button
                                                    type="button"
                                                    size="icon"
                                                    variant="ghost"
                                                    className="h-7 w-7"
                                                    aria-label={`Move ${stage.label} down`}
                                                    disabled={idx >= activeCount - 1}
                                                    onClick={() => moveStageOrder(pipeline, stage.id, 1)}
                                                >
                                                    <ArrowDown className="h-3.5 w-3.5" />
                                                </Button>
                                            </>
                                        )}

                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            className="h-7 gap-1 text-xs"
                                            onClick={() =>
                                                setModalState({
                                                    open: true,
                                                    pipelineKey: pipeline,
                                                    stage,
                                                    mode: 'edit',
                                                })
                                            }
                                        >
                                            <SlidersHorizontal className="h-3 w-3" /> Configure
                                        </Button>

                                        {!stage.is_protected &&
                                            (stage.archived_at ? (
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    className="h-7 gap-1 text-xs text-primary"
                                                    onClick={() =>
                                                        router.post(`/crm/pipeline-stages/${stage.id}/restore`, {}, { preserveScroll: true })
                                                    }
                                                >
                                                    <ArchiveRestore className="h-3 w-3" /> Restore
                                                </Button>
                                            ) : (
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    className="h-7 gap-1 text-xs text-destructive"
                                                    onClick={() =>
                                                        setModalState({
                                                            open: true,
                                                            pipelineKey: pipeline,
                                                            stage,
                                                            mode: 'archive',
                                                        })
                                                    }
                                                >
                                                    <Trash2 className="h-3 w-3" /> Archive
                                                </Button>
                                            ))}
                                    </div>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                );
            })}

            <Card>
                <CardHeader>
                    <CardTitle>Configuration history</CardTitle>
                </CardHeader>
                <CardContent className="space-y-2">
                    {history.map((item) => (
                        <div key={item.id} className="flex justify-between border-b py-2 text-xs">
                            <span>
                                {item.action} · stage {item.resource_id}
                            </span>
                            <span className="text-muted-foreground">{item.created_at}</span>
                        </div>
                    ))}
                </CardContent>
            </Card>

            <StageConfigurationModal
                open={modalState.open}
                onOpenChange={(open) => setModalState((prev) => ({ ...prev, open }))}
                pipelineKey={modalState.pipelineKey}
                stage={modalState.stage}
                allStages={stages}
                initialMode={modalState.mode}
            />
        </PageContainer>
    );
}
