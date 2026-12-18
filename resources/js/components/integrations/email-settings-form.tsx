import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export type EmailAccount = {
    smtp_username?: string;
    imap_username?: string;
    smtp_password_saved?: boolean;
    imap_password_saved?: boolean;
    microsoft_client_secret_saved?: boolean;
    microsoft_authorized?: boolean;
    microsoft_redirect_uri?: string;
};

export type EmailTestResult = { protocol: 'smtp' | 'imap'; success: boolean; message: string };

export function EmailSettingsForm({ provider, account, notice, testResult }: {
    provider?: { is_enabled?: boolean; public_metadata?: Record<string, unknown> };
    account: EmailAccount;
    notice?: string | null;
    testResult?: EmailTestResult | null;
}) {
    const metadata = provider?.public_metadata;
    const form = useForm({
        account_name: String(metadata?.account_name ?? 'FINEX Mail'),
        authentication_method: String(metadata?.authentication_method ?? 'password'),
        microsoft_client_id: String(metadata?.microsoft_client_id ?? ''),
        microsoft_tenant: String(metadata?.microsoft_tenant ?? 'consumers'),
        microsoft_client_secret: '',
        is_enabled: Boolean(provider?.is_enabled),
        smtp_host: String(metadata?.smtp_host ?? ''),
        smtp_port: String(metadata?.smtp_port ?? 587),
        smtp_encryption: String(metadata?.smtp_encryption ?? 'tls'),
        smtp_username: account.smtp_username ?? '',
        smtp_password: '',
        from_address: String(metadata?.from_address ?? ''),
        imap_host: String(metadata?.imap_host ?? ''),
        imap_port: String(metadata?.imap_port ?? 993),
        imap_encryption: String(metadata?.imap_encryption ?? 'ssl'),
        imap_username: account.imap_username ?? '',
        imap_password: '',
        imap_folder: String(metadata?.imap_folder ?? 'INBOX'),
    });
    const [testing, setTesting] = useState<'smtp' | 'imap' | 'microsoft' | null>(null);
    const [testError, setTestError] = useState<string | null>(null);
    const [showResult, setShowResult] = useState(true);
    const checks = metadata?.connection_checks as Partial<Record<'smtp' | 'imap', { success: boolean; message: string }>> | undefined;
    const busy = form.processing || testing !== null;
    const microsoft = form.data.authentication_method === 'microsoft';
    const selectClass = 'h-9 w-full rounded-md border border-input bg-background px-2 text-sm';

    const test = (protocol: 'smtp' | 'imap') => {
        setTesting(protocol);
        setTestError(null);
        setShowResult(false);
        router.post(`/admin/integrations/email/test/${protocol}`, {}, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => setShowResult(true),
            onError: () => setTestError('The test could not complete. Refresh the page and try again.'),
            onFinish: () => setTesting(null),
        });
    };

    return (
        <form
            onSubmit={(event) => {
                event.preventDefault();
                setShowResult(false);
                form.post('/admin/integrations/email', {
                    preserveScroll: true,
                    onSuccess: () => {
                        form.setDefaults({ ...form.data, smtp_password: '', imap_password: '', microsoft_client_secret: '' });
                        form.reset('smtp_password', 'imap_password', 'microsoft_client_secret');
                    },
                });
            }}
            className="w-full space-y-6 rounded-xl border border-border bg-card p-6"
        >
            <div className="flex flex-wrap items-start justify-between gap-3 border-b border-border pb-4">
                <div>
                    <h2 className="text-base font-semibold">Company Email (SMTP / IMAP)</h2>
                    <p className="mt-1 text-xs text-muted-foreground">
                        Usernames remain visible. Passwords are encrypted and never returned to this page; leave them blank to keep the saved values.
                    </p>
                </div>
            </div>
            <div className="grid gap-4 sm:grid-cols-3 sm:items-end">
                <div className="space-y-1.5">
                    <Label htmlFor="email-authentication">Authentication</Label>
                    <select id="email-authentication" disabled={busy} value={form.data.authentication_method} className={selectClass} onChange={(e) => {
                        const method = e.target.value;
                        form.setData((data) => ({ ...data, authentication_method: method, ...(method === 'microsoft' ? {
                            smtp_host: data.microsoft_tenant === 'organizations' ? 'smtp.office365.com' : 'smtp-mail.outlook.com', smtp_port: '587', smtp_encryption: 'tls',
                            imap_host: 'outlook.office365.com', imap_port: '993', imap_encryption: 'ssl', imap_username: data.imap_username || data.smtp_username,
                        } : {}) }));
                    }}>
                        <option value="password">Username and password</option>
                        <option value="microsoft">Microsoft OAuth2 — Outlook / Microsoft 365</option>
                    </select>
                    <InputError message={form.errors.authentication_method} />
                </div>
                <div className="space-y-1.5">
                    <Label htmlFor="mail-account-name">Account name</Label>
                    <Input id="mail-account-name" disabled={busy} value={form.data.account_name} onChange={(e) => form.setData('account_name', e.target.value)} />
                    <InputError message={form.errors.account_name} />
                </div>
                <div className="space-y-1.5">
                    <span className="block text-xs font-medium text-muted-foreground">Status</span>
                    <label htmlFor="email-enabled" className="flex h-9 cursor-pointer items-center gap-2 rounded-md border border-input bg-background px-3 text-sm">
                        <Checkbox id="email-enabled" disabled={busy} checked={form.data.is_enabled} onCheckedChange={(value) => form.setData('is_enabled', value === true)} />
                        <span>Enable email integration</span>
                    </label>
                </div>
            </div>
            {microsoft && (
                <fieldset disabled={busy} className="space-y-3 rounded-md border border-border p-3">
                    <legend className="px-1 text-sm font-semibold">Microsoft sign-in setup</legend>
                    <p className="text-xs text-muted-foreground">{account.microsoft_authorized ? 'Microsoft authorization is saved. Use the SMTP and IMAP tests below to verify access.' : 'Enter the details of your FINEX app registration in Microsoft Entra, save, then connect your Microsoft mailbox.'}</p>
                    <div className="grid gap-3 sm:grid-cols-2">
                        <div className="space-y-1">
                            <Label htmlFor="microsoft-client-id">Application (client) ID</Label>
                            <Input id="microsoft-client-id" value={form.data.microsoft_client_id} onChange={(e) => form.setData('microsoft_client_id', e.target.value)} />
                            <InputError message={form.errors.microsoft_client_id} />
                        </div>
                        <div className="space-y-1">
                            <Label htmlFor="microsoft-tenant">Account type or directory (tenant) ID</Label>
                            <Input id="microsoft-tenant" list="microsoft-account-types" value={form.data.microsoft_tenant} onChange={(e) => form.setData('microsoft_tenant', e.target.value)} />
                            <datalist id="microsoft-account-types">
                                <option value="consumers">Personal Outlook.com / Hotmail</option>
                                <option value="organizations">Work or school accounts</option>
                                <option value="common">Personal and work/school accounts</option>
                            </datalist>
                            <p className="text-xs text-muted-foreground">Use consumers for Outlook.com, or your directory tenant ID for a single-tenant work/school app.</p>
                            <InputError message={form.errors.microsoft_tenant} />
                        </div>
                        <div className="space-y-1 sm:col-span-2">
                            <Label htmlFor="microsoft-secret">Application client secret value</Label>
                            <Input id="microsoft-secret" type="password" autoComplete="new-password" value={form.data.microsoft_client_secret} onChange={(e) => form.setData('microsoft_client_secret', e.target.value)} placeholder={account.microsoft_client_secret_saved ? 'Saved — leave blank to keep' : 'Enter the secret value, not its secret ID'} />
                            <InputError message={form.errors.microsoft_client_secret} />
                        </div>
                        <div className="space-y-1 sm:col-span-2">
                            <Label htmlFor="microsoft-redirect">Web redirect URI — copy exactly into the app registration</Label>
                            <Input id="microsoft-redirect" readOnly value={account.microsoft_redirect_uri ?? ''} />
                        </div>
                    </div>
                    <details className="text-xs text-muted-foreground">
                        <summary className="cursor-pointer font-medium">App registration instructions</summary>
                        <ol className="mt-2 list-decimal space-y-1 pl-5">
                            <li>Open Microsoft Entra → App registrations → New registration. For Outlook.com, allow personal Microsoft accounts.</li>
                            <li>Add the displayed redirect URI under the Web platform.</li>
                            <li>Add Office 365 Exchange Online delegated permissions IMAP.AccessAsUser.All and SMTP.Send.</li>
                            <li>Create a client secret and enter its value here. Save these settings, then choose Connect Microsoft and approve mailbox access in Microsoft.</li>
                            <li>In Outlook.com settings → Mail → Forwarding and IMAP, enable IMAP access.</li>
                        </ol>
                    </details>
                    <div className="flex flex-wrap gap-2">
                        <Button type="button" size="sm" disabled={busy || form.isDirty} onClick={() => {
                            setTesting('microsoft');
                            router.post('/admin/integrations/email/microsoft/connect', {}, { onFinish: () => setTesting(null) });
                        }}>Connect Microsoft</Button>
                        {account.microsoft_authorized && <Button type="button" size="sm" variant="outline" disabled={busy || form.isDirty} onClick={() => router.post('/admin/integrations/email/microsoft/disconnect')}>Disconnect Microsoft</Button>}
                    </div>
                </fieldset>
            )}
            {notice && <p role="status" className="rounded-md border border-primary/30 bg-primary/10 p-3 text-sm">{notice}</p>}
            {showResult && testResult && (
                <p role={testResult.success ? 'status' : 'alert'} className={`rounded-md border p-3 text-sm ${testResult.success ? 'border-primary/30 bg-primary/10' : 'border-destructive/40 bg-destructive/10'}`}>
                    <strong>{testResult.protocol.toUpperCase()} test: </strong>{testResult.message}
                </p>
            )}
            {testError && <p role="alert" className="text-sm text-destructive">{testError}</p>}
            {Object.keys(form.errors).length > 0 && <p role="alert" className="text-sm text-destructive">Settings were not saved. Check the highlighted fields below.</p>}
            <div className="grid gap-6 xl:grid-cols-2">
                <fieldset disabled={busy} className="space-y-4 rounded-lg border border-border/80 bg-muted/15 p-4">
                    <div className="border-b border-border/60 pb-2">
                        <h3 className="text-sm font-semibold">Outgoing mail — SMTP</h3>
                        <p className="mt-0.5 text-xs text-muted-foreground">Used when sending emails from Contact conversations.</p>
                    </div>
                    <div className="grid gap-3 sm:grid-cols-2">
                        <div className="space-y-1">
                            <Label htmlFor="smtp-host">SMTP host</Label>
                            <Input id="smtp-host" value={form.data.smtp_host} onChange={(e) => form.setData('smtp_host', e.target.value)} placeholder="smtp.example.com" required />
                            <InputError message={form.errors.smtp_host} />
                        </div>
                        <div className="space-y-1">
                            <Label htmlFor="smtp-port">SMTP port</Label>
                            <Input id="smtp-port" type="number" min={1} max={65535} value={form.data.smtp_port} onChange={(e) => form.setData('smtp_port', e.target.value)} required />
                            <InputError message={form.errors.smtp_port} />
                        </div>
                        <div className="space-y-1">
                            <Label htmlFor="smtp-security">SMTP encryption</Label>
                            <select id="smtp-security" value={form.data.smtp_encryption} onChange={(e) => form.setData('smtp_encryption', e.target.value)} className={selectClass}>
                                <option value="tls">STARTTLS (usually port 587)</option>
                                <option value="ssl">SSL/TLS (usually port 465)</option>
                            </select>
                            <InputError message={form.errors.smtp_encryption} />
                        </div>
                        <div className="space-y-1">
                            <Label htmlFor="smtp-username">SMTP username / email</Label>
                            <Input id="smtp-username" autoComplete="off" value={form.data.smtp_username} onChange={(e) => form.setData('smtp_username', e.target.value)} required />
                            <InputError message={form.errors.smtp_username} />
                        </div>
                        {!microsoft && <div className="space-y-1">
                            <Label htmlFor="smtp-password">SMTP password</Label>
                            <Input id="smtp-password" type="password" autoComplete="new-password" value={form.data.smtp_password} onChange={(e) => form.setData('smtp_password', e.target.value)} placeholder={account.smtp_password_saved ? 'Saved — leave blank to keep' : 'Enter password'} />
                            <p className="text-xs text-muted-foreground">{account.smtp_password_saved ? 'A password is saved securely.' : 'No SMTP password saved.'}</p>
                            <InputError message={form.errors.smtp_password} />
                        </div>}
                        <div className="space-y-1">
                            <Label htmlFor="mail-from">From address</Label>
                            <Input id="mail-from" type="email" value={form.data.from_address} onChange={(e) => form.setData('from_address', e.target.value)} required />
                            <InputError message={form.errors.from_address} />
                        </div>
                    </div>
                </fieldset>
                <fieldset disabled={busy} className="space-y-4 rounded-lg border border-border/80 bg-muted/15 p-4">
                    <div className="border-b border-border/60 pb-2">
                        <h3 className="text-sm font-semibold">Incoming mail — IMAP</h3>
                        <p className="mt-0.5 text-xs text-muted-foreground">Leave the IMAP host empty if you only need outgoing email.</p>
                    </div>
                    <div className="grid gap-3 sm:grid-cols-2">
                        <div className="space-y-1">
                            <Label htmlFor="imap-host">IMAP host</Label>
                            <Input id="imap-host" value={form.data.imap_host} onChange={(e) => form.setData('imap_host', e.target.value)} placeholder="imap.example.com" />
                            <InputError message={form.errors.imap_host} />
                        </div>
                        <div className="space-y-1">
                            <Label htmlFor="imap-port">IMAP port</Label>
                            <Input id="imap-port" type="number" min={1} max={65535} value={form.data.imap_port} onChange={(e) => form.setData('imap_port', e.target.value)} required={Boolean(form.data.imap_host)} />
                            <InputError message={form.errors.imap_port} />
                        </div>
                        <div className="space-y-1">
                            <Label htmlFor="imap-security">IMAP encryption</Label>
                            <select id="imap-security" value={form.data.imap_encryption} onChange={(e) => form.setData('imap_encryption', e.target.value)} className={selectClass}>
                                <option value="ssl">SSL/TLS (usually port 993)</option>
                                <option value="tls">STARTTLS (usually port 143)</option>
                            </select>
                            <InputError message={form.errors.imap_encryption} />
                        </div>
                        <div className="space-y-1">
                            <Label htmlFor="imap-username">IMAP username / email</Label>
                            <Input id="imap-username" autoComplete="off" value={form.data.imap_username} onChange={(e) => form.setData('imap_username', e.target.value)} />
                            <InputError message={form.errors.imap_username} />
                        </div>
                        {!microsoft && <div className="space-y-1">
                            <Label htmlFor="imap-password">IMAP password</Label>
                            <Input id="imap-password" type="password" autoComplete="new-password" value={form.data.imap_password} onChange={(e) => form.setData('imap_password', e.target.value)} placeholder={account.imap_password_saved ? 'Saved — leave blank to keep' : 'Enter IMAP password'} />
                            <p className="text-xs text-muted-foreground">{account.imap_password_saved ? 'A password is saved securely.' : 'No IMAP password saved.'}</p>
                            <InputError message={form.errors.imap_password} />
                        </div>}
                        <div className="space-y-1">
                            <Label htmlFor="imap-folder">IMAP mailbox / folder</Label>
                            <Input id="imap-folder" value={form.data.imap_folder} onChange={(e) => form.setData('imap_folder', e.target.value)} placeholder="INBOX" />
                            <InputError message={form.errors.imap_folder} />
                        </div>
                    </div>
                </fieldset>
            </div>
            <div className="space-y-1 rounded-md bg-muted p-3 text-xs text-muted-foreground">
                <p>Outlook.com requires Microsoft OAuth2. Select that authentication method and connect Microsoft; a mailbox password alone is insufficient.</p>
                <p>IMAP testing checks login and read-only folder access. Automatic incoming-mail synchronization is not active.</p>
            </div>
            <p className="text-xs text-muted-foreground">Save changes before testing. Tests use the saved settings and never send an email.</p>
            {form.isDirty && <p role="status" className="text-xs text-muted-foreground">You have unsaved changes. Save them to enable the connection tests.</p>}
            {(['smtp', 'imap'] as const).map((protocol) => checks?.[protocol] && (
                <p key={protocol} className="text-xs text-muted-foreground">Last {protocol.toUpperCase()} test: {checks[protocol]?.success ? 'Passed' : 'Failed'} — {checks[protocol]?.message}</p>
            ))}
            <div className="flex flex-wrap gap-2">
                <Button type="submit" size="sm" disabled={busy}>{form.processing ? 'Saving…' : 'Save email settings'}</Button>
                <Button type="button" size="sm" variant="outline" disabled={busy || form.isDirty} onClick={() => test('smtp')}>{testing === 'smtp' ? 'Testing SMTP…' : 'Test saved SMTP login'}</Button>
                <Button type="button" size="sm" variant="outline" disabled={busy || form.isDirty} onClick={() => test('imap')}>{testing === 'imap' ? 'Testing IMAP…' : 'Test saved IMAP login'}</Button>
            </div>
        </form>
    );
}
