import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { PageHeader } from '@/components/ui/page-header';
import { usePermissions } from '@/hooks/use-permissions';
import { formatPhp } from '@/lib/format';

const PHASES = [
    ['PHASE-A', 'A: Intake'],
    ['PHASE-B', 'B: Verification'],
    ['PHASE-C', 'C: Analysis'],
    ['PHASE-D', 'D: Decision'],
    ['PHASE-E', 'E: Docs'],
    ['PHASE-F', 'F: Book/Release'],
    ['PHASE-G', 'G: Closeout'],
];

export default function LoanApplicationShow({
    application,
    access,
}: {
    application: any;
    access: {
        canViewFinancial: boolean;
        canManageFinancial: boolean;
        canViewCompliance: boolean;
        canManageCompliance: boolean;
        canDecideCommittee: boolean;
        canReviewChecklist: boolean;
        canOverride: boolean;
    };
}) {
    const { can } = usePermissions();
    const [tab, setTab] = useState<
        | 'overview'
        | 'verification'
        | 'financial'
        | 'compliance'
        | 'committee'
        | 'insurance_docs'
    >('overview');
    const [returnReason, setReturnReason] = useState('');
    const [reviewReason, setReviewReason] = useState('');
    const [issuedAt, setIssuedAt] = useState('');
    const [expiresAt, setExpiresAt] = useState('');
    const [overrideTransitionId, setOverrideTransitionId] = useState('');
    const [overrideMissing, setOverrideMissing] = useState('');
    const [overrideReason, setOverrideReason] = useState('');

    const verForm = useForm({
        provider: 'CRIF',
        reference_no: '',
        status: 'completed',
        findings: '',
    });
    const invForm = useForm({
        investigation_type: 'internal',
        visit_type: 'desk',
        location_summary: '',
        status: 'submitted',
        findings: '',
    });
    const finForm = useForm({
        gross_income: '',
        operating_expenses: '',
        existing_debt_service: '',
        net_cash_flow: '',
        calculation_formula_ref: '',
        bank_statement_summary: '',
        analyst_findings: '',
        recommendation: '',
    });
    const calcForm = useForm({
        principal_amount: application.requested_amount ?? '',
        monthly_interest_rate: '0.035',
        tenor_months: application.requested_term_months ?? 6,
        payment_frequency: 'semi_monthly',
        loan_date: '',
        first_payment_date: '',
    });
    const compForm = useForm({
        screening_type: 'aml',
        status: 'clear',
        aml_status: 'pending',
        findings: '',
    });
    const commForm = useForm({
        decision: 'approved',
        meeting_date: '',
        conditions: '',
        decision_notes: '',
    });
    const insForm = useForm({
        provider_or_broker: '',
        application_reference: '',
        quotation_reference: '',
        quotation_amount: '',
        status: 'broker_preapproved',
        policy_number: '',
    });
    const docForm = useForm({
        lcps_reference: application.documentation?.lcps_reference ?? '',
        tila_reference: application.documentation?.tila_reference ?? '',
        noa_reference: application.documentation?.noa_reference ?? '',
        client_approval_status:
            application.documentation?.client_approval_status ?? 'pending',
        signing_status: application.documentation?.signing_status ?? 'pending',
        pdc_collection_status:
            application.documentation?.pdc_collection_status ?? 'pending',
        notarization_status:
            application.documentation?.notarization_status ?? 'pending',
        physical_custody_location:
            application.documentation?.physical_custody_location ?? '',
        amla_cic_reported: Boolean(
            application.documentation?.amla_cic_reported,
        ),
        dst_reported: Boolean(application.documentation?.dst_reported),
        phase6_handoff_ready: Boolean(
            application.documentation?.phase6_handoff_ready,
        ),
    });

    const instance = application.workflow_instance;
    const transitions = instance?.current_step?.outgoing_transitions ?? [];
    const reviewChecklist = (
        itemId: number,
        status: 'verified' | 'resubmission_required',
    ) => {
        router.post(
            `/lending/applications/${application.id}/checklist-items/${itemId}/review`,
            {
                status,
                reason: reviewReason || undefined,
                issued_at: issuedAt || undefined,
                expires_at: expiresAt || undefined,
            },
        );
    };

    return (
        <PageContainer width="wide" className="space-y-6 p-6">
            <Head
                title={`${application.application_no} — ${application.primary_client?.display_name ?? 'Loan Application'}`}
            />

            <PageHeader
                title={`${application.application_no} — ${application.primary_client?.display_name}`}
                description={`${application.loan_product_name} • ${formatPhp(application.requested_amount)} • ${application.current_phase_code} (${application.current_step_code})`}
                actions={
                    <div className="flex flex-wrap items-center gap-2">
                        <Badge variant="outline">{application.status}</Badge>
                        <Button asChild variant="outline" size="sm">
                            <Link href="/lending/applications">
                                Back to Kanban
                            </Link>
                        </Button>
                        {can('loan-applications.endorse') &&
                            ['draft', 'returned'].includes(
                                application.status,
                            ) && (
                                <Button
                                    size="sm"
                                    onClick={() =>
                                        router.post(
                                            `/lending/applications/${application.id}/endorse`,
                                        )
                                    }
                                >
                                    Endorse to CAD
                                </Button>
                            )}
                        {can('loan-applications.intake') &&
                            application.status === 'endorsed' && (
                                <Button
                                    size="sm"
                                    onClick={() =>
                                        router.post(
                                            `/lending/applications/${application.id}/cad-intake`,
                                            { decision: 'accept' },
                                        )
                                    }
                                >
                                    CAD Accept File
                                </Button>
                            )}
                        {can('loan-applications.transition') &&
                            transitions.map((tr: any) => (
                                <Button
                                    key={tr.id}
                                    size="sm"
                                    variant={
                                        tr.transition_type === 'return'
                                            ? 'outline'
                                            : 'default'
                                    }
                                    onClick={() =>
                                        router.post(
                                            `/lending/applications/${application.id}/transition`,
                                            {
                                                transition_id: tr.id,
                                                version_lock:
                                                    instance?.version_lock,
                                                reason: tr.requires_reason
                                                    ? returnReason ||
                                                      'Returned for correction'
                                                    : undefined,
                                                override_id: (
                                                    application.credit_workflow_overrides ??
                                                    []
                                                ).find(
                                                    (override: any) =>
                                                        override.status ===
                                                            'pending' &&
                                                        override.transition_code ===
                                                            tr.code,
                                                )?.id,
                                            },
                                        )
                                    }
                                >
                                    {tr.name}
                                </Button>
                            ))}
                    </div>
                }
            />

            {/* 7-Phase Progress Bar */}
            <div className="grid gap-2 sm:grid-cols-7">
                {PHASES.map(([code, label]) => {
                    const active = application.current_phase_code === code;
                    return (
                        <div
                            key={code}
                            className={`rounded-lg border px-3 py-2 text-center text-xs font-medium ${
                                active
                                    ? 'border-primary bg-primary-subtle text-primary'
                                    : 'border-border bg-card text-muted-foreground'
                            }`}
                        >
                            {label}
                        </div>
                    );
                })}
            </div>

            {can('loan-applications.intake') &&
                application.status === 'endorsed' && (
                    <Card className="border-amber-500/40">
                        <CardContent className="flex flex-wrap items-center gap-2 pt-4">
                            <Input
                                placeholder="Return reason (if returning incomplete pack to CRO)..."
                                value={returnReason}
                                onChange={(e) =>
                                    setReturnReason(e.target.value)
                                }
                                className="max-w-md"
                            />
                            <Button
                                size="sm"
                                variant="destructive"
                                onClick={() =>
                                    router.post(
                                        `/lending/applications/${application.id}/cad-intake`,
                                        {
                                            decision: 'return',
                                            reason: returnReason,
                                        },
                                    )
                                }
                            >
                                Return to CRO
                            </Button>
                        </CardContent>
                    </Card>
                )}

            {/* Tabs */}
            <div className="flex flex-wrap gap-2 border-b border-border pb-2">
                {[
                    ['overview', 'Overview & Checklist'],
                    ['verification', 'Verification & CI'],
                    ...(access.canViewFinancial
                        ? [['financial', 'Financial Assessment']]
                        : []),
                    ...(access.canViewCompliance
                        ? [['compliance', 'Compliance Screening']]
                        : []),
                    ['committee', 'Credit Committee'],
                    ['insurance_docs', 'Insurance & Documentation'],
                ].map(([key, label]) => (
                    <Button
                        key={key}
                        type="button"
                        size="sm"
                        variant={tab === key ? 'default' : 'ghost'}
                        onClick={() => setTab(key as any)}
                    >
                        {label}
                    </Button>
                ))}
            </div>

            {tab === 'overview' && (
                <div className="grid gap-4 md:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Application Summary
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2 text-sm">
                            <div>
                                <span className="text-muted-foreground">
                                    Current Step:
                                </span>{' '}
                                {instance?.current_step?.step_code} —{' '}
                                {instance?.current_step?.title}
                            </div>
                            <div>
                                <span className="text-muted-foreground">
                                    Responsible Role:
                                </span>{' '}
                                {instance?.current_step?.responsible_role ??
                                    '—'}
                            </div>
                            <div>
                                <span className="text-muted-foreground">
                                    Industry:
                                </span>{' '}
                                {application.industry?.name ?? 'Unspecified'}
                            </div>
                            <div>
                                <span className="text-muted-foreground">
                                    Requested Term:
                                </span>{' '}
                                {application.requested_term_months ?? '—'}{' '}
                                months
                            </div>
                            <div>
                                <span className="text-muted-foreground">
                                    Purpose:
                                </span>{' '}
                                {application.loan_purpose}
                            </div>
                            <div>
                                <span className="text-muted-foreground">
                                    Assigned CRO:
                                </span>{' '}
                                {application.assigned_cro?.name ?? '—'}
                            </div>
                            <div>
                                <span className="text-muted-foreground">
                                    Assigned CAD:
                                </span>{' '}
                                {application.assigned_cad?.name ?? 'Unassigned'}
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Department Handoffs
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-2 text-sm">
                            {(application.handoffs ?? []).length === 0 ? (
                                <p className="text-muted-foreground">
                                    No handoffs recorded yet.
                                </p>
                            ) : (
                                application.handoffs.map((h: any) => (
                                    <div
                                        key={h.id}
                                        className="flex items-center justify-between rounded border p-2"
                                    >
                                        <div>
                                            <div className="font-medium">
                                                {h.from_department?.name} →{' '}
                                                {h.to_department?.name}
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {h.notes}
                                            </div>
                                        </div>
                                        <div className="flex items-center gap-2">
                                            <Badge variant="outline">
                                                {h.status}
                                            </Badge>
                                            {h.status === 'pending' &&
                                                can('handoffs.acknowledge') && (
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            router.post(
                                                                `/lending/handoffs/${h.id}/acknowledge`,
                                                            )
                                                        }
                                                    >
                                                        Acknowledge
                                                    </Button>
                                                )}
                                        </div>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>

                    <Card className="md:col-span-2">
                        <CardHeader>
                            <CardTitle className="text-base">
                                Application Endorsement &amp; Completion
                                Checklist
                            </CardTitle>
                            <CardDescription>
                                CAD review records dated documents and
                                actionable return reasons. Lead templates remain
                                unchanged.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {(application.checklist_items ?? []).length ===
                            0 ? (
                                <p className="text-sm text-muted-foreground">
                                    No application checklist items have been
                                    carried over yet.
                                </p>
                            ) : (
                                application.checklist_items.map((item: any) => (
                                    <div
                                        key={item.id}
                                        className="rounded border p-3"
                                    >
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <div>
                                                <div className="font-medium">
                                                    {
                                                        item.catalog_item
                                                            ?.item_code
                                                    }{' '}
                                                    —{' '}
                                                    {item.catalog_item?.title ??
                                                        'Requirement'}
                                                </div>
                                                <div className="text-xs text-muted-foreground">
                                                    Status: {item.status}{' '}
                                                    {item.expires_at
                                                        ? `• Expires ${item.expires_at}`
                                                        : ''}
                                                    {item.return_reason
                                                        ? ` • Return: ${item.return_reason}`
                                                        : ''}
                                                </div>
                                            </div>
                                            <Badge variant="outline">
                                                {item.requirement_level}
                                            </Badge>
                                        </div>
                                        {access.canReviewChecklist && (
                                            <div className="mt-3 flex flex-wrap items-center gap-2">
                                                <Input
                                                    type="date"
                                                    value={issuedAt}
                                                    onChange={(e) =>
                                                        setIssuedAt(
                                                            e.target.value,
                                                        )
                                                    }
                                                    className="w-auto"
                                                    aria-label="Issue date"
                                                />
                                                <Input
                                                    type="date"
                                                    value={expiresAt}
                                                    onChange={(e) =>
                                                        setExpiresAt(
                                                            e.target.value,
                                                        )
                                                    }
                                                    className="w-auto"
                                                    aria-label="Expiry date"
                                                />
                                                <Input
                                                    placeholder="Return reason / review note"
                                                    value={reviewReason}
                                                    onChange={(e) =>
                                                        setReviewReason(
                                                            e.target.value,
                                                        )
                                                    }
                                                    className="min-w-[240px] flex-1"
                                                />
                                                <Button
                                                    size="sm"
                                                    onClick={() =>
                                                        reviewChecklist(
                                                            item.id,
                                                            'verified',
                                                        )
                                                    }
                                                >
                                                    Verify
                                                </Button>
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        reviewChecklist(
                                                            item.id,
                                                            'resubmission_required',
                                                        )
                                                    }
                                                >
                                                    Return for correction
                                                </Button>
                                            </div>
                                        )}
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>

                    {access.canOverride && (
                        <Card className="border-amber-500/40 md:col-span-2">
                            <CardHeader>
                                <CardTitle className="text-base">
                                    Executive Controlled Override
                                </CardTitle>
                                <CardDescription>
                                    CEO/COO only. This cannot bypass legal, AML,
                                    insurance, approval, or financial-integrity
                                    gates.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-3">
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        router.post(
                                            `/lending/applications/${application.id}/overrides`,
                                            {
                                                transition_id:
                                                    Number(
                                                        overrideTransitionId,
                                                    ),
                                                missing_requirements: [
                                                    overrideMissing,
                                                ],
                                                reason: overrideReason,
                                            },
                                        );
                                    }}
                                    className="grid gap-2 md:grid-cols-3"
                                >
                                    <select
                                        value={overrideTransitionId}
                                        onChange={(e) =>
                                            setOverrideTransitionId(
                                                e.target.value,
                                            )
                                        }
                                        className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                                        required
                                    >
                                        <option value="">
                                            Select exact transition
                                        </option>
                                        {transitions.map((tr: any) => (
                                            <option key={tr.id} value={tr.id}>
                                                {tr.name}
                                            </option>
                                        ))}
                                    </select>
                                    <Input
                                        placeholder="Missing requirement"
                                        value={overrideMissing}
                                        onChange={(e) =>
                                            setOverrideMissing(e.target.value)
                                        }
                                        required
                                    />
                                    <Input
                                        placeholder="Reason (minimum 20 characters)"
                                        value={overrideReason}
                                        onChange={(e) =>
                                            setOverrideReason(e.target.value)
                                        }
                                        minLength={20}
                                        required
                                    />
                                    <Button
                                        type="submit"
                                        size="sm"
                                        className="w-fit md:col-span-3"
                                    >
                                        Record controlled override
                                    </Button>
                                </form>
                                {(
                                    application.credit_workflow_overrides ?? []
                                ).map((override: any) => (
                                    <div
                                        key={override.id}
                                        className="rounded border border-amber-500/40 p-2 text-xs"
                                    >
                                        <strong>
                                            {override.transition_code}
                                        </strong>{' '}
                                        — {override.status} — approved by{' '}
                                        {override.approver?.name ?? 'executive'}
                                    </div>
                                ))}
                            </CardContent>
                        </Card>
                    )}
                </div>
            )}

            {tab === 'verification' && (
                <div className="grid gap-4 md:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Credit Bureau & Bank Verifications
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {can('credit-verifications.manage') && (
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        verForm.post(
                                            `/lending/applications/${application.id}/verifications`,
                                            {
                                                onSuccess: () =>
                                                    verForm.reset(
                                                        'reference_no',
                                                        'findings',
                                                    ),
                                            },
                                        );
                                    }}
                                    className="grid gap-2"
                                >
                                    <div className="flex gap-2">
                                        <select
                                            value={verForm.data.provider}
                                            onChange={(e) =>
                                                verForm.setData(
                                                    'provider',
                                                    e.target.value,
                                                )
                                            }
                                            className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                                        >
                                            {[
                                                'CRIF',
                                                'CIC',
                                                'NFIS',
                                                'BAP',
                                                'LoanDex',
                                                'Bank',
                                                'eKYC',
                                                'Other',
                                            ].map((p) => (
                                                <option key={p} value={p}>
                                                    {p}
                                                </option>
                                            ))}
                                        </select>
                                        <Input
                                            placeholder="Reference #"
                                            value={verForm.data.reference_no}
                                            onChange={(e) =>
                                                verForm.setData(
                                                    'reference_no',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <Input
                                        placeholder="Findings summary..."
                                        value={verForm.data.findings}
                                        onChange={(e) =>
                                            verForm.setData(
                                                'findings',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    <Button type="submit" size="sm">
                                        Record Verification
                                    </Button>
                                </form>
                            )}
                            <div className="space-y-2 text-sm">
                                {(application.verifications ?? []).map(
                                    (v: any) => (
                                        <div
                                            key={v.id}
                                            className="rounded border p-2"
                                        >
                                            <div className="flex justify-between font-medium">
                                                <span>
                                                    {v.provider} (
                                                    {v.reference_no ?? 'No ref'}
                                                    )
                                                </span>
                                                <Badge variant="outline">
                                                    {v.status}
                                                </Badge>
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {v.findings}
                                            </div>
                                        </div>
                                    ),
                                )}
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Credit Investigations (Internal / External /
                                Virtual)
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {can('credit-investigations.manage') && (
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        invForm.post(
                                            `/lending/applications/${application.id}/investigations`,
                                            {
                                                onSuccess: () =>
                                                    invForm.reset(
                                                        'location_summary',
                                                        'findings',
                                                    ),
                                            },
                                        );
                                    }}
                                    className="grid gap-2"
                                >
                                    <div className="flex gap-2">
                                        <select
                                            value={
                                                invForm.data.investigation_type
                                            }
                                            onChange={(e) =>
                                                invForm.setData(
                                                    'investigation_type',
                                                    e.target.value,
                                                )
                                            }
                                            className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                                        >
                                            <option value="internal">
                                                Internal CI
                                            </option>
                                            <option value="external_business">
                                                External Business CI
                                            </option>
                                            <option value="external_residence">
                                                External Residence CI
                                            </option>
                                            <option value="virtual">
                                                Virtual CI
                                            </option>
                                        </select>
                                        <Input
                                            placeholder="Location summary"
                                            value={
                                                invForm.data.location_summary
                                            }
                                            onChange={(e) =>
                                                invForm.setData(
                                                    'location_summary',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <Input
                                        placeholder="Investigation findings..."
                                        value={invForm.data.findings}
                                        onChange={(e) =>
                                            invForm.setData(
                                                'findings',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    <Button type="submit" size="sm">
                                        Record CI Report
                                    </Button>
                                </form>
                            )}
                            <div className="space-y-2 text-sm">
                                {(application.investigations ?? []).map(
                                    (inv: any) => (
                                        <div
                                            key={inv.id}
                                            className="rounded border p-2"
                                        >
                                            <div className="flex justify-between font-medium">
                                                <span>
                                                    {inv.investigation_type}
                                                </span>
                                                <Badge variant="outline">
                                                    {inv.status}
                                                </Badge>
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {inv.findings}
                                            </div>
                                        </div>
                                    ),
                                )}
                            </div>
                        </CardContent>
                    </Card>
                </div>
            )}

            {tab === 'financial' && access.canViewFinancial && (
                <div className="space-y-4">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Financial Assessment (Versioned)
                            </CardTitle>
                            <CardDescription>
                                Unapproved automated scoring/ratio formulas
                                remain marked as pending_configuration until
                                stakeholder approval.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {access.canManageFinancial && (
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        finForm.post(
                                            `/lending/applications/${application.id}/financial-assessments`,
                                        );
                                    }}
                                    className="grid gap-3 sm:grid-cols-4"
                                >
                                    <Input
                                        type="number"
                                        step="0.01"
                                        placeholder="Gross Income (PHP)"
                                        value={finForm.data.gross_income}
                                        onChange={(e) =>
                                            finForm.setData(
                                                'gross_income',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    <Input
                                        type="number"
                                        step="0.01"
                                        placeholder="Operating Expenses (PHP)"
                                        value={finForm.data.operating_expenses}
                                        onChange={(e) =>
                                            finForm.setData(
                                                'operating_expenses',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    <Input
                                        type="number"
                                        step="0.01"
                                        placeholder="Existing Debt Service (PHP)"
                                        value={
                                            finForm.data.existing_debt_service
                                        }
                                        onChange={(e) =>
                                            finForm.setData(
                                                'existing_debt_service',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    <Input
                                        placeholder="Approved Formula Ref (if configured)"
                                        value={
                                            finForm.data.calculation_formula_ref
                                        }
                                        onChange={(e) =>
                                            finForm.setData(
                                                'calculation_formula_ref',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    <Input
                                        placeholder="Analyst findings & recommendation..."
                                        className="sm:col-span-3"
                                        value={finForm.data.analyst_findings}
                                        onChange={(e) =>
                                            finForm.setData(
                                                'analyst_findings',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    <Button type="submit" size="sm">
                                        Save Assessment Version
                                    </Button>
                                </form>
                            )}
                            <div className="space-y-2 text-sm">
                                {(application.financial_assessments ?? []).map(
                                    (fa: any) => (
                                        <div
                                            key={fa.id}
                                            className="rounded border p-3"
                                        >
                                            <div className="flex items-center justify-between">
                                                <span className="font-semibold">
                                                    Version {fa.version_no}
                                                </span>
                                                <Badge variant="outline">
                                                    {
                                                        fa.calculation_config_status
                                                    }
                                                </Badge>
                                            </div>
                                            <div className="mt-1 grid gap-2 text-xs sm:grid-cols-3">
                                                <span>
                                                    Gross Income:{' '}
                                                    {formatPhp(fa.gross_income)}
                                                </span>
                                                <span>
                                                    OpEx:{' '}
                                                    {formatPhp(
                                                        fa.operating_expenses,
                                                    )}
                                                </span>
                                                <span>
                                                    Debt Service:{' '}
                                                    {formatPhp(
                                                        fa.existing_debt_service,
                                                    )}
                                                </span>
                                            </div>
                                            {fa.analyst_findings && (
                                                <p className="mt-2 text-xs text-muted-foreground">
                                                    {fa.analyst_findings}
                                                </p>
                                            )}
                                        </div>
                                    ),
                                )}
                            </div>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Authoritative Loan Term Sheet Preview
                            </CardTitle>
                            <CardDescription>
                                Generated by the versioned backend computation
                                policy. Saving a new version never overwrites
                                historical approved terms.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {access.canManageFinancial &&
                                can('loan-computations.manage') && (
                                    <form
                                        onSubmit={(e) => {
                                            e.preventDefault();
                                            calcForm.post(
                                                `/lending/applications/${application.id}/calculations`,
                                            );
                                        }}
                                        className="grid gap-2 sm:grid-cols-3"
                                    >
                                        <Input
                                            type="number"
                                            min="0.01"
                                            step="0.01"
                                            placeholder="Proposed principal (PHP)"
                                            value={
                                                calcForm.data.principal_amount
                                            }
                                            onChange={(e) =>
                                                calcForm.setData(
                                                    'principal_amount',
                                                    e.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <Input
                                            type="number"
                                            min="0"
                                            step="0.000001"
                                            placeholder="Monthly add-on rate"
                                            value={
                                                calcForm.data
                                                    .monthly_interest_rate
                                            }
                                            onChange={(e) =>
                                                calcForm.setData(
                                                    'monthly_interest_rate',
                                                    e.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <Input
                                            type="number"
                                            min="1"
                                            max="120"
                                            placeholder="Term (months)"
                                            value={calcForm.data.tenor_months}
                                            onChange={(e) =>
                                                calcForm.setData(
                                                    'tenor_months',
                                                    Number(e.target.value),
                                                )
                                            }
                                            required
                                        />
                                        <select
                                            value={
                                                calcForm.data.payment_frequency
                                            }
                                            onChange={(e) =>
                                                calcForm.setData(
                                                    'payment_frequency',
                                                    e.target.value,
                                                )
                                            }
                                            className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                                        >
                                            <option value="semi_monthly">
                                                Twice monthly (10th / 25th)
                                            </option>
                                            <option value="monthly">
                                                Monthly
                                            </option>
                                        </select>
                                        <Input
                                            type="date"
                                            value={calcForm.data.loan_date}
                                            onChange={(e) =>
                                                calcForm.setData(
                                                    'loan_date',
                                                    e.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <Input
                                            type="date"
                                            value={
                                                calcForm.data.first_payment_date
                                            }
                                            onChange={(e) =>
                                                calcForm.setData(
                                                    'first_payment_date',
                                                    e.target.value,
                                                )
                                            }
                                            required
                                        />
                                        <Button
                                            type="submit"
                                            size="sm"
                                            className="sm:col-span-3"
                                        >
                                            Generate and Save Term Sheet Version
                                        </Button>
                                    </form>
                                )}
                            {(application.calculations ?? []).map(
                                (calculation: any) => (
                                    <div
                                        key={calculation.id}
                                        className="rounded border p-3 text-sm"
                                    >
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <span className="font-semibold">
                                                Version {calculation.version_no}{' '}
                                                ·{' '}
                                                {calculation.calculation_policy_version ??
                                                    'finex-addon-v1'}
                                            </span>
                                            <Badge variant="outline">
                                                {calculation.config_status}
                                            </Badge>
                                        </div>
                                        <div className="mt-2 grid gap-2 text-xs sm:grid-cols-4">
                                            <span>
                                                Principal:{' '}
                                                {formatPhp(
                                                    calculation.principal_amount,
                                                )}
                                            </span>
                                            <span>
                                                Interest:{' '}
                                                {formatPhp(
                                                    calculation.total_interest,
                                                )}
                                            </span>
                                            <span>
                                                Net proceeds:{' '}
                                                {formatPhp(
                                                    calculation.net_proceeds,
                                                )}
                                            </span>
                                            <span>
                                                Total repayment:{' '}
                                                {formatPhp(
                                                    calculation.total_payable,
                                                )}
                                            </span>
                                        </div>
                                        <div className="mt-2 overflow-x-auto">
                                            <table className="w-full text-xs">
                                                <thead>
                                                    <tr className="border-b text-left">
                                                        <th className="p-1">
                                                            #
                                                        </th>
                                                        <th className="p-1">
                                                            Due
                                                        </th>
                                                        <th className="p-1">
                                                            Principal
                                                        </th>
                                                        <th className="p-1">
                                                            Interest
                                                        </th>
                                                        <th className="p-1">
                                                            Total
                                                        </th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    {(
                                                        calculation.schedule_snapshot ??
                                                        []
                                                    ).map((row: any) => (
                                                        <tr
                                                            key={
                                                                row.installment_no
                                                            }
                                                            className="border-b last:border-0"
                                                        >
                                                            <td className="p-1">
                                                                {
                                                                    row.installment_no
                                                                }
                                                            </td>
                                                            <td className="p-1">
                                                                {row.due_date}
                                                            </td>
                                                            <td className="p-1">
                                                                {formatPhp(
                                                                    row.principal_due,
                                                                )}
                                                            </td>
                                                            <td className="p-1">
                                                                {formatPhp(
                                                                    row.interest_due,
                                                                )}
                                                            </td>
                                                            <td className="p-1">
                                                                {formatPhp(
                                                                    row.total_due,
                                                                )}
                                                            </td>
                                                        </tr>
                                                    ))}
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                ),
                            )}
                        </CardContent>
                    </Card>
                </div>
            )}

            {tab === 'compliance' && access.canViewCompliance && (
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            Restricted Compliance Screening (KYC / AML / PEP /
                            Sanctions)
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {access.canManageCompliance && (
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    compForm.post(
                                        `/lending/applications/${application.id}/compliance-screenings`,
                                    );
                                }}
                                className="flex flex-wrap gap-2"
                            >
                                <select
                                    value={compForm.data.screening_type}
                                    onChange={(e) =>
                                        compForm.setData(
                                            'screening_type',
                                            e.target.value,
                                        )
                                    }
                                    className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                                >
                                    {[
                                        'kyc',
                                        'aml',
                                        'pep',
                                        'sanctions',
                                        'adverse_media',
                                        'court_filing',
                                    ].map((t) => (
                                        <option key={t} value={t}>
                                            {t.toUpperCase()}
                                        </option>
                                    ))}
                                </select>
                                <select
                                    value={compForm.data.status}
                                    onChange={(e) =>
                                        compForm.setData(
                                            'status',
                                            e.target.value,
                                        )
                                    }
                                    className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                                >
                                    {[
                                        'pending',
                                        'clear',
                                        'potential_match',
                                        'escalated',
                                        'certified',
                                    ].map((s) => (
                                        <option key={s} value={s}>
                                            {s}
                                        </option>
                                    ))}
                                </select>
                                {compForm.data.screening_type === 'aml' && (
                                    <select
                                        value={compForm.data.aml_status}
                                        onChange={(e) =>
                                            compForm.setData(
                                                'aml_status',
                                                e.target.value,
                                            )
                                        }
                                        className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                                    >
                                        <option value="pending">
                                            AML Pending
                                        </option>
                                        <option value="cleared">
                                            AML Cleared
                                        </option>
                                        <option value="on_hold">
                                            AML On hold
                                        </option>
                                    </select>
                                )}
                                <Input
                                    placeholder="Compliance findings..."
                                    value={compForm.data.findings}
                                    onChange={(e) =>
                                        compForm.setData(
                                            'findings',
                                            e.target.value,
                                        )
                                    }
                                    className="max-w-md"
                                />
                                <Button type="submit" size="sm">
                                    Record Screening
                                </Button>
                            </form>
                        )}
                        <div className="space-y-2 text-sm">
                            {(application.compliance_screenings ?? []).map(
                                (cs: any) => (
                                    <div
                                        key={cs.id}
                                        className="rounded border p-2"
                                    >
                                        <div className="flex justify-between font-medium">
                                            <span>
                                                {cs.screening_type.toUpperCase()}
                                            </span>
                                            <Badge variant="outline">
                                                {cs.status}
                                            </Badge>
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {cs.findings}
                                        </div>
                                    </div>
                                ),
                            )}
                        </div>
                    </CardContent>
                </Card>
            )}

            {tab === 'committee' && (
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            Credit Committee Review & Decisions
                        </CardTitle>
                        <CardDescription>
                            Segregation of duties prevents application
                            creators/CROs from deciding committee reviews.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {access.canDecideCommittee && (
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    commForm.post(
                                        `/lending/applications/${application.id}/committee-decisions`,
                                    );
                                }}
                                className="grid gap-2 sm:grid-cols-3"
                            >
                                <select
                                    value={commForm.data.decision}
                                    onChange={(e) =>
                                        commForm.setData(
                                            'decision',
                                            e.target.value,
                                        )
                                    }
                                    className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                                >
                                    <option value="approved">Approved</option>
                                    <option value="conditionally_approved">
                                        Conditionally Approved
                                    </option>
                                    <option value="returned">Returned</option>
                                    <option value="deferred">Deferred</option>
                                    <option value="rejected">Rejected</option>
                                </select>
                                <Input
                                    placeholder="Conditions (if conditional)"
                                    value={commForm.data.conditions}
                                    onChange={(e) =>
                                        commForm.setData(
                                            'conditions',
                                            e.target.value,
                                        )
                                    }
                                />
                                <Input
                                    placeholder="Decision notes"
                                    value={commForm.data.decision_notes}
                                    onChange={(e) =>
                                        commForm.setData(
                                            'decision_notes',
                                            e.target.value,
                                        )
                                    }
                                />
                                <Button type="submit" size="sm">
                                    Record Committee Decision
                                </Button>
                            </form>
                        )}
                        <div className="space-y-2 text-sm">
                            {(application.committee_reviews ?? []).map(
                                (cr: any) => (
                                    <div
                                        key={cr.id}
                                        className="rounded border p-2"
                                    >
                                        <div className="flex justify-between font-medium">
                                            <span>Decision: {cr.decision}</span>
                                            <span>
                                                By: {cr.decider?.name ?? '—'}
                                            </span>
                                        </div>
                                        {cr.conditions && (
                                            <div className="text-xs">
                                                Conditions: {cr.conditions}
                                            </div>
                                        )}
                                    </div>
                                ),
                            )}
                        </div>
                    </CardContent>
                </Card>
            )}

            {tab === 'insurance_docs' && (
                <div className="grid gap-4 md:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Insurance Coordination
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {can('insurance.manage') && (
                                <form
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        insForm.post(
                                            `/lending/applications/${application.id}/insurance`,
                                        );
                                    }}
                                    className="grid gap-2"
                                >
                                    <Input
                                        placeholder="Provider / Broker *"
                                        value={insForm.data.provider_or_broker}
                                        onChange={(e) =>
                                            insForm.setData(
                                                'provider_or_broker',
                                                e.target.value,
                                            )
                                        }
                                        required
                                    />
                                    <div className="flex gap-2">
                                        <Input
                                            placeholder="Quotation #"
                                            value={
                                                insForm.data.quotation_reference
                                            }
                                            onChange={(e) =>
                                                insForm.setData(
                                                    'quotation_reference',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                        <select
                                            value={insForm.data.status}
                                            onChange={(e) =>
                                                insForm.setData(
                                                    'status',
                                                    e.target.value,
                                                )
                                            }
                                            className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                                        >
                                            <option value="pending_check">
                                                Pending Check
                                            </option>
                                            <option value="broker_preapproved">
                                                Broker Pre-approved
                                            </option>
                                            <option value="quoted">
                                                Quoted
                                            </option>
                                            <option value="policy_confirmed">
                                                Policy Confirmed
                                            </option>
                                        </select>
                                    </div>
                                    <Button type="submit" size="sm">
                                        Save Insurance Record
                                    </Button>
                                </form>
                            )}
                            <div className="space-y-2 text-sm">
                                {(application.insurance_records ?? []).map(
                                    (ir: any) => (
                                        <div
                                            key={ir.id}
                                            className="flex justify-between rounded border p-2"
                                        >
                                            <span>
                                                {ir.provider_or_broker} (
                                                {ir.quotation_reference ?? '—'})
                                            </span>
                                            <Badge variant="outline">
                                                {ir.status}
                                            </Badge>
                                        </div>
                                    ),
                                )}
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Loan Documentation & Phase 6 Handoff
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    docForm.post(
                                        `/lending/applications/${application.id}/documentation`,
                                    );
                                }}
                                className="grid gap-2 text-sm"
                            >
                                <Input
                                    placeholder="LCPS Reference"
                                    value={docForm.data.lcps_reference}
                                    onChange={(e) =>
                                        docForm.setData(
                                            'lcps_reference',
                                            e.target.value,
                                        )
                                    }
                                />
                                <Input
                                    placeholder="TILA Reference"
                                    value={docForm.data.tila_reference}
                                    onChange={(e) =>
                                        docForm.setData(
                                            'tila_reference',
                                            e.target.value,
                                        )
                                    }
                                />
                                <Input
                                    placeholder="NOA Reference"
                                    value={docForm.data.noa_reference}
                                    onChange={(e) =>
                                        docForm.setData(
                                            'noa_reference',
                                            e.target.value,
                                        )
                                    }
                                />
                                <Input
                                    placeholder="Physical File Custody Location"
                                    value={
                                        docForm.data.physical_custody_location
                                    }
                                    onChange={(e) =>
                                        docForm.setData(
                                            'physical_custody_location',
                                            e.target.value,
                                        )
                                    }
                                />
                                <select
                                    value={docForm.data.client_approval_status}
                                    onChange={(e) =>
                                        docForm.setData(
                                            'client_approval_status',
                                            e.target.value,
                                        )
                                    }
                                    className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                                >
                                    <option value="pending">
                                        Client Approval: Pending
                                    </option>
                                    <option value="email_sent">
                                        Approval Email Sent
                                    </option>
                                    <option value="client_approved">
                                        Client Replied APPROVED
                                    </option>
                                    <option value="declined">Declined</option>
                                </select>
                                {can('loan-documentation.manage') && (
                                    <Button type="submit" size="sm">
                                        Update Documentation Status
                                    </Button>
                                )}
                            </form>
                        </CardContent>
                    </Card>
                </div>
            )}
        </PageContainer>
    );
}
