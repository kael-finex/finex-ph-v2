import { Head, router, useForm } from '@inertiajs/react';
import { Building2, Network, ShieldCheck, Users } from 'lucide-react';
import { useState } from 'react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';

interface Position { id: number; code: string; title: string }
interface Membership { id: number; is_primary: boolean; user?: { id: number; name: string; email: string }; position?: Position }
interface Department { id: number; code: string; name: string; description: string; positions: Position[]; memberships: Membership[] }
interface BoardMember { id: number; board_title: string; is_active: boolean; user?: { id: number; name: string; email: string } }
interface CommitteeMember { id: number; role_in_committee: string; user?: { id: number; name: string } }
interface Committee { id: number; code: string; name: string; meeting_schedule_rule: string; cutoff_rule: string; members: CommitteeMember[] }
interface ReportingLine { id: number; relationship_type: string; supervisor?: { name: string }; subordinate?: { name: string }; department?: { name: string } }
interface Delegation { id: number; scope: string; status: string; starts_at: string; ends_at: string; delegator?: { name: string }; delegate?: { name: string } }
interface UserOption { id: number; name: string; email: string; roles: { name: string }[] }

export default function OrganizationChartPage({
    departments,
    boardMembers,
    committees,
    reportingLines,
    delegations,
    users,
    canManageOrg,
}: {
    departments: Department[];
    boardMembers: BoardMember[];
    committees: Committee[];
    reportingLines: ReportingLine[];
    delegations: Delegation[];
    users: UserOption[];
    canManageOrg: boolean;
}) {
    const [selectedDeptId, setSelectedDeptId] = useState<number | null>(null);

    const relForm = useForm({
        supervisor_user_id: users[0]?.id ? String(users[0].id) : '',
        subordinate_user_id: users[1]?.id ? String(users[1].id) : (users[0]?.id ? String(users[0].id) : ''),
        department_id: departments[0]?.id ? String(departments[0].id) : '',
        relationship_type: 'solid_management',
    });

    const boardForm = useForm({
        user_id: users[0]?.id ? String(users[0].id) : '',
        board_title: 'Director',
    });

    const selectedDept = departments.find((d) => d.id === selectedDeptId) ?? null;

    return (
        <AppLayout breadcrumbs={[{ title: 'Organization Chart', href: '/organization/chart' }]}>
            <Head title="Interactive Organization Chart" />
            <PageContainer width="wide" className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">FINEX.PH Organizational Chart (REV. 2026.13)</h1>
                        <p className="text-sm text-muted-foreground">
                            10 official departments, 28 positions, Board of Directors, Credit Committee (CRECOM), reporting lines, and active delegations.
                        </p>
                    </div>
                    <div className="flex items-center gap-2">
                        <Badge variant="outline"><Building2 className="mr-1 h-3.5 w-3.5" /> {departments.length} Departments</Badge>
                        <Badge variant="outline"><Users className="mr-1 h-3.5 w-3.5" /> {users.length} Active Staff</Badge>
                    </div>
                </div>

                {/* Board of Directors & Committees */}
                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2"><ShieldCheck className="h-4 w-4 text-emerald-600" /> Board of Directors ({boardMembers.length})</CardTitle>
                            <CardDescription>Corporate governance &amp; executive oversight</CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-2 text-sm">
                            {boardMembers.length === 0 && <p className="text-xs text-muted-foreground">No board memberships assigned yet.</p>}
                            {boardMembers.map((b) => (
                                <div key={b.id} className="flex items-center justify-between rounded border p-2.5">
                                    <div>
                                        <p className="font-medium">{b.user?.name}</p>
                                        <p className="text-xs text-muted-foreground">{b.board_title}</p>
                                    </div>
                                    <Badge variant={b.is_active ? 'default' : 'secondary'}>{b.is_active ? 'Active' : 'Inactive'}</Badge>
                                </div>
                            ))}
                            {canManageOrg && users.length > 0 && (
                                <form onSubmit={(e) => { e.preventDefault(); boardForm.post('/organization/board-members'); }} className="mt-3 grid gap-2 border-t pt-3 sm:grid-cols-3">
                                    <select value={boardForm.data.user_id} onChange={(e) => boardForm.setData('user_id', e.target.value)} className="h-9 rounded-md border border-input bg-background px-2 text-xs">
                                        {users.map((u) => <option key={u.id} value={u.id}>{u.name}</option>)}
                                    </select>
                                    <Input value={boardForm.data.board_title} onChange={(e) => boardForm.setData('board_title', e.target.value)} placeholder="Board Title" className="h-9 text-xs" required />
                                    <Button type="submit" size="sm" disabled={boardForm.processing}>Assign Director</Button>
                                </form>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2"><Network className="h-4 w-4 text-emerald-600" /> Committees ({committees.length})</CardTitle>
                            <CardDescription>Credit Committee (CRECOM) schedule &amp; members</CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3 text-sm">
                            {committees.map((c) => (
                                <div key={c.id} className="rounded-lg border p-3">
                                    <div className="flex items-center justify-between">
                                        <span className="font-semibold">{c.code} — {c.name}</span>
                                        <Badge variant="outline">{c.members.length} members</Badge>
                                    </div>
                                    <p className="mt-1 text-xs text-muted-foreground">{c.meeting_schedule_rule} • {c.cutoff_rule}</p>
                                    <div className="mt-2 flex flex-wrap gap-1.5">
                                        {c.members.map((m) => (
                                            <Badge key={m.id} variant="secondary">{m.user?.name} ({m.role_in_committee})</Badge>
                                        ))}
                                    </div>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                </div>

                {/* Interactive 10-Department Grid */}
                <Card>
                    <CardHeader>
                        <CardTitle>Interactive 10-Department Matrix</CardTitle>
                        <CardDescription>Click any department to inspect its official positions and assigned staff.</CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                            {departments.map((dept) => {
                                const active = selectedDeptId === dept.id;
                                return (
                                    <button
                                        key={dept.id}
                                        type="button"
                                        onClick={() => setSelectedDeptId(active ? null : dept.id)}
                                        className={`rounded-lg border p-3 text-left transition ${active ? 'border-emerald-600 bg-emerald-500/10' : 'hover:border-emerald-500/50'}`}
                                    >
                                        <div className="flex items-center justify-between">
                                            <span className="font-mono text-xs text-muted-foreground">{dept.code}</span>
                                            <Badge variant="secondary">{dept.positions.length} pos</Badge>
                                        </div>
                                        <p className="mt-1 font-semibold">{dept.name}</p>
                                        <p className="mt-0.5 text-xs text-muted-foreground">{dept.memberships.length} assigned</p>
                                    </button>
                                );
                            })}
                        </div>

                        {selectedDept && (
                            <div className="rounded-lg border bg-muted/20 p-4">
                                <div className="flex items-center justify-between">
                                    <div>
                                        <h3 className="text-base font-semibold">{selectedDept.name} ({selectedDept.code})</h3>
                                        <p className="text-xs text-muted-foreground">{selectedDept.description}</p>
                                    </div>
                                    <Button size="sm" variant="ghost" onClick={() => setSelectedDeptId(null)}>Close</Button>
                                </div>
                                <div className="mt-3 grid gap-4 md:grid-cols-2">
                                    <div>
                                        <p className="mb-2 text-xs font-semibold uppercase text-muted-foreground">Official Positions</p>
                                        <div className="space-y-1.5 text-sm">
                                            {selectedDept.positions.map((p) => (
                                                <div key={p.id} className="flex items-center justify-between rounded border bg-background px-2.5 py-1.5">
                                                    <span>{p.title}</span>
                                                    <span className="font-mono text-xs text-muted-foreground">{p.code}</span>
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                    <div>
                                        <p className="mb-2 text-xs font-semibold uppercase text-muted-foreground">Assigned Personnel</p>
                                        <div className="space-y-1.5 text-sm">
                                            {selectedDept.memberships.length === 0 && <p className="text-xs text-muted-foreground">No active staff assigned.</p>}
                                            {selectedDept.memberships.map((m) => (
                                                <div key={m.id} className="flex items-center justify-between rounded border bg-background px-2.5 py-1.5">
                                                    <div>
                                                        <p className="font-medium">{m.user?.name}</p>
                                                        <p className="text-xs text-muted-foreground">{m.position?.title ?? 'Unassigned Position'}</p>
                                                    </div>
                                                    <Badge variant={m.is_primary ? 'default' : 'outline'}>{m.is_primary ? 'Primary' : 'Secondary'}</Badge>
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        )}
                    </CardContent>
                </Card>

                {/* Reporting Relationships & Temporary Delegations */}
                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Reporting Relationships ({reportingLines.length})</CardTitle>
                            <CardDescription>Solid (Management), Light (Associate), Dashed (Support)</CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3 text-sm">
                            {canManageOrg && users.length >= 2 && (
                                <form onSubmit={(e) => { e.preventDefault(); relForm.post('/organization/reporting-lines'); }} className="grid gap-2 border-b pb-3 sm:grid-cols-2">
                                    <div>
                                        <Label className="text-xs">Supervisor</Label>
                                        <select value={relForm.data.supervisor_user_id} onChange={(e) => relForm.setData('supervisor_user_id', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs">
                                            {users.map((u) => <option key={u.id} value={u.id}>{u.name}</option>)}
                                        </select>
                                    </div>
                                    <div>
                                        <Label className="text-xs">Subordinate</Label>
                                        <select value={relForm.data.subordinate_user_id} onChange={(e) => relForm.setData('subordinate_user_id', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs">
                                            {users.map((u) => <option key={u.id} value={u.id}>{u.name}</option>)}
                                        </select>
                                    </div>
                                    <div>
                                        <Label className="text-xs">Line Type</Label>
                                        <select value={relForm.data.relationship_type} onChange={(e) => relForm.setData('relationship_type', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-2 text-xs">
                                            <option value="solid_management">Solid — Management</option>
                                            <option value="light_associate">Light — Associate</option>
                                            <option value="dashed_support">Dashed — Support</option>
                                        </select>
                                    </div>
                                    <div className="flex items-end">
                                        <Button type="submit" size="sm" disabled={relForm.processing}>Add Reporting Line</Button>
                                    </div>
                                </form>
                            )}
                            {reportingLines.map((r) => (
                                <div key={r.id} className="flex items-center justify-between rounded border p-2.5">
                                    <span>{r.subordinate?.name} &rarr; {r.supervisor?.name}</span>
                                    <Badge variant="outline">{r.relationship_type}</Badge>
                                </div>
                            ))}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Temporary Delegations ({delegations.length})</CardTitle>
                            <CardDescription>Audited temporary authority assignments</CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-2 text-sm">
                            {delegations.length === 0 && <p className="text-xs text-muted-foreground">No temporary delegations recorded.</p>}
                            {delegations.map((d) => (
                                <div key={d.id} className="flex items-center justify-between rounded border p-2.5">
                                    <div>
                                        <p className="font-medium">{d.delegator?.name} &rarr; {d.delegate?.name}</p>
                                        <p className="text-xs text-muted-foreground">{d.scope} ({d.starts_at} to {d.ends_at})</p>
                                    </div>
                                    <Badge variant="secondary">{d.status}</Badge>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                </div>
            </PageContainer>
        </AppLayout>
    );
}
