import { Head, Link, router, useForm } from '@inertiajs/react';
import { AlertTriangle, ArrowRightCircle, ChevronDown, ChevronRight, Download, FileCheck2, Upload } from 'lucide-react';
import { useState } from 'react';
import { DocumentPreviewModal, type GalleryDocumentItem } from '@/components/documents/DocumentPreviewModal';
import { SearchableIndustryCombobox } from '@/components/lending/SearchableIndustryCombobox';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDateTimeManila } from '@/lib/format';

export default function CrmLeadShow({
    lead,
    stages,
    industries,
    users,
    potentialDuplicates,
    matchingClients,
    history,
    checklistItems = [],
    checklistSummary,
    endorsementMissingCount = 0,
    canVerifyChecklist = false,
}: any) {
    const [confirmIndustryModal, setConfirmIndustryModal] = useState(false);
    const [lostModalOpen, setLostModalOpen] = useState(false);
    const [lostReason, setLostReason] = useState('');
    const [openGroups, setOpenGroups] = useState<Record<string, boolean>>({
        endorsement: true,
        completion: false,
        industry_proposed: true,
        superseded: false,
    });
    const [remarksDraft, setRemarksDraft] = useState<Record<number, string>>({});
    const [previewOpen, setPreviewOpen] = useState(false);
    const [previewDocId, setPreviewDocId] = useState<number | null>(null);

    const form = useForm({
        first_name: lead.first_name ?? '',
        last_name: lead.last_name ?? '',
        company_or_name: lead.company_or_name ?? '',
        contact_person: lead.contact_person ?? '',
        email: lead.email ?? '',
        phone: lead.phone ?? '',
        business_address: lead.business_address ?? '',
        industry_id: lead.industry_id ? String(lead.industry_id) : '',
        business_entity_type: lead.business_entity_type ?? 'sole_proprietorship',
        estimated_amount: lead.estimated_amount ?? '',
        loan_purpose: lead.loan_purpose ?? '',
        priority: lead.priority ?? 'normal',
        assigned_cro_id: lead.assigned_cro_id ? String(lead.assigned_cro_id) : '',
        next_follow_up_at: lead.next_follow_up_at ? String(lead.next_follow_up_at).slice(0, 16) : '',
        first_call_notes: lead.first_call_notes ?? '',
        borrowing_data_notes: lead.borrowing_data_notes ?? '',
    });

    const industryChanged = String(lead.industry_id ?? '') !== String(form.data.industry_id ?? '');

    const submitLeadUpdate = () => {
        form.put(`/crm/leads/${lead.id}`, {
            onSuccess: () => setConfirmIndustryModal(false),
        });
    };

    const activeItems = (checklistItems as any[]).filter((i) => !i.is_superseded);
    const supersededItems = (checklistItems as any[]).filter((i) => i.is_superseded);

    const statusOptions = canVerifyChecklist
        ? [
              { value: 'pending', label: 'Empty (Pending)' },
              { value: 'received', label: 'Not Verified (Collected)' },
              { value: 'verified', label: 'Verified' },
              { value: 'not_applicable', label: 'Not Applicable' },
              { value: 'rejected', label: 'Rejected' },
              { value: 'resubmission_required', label: 'Resubmission Required' },
          ]
        : [
              { value: 'pending', label: 'Empty (Pending)' },
              { value: 'received', label: 'Not Verified (Collected)' },
          ];

    return (
        <PageContainer width="wide" className="space-y-5 p-6">
            <Head title={`${lead.lead_code} — Lead`} />

            <div className="flex flex-wrap items-start justify-between gap-4 rounded-xl border bg-card p-5">
                <div className="space-y-1">
                    <div className="flex items-center gap-2">
                        <span className="font-mono text-sm font-semibold text-primary">{lead.lead_code}</span>
                        <Badge>{lead.stage}</Badge>
                        <Badge variant="outline">{lead.priority}</Badge>
                    </div>
                    <h1 className="text-xl font-bold">{lead.company_or_name}</h1>
                    <p className="text-xs text-muted-foreground">
                        Assigned CRO: {lead.assigned_cro?.name ?? 'Unassigned'} • Source: {lead.lead_source}
                    </p>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    {lead.stage !== 'converted' && (
                        <select
                            aria-label="Lead stage"
                            value={lead.stage}
                            onChange={(e) => {
                                const next = e.target.value;
                                if (next === 'lost') {
                                    setLostModalOpen(true);
                                    return;
                                }
                                router.post(`/crm/leads/${lead.id}/stage`, { stage: next, version_lock: lead.version_lock });
                            }}
                            className="h-8 rounded-md border border-input bg-background px-2.5 text-xs"
                        >
                            {stages
                                .filter((s: any) => s.stage_key !== 'converted')
                                .map((s: any) => (
                                    <option key={s.stage_key} value={s.stage_key}>{s.label}</option>
                                ))}
                        </select>
                    )}

                    {lead.stage !== 'converted' && lead.stage !== 'lost' && (
                        <Button size="sm" variant="outline" className="text-destructive" onClick={() => setLostModalOpen(true)}>
                            Mark as Lost
                        </Button>
                    )}

                    {lead.converted_opportunity ? (
                        <Link href={`/opportunities/${lead.converted_opportunity.id}`}>
                            <Button size="sm" variant="secondary">View Opportunity ({lead.converted_opportunity.application_no})</Button>
                        </Link>
                    ) : (
                        <Button
                            size="sm"
                            className="gap-1.5"
                            disabled={lead.stage !== 'complete' || endorsementMissingCount > 0}
                            onClick={() => router.post(`/crm/leads/${lead.id}/convert-opportunity`)}
                            data-testid="convert-to-opportunity-btn"
                        >
                            <ArrowRightCircle className="h-4 w-4" /> Convert to Opportunity
                        </Button>
                    )}
                </div>
            </div>

            {lead.stage === 'converted' && lead.converted_opportunity && (
                <Card className="border-emerald-500/40 bg-emerald-500/5" data-testid="lead-converted-banner">
                    <CardContent className="flex flex-wrap items-center justify-between gap-4 py-4 text-xs">
                        <div className="space-y-1">
                            <p className="font-semibold text-emerald-700 dark:text-emerald-400">
                                Converted / Won — Linked Opportunity: {lead.converted_opportunity.application_no}
                            </p>
                            <p className="text-muted-foreground">
                                Converted at: {formatDateTimeManila(lead.converted_at)} • Converted by: {lead.converted_by_user?.name ?? '—'} • Assigned CRO: {lead.assigned_cro?.name ?? '—'}
                            </p>
                        </div>
                        <Link href={`/opportunities/${lead.converted_opportunity.id}`}>
                            <Button size="sm">View Opportunity</Button>
                        </Link>
                    </CardContent>
                </Card>
            )}

            {(potentialDuplicates.length > 0 || matchingClients.length > 0) && (
                <Card className="border-amber-500/40 bg-amber-500/5">
                    <CardHeader className="pb-2">
                        <CardTitle className="flex items-center gap-2 text-sm text-amber-700 dark:text-amber-400">
                            <AlertTriangle className="h-4 w-4" /> Potential Duplicate Records Detected
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-1 text-xs">
                        {potentialDuplicates.map((d: any) => (
                            <p key={`dup-${d.id}`}>Lead <Link href={`/crm/leads/${d.id}`} className="font-mono underline">{d.lead_code}</Link>: {d.company_or_name} ({d.stage})</p>
                        ))}
                        {matchingClients.map((c: any) => (
                            <p key={`cli-${c.id}`}>Existing Client <Link href={`/lending/clients/${c.id}`} className="font-mono underline">{c.client_code}</Link>: {c.display_name}</p>
                        ))}
                    </CardContent>
                </Card>
            )}

            <div className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader><CardTitle className="text-sm">Lead Details &amp; Assignment</CardTitle></CardHeader>
                    <CardContent>
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                if (industryChanged && activeItems.length > 0) {
                                    setConfirmIndustryModal(true);
                                    return;
                                }
                                submitLeadUpdate();
                            }}
                            className="grid gap-3 sm:grid-cols-2"
                        >
                            <div><Label>First Name</Label><Input value={form.data.first_name} onChange={(e) => form.setData('first_name', e.target.value)} /></div>
                            <div><Label>Last Name</Label><Input value={form.data.last_name} onChange={(e) => form.setData('last_name', e.target.value)} /></div>
                            <div className="sm:col-span-2"><Label>Registered Business Name</Label><Input value={form.data.company_or_name} onChange={(e) => form.setData('company_or_name', e.target.value)} required /></div>
                            <div><Label>Contact Person</Label><Input value={form.data.contact_person} onChange={(e) => form.setData('contact_person', e.target.value)} /></div>
                            <div><Label>Phone</Label><Input value={form.data.phone} onChange={(e) => form.setData('phone', e.target.value)} /></div>
                            <div><Label>Email</Label><Input type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} /></div>
                            <div><Label>Estimated Amount</Label><Input type="number" step="0.01" value={form.data.estimated_amount} onChange={(e) => form.setData('estimated_amount', e.target.value)} /></div>
                            <div>
                                <Label>Industry</Label>
                                <SearchableIndustryCombobox
                                    industries={industries}
                                    value={form.data.industry_id}
                                    onChange={(val) => form.setData('industry_id', val)}
                                />
                            </div>
                            <div>
                                <Label>Entity Type</Label>
                                <select value={form.data.business_entity_type} onChange={(e) => form.setData('business_entity_type', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs">
                                    <option value="sole_proprietorship">Sole Proprietorship</option>
                                    <option value="partnership">Partnership</option>
                                    <option value="corporation">Corporation</option>
                                    <option value="opc">One Person Corporation (OPC)</option>
                                    <option value="cooperative">Cooperative / Non-Profit</option>
                                </select>
                            </div>
                            <div className="sm:col-span-2"><Label>Business Address</Label><Input value={form.data.business_address} onChange={(e) => form.setData('business_address', e.target.value)} /></div>
                            <div><Label>Loan Purpose</Label><Input value={form.data.loan_purpose} onChange={(e) => form.setData('loan_purpose', e.target.value)} /></div>
                            <div>
                                <Label>Assigned CRO</Label>
                                <select value={form.data.assigned_cro_id} onChange={(e) => form.setData('assigned_cro_id', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs">
                                    {users.map((u: any) => <option key={u.id} value={u.id}>{u.name}</option>)}
                                </select>
                            </div>
                            <div className="sm:col-span-2"><Label>Initial Call Notes</Label><Input value={form.data.first_call_notes} onChange={(e) => form.setData('first_call_notes', e.target.value)} /></div>
                            <div><Label>Next Follow-Up</Label><Input type="datetime-local" value={form.data.next_follow_up_at} onChange={(e) => form.setData('next_follow_up_at', e.target.value)} /></div>
                            <div><Label>Borrowing Data Notes</Label><Input value={form.data.borrowing_data_notes} onChange={(e) => form.setData('borrowing_data_notes', e.target.value)} /></div>
                            <div className="sm:col-span-2">
                                <Button type="submit" disabled={form.processing} data-testid="save-lead-changes-btn">
                                    Save Lead Changes
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader><CardTitle className="text-sm">Audit &amp; Stage History ({history.length})</CardTitle></CardHeader>
                    <CardContent className="space-y-2 text-xs">
                        {history.map((h: any) => (
                            <div key={h.id} className="rounded border p-2">
                                <p className="font-medium">{h.action}</p>
                                <p className="text-muted-foreground">{h.actor?.name ?? 'System'} • {formatDateTimeManila(h.created_at)}</p>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            </div>

            <Card id="requirements" data-testid="lead-requirements-workspace">
                <CardHeader className="space-y-3">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <FileCheck2 className="h-4 w-4 text-primary" />
                            Requirements &amp; Documents
                        </CardTitle>
                        {checklistSummary?.overall && (
                            <div className="flex flex-wrap items-center gap-2">
                                {activeItems.some((i) => i.document && i.document.versions?.length > 0) && (
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="outline"
                                        className="h-7 text-xs"
                                        data-testid="open-lead-gallery-btn"
                                        onClick={() => {
                                            const first = activeItems.find((i) => i.document && i.document.versions?.length > 0);
                                            setPreviewDocId(first?.document?.id ?? null);
                                            setPreviewOpen(true);
                                        }}
                                    >
                                        Open Gallery ({activeItems.filter((i) => i.document && i.document.versions?.length > 0).length})
                                    </Button>
                                )}
                                <Badge variant="outline" className="font-mono text-xs">
                                    Collection: {checklistSummary.overall.collected}/{checklistSummary.overall.total} ({checklistSummary.overall.percent}%)
                                </Badge>
                                <Badge variant="secondary" className="font-mono text-xs">
                                    Verified: {checklistSummary.overall.verified ?? 0}/{checklistSummary.overall.total} ({checklistSummary.overall.verified_percent ?? 0}%)
                                </Badge>
                                <Badge variant="outline" className="font-mono text-xs">
                                    Missing: {checklistSummary.overall.missing ?? Math.max(0, checklistSummary.overall.total - checklistSummary.overall.collected)}
                                </Badge>
                            </div>
                        )}
                    </div>

                    {checklistSummary && (
                        <div className="grid gap-3 sm:grid-cols-3">
                            {[
                                { key: 'endorsement', label: 'Endorsement Pack' },
                                { key: 'completion', label: 'Completion Pack' },
                                { key: 'industry_proposed', label: 'Industry-Specific (Draft)' },
                            ].map((g) => {
                                const stats = checklistSummary[g.key] ?? { collected: 0, total: 0, percent: 0, verified: 0 };
                                return (
                                    <div key={g.key} className="rounded-lg border border-border bg-muted/20 p-3 text-xs">
                                        <div className="mb-1 flex items-center justify-between">
                                            <span className="font-medium">{g.label}</span>
                                            <span className="font-mono">{stats.collected}/{stats.total} ({stats.percent}%)</span>
                                        </div>
                                        <div className="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                            <div className="h-full bg-primary transition-all" style={{ width: `${stats.percent}%` }} />
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    )}
                </CardHeader>

                <CardContent className="space-y-3">
                    {activeItems.length === 0 ? (
                        <p className="text-xs text-muted-foreground">
                            Assign an industry above and save to generate the dynamic document checklist.
                        </p>
                    ) : (
                        [
                            { key: 'endorsement', label: '1. Endorsement Pack' },
                            { key: 'completion', label: '2. Completion Pack' },
                            { key: 'industry_proposed', label: '3. Industry-Specific Requirements (Draft for internal approval)' },
                        ].map((group) => {
                            const items = activeItems.filter((i) => i.pack_group === group.key);
                            const isOpen = !!openGroups[group.key];
                            return (
                                <div key={group.key} className="rounded-lg border border-border">
                                    <button
                                        type="button"
                                        onClick={() => setOpenGroups((p) => ({ ...p, [group.key]: !p[group.key] }))}
                                        className="flex w-full items-center justify-between bg-muted/20 px-4 py-2.5 text-left text-xs font-semibold hover:bg-muted/40"
                                    >
                                        <span className="flex items-center gap-2">
                                            {isOpen ? <ChevronDown className="h-4 w-4" /> : <ChevronRight className="h-4 w-4" />}
                                            {group.label}
                                        </span>
                                        <Badge variant="outline" className="font-mono">{items.length} items</Badge>
                                    </button>
                                    {isOpen && (
                                        <div className="divide-y divide-border">
                                            {items.map((item) => (
                                                <div key={item.id} className="flex flex-wrap items-center justify-between gap-3 px-4 py-2.5 text-xs">
                                                    <div className="min-w-0 flex-1 space-y-1">
                                                        <div className="flex flex-wrap items-center gap-2">
                                                            <span className="font-mono text-[11px] text-muted-foreground">{item.item_code}</span>
                                                            <span className="font-medium">{item.title}</span>
                                                            {item.is_provisional && (
                                                                <Badge variant="secondary" className="text-[10px]">Provisional Draft</Badge>
                                                            )}
                                                            <Badge variant={item.status === 'verified' ? 'default' : item.status === 'rejected' || item.status === 'resubmission_required' ? 'destructive' : 'outline'} className="text-[10px]">
                                                                {item.status === 'pending'
                                                                    ? 'Empty'
                                                                    : item.status === 'received'
                                                                      ? 'Not Verified'
                                                                      : item.status === 'verified'
                                                                        ? 'Verified'
                                                                        : item.status.replace(/_/g, ' ')}
                                                            </Badge>
                                                        </div>
                                                        {item.document && (
                                                            <div className="space-y-1 text-[11px] text-muted-foreground">
                                                                <div className="flex flex-wrap items-center gap-2">
                                                                    <span>
                                                                        {item.document.versions?.[0]?.original_filename ?? item.document.reference_no} (v{item.document.current_version_no ?? 1})
                                                                    </span>
                                                                    {(item.document.versions?.[0]?.uploaded_at || item.document.versions?.[0]?.created_at) && (
                                                                        <span>• {formatDateTimeManila(item.document.versions[0].uploaded_at ?? item.document.versions[0].created_at)}</span>
                                                                    )}
                                                                    {item.document.versions?.[0]?.uploader?.name && (
                                                                        <span>• By {item.document.versions[0].uploader.name}</span>
                                                                    )}
                                                                    {item.document.versions?.[0]?.scan_status === 'scanner_unavailable' && (
                                                                        <Badge variant="outline" className="text-[9px]">Unscanned</Badge>
                                                                    )}
                                                                    <button
                                                                        type="button"
                                                                        data-testid={`preview-checklist-item-${item.id}`}
                                                                        onClick={() => {
                                                                            setPreviewDocId(item.document.id);
                                                                            setPreviewOpen(true);
                                                                        }}
                                                                        className="inline-flex items-center gap-1 text-primary hover:underline"
                                                                    >
                                                                        Preview
                                                                    </button>
                                                                    <a
                                                                        href={`/crm/leads/${lead.id}/checklist-items/${item.id}/download`}
                                                                        className="inline-flex items-center gap-1 text-primary hover:underline"
                                                                    >
                                                                        <Download className="h-3 w-3" /> Download
                                                                    </a>
                                                                </div>
                                                                {item.document.versions && item.document.versions.length > 1 && (
                                                                    <div className="flex flex-wrap items-center gap-1.5 text-[10px]">
                                                                        <span>Versions:</span>
                                                                        {item.document.versions.map((v: any) => (
                                                                            <span key={v.id} className="rounded bg-muted px-1 py-0.5 font-mono">
                                                                                v{v.version_no}: {v.original_filename}
                                                                            </span>
                                                                        ))}
                                                                    </div>
                                                                )}
                                                            </div>
                                                        )}
                                                    </div>

                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <Input
                                                            value={remarksDraft[item.id] ?? item.remarks ?? ''}
                                                            onChange={(e) => setRemarksDraft((p) => ({ ...p, [item.id]: e.target.value }))}
                                                            placeholder="Remarks..."
                                                            className="h-7 w-36 text-xs"
                                                        />
                                                        <select
                                                            aria-label={`Status for ${item.item_code}`}
                                                            value={item.status}
                                                            onChange={(e) => {
                                                                router.post(`/crm/leads/${lead.id}/checklist-items/${item.id}/status`, {
                                                                    status: e.target.value,
                                                                    remarks: remarksDraft[item.id] ?? item.remarks ?? '',
                                                                }, { preserveScroll: true });
                                                            }}
                                                            className="h-7 rounded-md border border-input bg-background px-2 text-xs"
                                                        >
                                                            {statusOptions.map((opt) => (
                                                                <option key={opt.value} value={opt.value}>{opt.label}</option>
                                                            ))}
                                                        </select>
                                                        <label className="inline-flex h-7 cursor-pointer items-center gap-1 rounded-md border border-input bg-background px-2.5 text-xs hover:bg-muted">
                                                            <Upload className="h-3 w-3" />
                                                            <span>Upload</span>
                                                            <input
                                                                type="file"
                                                                className="hidden"
                                                                onChange={(e) => {
                                                                    const file = e.target.files?.[0];
                                                                    if (!file) return;
                                                                    router.post(
                                                                        `/crm/leads/${lead.id}/checklist-items/${item.id}/upload`,
                                                                        { file, remarks: remarksDraft[item.id] ?? item.remarks ?? '' },
                                                                        { forceFormData: true, preserveScroll: true },
                                                                    );
                                                                }}
                                                            />
                                                        </label>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            );
                        })
                    )}

                    {supersededItems.length > 0 && (
                        <div className="rounded-lg border border-amber-500/40 bg-amber-500/5">
                            <button
                                type="button"
                                onClick={() => setOpenGroups((p) => ({ ...p, superseded: !p.superseded }))}
                                className="flex w-full items-center justify-between px-4 py-2 text-left text-xs font-semibold text-amber-800 dark:text-amber-300"
                            >
                                <span>Superseded Requirements ({supersededItems.length}) — Preserved for Audit</span>
                                {openGroups.superseded ? <ChevronDown className="h-4 w-4" /> : <ChevronRight className="h-4 w-4" />}
                            </button>
                            {openGroups.superseded && (
                                <div className="divide-y divide-border border-t border-amber-500/20 px-4 py-1 text-xs">
                                    {supersededItems.map((item) => (
                                        <div key={item.id} className="flex items-center justify-between py-2 opacity-80">
                                            <div>
                                                <span className="mr-1.5 font-mono text-[11px]">{item.item_code}</span>
                                                <span>{item.title}</span>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <Badge variant="outline" className="text-[10px]">Superseded</Badge>
                                                {item.document && (
                                                    <a href={`/crm/leads/${lead.id}/checklist-items/${item.id}/download`} className="text-primary hover:underline">
                                                        Download {item.document.reference_no}
                                                    </a>
                                                )}
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    )}
                </CardContent>
            </Card>

            <Dialog open={confirmIndustryModal} onOpenChange={setConfirmIndustryModal}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Confirm Industry Change</DialogTitle>
                        <DialogDescription>
                            Changing the industry preserves all common requirements and uploaded documents, adds new industry-specific items, and marks obsolete industry items as superseded.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="flex justify-end gap-2 pt-2">
                        <Button type="button" variant="outline" onClick={() => setConfirmIndustryModal(false)}>Cancel</Button>
                        <Button type="button" onClick={submitLeadUpdate} data-testid="confirm-industry-change-btn">
                            Confirm &amp; Sync Checklist
                        </Button>
                    </div>
                </DialogContent>
            </Dialog>

            <Dialog open={lostModalOpen} onOpenChange={setLostModalOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Mark Lead as Lost</DialogTitle>
                        <DialogDescription>Provide a reason for marking {lead.lead_code} as Lost.</DialogDescription>
                    </DialogHeader>
                    <div className="space-y-3">
                        <Input
                            value={lostReason}
                            onChange={(e) => setLostReason(e.target.value)}
                            placeholder="Reason for lost lead..."
                        />
                        <div className="flex justify-end gap-2">
                            <Button type="button" variant="outline" onClick={() => setLostModalOpen(false)}>Cancel</Button>
                            <Button
                                type="button"
                                variant="destructive"
                                onClick={() =>
                                    router.post(
                                        `/crm/leads/${lead.id}/stage`,
                                        { stage: 'lost', version_lock: lead.version_lock, lost_reason: lostReason },
                                        { onSuccess: () => setLostModalOpen(false) },
                                    )
                                }
                            >
                                Confirm Lost
                            </Button>
                        </div>
                    </div>
                </DialogContent>
            </Dialog>

            <DocumentPreviewModal
                open={previewOpen}
                onOpenChange={setPreviewOpen}
                initialDocumentId={previewDocId}
                canReview={Boolean(canVerifyChecklist)}
                items={activeItems
                    .filter((i) => i.document && i.document.versions && i.document.versions.length > 0)
                    .map((i): GalleryDocumentItem => ({
                        documentId: i.document.id,
                        checklistItemId: i.id,
                        referenceNo: i.document.reference_no,
                        title: i.document.title,
                        requirementCode: i.item_code,
                        requirementName: i.title,
                        packGroup: i.pack_group,
                        status: i.status,
                        currentVersionNo: i.document.current_version_no ?? 1,
                        remarks: i.remarks,
                        versions: i.document.versions ?? [],
                        reviews: i.document.reviews ?? [],
                    }))}
                onReviewDecision={(item, decision, remarks) => {
                    if (!item.checklistItemId) return;
                    router.post(
                        `/crm/leads/${lead.id}/checklist-items/${item.checklistItemId}/status`,
                        { status: decision, remarks },
                        { preserveScroll: true },
                    );
                }}
                onUploadReplacement={(item, file, remarks) => {
                    if (!item.checklistItemId) return;
                    router.post(
                        `/crm/leads/${lead.id}/checklist-items/${item.checklistItemId}/upload`,
                        { file, remarks },
                        { forceFormData: true, preserveScroll: true },
                    );
                }}
            />
        </PageContainer>
    );
}
