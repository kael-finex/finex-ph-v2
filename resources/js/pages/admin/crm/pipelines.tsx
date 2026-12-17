import { Head, router } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

type Stage = {
    id: number; pipeline_key: string; stage_key: string; label: string; color: string; sort_order: number;
    is_protected: boolean; is_active: boolean; archived_at?: string | null; record_count: number;
    description?: string | null;
};

export default function Pipelines({ stages, history }: { stages: Stage[]; history: { id: number; action: string; resource_id: number; created_at: string }[] }) {
    return <PageContainer width="wide" className="space-y-6 py-6">
        <Head title="CRM Pipelines" />
        <div><h1 className="text-2xl font-bold">CRM Pipelines</h1><p className="text-sm text-muted-foreground">Developer-only organizational pipeline configuration. Business-stage authorization remains separate.</p></div>
        {['leads_provisional', 'opportunities'].map((pipeline) => <Card key={pipeline}>
            <CardHeader><CardTitle>{pipeline === 'leads_provisional' ? 'Leads' : 'Opportunities'}</CardTitle></CardHeader>
            <CardContent className="space-y-2">{stages.filter((s) => s.pipeline_key === pipeline).map((stage) => <div key={stage.id} className="flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3">
                <div className="flex items-center gap-3"><span className="h-3 w-3 rounded-full" style={{ backgroundColor: stage.color }} /><div><p className="font-medium">{stage.label}</p><p className="text-xs text-muted-foreground">{stage.stage_key} · {stage.record_count} record(s)</p></div></div>
                <div className="flex items-center gap-2">{stage.is_protected && <Badge variant="outline"><ShieldCheck className="mr-1 h-3 w-3" />Protected</Badge>}{stage.archived_at && <Badge variant="secondary">Archived</Badge>}{!stage.is_protected && (stage.archived_at ? <button className="text-xs text-primary" onClick={() => router.post(`/crm/pipeline-stages/${stage.id}/restore`)}>Restore</button> : <button className="text-xs text-destructive" onClick={() => router.post(`/crm/pipeline-stages/${stage.id}/archive`)}>Archive</button>)}</div>
            </div>)}</CardContent>
        </Card>)}
        <Card><CardHeader><CardTitle>Configuration history</CardTitle></CardHeader><CardContent className="space-y-2">{history.map((item) => <div key={item.id} className="flex justify-between border-b py-2 text-xs"><span>{item.action} · stage {item.resource_id}</span><span className="text-muted-foreground">{item.created_at}</span></div>)}</CardContent></Card>
    </PageContainer>;
}
