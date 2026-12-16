import { Head, router, useForm } from '@inertiajs/react';
import { Activity, KeyRound, Mail, PhoneCall, QrCode, ShieldAlert, Smartphone, Wrench } from 'lucide-react';
import { useState } from 'react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDateTimeManila, formatStatusLabel } from '@/lib/format';

const TABS = [
    { id: 'overview', label: 'Integration Overview', icon: Activity },
    { id: 'mobile', label: 'Mobile Gateway', icon: Smartphone },
    { id: 'email', label: 'Email Accounts', icon: Mail },
    { id: 'telephony', label: 'Telephony', icon: PhoneCall },
    { id: 'other', label: 'Other Integrations', icon: Wrench },
] as const;

export default function IntegrationsAdminPage({
    devices = [],
    activePairingRequests = [],
    providers = [],
    departments = [],
    templates = [],
    overview,
    pairingPayload = null,
}: {
    devices: Array<any>;
    activePairingRequests: Array<any>;
    providers: Array<any>;
    departments: Array<{ id: number; name: string }>;
    templates: Array<any>;
    overview: Record<string, any>;
    pairingPayload?: { server_url: string; pairing_code: string; device_name: string; company_number: string; expires_at: string } | null;
}) {
    const [activeTab, setActiveTab] = useState<'overview' | 'mobile' | 'email' | 'telephony' | 'other'>('overview');

    const pairingForm = useForm({
        device_name: '',
        company_number: '',
        assigned_department_id: '',
    });

    const emailProvider = providers.find((p) => p.provider_key === 'email_smtp_imap');
    const emailForm = useForm({
        account_name: emailProvider?.public_metadata?.account_name ?? 'FINEX Mail',
        smtp_host: emailProvider?.public_metadata?.smtp_host ?? '',
        smtp_port: String(emailProvider?.public_metadata?.smtp_port ?? '587'),
        smtp_encryption: emailProvider?.public_metadata?.smtp_encryption ?? 'tls',
        smtp_username: '',
        smtp_password: '',
        from_address: emailProvider?.public_metadata?.from_address ?? '',
        imap_host: emailProvider?.public_metadata?.imap_host ?? '',
        imap_port: String(emailProvider?.public_metadata?.imap_port ?? '993'),
        imap_encryption: emailProvider?.public_metadata?.imap_encryption ?? 'ssl',
        imap_username: '',
        imap_password: '',
        is_enabled: Boolean(emailProvider?.is_enabled),
    });

    return (
        <PageContainer width="full" className="space-y-4 p-4 sm:p-6">
            <Head title="Integrations Administration | FINEX.PH" />

            <div className="rounded-xl border border-border bg-card p-4">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h1 className="text-lg font-bold tracking-tight sm:text-xl">Integrations Administration</h1>
                        <p className="text-xs text-muted-foreground">
                            Developer-only centralized integration hub: Contact Hub Mobile pairing, Email SMTP/IMAP, Telephony &amp; Storage
                        </p>
                    </div>
                    <Badge variant="outline" className="font-mono text-[10px]">Developer Only</Badge>
                </div>

                <div className="mt-4 flex flex-wrap gap-1.5 border-t border-border pt-3">
                    {TABS.map((t) => {
                        const Icon = t.icon;
                        return (
                            <Button
                                key={t.id}
                                type="button"
                                size="sm"
                                variant={activeTab === t.id ? 'default' : 'outline'}
                                className="h-8 gap-1.5 text-xs"
                                onClick={() => setActiveTab(t.id)}
                            >
                                <Icon className="h-3.5 w-3.5" />
                                {t.label}
                            </Button>
                        );
                    })}
                </div>
            </div>

            {activeTab === 'overview' && (
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div className="rounded-xl border border-border bg-card p-4">
                        <p className="text-xs text-muted-foreground">Active Mobile Devices</p>
                        <p className="mt-1 text-2xl font-bold">{overview.connected_devices ?? 0}</p>
                        <Badge variant="secondary" className="mt-2 text-[10px]">Contact Hub Mobile</Badge>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-4">
                        <p className="text-xs text-muted-foreground">Pending / Failed Commands</p>
                        <p className="mt-1 text-2xl font-bold">{overview.pending_commands ?? 0} / {overview.failed_commands ?? 0}</p>
                        <Badge variant="outline" className="mt-2 text-[10px]">SMS &amp; Call Bridge</Badge>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-4">
                        <p className="text-xs text-muted-foreground">Private MinIO S3</p>
                        <p className="mt-1 text-2xl font-bold">{formatStatusLabel(overview.minio_status ?? 'healthy')}</p>
                        <Badge variant="default" className="mt-2 text-[10px]">Canonical Storage</Badge>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-4">
                        <p className="text-xs text-muted-foreground">Malware Scanner / SIP</p>
                        <p className="mt-1 text-sm font-semibold">Not Configured</p>
                        <Badge variant="secondary" className="mt-2 text-[10px]">Environment Pending</Badge>
                    </div>
                </div>
            )}

            {activeTab === 'mobile' && (
                <div className="space-y-4">
                    {pairingPayload && (
                        <div className="rounded-xl border border-emerald-500/40 bg-emerald-500/10 p-4 text-xs">
                            <div className="flex items-center gap-2 font-semibold text-foreground">
                                <QrCode className="h-4 w-4 text-emerald-600" />
                                One-Time Pairing Code Generated (Expires in 5 minutes)
                            </div>
                            <div className="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <p>Server URL: <span className="font-mono font-semibold">{pairingPayload.server_url}</span></p>
                                <p>Pairing Code: <span className="font-mono text-base font-bold text-primary">{pairingPayload.pairing_code}</span></p>
                                <p>Device Name: <span className="font-medium">{pairingPayload.device_name}</span></p>
                                <p>Company Number: <span className="font-mono">{pairingPayload.company_number}</span></p>
                            </div>
                        </div>
                    )}

                    <div className="grid grid-cols-1 gap-4 lg:grid-cols-3">
                        {/* Generate Pairing Code */}
                        <form
                            onSubmit={(e) => {
                                e.preventDefault();
                                pairingForm.post('/admin/integrations/pairing-codes', { onSuccess: () => pairingForm.reset() });
                            }}
                            className="space-y-3 rounded-xl border border-border bg-card p-4"
                        >
                            <h2 className="flex items-center gap-2 text-sm font-semibold">
                                <KeyRound className="h-4 w-4 text-primary" />
                                Pair Contact Hub Mobile
                            </h2>
                            <div className="space-y-1">
                                <Label>Device Name</Label>
                                <Input value={pairingForm.data.device_name} onChange={(e) => pairingForm.setData('device_name', e.target.value)} placeholder="Sales Gateway Phone 01" required />
                            </div>
                            <div className="space-y-1">
                                <Label>Company Number</Label>
                                <Input value={pairingForm.data.company_number} onChange={(e) => pairingForm.setData('company_number', e.target.value)} placeholder="+63917..." required />
                            </div>
                            <div className="space-y-1">
                                <Label>Assigned Department</Label>
                                <select
                                    value={pairingForm.data.assigned_department_id}
                                    onChange={(e) => pairingForm.setData('assigned_department_id', e.target.value)}
                                    className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                >
                                    <option value="">All / Shared</option>
                                    {departments.map((d) => <option key={d.id} value={String(d.id)}>{d.name}</option>)}
                                </select>
                            </div>
                            <Button type="submit" size="sm" disabled={pairingForm.processing} className="w-full">
                                Generate 5-Min Pairing Code
                            </Button>

                            {activePairingRequests.length > 0 && (
                                <div className="border-t border-border pt-2 text-[11px] text-muted-foreground">
                                    Active pending codes: {activePairingRequests.length}
                                </div>
                            )}
                        </form>

                        {/* Registered Devices */}
                        <div className="space-y-3 rounded-xl border border-border bg-card p-4 lg:col-span-2">
                            <h2 className="text-sm font-semibold">Registered Mobile Devices ({devices.length})</h2>
                            {devices.length === 0 ? (
                                <p className="text-xs text-muted-foreground">No Android devices paired yet.</p>
                            ) : (
                                <div className="divide-y divide-border text-xs">
                                    {devices.map((d) => (
                                        <div key={d.id} className="flex flex-wrap items-center justify-between gap-2 py-2.5">
                                            <div>
                                                <p className="font-semibold text-foreground">{d.name} <span className="font-mono text-[10px] text-muted-foreground">({d.device_uid})</span></p>
                                                <p className="text-muted-foreground">
                                                    {d.company_number} • Last heartbeat: {d.last_heartbeat_at ? formatDateTimeManila(d.last_heartbeat_at) : 'Never'}
                                                </p>
                                            </div>
                                            <div className="flex items-center gap-1.5">
                                                <Badge variant={d.is_active ? 'default' : 'secondary'} className="text-[10px]">
                                                    {d.is_active ? 'Active' : 'Disabled'}
                                                </Badge>
                                                <Button type="button" size="sm" variant="outline" className="h-7 text-xs" onClick={() => router.post(`/admin/integrations/devices/${d.id}/toggle`)}>
                                                    {d.is_active ? 'Disable' : 'Enable'}
                                                </Button>
                                                <Button type="button" size="sm" variant="destructive" className="h-7 text-xs" onClick={() => router.post(`/admin/integrations/devices/${d.id}/revoke`)}>
                                                    Revoke
                                                </Button>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </div>
                    </div>
                </div>
            )}

            {activeTab === 'email' && (
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        emailForm.post('/admin/integrations/email');
                    }}
                    className="max-w-xl space-y-3 rounded-xl border border-border bg-card p-4"
                >
                    <h2 className="text-sm font-semibold">Company Email (SMTP / IMAP)</h2>
                    <p className="text-xs text-muted-foreground">Credentials are encrypted at rest and never exposed in frontend props.</p>
                    <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div className="space-y-1">
                            <Label>SMTP Host</Label>
                            <Input value={emailForm.data.smtp_host} onChange={(e) => emailForm.setData('smtp_host', e.target.value)} required />
                        </div>
                        <div className="space-y-1">
                            <Label>SMTP Port</Label>
                            <Input type="number" value={emailForm.data.smtp_port} onChange={(e) => emailForm.setData('smtp_port', e.target.value)} required />
                        </div>
                        <div className="space-y-1">
                            <Label>SMTP Username</Label>
                            <Input value={emailForm.data.smtp_username} onChange={(e) => emailForm.setData('smtp_username', e.target.value)} required />
                        </div>
                        <div className="space-y-1">
                            <Label>SMTP Password</Label>
                            <Input type="password" value={emailForm.data.smtp_password} onChange={(e) => emailForm.setData('smtp_password', e.target.value)} placeholder="Leave blank to keep existing" />
                        </div>
                        <div className="space-y-1">
                            <Label>From Address</Label>
                            <Input type="email" value={emailForm.data.from_address} onChange={(e) => emailForm.setData('from_address', e.target.value)} required />
                        </div>
                        <div className="space-y-1">
                            <Label>IMAP Host (Optional)</Label>
                            <Input value={emailForm.data.imap_host} onChange={(e) => emailForm.setData('imap_host', e.target.value)} />
                        </div>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button type="submit" size="sm" disabled={emailForm.processing}>Save Encrypted Email Settings</Button>
                        <Button type="button" size="sm" variant="outline" onClick={() => router.post('/admin/integrations/email/test/smtp')}>Test SMTP</Button>
                        <Button type="button" size="sm" variant="outline" onClick={() => router.post('/admin/integrations/email/test/imap')}>Test IMAP</Button>
                    </div>
                </form>
            )}

            {activeTab === 'telephony' && (
                <div className="rounded-xl border border-border bg-card p-6 text-xs">
                    <div className="flex items-center gap-2 font-semibold text-foreground">
                        <ShieldAlert className="h-4 w-4 text-amber-600" />
                        SIP / WebRTC Telephony — Not Configured
                    </div>
                    <p className="mt-1 text-muted-foreground">
                        Mobile cellular call-log synchronization is handled via Contact Hub Mobile under Mobile Gateway. Browser-based SIP/WebRTC voice calling (Asterisk / VoIP) is not configured in this environment.
                    </p>
                </div>
            )}

            {activeTab === 'other' && (
                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div className="rounded-xl border border-border bg-card p-4 text-xs">
                        <h3 className="font-semibold text-foreground">Malware Scanner (ClamAV)</h3>
                        <p className="mt-1 text-muted-foreground">Status: Not Configured in local Windows envkit environment.</p>
                    </div>
                    <div className="rounded-xl border border-border bg-card p-4 text-xs">
                        <h3 className="font-semibold text-foreground">Communication Templates ({templates.length})</h3>
                        <p className="mt-1 text-muted-foreground">Business message templates remain Draft until approved by authorized policy.</p>
                    </div>
                </div>
            )}
        </PageContainer>
    );
}
