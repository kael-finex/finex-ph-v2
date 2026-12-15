import { ChevronDown, ChevronRight, FileText, Info } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';

export interface ChecklistPreviewItem {
    mapping_id: number;
    requirement_catalog_item_id: number;
    item_code: string;
    title: string;
    pack_group: 'endorsement' | 'completion' | 'industry_proposed';
    requirement_level: string;
    approval_status: string;
    is_provisional: boolean;
    responsible_role: string | null;
}

export interface IndustryChecklistPreviewData {
    industry: { id: number; code: string; name: string };
    template: {
        id: number;
        version_no: number;
        status: string;
        source_reference: string;
        checklist_code: string | null;
        is_active: boolean;
    } | null;
    groups: {
        endorsement: ChecklistPreviewItem[];
        completion: ChecklistPreviewItem[];
        industry_proposed: ChecklistPreviewItem[];
    };
    counts: {
        endorsement: number;
        completion: number;
        industry_proposed: number;
        total: number;
    };
}

interface IndustryChecklistPreviewProps {
    preview: IndustryChecklistPreviewData | null;
    loading: boolean;
}

export function IndustryChecklistPreview({ preview, loading }: IndustryChecklistPreviewProps) {
    const [openGroups, setOpenGroups] = useState<Record<string, boolean>>({
        endorsement: false,
        completion: false,
        industry_proposed: true,
    });

    const toggleGroup = (key: string) => {
        setOpenGroups((prev) => ({ ...prev, [key]: !prev[key] }));
    };

    if (loading) {
        return (
            <div className="rounded-lg border border-border bg-muted/20 p-4 text-xs text-muted-foreground">
                Loading industry document requirements...
            </div>
        );
    }

    if (!preview) {
        return (
            <div className="rounded-lg border border-dashed border-border p-4 text-xs text-muted-foreground">
                Select an industry to preview its Endorsement Pack, Completion Pack, and Industry-Specific document requirements.
            </div>
        );
    }

    const sections: {
        key: 'endorsement' | 'completion' | 'industry_proposed';
        title: string;
        subtitle: string;
        items: ChecklistPreviewItem[];
    }[] = [
        {
            key: 'endorsement',
            title: '1. Endorsement Pack',
            subtitle: 'Common initial endorsement requirements',
            items: preview.groups.endorsement,
        },
        {
            key: 'completion',
            title: '2. Completion Pack',
            subtitle: 'Common CAD completion & verification requirements',
            items: preview.groups.completion,
        },
        {
            key: 'industry_proposed',
            title: '3. Industry-Specific Requirements',
            subtitle: `Proposed completion items for ${preview.industry.name}`,
            items: preview.groups.industry_proposed,
        },
    ];

    return (
        <div className="space-y-3" data-testid="industry-checklist-preview">
            <div className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-border bg-muted/20 px-3 py-2 text-xs">
                <div className="flex items-center gap-2">
                    <FileText className="h-4 w-4 text-primary" />
                    <span className="font-semibold">
                        {preview.industry.code} — {preview.industry.name}
                    </span>
                    {preview.template && (
                        <Badge variant="outline" className="text-[10px]">
                            v{preview.template.version_no} • {preview.template.status.replace(/_/g, ' ')}
                        </Badge>
                    )}
                </div>
                <div className="flex items-center gap-2 text-muted-foreground">
                    <span>{preview.counts.total} total requirements</span>
                </div>
            </div>

            {!preview.template && (
                <div className="rounded-md border border-amber-500/40 bg-amber-500/10 px-3 py-2 text-xs text-amber-800 dark:text-amber-300">
                    Unmapped Industry: No checklist template is configured for <strong>{preview.industry.name}</strong> yet.
                </div>
            )}

            <div className="flex items-start gap-2 rounded-md border border-blue-200 bg-blue-50/70 px-3 py-2 text-[11px] text-blue-900 dark:border-blue-900/60 dark:bg-blue-950/30 dark:text-blue-200">
                <Info className="mt-0.5 h-3.5 w-3.5 shrink-0" />
                <span>
                    Lead creation does not require collecting these documents upfront. Industry-specific items marked{' '}
                    <strong>Draft for internal approval</strong> remain non-blocking until approved.
                </span>
            </div>

            <div className="space-y-2">
                {sections.map((section) => {
                    const isOpen = !!openGroups[section.key];
                    return (
                        <div key={section.key} className="rounded-lg border border-border bg-card">
                            <button
                                type="button"
                                onClick={() => toggleGroup(section.key)}
                                data-testid={`checklist-group-${section.key}`}
                                className="flex w-full items-center justify-between px-3 py-2 text-left hover:bg-muted/30"
                            >
                                <div className="flex items-center gap-2">
                                    {isOpen ? (
                                        <ChevronDown className="h-4 w-4 text-muted-foreground" />
                                    ) : (
                                        <ChevronRight className="h-4 w-4 text-muted-foreground" />
                                    )}
                                    <div>
                                        <p className="text-xs font-semibold">{section.title}</p>
                                        <p className="text-[11px] text-muted-foreground">{section.subtitle}</p>
                                    </div>
                                </div>
                                <div className="flex items-center gap-2">
                                    {section.key === 'industry_proposed' && (
                                        <Badge variant="secondary" className="text-[10px]">
                                            Draft for internal approval
                                        </Badge>
                                    )}
                                    <Badge variant="outline" className="font-mono text-[11px]">
                                        0 / {section.items.length}
                                    </Badge>
                                </div>
                            </button>
                            {isOpen && (
                                <div className="max-h-48 divide-y divide-border overflow-y-auto border-t border-border px-3 py-1">
                                    {section.items.length === 0 ? (
                                        <p className="py-2 text-xs text-muted-foreground">No items in this group.</p>
                                    ) : (
                                        section.items.map((item) => (
                                            <div key={item.item_code} className="flex items-center justify-between gap-2 py-1.5 text-xs">
                                                <div className="min-w-0">
                                                    <span className="mr-1.5 font-mono text-[11px] text-muted-foreground">{item.item_code}</span>
                                                    <span className="font-medium">{item.title}</span>
                                                </div>
                                                <Badge variant="outline" className="shrink-0 text-[10px] capitalize">
                                                    {item.requirement_level.replace(/_/g, ' ')}
                                                </Badge>
                                            </div>
                                        ))
                                    )}
                                </div>
                            )}
                        </div>
                    );
                })}
            </div>
        </div>
    );
}
