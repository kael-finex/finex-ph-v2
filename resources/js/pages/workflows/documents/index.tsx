import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { DocumentPreviewModal, type GalleryDocumentItem } from '@/components/documents/DocumentPreviewModal';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { DataTable, type LaravelPaginationMeta } from '@/components/ui/data-table';
import { usePermissions } from '@/hooks/use-permissions';

export default function DocumentsIndex({
    documents,
}: {
    documents: { data: any[] } & LaravelPaginationMeta;
}) {
    const { can } = usePermissions();
    const [previewOpen, setPreviewOpen] = useState(false);
    const [previewDocId, setPreviewDocId] = useState<number | null>(null);

    const galleryItems: GalleryDocumentItem[] = documents.data
        .filter((d) => d.versions && d.versions.length > 0)
        .map((d) => ({
            documentId: d.id,
            referenceNo: d.reference_no,
            title: d.title,
            requirementCode: d.document_type?.code ?? null,
            requirementName: d.document_type?.name ?? d.title,
            packGroup: 'completion',
            status: d.status,
            currentVersionNo: d.current_version_no ?? 1,
            versions: d.versions ?? [],
        }));

    return (
        <>
            <Head title="Document Workspace" />
            <div className="p-4 md:p-6">
                <Card>
                    <CardHeader><CardTitle className="text-base">Private Document Workspace</CardTitle></CardHeader>
                    <CardContent>
                        <DataTable
                            title="Private Document Workspace"
                            data={documents.data}
                            rowKey={(d) => d.id}
                            pagination={documents}
                            searchPlaceholder="Search documents..."
                            searchValue={(d) => `${d.reference_no} ${d.title} ${d.document_type?.name ?? ''}`}
                            filters={[
                                {
                                    key: 'status',
                                    label: 'Statuses',
                                    options: [
                                        { value: 'submitted', label: 'Submitted' },
                                        { value: 'verified', label: 'Verified' },
                                        { value: 'rejected', label: 'Rejected' },
                                    ],
                                    match: (d, v) => d.status === v,
                                },
                            ]}
                            columns={[
                                {
                                    key: 'reference_no',
                                    header: 'Ref',
                                    sortable: true,
                                    sortValue: (d) => d.reference_no,
                                    render: (d) => <span className="font-mono text-xs">{d.reference_no}</span>,
                                },
                                {
                                    key: 'title',
                                    header: 'Title',
                                    sortable: true,
                                    sortValue: (d) => d.title,
                                    render: (d) => <span className="font-medium">{d.title}</span>,
                                },
                                {
                                    key: 'type',
                                    header: 'Type',
                                    render: (d) => <span className="text-xs">{d.document_type?.name ?? '—'}</span>,
                                },
                                {
                                    key: 'version',
                                    header: 'Version',
                                    render: (d) => <span className="font-mono text-xs">v{d.current_version_no}</span>,
                                },
                                {
                                    key: 'status',
                                    header: 'Status',
                                    render: (d) => <Badge variant="outline">{d.status}</Badge>,
                                },
                                {
                                    key: 'actions',
                                    header: 'Actions',
                                    align: 'right',
                                    className: 'print:hidden',
                                    render: (d) => (
                                        <div className="inline-flex justify-end gap-1.5">
                                            {d.versions && d.versions.length > 0 && (
                                                <Button size="sm" variant="outline" onClick={() => { setPreviewDocId(d.id); setPreviewOpen(true); }}>
                                                    Preview
                                                </Button>
                                            )}
                                            {can('documents.review') && d.status !== 'verified' && (
                                                <Button size="sm" variant="outline" onClick={() => router.post(`/workflows/documents/${d.id}/review`, { decision: 'verified' })}>Verify</Button>
                                            )}
                                            {can('documents.download') && (
                                                <Button asChild size="sm" variant="ghost"><a href={`/workflows/documents/${d.id}/download`}>Download</a></Button>
                                            )}
                                            {d.workflow_instance && (
                                                <Button asChild size="sm" variant="ghost"><Link href={`/workflows/instances/${d.workflow_instance.id}`}>Workflow</Link></Button>
                                            )}
                                        </div>
                                    ),
                                },
                            ]}
                        />
                    </CardContent>
                </Card>
            </div>
            <DocumentPreviewModal
                open={previewOpen}
                onOpenChange={setPreviewOpen}
                initialDocumentId={previewDocId}
                items={galleryItems}
            />
        </>
    );
}
