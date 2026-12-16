import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { DocumentPreviewModal, type GalleryDocumentItem } from '@/components/documents/DocumentPreviewModal';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { usePermissions } from '@/hooks/use-permissions';

export default function DocumentsIndex({
    documents,
}: {
    documents: { data: any[] };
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
                        <table className="w-full text-left text-sm">
                            <thead><tr className="border-b text-muted-foreground"><th className="py-2">Ref</th><th>Title</th><th>Type</th><th>Version</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                {documents.data.map((d) => (
                                    <tr key={d.id} className="border-b last:border-0">
                                        <td className="py-2 font-mono text-xs">{d.reference_no}</td>
                                        <td className="font-medium">{d.title}</td>
                                        <td className="text-xs">{d.document_type?.name}</td>
                                        <td>v{d.current_version_no}</td>
                                        <td><Badge variant="outline">{d.status}</Badge></td>
                                        <td className="flex justify-end gap-1.5 py-2">
                                            {d.versions && d.versions.length > 0 && (
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() => {
                                                        setPreviewDocId(d.id);
                                                        setPreviewOpen(true);
                                                    }}
                                                >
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
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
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
