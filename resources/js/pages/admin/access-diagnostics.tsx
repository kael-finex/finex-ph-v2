import { Head, router } from '@inertiajs/react';
import { ShieldAlert, ShieldCheck } from 'lucide-react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';

interface DiagnosticsPayload {
    user: { id: number; name: string; email: string; account_status: string; has_mfa: boolean };
    roles: string[];
    primary_role: string | null;
    departments: { id: number; code: string; name: string; is_primary: boolean }[];
    active_department: { id: number; code: string; name: string } | null;
    default_dashboard: string;
    effective_permissions: string[];
    available_applications: { id: string; name: string; route: string; group: string }[];
    hidden_applications: { id: string; name: string; route: string; requiredPermission: string; reason: string }[];
    sod_restrictions: string[];
}

export default function AccessDiagnosticsPage({
    users,
    diagnostics,
}: {
    users: { id: number; name: string; email: string; account_status: string }[];
    diagnostics: DiagnosticsPayload;
}) {
    return (
        <AppLayout breadcrumbs={[{ title: 'Administration', href: '/admin' }, { title: 'Access Diagnostics', href: '/admin/access-diagnostics' }]}>
            <Head title="Access Diagnostics" />
            <PageContainer width="wide" className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Read-Only Access Diagnostics</h1>
                        <p className="text-sm text-muted-foreground">
                            Inspect effective permissions, department scope, default dashboard, application visibility, and SoD restrictions.
                        </p>
                    </div>
                    <div className="w-72">
                        <Label className="text-xs">Select User</Label>
                        <select
                            value={diagnostics.user.id}
                            onChange={(e) => router.get('/admin/access-diagnostics', { user_id: e.target.value })}
                            className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                        >
                            {users.map((u) => (
                                <option key={u.id} value={u.id}>
                                    {u.name} ({u.email})
                                </option>
                            ))}
                        </select>
                    </div>
                </div>

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <Card><CardHeader className="pb-2"><CardDescription>Primary Role</CardDescription><CardTitle className="text-base">{diagnostics.primary_role ?? 'None'}</CardTitle></CardHeader></Card>
                    <Card><CardHeader className="pb-2"><CardDescription>Default Dashboard</CardDescription><CardTitle className="font-mono text-base">{diagnostics.default_dashboard}</CardTitle></CardHeader></Card>
                    <Card><CardHeader className="pb-2"><CardDescription>Effective Permissions</CardDescription><CardTitle className="text-2xl tabular-nums">{diagnostics.effective_permissions.length}</CardTitle></CardHeader></Card>
                    <Card><CardHeader className="pb-2"><CardDescription>Authorized Apps</CardDescription><CardTitle className="text-2xl tabular-nums">{diagnostics.available_applications.length}</CardTitle></CardHeader></Card>
                </div>

                {diagnostics.sod_restrictions.length > 0 && (
                    <Card className="border-amber-500/40 bg-amber-500/5">
                        <CardHeader><CardTitle className="flex items-center gap-2 text-sm"><ShieldAlert className="h-4 w-4 text-amber-600" /> Active Segregation-of-Duties Restrictions</CardTitle></CardHeader>
                        <CardContent className="space-y-1 text-xs">
                            {diagnostics.sod_restrictions.map((r) => <p key={r}>• {r}</p>)}
                        </CardContent>
                    </Card>
                )}

                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader><CardTitle className="flex items-center gap-2 text-sm"><ShieldCheck className="h-4 w-4 text-emerald-600" /> Authorized Applications ({diagnostics.available_applications.length})</CardTitle></CardHeader>
                        <CardContent className="max-h-80 space-y-1.5 overflow-y-auto text-xs">
                            {diagnostics.available_applications.map((a) => (
                                <div key={a.id} className="flex items-center justify-between rounded border px-2.5 py-1.5">
                                    <span className="font-medium">{a.name}</span>
                                    <span className="font-mono text-muted-foreground">{a.route}</span>
                                </div>
                            ))}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader><CardTitle className="text-sm">Hidden Applications &amp; Denial Reasons ({diagnostics.hidden_applications.length})</CardTitle></CardHeader>
                        <CardContent className="max-h-80 space-y-1.5 overflow-y-auto text-xs">
                            {diagnostics.hidden_applications.map((h) => (
                                <div key={h.id} className="flex items-center justify-between rounded border px-2.5 py-1.5">
                                    <span>{h.name}</span>
                                    <Badge variant="outline" className="font-mono text-[10px]">{h.reason}</Badge>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader><CardTitle className="text-sm">Effective Permissions ({diagnostics.effective_permissions.length})</CardTitle></CardHeader>
                    <CardContent className="flex flex-wrap gap-1.5">
                        {diagnostics.effective_permissions.map((p) => (
                            <Badge key={p} variant="secondary" className="font-mono text-[11px]">{p}</Badge>
                        ))}
                    </CardContent>
                </Card>
            </PageContainer>
        </AppLayout>
    );
}
