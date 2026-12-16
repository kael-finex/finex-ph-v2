import { Head, useForm } from '@inertiajs/react';
import { Printer } from 'lucide-react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatPhp } from '@/lib/format';

interface ApplicationSummary {
    id: number;
    application_number: string;
    requested_amount: string;
    requested_term_months: number;
    status: string;
    client?: { client_code: string; display_name: string };
}

export default function ApplicationSourceForms({
    application,
    kycProfile,
    externalCiReports,
    ltrReports,
    creditMemos,
    pioneerDeclarations,
    latestCalculation,
}: {
    application: ApplicationSummary;
    kycProfile: Record<string, unknown> | null;
    externalCiReports: Array<{ id: number; report_type: string; validation_result: string; inspector_name?: string; findings_summary?: string }>;
    ltrReports: Array<{ id: number; status: string; computed_net_income?: string }>;
    creditMemos: Array<{ id: number; memo_number?: string; recommended_amount?: string; recommended_term_months?: number; status: string }>;
    pioneerDeclarations: Array<{ id: number; policy_number?: string; insured_amount?: string; status: string }>;
    latestCalculation: { principal_amount: string; total_interest: string; total_deductions: string; net_proceeds: string; total_payable: string } | null;
}) {
    const kycForm = useForm({
        purpose: String((kycProfile?.use_of_proceeds as Record<string, unknown> | undefined)?.purpose ?? ''),
        business_name: String((kycProfile?.business_profile as Record<string, unknown> | undefined)?.business_name ?? ''),
        signatory_name: String((kycProfile?.primary_signatory as Record<string, unknown> | undefined)?.name ?? ''),
    });

    const ciForm = useForm({
        report_type: 'physical_business_validation',
        validation_result: 'passed',
        inspector_name: '',
        findings_summary: '',
    });

    const memoForm = useForm({
        recommended_amount: application.requested_amount,
        recommended_term_months: String(application.requested_term_months || 12),
        recommendation_notes: '',
    });

    const insForm = useForm({
        insured_amount: application.requested_amount,
        beneficiary_name: 'FINEX.PH Lending Solutions Corp.',
        coverage_notes: '',
    });

    return (
        <PageContainer width="wide" className="space-y-6 p-6">
            <Head title={`Source Forms - ${application.application_number}`} />
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Origination Source Forms &amp; Disclosures</h1>
                        <p className="text-sm text-muted-foreground">
                            {application.application_number} — {application.client?.display_name} ({application.client?.client_code})
                        </p>
                    </div>
                    <Button type="button" variant="outline" size="sm" className="gap-1.5 print:hidden" onClick={() => window.print()}>
                        <Printer className="h-4 w-4" /> Print Disclosure / Forms
                    </Button>
                </div>

                {/* Printable Truth in Lending & Notice of Approval Summary */}
                <Card>
                    <CardHeader>
                        <CardTitle>Truth in Lending Disclosure &amp; Notice of Approval Summary</CardTitle>
                        <CardDescription>Computed from approved Loan Cost &amp; Payment Schedule (LCPS) and Credit Approval Memo</CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-3 text-sm sm:grid-cols-5">
                        <div><p className="text-xs text-muted-foreground">Principal</p><p className="font-mono font-semibold tabular-nums">{formatPhp(latestCalculation?.principal_amount ?? application.requested_amount)}</p></div>
                        <div><p className="text-xs text-muted-foreground">Total Deductions</p><p className="font-mono font-semibold tabular-nums">{latestCalculation?.total_deductions != null ? formatPhp(latestCalculation.total_deductions) : 'Pending LCPS'}</p></div>
                        <div><p className="text-xs text-muted-foreground">Net Proceeds</p><p className="font-mono font-semibold tabular-nums">{latestCalculation?.net_proceeds != null ? formatPhp(latestCalculation.net_proceeds) : 'Pending LCPS'}</p></div>
                        <div><p className="text-xs text-muted-foreground">Total Interest</p><p className="font-mono font-semibold tabular-nums">{latestCalculation?.total_interest != null ? formatPhp(latestCalculation.total_interest) : 'Pending LCPS'}</p></div>
                        <div><p className="text-xs text-muted-foreground">Total Payable</p><p className="font-mono font-semibold tabular-nums">{latestCalculation?.total_payable != null ? formatPhp(latestCalculation.total_payable) : 'Pending LCPS'}</p></div>
                    </CardContent>
                </Card>

                <div className="grid gap-6 lg:grid-cols-2">
                    {/* 4-Page KYC Form */}
                    <Card>
                        <CardHeader><CardTitle>4-Page Loan Application KYC Profile</CardTitle></CardHeader>
                        <CardContent>
                            <form onSubmit={(e) => { e.preventDefault(); kycForm.transform((d) => ({ use_of_proceeds: { purpose: d.purpose }, business_profile: { business_name: d.business_name }, primary_signatory: { name: d.signatory_name } })); kycForm.post(`/lending/applications/${application.id}/kyc`); }} className="grid gap-3">
                                <div><Label>Use of Proceeds</Label><Input value={kycForm.data.purpose} onChange={(e) => kycForm.setData('purpose', e.target.value)} required /></div>
                                <div><Label>Registered Business Name</Label><Input value={kycForm.data.business_name} onChange={(e) => kycForm.setData('business_name', e.target.value)} required /></div>
                                <div><Label>Primary Authorized Signatory</Label><Input value={kycForm.data.signatory_name} onChange={(e) => kycForm.setData('signatory_name', e.target.value)} required /></div>
                                <Button type="submit" disabled={kycForm.processing}>Save KYC Profile</Button>
                            </form>
                        </CardContent>
                    </Card>

                    {/* External CI Validation Form */}
                    <Card>
                        <CardHeader><CardTitle>External CI Validation Reports ({externalCiReports.length})</CardTitle></CardHeader>
                        <CardContent className="space-y-3">
                            <form onSubmit={(e) => { e.preventDefault(); ciForm.post(`/lending/applications/${application.id}/external-ci`); }} className="grid gap-2 sm:grid-cols-2">
                                <div>
                                    <Label>Validation Form</Label>
                                    <select value={ciForm.data.report_type} onChange={(e) => ciForm.setData('report_type', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs">
                                        <option value="physical_business_validation">Physical Business Validation</option>
                                        <option value="bplo_barangay_verification">BPLO &amp; Barangay Verification</option>
                                        <option value="physical_residence_validation_v2">Physical Residence Validation V2</option>
                                    </select>
                                </div>
                                <div>
                                    <Label>Result</Label>
                                    <select value={ciForm.data.validation_result} onChange={(e) => ciForm.setData('validation_result', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs">
                                        <option value="passed">Passed</option>
                                        <option value="conditional">Conditional</option>
                                        <option value="failed">Failed</option>
                                    </select>
                                </div>
                                <div className="sm:col-span-2"><Label>Findings Summary</Label><Input value={ciForm.data.findings_summary} onChange={(e) => ciForm.setData('findings_summary', e.target.value)} required /></div>
                                <div className="sm:col-span-2"><Button type="submit" disabled={ciForm.processing}>Record External CI</Button></div>
                            </form>
                            {externalCiReports.map((r) => (
                                <div key={r.id} className="flex items-center justify-between rounded border p-2 text-xs">
                                    <span>{r.report_type}</span>
                                    <Badge variant="outline">{r.validation_result}</Badge>
                                </div>
                            ))}
                        </CardContent>
                    </Card>

                    {/* Credit Approval Memo */}
                    <Card>
                        <CardHeader><CardTitle>Credit Approval Memo ({creditMemos.length})</CardTitle></CardHeader>
                        <CardContent className="space-y-3">
                            <form onSubmit={(e) => { e.preventDefault(); memoForm.post(`/lending/applications/${application.id}/credit-memo`); }} className="grid gap-2 sm:grid-cols-2">
                                <div><Label>Recommended Amount (₱)</Label><Input type="number" step="0.01" value={memoForm.data.recommended_amount} onChange={(e) => memoForm.setData('recommended_amount', e.target.value)} required /><p className="mt-1 text-[11px] text-muted-foreground tabular-nums">{formatPhp(memoForm.data.recommended_amount)}</p></div>
                                <div><Label>Term (Months)</Label><Input type="number" value={memoForm.data.recommended_term_months} onChange={(e) => memoForm.setData('recommended_term_months', e.target.value)} required /></div>
                                <div className="sm:col-span-2"><Label>Recommendation Notes</Label><Input value={memoForm.data.recommendation_notes} onChange={(e) => memoForm.setData('recommendation_notes', e.target.value)} required /></div>
                                <div className="sm:col-span-2"><Button type="submit" disabled={memoForm.processing}>Generate CAM</Button></div>
                            </form>
                            {creditMemos.map((m) => (
                                <div key={m.id} className="flex items-center justify-between rounded border p-2 text-xs">
                                    <span>{m.memo_number ?? `CAM #${m.id}`} — {formatPhp(m.recommended_amount)}</span>
                                    <Badge variant="secondary">{m.status}</Badge>
                                </div>
                            ))}
                        </CardContent>
                    </Card>

                    {/* Pioneer Insurance Declaration */}
                    <Card>
                        <CardHeader><CardTitle>Pioneer Insurance Declaration ({pioneerDeclarations.length}) | LTR ({ltrReports.length})</CardTitle></CardHeader>
                        <CardContent className="space-y-3">
                            <form onSubmit={(e) => { e.preventDefault(); insForm.post(`/lending/applications/${application.id}/pioneer-insurance`); }} className="grid gap-2">
                                <div><Label>Insured Amount (₱)</Label><Input type="number" step="0.01" value={insForm.data.insured_amount} onChange={(e) => insForm.setData('insured_amount', e.target.value)} required /><p className="mt-1 text-[11px] text-muted-foreground tabular-nums">{formatPhp(insForm.data.insured_amount)}</p></div>
                                <div><Label>Beneficiary</Label><Input value={insForm.data.beneficiary_name} onChange={(e) => insForm.setData('beneficiary_name', e.target.value)} required /></div>
                                <Button type="submit" disabled={insForm.processing}>Submit Pioneer Declaration</Button>
                            </form>
                            {pioneerDeclarations.map((p) => (
                                <div key={p.id} className="flex items-center justify-between rounded border p-2 text-xs">
                                    <span>{p.policy_number ?? `Decl #${p.id}`} — {formatPhp(p.insured_amount)}</span>
                                    <Badge variant="outline">{p.status}</Badge>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                </div>
            </PageContainer>
    );
}
