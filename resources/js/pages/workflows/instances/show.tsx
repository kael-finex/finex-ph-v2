import { Head, router, useForm } from '@inertiajs/react';
import { Bell, CheckCircle2, FileText, ShieldCheck } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { usePermissions } from '@/hooks/use-permissions';
import AppLayout from '@/layouts/app-layout';

export default function WorkflowInstanceShow({
    instance,
    comments,
    activities,
    isFollowing,
    documentTypes,
}: {
    instance: any;
    comments: any[];
    activities: any[];
    isFollowing: boolean;
    documentTypes: Array<{ id: number; code: string; name: string }>;
}) {
    const { can } = usePermissions();
    const commentForm = useForm({ body: '' });
    const taskForm = useForm({ title: '', priority: 'normal' });
    const docForm = useForm<{ document_type_id: number; title: string; file: File | null }>({
        document_type_id: documentTypes[0]?.id ?? 0,
        title: '',
        file: null,
    });
    const actForm = useForm({ activity_type: 'call', summary: '', scheduled_date: new Date().toISOString().slice(0, 10) });

    return (
        <AppLayout breadcrumbs={[{ title: 'Workflows', href: '/workflows/instances' }, { title: instance.reference_no, href: `/workflows/instances/${instance.id}` }]}>
            <Head title={`${instance.reference_no} — ${instance.title}`} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Card>
                    <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-3">
                        <div>
                            <div className="flex items-center gap-2">
                                <span className="font-mono text-xs text-muted-foreground">{instance.reference_no}</span>
                                <Badge>{instance.status}</Badge>
                                {instance.is_demo && <Badge variant="outline">Demo</Badge>}
                            </div>
                            <CardTitle className="mt-1">{instance.title}</CardTitle>
                            <p className="text-xs text-muted-foreground">
                                Step: {instance.current_step?.step_code} ({instance.current_step?.title}) • Dept: {instance.assigned_department?.name ?? '—'}
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Button size="sm" variant="outline" onClick={() => router.post(`/workflows/instances/${instance.id}/follow`)}>
                                <Bell className="mr-1 h-3.5 w-3.5" /> {isFollowing ? 'Following' : 'Follow'}
                            </Button>
                            {can('approvals.request') && (
                                <Button size="sm" variant="secondary" onClick={() => router.post(`/workflows/instances/${instance.id}/approvals`, { approval_type: 'workflow_gate' })}>
                                    <ShieldCheck className="mr-1 h-3.5 w-3.5" /> Request Approval
                                </Button>
                            )}
                            {can('workflow-instances.transition') &&
                                instance.current_step?.outgoing_transitions?.map((tr: any) => (
                                    <Button
                                        key={tr.id}
                                        size="sm"
                                        onClick={() => router.post(`/workflows/instances/${instance.id}/transition`, { transition_id: tr.id, version_lock: instance.version_lock })}
                                    >
                                        {tr.name}
                                    </Button>
                                ))}
                        </div>
                    </CardHeader>
                </Card>

                <div className="grid gap-6 lg:grid-cols-3">
                    <div className="space-y-6 lg:col-span-2">
                        <Card>
                            <CardHeader><CardTitle className="flex items-center gap-2 text-base"><FileText className="h-4 w-4" /> Documents ({instance.documents.length})</CardTitle></CardHeader>
                            <CardContent className="space-y-4">
                                {can('documents.upload') && (
                                    <form
                                        onSubmit={(e) => {
                                            e.preventDefault();
                                            docForm.post(`/workflows/instances/${instance.id}/documents`, { forceFormData: true, onSuccess: () => docForm.reset('title', 'file') });
                                        }}
                                        className="flex flex-wrap items-center gap-2"
                                    >
                                        <select className="h-9 rounded-md border bg-background px-2 text-xs" value={docForm.data.document_type_id} onChange={(e) => docForm.setData('document_type_id', Number(e.target.value))}>
                                            {documentTypes.map((dt) => <option key={dt.id} value={dt.id}>{dt.code} — {dt.name}</option>)}
                                        </select>
                                        <Input placeholder="Document title" value={docForm.data.title} onChange={(e) => docForm.setData('title', e.target.value)} className="w-44" required />
                                        <Input type="file" onChange={(e) => docForm.setData('file', e.target.files?.[0] ?? null)} className="w-52" required />
                                        <Button type="submit" size="sm" disabled={docForm.processing}>Upload</Button>
                                    </form>
                                )}
                                {instance.documents.map((doc: any) => (
                                    <div key={doc.id} className="flex items-center justify-between rounded border p-2.5 text-sm">
                                        <div>
                                            <span className="font-medium">{doc.title}</span>
                                            <div className="text-xs text-muted-foreground">{doc.document_type?.name} • v{doc.current_version_no} • {doc.status}</div>
                                        </div>
                                        <div className="flex gap-1.5">
                                            {can('documents.review') && doc.status !== 'verified' && (
                                                <Button size="sm" variant="outline" onClick={() => router.post(`/workflows/documents/${doc.id}/review`, { decision: 'verified' })}>Verify</Button>
                                            )}
                                            {can('documents.download') && (
                                                <Button asChild size="sm" variant="ghost"><a href={`/workflows/documents/${doc.id}/download`}>Download</a></Button>
                                            )}
                                        </div>
                                    </div>
                                ))}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader><CardTitle className="flex items-center gap-2 text-base"><CheckCircle2 className="h-4 w-4" /> Tasks ({instance.tasks.length}) & Approvals ({instance.approval_requests.length})</CardTitle></CardHeader>
                            <CardContent className="space-y-3">
                                {can('tasks.create') && (
                                    <form onSubmit={(e) => { e.preventDefault(); taskForm.post(`/workflows/instances/${instance.id}/tasks`, { onSuccess: () => taskForm.reset('title') }); }} className="flex gap-2">
                                        <Input placeholder="New task title..." value={taskForm.data.title} onChange={(e) => taskForm.setData('title', e.target.value)} required />
                                        <Button type="submit" size="sm">Add Task</Button>
                                    </form>
                                )}
                                {instance.tasks.map((t: any) => (
                                    <div key={t.id} className="flex items-center justify-between rounded border p-2 text-sm">
                                        <span>{t.reference_no}: {t.title}</span>
                                        <div className="flex items-center gap-2">
                                            <Badge variant="outline">{t.status}</Badge>
                                            {can('tasks.complete') && t.status !== 'completed' && (
                                                <Button size="sm" variant="outline" onClick={() => router.post(`/workflows/tasks/${t.id}/complete`)}>Complete</Button>
                                            )}
                                        </div>
                                    </div>
                                ))}
                            </CardContent>
                        </Card>
                    </div>

                    <div className="space-y-6">
                        <Card>
                            <CardHeader><CardTitle className="text-base">Chatter & Timeline</CardTitle></CardHeader>
                            <CardContent className="space-y-3">
                                {can('chatter.comment') && (
                                    <form onSubmit={(e) => { e.preventDefault(); commentForm.post(`/workflows/instances/${instance.id}/comments`, { onSuccess: () => commentForm.reset('body') }); }} className="flex gap-2">
                                        <Input placeholder="Internal comment..." value={commentForm.data.body} onChange={(e) => commentForm.setData('body', e.target.value)} required />
                                        <Button type="submit" size="sm">Post</Button>
                                    </form>
                                )}
                                <div className="max-h-64 space-y-2 overflow-y-auto">
                                    {comments.map((c) => (
                                        <div key={c.id} className="rounded border p-2 text-xs">
                                            <div className="font-medium">{c.author?.name ?? 'System'} {c.is_system_generated && <Badge variant="outline" className="ml-1 text-[9px]">System</Badge>}</div>
                                            <div className="mt-1 text-muted-foreground">{c.body}</div>
                                        </div>
                                    ))}
                                </div>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader><CardTitle className="text-base">Activities ({activities.length})</CardTitle></CardHeader>
                            <CardContent className="space-y-2">
                                {can('activities.create') && (
                                    <form onSubmit={(e) => { e.preventDefault(); actForm.post(`/workflows/instances/${instance.id}/activities`, { onSuccess: () => actForm.reset('summary') }); }} className="space-y-2">
                                        <Input placeholder="Schedule follow-up..." value={actForm.data.summary} onChange={(e) => actForm.setData('summary', e.target.value)} required />
                                        <Button type="submit" size="sm" className="w-full">Schedule Activity</Button>
                                    </form>
                                )}
                                {activities.map((a) => (
                                    <div key={a.id} className="flex items-center justify-between rounded border p-2 text-xs">
                                        <span>{a.summary} ({a.status})</span>
                                        {a.status === 'planned' && can('activities.complete') && (
                                            <Button size="sm" variant="ghost" onClick={() => router.post(`/workflows/activities/${a.id}/complete`)}>Done</Button>
                                        )}
                                    </div>
                                ))}
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
