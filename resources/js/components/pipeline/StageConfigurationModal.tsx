import { router } from '@inertiajs/react';
import { AlertTriangle, ArchiveRestore, Loader2, ShieldCheck, Trash2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

export interface PipelineStageConfig {
    id: number;
    pipeline_key: 'leads_provisional' | 'opportunities';
    stage_key: string;
    label: string;
    color: string;
    sort_order: number;
    is_protected?: boolean;
    is_active?: boolean;
    archived_at?: string | null;
    description?: string | null;
    required_remarks?: boolean;
    allowed_transitions?: string[] | null;
    stage_requirements?: string[] | null;
    stage_permissions?: string[] | { allowed_roles?: string[] } | null;
    stage_automation?: { create_follow_up_task?: boolean } | null;
    card_fields?: string[] | null;
    version_lock?: number;
    records_count?: number;
    record_count?: number;
}

const OFFICIAL_ROLES = [
    'Developer',
    'Chief Executive Officer',
    'Chief Operating Officer',
    'Sales Manager',
    'Client Relations Officer',
    'User',
    'Credit Assessment Department',
    'Credit Investigator',
    'Human Resources',
];

const CARD_FIELD_OPTIONS: Array<{ key: string; label: string }> = [
    { key: 'reference_no', label: 'Reference Code' },
    { key: 'priority', label: 'Priority Badge' },
    { key: 'assigned_user', label: 'Assigned Officer' },
    { key: 'department', label: 'Department' },
    { key: 'sla_status', label: 'SLA / Status' },
    { key: 'due_at', label: 'Due / Follow-Up Date' },
    { key: 'documents_count', label: 'Documents Count' },
    { key: 'tasks_count', label: 'Tasks Count' },
    { key: 'progress', label: 'Checklist Progress' },
    { key: 'stage_meta', label: 'Stage Metadata' },
    { key: 'quick_action', label: 'Quick Action Button' },
];

const LEAD_REQUIREMENTS = [
    { key: 'assigned_cro', label: 'Assigned CRO' },
    { key: 'contact_info', label: 'Contact Info (Phone or Email)' },
    { key: 'business_info', label: 'Business Name & Industry' },
    { key: 'requested_amount', label: 'Requested Loan Amount > 0' },
    { key: 'endorsement_pack', label: 'Required Endorsement Pack Collected' },
];

const OPPORTUNITY_REQUIREMENTS = [
    { key: 'assigned_cad', label: 'Assigned CAD Officer' },
    { key: 'assigned_investigator', label: 'Assigned Credit Investigator' },
    { key: 'endorsement_pack', label: 'Required Endorsement Pack Collected' },
    { key: 'completion_pack', label: 'Required Completion Pack Verified' },
];

interface MigrationPreviewState {
    affected_count: number;
    eligible_count: number;
    blocked_count: number;
    preview_token: string;
    blockers: string[];
}

function getCookie(name: string): string {
    if (typeof document === 'undefined') return '';
    const match = document.cookie.match(new RegExp(`(^|; )${name}=([^;]*)`));
    return match ? decodeURIComponent(match[2]) : '';
}

function extractRoles(raw: PipelineStageConfig['stage_permissions']): string[] {
    if (!raw) return [];
    if (Array.isArray(raw)) return raw;
    if (Array.isArray(raw.allowed_roles)) return raw.allowed_roles;
    return [];
}

export function StageConfigurationModal({
    open,
    onOpenChange,
    pipelineKey,
    stage,
    allStages,
    initialMode = 'edit',
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    pipelineKey: 'leads_provisional' | 'opportunities';
    stage: PipelineStageConfig | null;
    allStages: PipelineStageConfig[];
    initialMode?: 'create' | 'edit' | 'archive';
}) {
    const isCreate = initialMode === 'create' || stage === null;
    const [mode, setMode] = useState<'form' | 'archive'>(initialMode === 'archive' ? 'archive' : 'form');
    const [label, setLabel] = useState('');
    const [color, setColor] = useState('#0D9F80');
    const [description, setDescription] = useState('');
    const [requiredRemarks, setRequiredRemarks] = useState(false);
    const [allowedTransitions, setAllowedTransitions] = useState<string[]>([]);
    const [stageRequirements, setStageRequirements] = useState<string[]>([]);
    const [stagePermissions, setStagePermissions] = useState<string[]>([]);
    const [createFollowUpTask, setCreateFollowUpTask] = useState(false);
    const [cardFields, setCardFields] = useState<string[]>(CARD_FIELD_OPTIONS.map((f) => f.key));
    const [submitting, setSubmitting] = useState(false);

    const [previewLoading, setPreviewLoading] = useState(false);
    const [previewError, setPreviewError] = useState<string | null>(null);
    const [preview, setPreview] = useState<MigrationPreviewState | null>(null);
    const [destinationStageKey, setDestinationStageKey] = useState('');

    useEffect(() => {
        if (!open) return;
        setMode(initialMode === 'archive' && stage ? 'archive' : 'form');
        setPreview(null);
        setPreviewError(null);
        setDestinationStageKey('');

        if (isCreate || !stage) {
            setLabel('');
            setColor('#0D9F80');
            setDescription('');
            setRequiredRemarks(false);
            setAllowedTransitions([]);
            setStageRequirements([]);
            setStagePermissions([]);
            setCreateFollowUpTask(false);
            setCardFields(CARD_FIELD_OPTIONS.map((f) => f.key));
        } else {
            setLabel(stage.label);
            setColor(stage.color || '#0D9F80');
            setDescription(stage.description ?? '');
            setRequiredRemarks(Boolean(stage.required_remarks));
            setAllowedTransitions(Array.isArray(stage.allowed_transitions) ? stage.allowed_transitions : []);
            setStageRequirements(Array.isArray(stage.stage_requirements) ? stage.stage_requirements : []);
            setStagePermissions(extractRoles(stage.stage_permissions));
            setCreateFollowUpTask(Boolean(stage.stage_automation?.create_follow_up_task));
            setCardFields(
                Array.isArray(stage.card_fields) && stage.card_fields.length > 0
                    ? stage.card_fields
                    : CARD_FIELD_OPTIONS.map((f) => f.key),
            );
        }
    }, [open, stage, isCreate, initialMode]);

    const eligibleDestinations = allStages.filter(
        (s) => s.pipeline_key === pipelineKey && s.stage_key !== stage?.stage_key && !s.archived_at && s.is_active !== false,
    );

    useEffect(() => {
        if (!open || mode !== 'archive' || !stage) return;
        const targetKey = destinationStageKey || eligibleDestinations[0]?.stage_key || '';
        if (!targetKey) return;
        if (!destinationStageKey) {
            setDestinationStageKey(targetKey);
        }

        const loadPreview = async () => {
            setPreviewLoading(true);
            setPreviewError(null);
            try {
                const res = await fetch(`/crm/pipeline-stages/${stage.id}/migration-preview`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-XSRF-TOKEN': getCookie('XSRF-TOKEN'),
                    },
                    body: JSON.stringify({ destination_stage: targetKey }),
                });
                const json = await res.json();
                if (!res.ok) {
                    setPreviewError(json?.message || 'Unable to load migration preview.');
                } else {
                    setPreview(json);
                }
            } catch {
                setPreviewError('Failed to connect to migration preview endpoint.');
            } finally {
                setPreviewLoading(false);
            }
        };
        void loadPreview();
    }, [open, mode, stage, destinationStageKey]);

    const toggleListItem = (list: string[], setList: (next: string[]) => void, value: string) => {
        setList(list.includes(value) ? list.filter((item) => item !== value) : [...list, value]);
    };

    const handleSave = () => {
        setSubmitting(true);
        const payload = {
            pipeline_key: pipelineKey,
            label: label.trim(),
            color,
            description: description.trim() || null,
            required_remarks: requiredRemarks,
            allowed_transitions: allowedTransitions,
            stage_requirements: stageRequirements,
            stage_permissions: stagePermissions,
            stage_automation: { create_follow_up_task: createFollowUpTask },
            card_fields: cardFields,
        };

        const options = {
            preserveScroll: true,
            onFinish: () => setSubmitting(false),
            onSuccess: () => onOpenChange(false),
        };

        if (isCreate || !stage) {
            router.post('/crm/pipeline-stages', payload, options);
        } else {
            router.patch(`/crm/pipeline-stages/${stage.id}`, payload, options);
        }
    };

    const handleArchiveOrMigrate = () => {
        if (!stage) return;
        setSubmitting(true);
        const options = {
            preserveScroll: true,
            onFinish: () => setSubmitting(false),
            onSuccess: () => onOpenChange(false),
        };

        if (preview && preview.affected_count > 0) {
            router.post(
                `/crm/pipeline-stages/${stage.id}/migrate-and-archive`,
                {
                    destination_stage: destinationStageKey,
                    confirm: true,
                    preview_token: preview.preview_token,
                },
                options,
            );
        } else {
            router.post(`/crm/pipeline-stages/${stage.id}/archive`, {}, options);
        }
    };

    const handleRestore = () => {
        if (!stage) return;
        setSubmitting(true);
        router.post(
            `/crm/pipeline-stages/${stage.id}/restore`,
            {},
            {
                preserveScroll: true,
                onFinish: () => setSubmitting(false),
                onSuccess: () => onOpenChange(false),
            },
        );
    };

    const pipelineStages = allStages.filter((s) => s.pipeline_key === pipelineKey && s.stage_key !== stage?.stage_key && !s.archived_at);
    const requirementOptions = pipelineKey === 'leads_provisional' ? LEAD_REQUIREMENTS : OPPORTUNITY_REQUIREMENTS;

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90dvh] max-w-2xl overflow-y-auto">
                <DialogHeader>
                    <DialogTitle className="flex items-center gap-2">
                        {isCreate ? 'Add Pipeline Stage' : mode === 'archive' ? `Archive Stage: ${stage?.label}` : `Configure Stage: ${stage?.label}`}
                        {stage?.is_protected && (
                            <Badge variant="outline" className="gap-1 text-xs">
                                <ShieldCheck className="h-3 w-3" /> Official Protected Stage
                            </Badge>
                        )}
                    </DialogTitle>
                    <DialogDescription>
                        Developer-only structural configuration for{' '}
                        <span className="font-medium text-foreground">
                            {pipelineKey === 'leads_provisional' ? 'Leads' : 'Opportunities'}
                        </span>
                        . Business approval and role gates remain enforced server-side.
                    </DialogDescription>
                </DialogHeader>

                {!isCreate && stage && !stage.is_protected && (
                    <div className="flex items-center gap-2 border-b pb-3">
                        <Button
                            type="button"
                            size="sm"
                            variant={mode === 'form' ? 'default' : 'outline'}
                            onClick={() => setMode('form')}
                        >
                            Settings & Rules
                        </Button>
                        {!stage.archived_at ? (
                            <Button
                                type="button"
                                size="sm"
                                variant={mode === 'archive' ? 'destructive' : 'outline'}
                                onClick={() => setMode('archive')}
                            >
                                <Trash2 className="mr-1.5 h-3.5 w-3.5" /> Archive / Migrate
                            </Button>
                        ) : (
                            <Button type="button" size="sm" variant="outline" onClick={handleRestore} disabled={submitting}>
                                <ArchiveRestore className="mr-1.5 h-3.5 w-3.5" /> Restore Stage
                            </Button>
                        )}
                    </div>
                )}

                {mode === 'archive' && stage ? (
                    <div className="space-y-4 py-2">
                        {previewLoading ? (
                            <div className="flex items-center gap-2 text-sm text-muted-foreground">
                                <Loader2 className="h-4 w-4 animate-spin" /> Inspecting populated records and transition rules...
                            </div>
                        ) : previewError ? (
                            <div className="rounded-lg border border-destructive/40 bg-destructive/10 p-3 text-sm text-destructive">
                                {previewError}
                            </div>
                        ) : preview ? (
                            <div className="space-y-4">
                                <div className="rounded-lg border bg-muted/30 p-3 text-sm">
                                    <p className="font-medium">
                                        Active records in <span className="font-semibold">{stage.label}</span>:{' '}
                                        <span className="font-mono">{preview.affected_count}</span>
                                    </p>
                                    <p className="mt-1 text-xs text-muted-foreground">
                                        {preview.affected_count > 0
                                            ? `Eligible to migrate: ${preview.eligible_count} · Blocked: ${preview.blocked_count}. Populated stages atomically migrate all eligible active records before archival.`
                                            : 'This stage has no active records and can be archived immediately.'}
                                    </p>
                                </div>

                                {preview.blockers.length > 0 && (
                                    <div className="rounded-lg border border-amber-500/40 bg-amber-500/10 p-3 text-xs text-amber-800 dark:text-amber-200">
                                        <div className="mb-1 flex items-center gap-1.5 font-semibold">
                                            <AlertTriangle className="h-4 w-4" /> Migration Blockers Detected
                                        </div>
                                        <ul className="list-disc space-y-0.5 pl-4">
                                            {preview.blockers.map((b, i) => (
                                                <li key={i}>{b}</li>
                                            ))}
                                        </ul>
                                    </div>
                                )}

                                {preview.affected_count > 0 && (
                                    <div>
                                        <label htmlFor="stage-migration-destination" className="mb-1.5 block text-sm font-medium">
                                            Destination Stage
                                        </label>
                                        <select
                                            id="stage-migration-destination"
                                            value={destinationStageKey}
                                            onChange={(e) => setDestinationStageKey(e.target.value)}
                                            className="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus:outline-none focus:ring-2 focus:ring-ring"
                                        >
                                            {eligibleDestinations.map((dest) => (
                                                <option key={dest.stage_key} value={dest.stage_key}>
                                                    {dest.label} ({dest.stage_key})
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                )}
                            </div>
                        ) : null}

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                                Cancel
                            </Button>
                            <Button
                                type="button"
                                variant="destructive"
                                disabled={
                                    submitting ||
                                    previewLoading ||
                                    Boolean(previewError) ||
                                    Boolean(preview && preview.blockers.length > 0) ||
                                    Boolean(preview && preview.affected_count > 0 && !destinationStageKey)
                                }
                                onClick={handleArchiveOrMigrate}
                            >
                                {submitting ? 'Processing...' : preview && preview.affected_count > 0 ? 'Migrate Records & Archive' : 'Archive Stage'}
                            </Button>
                        </DialogFooter>
                    </div>
                ) : (
                    <div className="space-y-4 py-2">
                        <div className="grid gap-4 sm:grid-cols-3">
                            <div className="sm:col-span-2">
                                <label htmlFor="stage-config-label" className="mb-1 block text-xs font-medium text-muted-foreground">
                                    Stage Label *
                                </label>
                                <Input
                                    id="stage-config-label"
                                    value={label}
                                    onChange={(e) => setLabel(e.target.value)}
                                    placeholder="e.g., Initial Review"
                                    required
                                />
                            </div>
                            <div>
                                <label htmlFor="stage-config-color" className="mb-1 block text-xs font-medium text-muted-foreground">
                                    Accent Color
                                </label>
                                <div className="flex items-center gap-2">
                                    <Input
                                        id="stage-config-color"
                                        type="color"
                                        value={color}
                                        onChange={(e) => setColor(e.target.value)}
                                        className="h-9 w-14 cursor-pointer p-1"
                                    />
                                    <span className="font-mono text-xs text-muted-foreground">{color}</span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label htmlFor="stage-config-description" className="mb-1 block text-xs font-medium text-muted-foreground">
                                Description / Operational Guidance
                            </label>
                            <Input
                                id="stage-config-description"
                                value={description}
                                onChange={(e) => setDescription(e.target.value)}
                                placeholder="Short guidance shown to staff"
                            />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <label htmlFor="stage-config-required-remarks" className="flex cursor-pointer items-center gap-2 rounded-lg border p-2.5 text-xs">
                                <input
                                    id="stage-config-required-remarks"
                                    type="checkbox"
                                    checked={requiredRemarks}
                                    onChange={(e) => setRequiredRemarks(e.target.checked)}
                                />
                                <span>Require remarks when moving into this stage</span>
                            </label>
                            <label htmlFor="stage-config-auto-followup" className="flex cursor-pointer items-center gap-2 rounded-lg border p-2.5 text-xs">
                                <input
                                    id="stage-config-auto-followup"
                                    type="checkbox"
                                    checked={createFollowUpTask}
                                    onChange={(e) => setCreateFollowUpTask(e.target.checked)}
                                />
                                <span>Auto-create follow-up task on stage entry</span>
                            </label>
                        </div>

                        <div>
                            <p className="mb-1.5 text-xs font-medium text-muted-foreground">
                                Allowed Outgoing Transitions (leave empty to allow any active stage)
                            </p>
                            <div className="flex flex-wrap gap-1.5">
                                {pipelineStages.map((target) => {
                                    const active = allowedTransitions.includes(target.stage_key);
                                    return (
                                        <button
                                            key={target.stage_key}
                                            type="button"
                                            onClick={() => toggleListItem(allowedTransitions, setAllowedTransitions, target.stage_key)}
                                            className={`rounded-md border px-2 py-1 text-xs transition ${
                                                active ? 'border-primary bg-primary/10 font-medium text-primary' : 'border-border text-muted-foreground hover:bg-muted'
                                            }`}
                                        >
                                            {target.label}
                                        </button>
                                    );
                                })}
                            </div>
                        </div>

                        <div>
                            <p className="mb-1.5 text-xs font-medium text-muted-foreground">Entry Requirements</p>
                            <div className="grid gap-1.5 sm:grid-cols-2">
                                {requirementOptions.map((req) => (
                                    <label key={req.key} htmlFor={`stage-req-${req.key}`} className="flex cursor-pointer items-center gap-2 rounded border px-2.5 py-1.5 text-xs">
                                        <input
                                            id={`stage-req-${req.key}`}
                                            type="checkbox"
                                            checked={stageRequirements.includes(req.key)}
                                            onChange={() => toggleListItem(stageRequirements, setStageRequirements, req.key)}
                                        />
                                        <span>{req.label}</span>
                                    </label>
                                ))}
                            </div>
                        </div>

                        <div>
                            <p className="mb-1.5 text-xs font-medium text-muted-foreground">
                                Stage Entry Role Policy (leave empty for default RBAC)
                            </p>
                            <div className="flex flex-wrap gap-1.5">
                                {OFFICIAL_ROLES.map((role) => {
                                    const active = stagePermissions.includes(role);
                                    return (
                                        <button
                                            key={role}
                                            type="button"
                                            onClick={() => toggleListItem(stagePermissions, setStagePermissions, role)}
                                            className={`rounded-md border px-2 py-1 text-xs transition ${
                                                active ? 'border-primary bg-primary/10 font-medium text-primary' : 'border-border text-muted-foreground hover:bg-muted'
                                            }`}
                                        >
                                            {role}
                                        </button>
                                    );
                                })}
                            </div>
                        </div>

                        <div>
                            <p className="mb-1.5 text-xs font-medium text-muted-foreground">Visible Kanban Card Fields</p>
                            <div className="flex flex-wrap gap-1.5">
                                {CARD_FIELD_OPTIONS.map((field) => {
                                    const active = cardFields.includes(field.key);
                                    return (
                                        <button
                                            key={field.key}
                                            type="button"
                                            onClick={() => toggleListItem(cardFields, setCardFields, field.key)}
                                            className={`rounded-md border px-2 py-1 text-xs transition ${
                                                active ? 'border-primary bg-primary/10 font-medium text-primary' : 'border-border text-muted-foreground hover:bg-muted'
                                            }`}
                                        >
                                            {field.label}
                                        </button>
                                    );
                                })}
                            </div>
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                                Cancel
                            </Button>
                            <Button type="button" onClick={handleSave} disabled={submitting || !label.trim()}>
                                {submitting ? 'Saving...' : isCreate ? 'Create Stage' : 'Save Stage Configuration'}
                            </Button>
                        </DialogFooter>
                    </div>
                )}
            </DialogContent>
        </Dialog>
    );
}
