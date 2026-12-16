import { Head, router, useForm } from '@inertiajs/react';
import { CheckCircle2, FileCog, Plus, Search } from 'lucide-react';
import { useMemo, useState } from 'react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { DataTable, type DataTableColumn, type DataTableFilterDef } from '@/components/ui/data-table';
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export default function IndustryRequirementsAdminPage({
    canApproveTemplates = false,
    industries,
    selectedIndustryId,
    selectedTemplates,
    selectedTemplateId,
    mappings,
}: any) {
    const [search, setSearch] = useState('');
    const [addIndustryOpen, setAddIndustryOpen] = useState(false);
    const newIndustryForm = useForm({ code: '', name: '', description: '' });
    const addForm = useForm({
        title: '',
        pack_group: 'industry_proposed',
        requirement_level: 'if_applicable',
    });

    const filteredIndustries = useMemo(() => {
        const q = search.trim().toLowerCase();
        if (!q) return industries;
        return industries.filter(
            (i: any) => i.name.toLowerCase().includes(q) || (i.code ?? '').toLowerCase().includes(q),
        );
    }, [industries, search]);

    const selectedIndustry = industries.find((i: any) => Number(i.id) === Number(selectedIndustryId));
    const selectedTemplate = selectedTemplates.find((t: any) => Number(t.id) === Number(selectedTemplateId));

    return (
        <PageContainer width="full" className="space-y-4">
            <Head title="Industry Requirements Configuration" />

            <div className="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div className="flex items-center gap-2">
                        <FileCog className="h-5 w-5 text-primary" />
                        <h1 className="text-2xl font-bold tracking-tight">Industry Document Requirements</h1>
                        <Badge variant="outline">{industries.length} Industries</Badge>
                    </div>
                    <p className="text-xs text-muted-foreground">
                        Settings &rarr; Lending Configuration &rarr; Industry Requirements. Manage template versions, approval status, and industry-specific rules.
                    </p>
                </div>
            </div>

            <div className="grid gap-4 lg:grid-cols-12">
                <Card className="lg:col-span-4">
                    <CardHeader className="pb-2 space-y-2">
                        <div className="flex items-center justify-between gap-2">
                            <CardTitle className="text-sm">Industry Templates</CardTitle>
                            <Dialog open={addIndustryOpen} onOpenChange={setAddIndustryOpen}>
                                <DialogTrigger asChild>
                                    <Button type="button" size="sm" variant="outline" className="h-7 gap-1 text-xs">
                                        <Plus className="h-3.5 w-3.5" /> Add
                                    </Button>
                                </DialogTrigger>
                                <DialogContent className="sm:max-w-md">
                                    <DialogHeader>
                                        <DialogTitle>Add Industry Template</DialogTitle>
                                    </DialogHeader>
                                    <form
                                        onSubmit={(e) => {
                                            e.preventDefault();
                                            newIndustryForm.post('/settings/lending/industries', {
                                                onSuccess: () => {
                                                    newIndustryForm.reset();
                                                    setAddIndustryOpen(false);
                                                },
                                            });
                                        }}
                                        className="space-y-3 pt-2"
                                    >
                                        <div>
                                            <Label className="text-xs">Industry Code</Label>
                                            <Input
                                                value={newIndustryForm.data.code}
                                                onChange={(e) => newIndustryForm.setData('code', e.target.value)}
                                                placeholder="IND-76"
                                                required
                                            />
                                        </div>
                                        <div>
                                            <Label className="text-xs">Industry Name</Label>
                                            <Input
                                                value={newIndustryForm.data.name}
                                                onChange={(e) => newIndustryForm.setData('name', e.target.value)}
                                                placeholder="New Industry Name"
                                                required
                                            />
                                        </div>
                                        <div className="flex justify-end gap-2">
                                            <Button type="button" variant="outline" size="sm" onClick={() => setAddIndustryOpen(false)}>Cancel</Button>
                                            <Button type="submit" size="sm" disabled={newIndustryForm.processing}>Create Industry</Button>
                                        </div>
                                    </form>
                                </DialogContent>
                            </Dialog>
                        </div>
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-2.5 left-2.5 h-3.5 w-3.5 text-muted-foreground" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Filter industries..."
                                className="h-8 pl-8 text-xs"
                            />
                        </div>
                    </CardHeader>
                    <CardContent className="max-h-[65vh] space-y-1 overflow-y-auto p-2">
                        {filteredIndustries.map((ind: any) => {
                            const isSelected = Number(ind.id) === Number(selectedIndustryId);
                            return (
                                <button
                                    key={ind.id}
                                    type="button"
                                    onClick={() => router.get('/settings/lending/industries', { industry_id: ind.id }, { preserveState: true })}
                                    className={`flex w-full items-center justify-between rounded-md px-2.5 py-2 text-left text-xs transition ${
                                        isSelected ? 'bg-primary/10 font-semibold text-primary' : 'hover:bg-muted'
                                    }`}
                                >
                                    <div className="min-w-0 truncate">
                                        <span className="mr-1.5 font-mono text-[11px] text-muted-foreground">{ind.code}</span>
                                        <span>{ind.name}</span>
                                    </div>
                                    {ind.active_template && (
                                        <Badge variant={ind.active_template.status === 'approved' ? 'default' : 'outline'} className="ml-2 shrink-0 text-[10px]">
                                            v{ind.active_template.version_no}
                                        </Badge>
                                    )}
                                </button>
                            );
                        })}
                    </CardContent>
                </Card>

                <Card className="lg:col-span-8">
                    <CardHeader className="space-y-3">
                        <div className="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <CardTitle className="text-base">
                                    {selectedIndustry ? `${selectedIndustry.code} — ${selectedIndustry.name}` : 'Select an Industry'}
                                </CardTitle>
                                <CardDescription>
                                    {selectedTemplate
                                        ? `Template v${selectedTemplate.version_no} • Status: ${selectedTemplate.status.replace(/_/g, ' ')} • Source: ${selectedTemplate.source_reference}`
                                        : 'No template selected'}
                                </CardDescription>
                            </div>

                            {selectedIndustry && (
                                <div className="flex flex-wrap items-center gap-2">
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => router.patch(`/settings/lending/industries/${selectedIndustry.id}/toggle`)}
                                    >
                                        {selectedIndustry.is_active ? 'Deactivate' : 'Activate'}
                                    </Button>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => router.post(`/settings/lending/industries/${selectedIndustry.id}/versions`)}
                                    >
                                        <Plus className="mr-1 h-3.5 w-3.5" /> New Draft Version
                                    </Button>
                                    {canApproveTemplates && selectedTemplate && selectedTemplate.status !== 'approved' && (
                                        <Button
                                            size="sm"
                                            onClick={() =>
                                                router.patch(`/settings/lending/templates/${selectedTemplate.id}/status`, {
                                                    status: 'approved',
                                                    is_active: true,
                                                })
                                            }
                                        >
                                            <CheckCircle2 className="mr-1 h-3.5 w-3.5" /> Approve &amp; Publish
                                        </Button>
                                    )}
                                    {selectedTemplate && selectedTemplate.status !== 'archived' && (
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            onClick={() =>
                                                router.patch(`/settings/lending/templates/${selectedTemplate.id}/status`, {
                                                    status: 'archived',
                                                    is_active: false,
                                                })
                                            }
                                        >
                                            Archive
                                        </Button>
                                    )}
                                </div>
                            )}
                        </div>

                        {selectedTemplates.length > 1 && (
                            <div className="flex flex-wrap items-center gap-1.5 text-xs">
                                <span className="text-muted-foreground">Versions:</span>
                                {selectedTemplates.map((t: any) => (
                                    <Button
                                        key={t.id}
                                        size="sm"
                                        variant={Number(t.id) === Number(selectedTemplateId) ? 'default' : 'outline'}
                                        className="h-7 px-2 text-xs"
                                        onClick={() =>
                                            router.get('/settings/lending/industries', {
                                                industry_id: selectedIndustryId,
                                                template_id: t.id,
                                            })
                                        }
                                    >
                                        v{t.version_no} ({t.status === 'approved' ? 'Published' : t.status === 'archived' ? 'Archived' : 'Draft'})
                                    </Button>
                                ))}
                            </div>
                        )}
                    </CardHeader>

                    <CardContent className="space-y-4">
                        {selectedTemplate && (
                            <form
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    addForm.post(`/settings/lending/templates/${selectedTemplate.id}/requirements`, {
                                        onSuccess: () => addForm.reset('title'),
                                    });
                                }}
                                className="grid gap-2 rounded-lg border border-border bg-muted/20 p-3 sm:grid-cols-12"
                            >
                                <div className="sm:col-span-6">
                                    <Label className="text-[11px]">Add Requirement Title</Label>
                                    <Input
                                        value={addForm.data.title}
                                        onChange={(e) => addForm.setData('title', e.target.value)}
                                        placeholder="New industry-specific document..."
                                        className="h-8 text-xs"
                                        required
                                    />
                                </div>
                                <div className="sm:col-span-3">
                                    <Label className="text-[11px]">Pack Group</Label>
                                    <select
                                        value={addForm.data.pack_group}
                                        onChange={(e) => addForm.setData('pack_group', e.target.value)}
                                        className="h-8 w-full rounded-md border border-input bg-background px-2 text-xs"
                                    >
                                        <option value="industry_proposed">Industry-Specific</option>
                                        <option value="endorsement">Endorsement Pack</option>
                                        <option value="completion">Completion Pack</option>
                                    </select>
                                </div>
                                <div className="sm:col-span-3 flex items-end gap-2">
                                    <Button type="submit" size="sm" className="h-8 w-full" disabled={addForm.processing}>
                                        Add Item
                                    </Button>
                                </div>
                            </form>
                        )}

                        <DataTable
                            title="Checklist Requirements"
                            data={mappings}
                            rowKey={(m: any) => m.id}
                            searchPlaceholder="Search code or requirement..."
                            searchValue={(m: any) => `${m.requirement_item?.item_code ?? ''} ${m.requirement_item?.title ?? ''} ${m.pack_group}`}
                            defaultPageSize={15}
                            filters={[
                                {
                                    key: 'pack_group',
                                    label: 'Packs',
                                    options: [
                                        { value: 'endorsement', label: 'Endorsement' },
                                        { value: 'completion', label: 'Completion' },
                                        { value: 'industry_proposed', label: 'Industry-Specific' },
                                    ],
                                    match: (m: any, val) => m.pack_group === val,
                                } satisfies DataTableFilterDef<any>,
                                {
                                    key: 'approval_status',
                                    label: 'Statuses',
                                    options: [
                                        { value: 'approved', label: 'Approved' },
                                        { value: 'provisional_draft', label: 'Provisional Draft' },
                                    ],
                                    match: (m: any, val) => m.approval_status === val,
                                } satisfies DataTableFilterDef<any>,
                            ]}
                            columns={[
                                {
                                    key: 'code',
                                    header: 'Code',
                                    sortable: true,
                                    sortValue: (m: any) => m.requirement_item?.item_code ?? '',
                                    render: (m: any) => <span className="font-mono text-xs text-muted-foreground">{m.requirement_item?.item_code}</span>,
                                },
                                {
                                    key: 'title',
                                    header: 'Requirement',
                                    sortable: true,
                                    sortValue: (m: any) => m.requirement_item?.title ?? '',
                                    render: (m: any) => (
                                        <div className="space-y-0.5">
                                            <div className="font-medium">{m.requirement_item?.title}</div>
                                            <Badge variant="outline" className="text-[10px] capitalize">{m.pack_group.replace(/_/g, ' ')}</Badge>
                                        </div>
                                    ),
                                },
                                {
                                    key: 'responsible_role',
                                    header: 'Owner',
                                    render: (m: any) => (
                                        <select
                                            aria-label="Responsible role"
                                            value={m.responsible_role ?? 'Credit Assessment Department'}
                                            onChange={(e) =>
                                                router.patch(`/settings/lending/mappings/${m.id}`, {
                                                    requirement_level: m.requirement_level,
                                                    approval_status: m.approval_status,
                                                    responsible_role: e.target.value,
                                                })
                                            }
                                            className="h-7 rounded border border-input bg-background px-2 text-[11px]"
                                        >
                                            <option value="Client Relations Officer">Client Relations Officer</option>
                                            <option value="Credit Assessment Department">Credit Assessment Department</option>
                                            <option value="Compliance">Compliance</option>
                                            <option value="Legal">Legal</option>
                                            <option value="Finance">Finance</option>
                                        </select>
                                    ),
                                },
                                {
                                    key: 'requirement_level',
                                    header: 'Level',
                                    render: (m: any) => (
                                        <select
                                            aria-label="Requirement level"
                                            value={m.requirement_level}
                                            onChange={(e) =>
                                                router.patch(`/settings/lending/mappings/${m.id}`, {
                                                    requirement_level: e.target.value,
                                                    approval_status: m.approval_status,
                                                    responsible_role: m.responsible_role,
                                                })
                                            }
                                            className="h-7 rounded border border-input bg-background px-2 text-[11px]"
                                        >
                                            <option value="required">Required</option>
                                            <option value="if_applicable">If Applicable</option>
                                            <option value="conditional">Conditional</option>
                                        </select>
                                    ),
                                },
                                {
                                    key: 'approval_status',
                                    header: 'Status',
                                    render: (m: any) => (
                                        <select
                                            aria-label="Approval status"
                                            value={m.approval_status}
                                            onChange={(e) =>
                                                router.patch(`/settings/lending/mappings/${m.id}`, {
                                                    requirement_level: m.requirement_level,
                                                    approval_status: e.target.value,
                                                    responsible_role: m.responsible_role,
                                                })
                                            }
                                            className="h-7 rounded border border-input bg-background px-2 text-[11px]"
                                        >
                                            <option value="provisional_draft">Provisional Draft</option>
                                            <option value="approved">Approved</option>
                                        </select>
                                    ),
                                },
                            ] satisfies DataTableColumn<any>[]}
                            printable
                        />
                    </CardContent>
                </Card>
            </div>
        </PageContainer>
    );
}
