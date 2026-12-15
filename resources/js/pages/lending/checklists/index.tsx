import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { PageHeader } from '@/components/ui/page-header';

export default function ChecklistCatalogIndex({ items, canReview }: { items: any[]; canReview: boolean }) {
    const [edits, setEdits] = useState<Record<number, { title: string; level: string; status: string }>>({});

    return (
        <PageContainer width="wide" className="space-y-6 p-6">
            <Head title="Industry Checklist Catalog (E/C/V)" />

            <PageHeader
                title="48-Item Industry Requirement Catalog (E01–E26, C01–C14, V01–V08)"
                description="Configurable CAD requirement catalog distinguishing Endorsement Pack (26), Completion Pack (14), and CRO/CI (8) items."
            />

            <Card className="border-amber-500/40 bg-amber-500/5">
                <CardHeader className="pb-2">
                    <CardTitle className="text-sm">Open CAD Policy Questions (Pending Stakeholder Confirmation)</CardTitle>
                    <CardDescription className="text-xs">
                        1) Financial Services & Nonprofit eligibility • 2) V01–V08 pre-acceptance rules • 3) Audited FS threshold • 4) Missing license endorsement blocking • 5) Multi-business industry classification.
                    </CardDescription>
                </CardHeader>
            </Card>

            <Card>
                <CardContent className="divide-y divide-border pt-4 text-sm">
                    {items.map((item) => {
                        const ed = edits[item.id] ?? {
                            title: item.title,
                            level: item.default_requirement_level,
                            status: item.cad_review_status,
                        };
                        return (
                            <div key={item.id} className="flex flex-wrap items-center justify-between gap-3 py-2.5">
                                <div className="flex min-w-0 flex-1 items-center gap-2">
                                    <Badge variant="outline">{item.item_code}</Badge>
                                    <Badge variant="secondary" className="text-[10px]">{item.pack_group}</Badge>
                                    {canReview ? (
                                        <Input
                                            value={ed.title}
                                            onChange={(e) => setEdits({ ...edits, [item.id]: { ...ed, title: e.target.value } })}
                                            className="h-8 max-w-md text-xs"
                                        />
                                    ) : (
                                        <span className="truncate">{item.title}</span>
                                    )}
                                </div>
                                {canReview ? (
                                    <div className="flex items-center gap-2">
                                        <select
                                            value={ed.level}
                                            onChange={(e) => setEdits({ ...edits, [item.id]: { ...ed, level: e.target.value } })}
                                            className="h-8 rounded border border-input bg-background px-2 text-xs"
                                        >
                                            <option value="required">Required</option>
                                            <option value="if_applicable">If Applicable</option>
                                            <option value="conditional">Conditional</option>
                                            <option value="not_applicable">N/A</option>
                                        </select>
                                        <select
                                            value={ed.status}
                                            onChange={(e) => setEdits({ ...edits, [item.id]: { ...ed, status: e.target.value } })}
                                            className="h-8 rounded border border-input bg-background px-2 text-xs"
                                        >
                                            <option value="pending_cad_review">Pending Review</option>
                                            <option value="agreed">Agreed</option>
                                            <option value="changed">Changed</option>
                                            <option value="removed">Removed</option>
                                            <option value="added">Added</option>
                                        </select>
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            className="h-8 text-xs"
                                            onClick={() => router.post(`/lending/checklists/${item.id}/review`, {
                                                title: ed.title,
                                                default_requirement_level: ed.level,
                                                cad_review_status: ed.status,
                                            })}
                                        >
                                            Save
                                        </Button>
                                    </div>
                                ) : (
                                    <Badge variant="outline">{item.cad_review_status}</Badge>
                                )}
                            </div>
                        );
                    })}
                </CardContent>
            </Card>
        </PageContainer>
    );
}
