import { ContactRound } from 'lucide-react';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Building2,
    ExternalLink,
    Eye,
    LayoutGrid,
    List,
    Mail,
    Maximize2,
    Minimize2,
    Pencil,
    Phone,
    Plus,
    Search,
    Trash2,
    User,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import { Contact360Workspace } from '@/components/clients/Contact360Workspace';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatDateTimeManila, formatStatusLabel } from '@/lib/format';

const VIEW_STORAGE_KEY = 'finex.contacts.view';

export default function ContactsDirectoryPage({
    clients,
    cros = [],
    filters,
    canCreate = false,
    canEdit = false,
    canDelete = false,
}: {
    clients: {
        data: Array<any>;
        current_page: number;
        last_page: number;
        total: number;
        links: Array<{ url: string | null; label: string; active: boolean }>;
    };
    cros: Array<{ id: number; name: string }>;
    filters: Record<string, any>;
    canCreate?: boolean;
    canEdit?: boolean;
    canDelete?: boolean;
}) {
    const [viewMode, setViewMode] = useState<'grid' | 'list'>(() => {
        if (typeof window === 'undefined') return 'grid';
        return window.localStorage.getItem(VIEW_STORAGE_KEY) === 'list' ? 'list' : 'grid';
    });
    const [search, setSearch] = useState(filters.search ?? '');
    const [createOpen, setCreateOpen] = useState(false);

    // Contact 360° Modal state
    const [modalOpen, setModalOpen] = useState(false);
    const [modalFullscreen, setModalFullscreen] = useState(false);
    const [modalLoading, setModalLoading] = useState(false);
    const [modalData, setModalData] = useState<any | null>(null);
    const [modalAction, setModalAction] = useState<'sms' | 'email' | 'note' | 'call'>('note');
    const [deleteTarget, setDeleteTarget] = useState<any | null>(null);
    const [deleteError, setDeleteError] = useState<string | null>(null);
    const [deleting, setDeleting] = useState(false);

    const createForm = useForm({
        client_type: 'corporate',
        registered_name: '',
        first_name: '',
        last_name: '',
        email: '',
        phone: '',
        business_address: '',
    });

    useEffect(() => {
        if (typeof window !== 'undefined') {
            window.localStorage.setItem(VIEW_STORAGE_KEY, viewMode);
        }
    }, [viewMode]);

    const applyFilters = (overrides: Record<string, any>) => {
        const merged = { ...filters, ...overrides };
        const clean: Record<string, any> = {};
        for (const [k, v] of Object.entries(merged)) {
            if (v !== '' && v !== null && v !== undefined) clean[k] = v;
        }
        router.get('/lending/clients', clean, { preserveState: true, preserveScroll: true });
    };

    const [previewContact, setPreviewContact] = useState<any | null>(null);
    const [editContact, setEditContact] = useState<any | null>(null);
    const editForm = useForm({
        display_name: '',
        email: '',
        phone: '',
        assigned_cro_id: '',
    });

    const openEditModal = (c: any) => {
        editForm.setData({
            display_name: c.display_name ?? '',
            email: c.email ?? c.individual_borrower?.email ?? c.corporate_client?.email ?? '',
            phone: c.phone ?? c.individual_borrower?.phone ?? c.corporate_client?.phone ?? '',
            assigned_cro_id: c.assigned_cro?.id ? String(c.assigned_cro.id) : '',
        });
        setEditContact(c);
    };

    const openContactPage = (clientId: number, action?: 'sms' | 'email' | 'call') => {
        const url = action ? `/lending/clients/${clientId}?action=${action}` : `/lending/clients/${clientId}`;
        router.visit(url);
    };

    return (
        <PageContainer width="full" className="space-y-4 p-4 sm:p-6">
            <Head title="Contacts | FINEX.PH" />

            {/* Header & Toolbar */}
            <div className="crm-tools shrink-0">
                <div className="crm-heading"><span><ContactRound size={21} /></span><div>
                    <h1>Contacts <small>{clients.total}</small></h1>
                    <p className="text-xs text-muted-foreground">
                        Manage individual and business relationships.
                    </p>
                </div></div>

                <div className="crm-filters">
                    <div className="relative min-w-[180px] flex-1 sm:w-64">
                        <Search className="pointer-events-none absolute top-2.5 left-2.5 h-3.5 w-3.5 text-muted-foreground" />
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && applyFilters({ search, page: 1 })}
                            placeholder="Search name or code..."
                            className="h-9 pl-8 text-xs"
                        />
                    </div>

                    <select
                        aria-label="Filter by contact type"
                        value={filters.type ?? ''}
                        onChange={(e) => applyFilters({ type: e.target.value, page: 1 })}
                        className="h-9 rounded-lg border border-border bg-background px-2.5 text-xs"
                    >
                        <option value="">All Types</option>
                        <option value="corporate">Corporate</option>
                        <option value="individual">Individual</option>
                    </select>

                    <select
                        aria-label="Filter by assigned CRO"
                        value={filters.cro_id ?? ''}
                        onChange={(e) => applyFilters({ cro_id: e.target.value, page: 1 })}
                        className="h-9 rounded-lg border border-border bg-background px-2.5 text-xs"
                    >
                        <option value="">All CROs</option>
                        {cros.map((c) => (
                            <option key={c.id} value={String(c.id)}>
                                {c.name}
                            </option>
                        ))}
                    </select>

                    <select
                        aria-label="Filter by status"
                        value={filters.status ?? ''}
                        onChange={(e) => applyFilters({ status: e.target.value, page: 1 })}
                        className="h-9 rounded-lg border border-border bg-background px-2.5 text-xs"
                    >
                        <option value="">All Statuses</option>
                        <option value="flagged">Duplicate Flagged</option>
                    </select>

                    <div className="flex items-center rounded-lg border border-border p-0.5">
                        <Button
                            type="button"
                            size="sm"
                            variant={viewMode === 'grid' ? 'secondary' : 'ghost'}
                            className="h-7 px-2"
                            aria-label="Grid view"
                            onClick={() => setViewMode('grid')}
                        >
                            <LayoutGrid className="h-3.5 w-3.5" />
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant={viewMode === 'list' ? 'secondary' : 'ghost'}
                            className="h-7 px-2"
                            aria-label="List view"
                            onClick={() => setViewMode('list')}
                        >
                            <List className="h-3.5 w-3.5" />
                        </Button>
                    </div>

                    {canCreate && (
                        <Button type="button" size="sm" onClick={() => setCreateOpen(true)} className="h-9 gap-1.5">
                            <Plus className="h-3.5 w-3.5" />
                            New Contact
                        </Button>
                    )}
                </div>
            </div>

            {/* Contacts Grid or List */}
            {clients.data.length === 0 ? (
                <div className="rounded-xl border border-dashed border-border bg-card p-8 text-center text-xs text-muted-foreground">
                    No contacts found matching the selected filters.
                </div>
            ) : viewMode === 'grid' ? (
                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    {clients.data.map((c) => {
                        const phone = c.phone ?? c.individual_borrower?.phone ?? c.corporate_client?.phone ?? null;
                        const email = c.email ?? c.individual_borrower?.email ?? c.corporate_client?.email ?? null;
                        return (
                            <div
                                key={c.id}
                                role="button"
                                tabIndex={0}
                                onClick={() => openContactPage(c.id)}
                                onKeyDown={(e) => e.key === 'Enter' && openContactPage(c.id)}
                                className="flex cursor-pointer flex-col justify-between rounded-xl border border-border bg-card p-4 transition hover:border-primary/60"
                            >
                                <div className="space-y-2.5">
                                    <div className="flex items-start justify-between gap-2">
                                        <div className="flex min-w-0 items-center gap-2.5">
                                            <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary-subtle text-primary">
                                                {c.client_type === 'corporate' ? <Building2 className="h-4 w-4" /> : <User className="h-4 w-4" />}
                                            </div>
                                            <div className="min-w-0">
                                                <p className="truncate text-sm font-semibold text-foreground">{c.display_name}</p>
                                                <p className="font-mono text-[11px] text-muted-foreground">{c.client_code}</p>
                                            </div>
                                        </div>
                                        <Badge variant="outline" className="shrink-0 text-[10px]">
                                            {formatStatusLabel(c.client_type)}
                                        </Badge>
                                    </div>

                                    <div className="space-y-1 text-xs text-muted-foreground">
                                        {phone && (
                                            <p className="flex items-center gap-1.5 truncate">
                                                <Phone className="h-3 w-3 shrink-0" />
                                                {phone}
                                            </p>
                                        )}
                                        {email && (
                                            <p className="flex items-center gap-1.5 truncate">
                                                <Mail className="h-3 w-3 shrink-0" />
                                                <span data-preserve-case>{email}</span>
                                            </p>
                                        )}
                                        <p className="truncate">CRO: {c.assigned_cro?.name ?? 'Unassigned'}</p>
                                    </div>
                                </div>

                                <div className="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-border pt-2.5 text-[11px]" onClick={(e) => e.stopPropagation()}>
                                    <div className="flex items-center gap-2 text-muted-foreground">
                                        <span>{c.active_leads_count ?? 0} Leads</span>
                                        <span>•</span>
                                        <span>{c.active_opportunities_count ?? 0} Deals</span>
                                        <span>•</span>
                                        <span>{c.active_loans_count ?? 0} Loans</span>
                                    </div>
                                    <div className="flex items-center gap-1">
                                        {(c.unread_conversations_count ?? 0) > 0 && (
                                            <Badge className="text-[10px]">{c.unread_conversations_count} unread</Badge>
                                        )}
                                        <Button
                                            type="button"
                                            size="icon"
                                            variant="ghost"
                                            className="h-6 w-6"
                                            aria-label={`Preview ${c.display_name}`}
                                            onClick={() => setPreviewContact(c)}
                                        >
                                            <Eye className="h-3.5 w-3.5" />
                                        </Button>
                                        {canEdit && (
                                            <Button
                                                type="button"
                                                size="icon"
                                                variant="ghost"
                                                className="h-6 w-6"
                                                aria-label={`Edit ${c.display_name}`}
                                                onClick={() => openEditModal(c)}
                                            >
                                                <Pencil className="h-3.5 w-3.5" />
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            </div>
                        );
                    })}
                </div>
            ) : (
                <div className="overflow-x-auto rounded-xl border border-border bg-card">
                    <table className="w-full text-left text-xs">
                        <thead className="border-b border-border bg-muted/60 text-[11px] font-semibold text-muted-foreground uppercase">
                            <tr>
                                <th className="px-3 py-2.5">Contact</th>
                                <th className="px-3 py-2.5">Type</th>
                                <th className="px-3 py-2.5">Phone / Email</th>
                                <th className="px-3 py-2.5">Assigned CRO</th>
                                <th className="px-3 py-2.5">Pipeline</th>
                                <th className="px-3 py-2.5">Last Comm</th>
                                <th className="px-3 py-2.5 text-right">Direct Link</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-border">
                            {clients.data.map((c) => {
                                const phone = c.phone ?? c.individual_borrower?.phone ?? c.corporate_client?.phone ?? '';
                                const email = c.email ?? c.individual_borrower?.email ?? c.corporate_client?.email ?? '';
                                return (
                                    <tr key={c.id} onClick={() => openContactPage(c.id)} className="cursor-pointer hover:bg-muted/40">
                                        <td className="px-3 py-2.5">
                                            <span className="contact-monogram">{c.display_name.trim().slice(0, 1)}</span>
                                            <p className="font-semibold text-foreground">{c.display_name}</p>
                                            <p className="font-mono text-[10px] text-muted-foreground">{c.client_code}</p>
                                        </td>
                                        <td className="px-3 py-2.5">
                                            <Badge variant="outline" className="text-[10px]">{formatStatusLabel(c.client_type)}</Badge>
                                        </td>
                                        <td className="px-3 py-2.5 text-muted-foreground">
                                            <div data-preserve-case>{phone || '—'}</div><div data-preserve-case className="text-xs">{email}</div>
                                        </td>
                                        <td className="px-3 py-2.5 text-muted-foreground">{c.assigned_cro?.name ?? 'Unassigned'}</td>
                                        <td className="px-3 py-2.5 text-muted-foreground">
                                            {c.active_leads_count ?? 0}L / {c.active_opportunities_count ?? 0}O / {c.active_loans_count ?? 0}A
                                        </td>
                                        <td className="px-3 py-2.5 text-muted-foreground">
                                            {c.last_communication_at ? formatDateTimeManila(c.last_communication_at) : '—'}
                                        </td>
                                        <td className="px-3 py-2.5 text-right" onClick={(e) => e.stopPropagation()}>
                                            <div className="inline-flex items-center gap-1">
                                                <Button
                                                    type="button"
                                                    size="icon"
                                                    variant="ghost"
                                                    className="h-7 w-7"
                                                    aria-label={`Preview ${c.display_name}`}
                                                    onClick={() => setPreviewContact(c)}
                                                >
                                                    <Eye className="h-3.5 w-3.5" />
                                                </Button>
                                                {canEdit && (
                                                    <Button
                                                        type="button"
                                                        size="icon"
                                                        variant="ghost"
                                                        className="h-7 w-7"
                                                        aria-label={`Edit ${c.display_name}`}
                                                        onClick={() => openEditModal(c)}
                                                    >
                                                        <Pencil className="h-3.5 w-3.5" />
                                                    </Button>
                                                )}
                                                <Button type="button" size="sm" variant="ghost" className="h-7 px-2 text-xs" onClick={() => openContactPage(c.id, 'sms')}>SMS</Button>
                                                <Button type="button" size="sm" variant="ghost" className="h-7 px-2 text-xs" onClick={() => openContactPage(c.id, 'email')}>Email</Button>
                                                <Button type="button" size="sm" variant="ghost" className="h-7 px-2 text-xs" onClick={() => openContactPage(c.id, 'call')}>Call</Button>
                                                <Link href={`/lending/clients/${c.id}`} className="inline-flex h-7 items-center gap-1 rounded px-2 text-primary hover:bg-muted">
                                                    Open <ExternalLink className="h-3 w-3" />
                                                </Link>
                                                {canDelete && (
                                                    <Button
                                                        type="button"
                                                        size="sm"
                                                        variant="ghost"
                                                        className="h-7 px-2 text-destructive hover:text-destructive"
                                                        aria-label={`Delete ${c.display_name}`}
                                                        onClick={() => {
                                                            setDeleteError(null);
                                                            setDeleteTarget(c);
                                                        }}
                                                    >
                                                        <Trash2 className="h-3.5 w-3.5" />
                                                    </Button>
                                                )}
                                            </div>
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            )}

            {/* Pagination */}
            {clients.last_page > 1 && (
                <div className="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span className="text-muted-foreground">
                        Page {clients.current_page} of {clients.last_page}
                    </span>
                    <div className="flex flex-wrap gap-1">
                        {clients.links.map((link, idx) => (
                            <Button
                                key={idx}
                                type="button"
                                size="sm"
                                variant={link.active ? 'default' : 'outline'}
                                disabled={!link.url}
                                className="h-7 px-2.5 text-xs"
                                onClick={() => link.url && router.visit(link.url, { preserveScroll: true })}
                            >
                                {link.label.replace('&laquo;', '«').replace('&raquo;', '»')}
                            </Button>
                        ))}
                    </div>
                </div>
            )}

            {/* Delete / Archive Contact Confirmation Dialog */}
            <Dialog open={Boolean(deleteTarget)} onOpenChange={(open) => !open && setDeleteTarget(null)}>
                <DialogContent className="w-[95vw] max-w-md">
                    <DialogHeader>
                        <DialogTitle>Archive / Delete Contact</DialogTitle>
                        <DialogDescription>
                            Are you sure you want to archive <strong>{deleteTarget?.display_name}</strong> ({deleteTarget?.client_code})? Contacts with protected lending, conversation, or document records cannot be deleted.
                        </DialogDescription>
                    </DialogHeader>
                    {deleteError && <p className="rounded-md border border-destructive/30 bg-destructive/10 p-2.5 text-xs text-destructive">{deleteError}</p>}
                    <DialogFooter className="flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <Button type="button" variant="outline" onClick={() => setDeleteTarget(null)}>Cancel</Button>
                        <Button
                            type="button"
                            variant="destructive"
                            disabled={deleting}
                            onClick={() => {
                                if (!deleteTarget) return;
                                setDeleting(true);
                                setDeleteError(null);
                                router.delete(`/lending/clients/${deleteTarget.id}`, {
                                    preserveScroll: true,
                                    onSuccess: () => setDeleteTarget(null),
                                    onError: (errors) => {
                                        const msg = Object.values(errors)[0];
                                        setDeleteError(typeof msg === 'string' ? msg : 'Unable to delete contact.');
                                    },
                                    onFinish: () => setDeleting(false),
                                });
                            }}
                        >
                            {deleting ? 'Processing...' : 'Confirm Delete'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            {/* Create Contact Modal */}
            <Dialog open={createOpen} onOpenChange={setCreateOpen}>
                <DialogContent className="w-[95vw] max-w-md">
                    <DialogHeader>
                        <DialogTitle>New Contact</DialogTitle>
                        <DialogDescription>Create an individual or corporate borrower contact.</DialogDescription>
                    </DialogHeader>
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            createForm.post('/lending/clients', {
                                onSuccess: () => {
                                    setCreateOpen(false);
                                    createForm.reset();
                                },
                            });
                        }}
                        className="space-y-3"
                    >
                        <div className="space-y-1">
                            <Label>Contact Type</Label>
                            <select
                                value={createForm.data.client_type}
                                onChange={(e) => createForm.setData('client_type', e.target.value)}
                                className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                            >
                                <option value="corporate">Corporate</option>
                                <option value="individual">Individual</option>
                            </select>
                        </div>
                        {createForm.data.client_type === 'corporate' ? (
                            <div className="space-y-1">
                                <Label>Registered Business Name</Label>
                                <Input
                                    value={createForm.data.registered_name}
                                    onChange={(e) => createForm.setData('registered_name', e.target.value)}
                                    required
                                />
                            </div>
                        ) : (
                            <div className="grid grid-cols-2 gap-2">
                                <div className="space-y-1">
                                    <Label>First Name</Label>
                                    <Input
                                        value={createForm.data.first_name}
                                        onChange={(e) => createForm.setData('first_name', e.target.value)}
                                        required
                                    />
                                </div>
                                <div className="space-y-1">
                                    <Label>Last Name</Label>
                                    <Input
                                        value={createForm.data.last_name}
                                        onChange={(e) => createForm.setData('last_name', e.target.value)}
                                        required
                                    />
                                </div>
                            </div>
                        )}
                        <div className="grid grid-cols-2 gap-2">
                            <div className="space-y-1">
                                <Label>Phone</Label>
                                <Input value={createForm.data.phone} onChange={(e) => createForm.setData('phone', e.target.value)} />
                            </div>
                            <div className="space-y-1">
                                <Label>Email</Label>
                                <Input type="email" value={createForm.data.email} onChange={(e) => createForm.setData('email', e.target.value)} />
                            </div>
                        </div>
                        <DialogFooter className="flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                            <Button type="button" variant="outline" onClick={() => setCreateOpen(false)}>Cancel</Button>
                            <Button type="submit" disabled={createForm.processing}>Create Contact</Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
            <Dialog open={!!previewContact} onOpenChange={(o) => !o && setPreviewContact(null)}>
                <DialogContent className="max-w-lg">
                    <DialogHeader>
                        <DialogTitle>{previewContact?.display_name}</DialogTitle>
                        <DialogDescription>
                            {previewContact?.client_code} • {formatStatusLabel(previewContact?.client_type)}
                        </DialogDescription>
                    </DialogHeader>
                    {previewContact && (
                        <div className="space-y-3 text-xs">
                            <div className="grid grid-cols-2 gap-3 rounded-lg border border-border bg-muted/20 p-3">
                                <div>
                                    <p className="text-muted-foreground">Email</p>
                                    <p className="font-medium text-foreground">
                                        {previewContact.email ?? previewContact.individual_borrower?.email ?? previewContact.corporate_client?.email ?? '—'}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-muted-foreground">Phone</p>
                                    <p className="font-medium text-foreground">
                                        {previewContact.phone ?? previewContact.individual_borrower?.phone ?? previewContact.corporate_client?.phone ?? '—'}
                                    </p>
                                </div>
                                <div>
                                    <p className="text-muted-foreground">Assigned CRO</p>
                                    <p className="font-medium text-foreground">{previewContact.assigned_cro?.name ?? 'Unassigned'}</p>
                                </div>
                                <div>
                                    <p className="text-muted-foreground">Pipeline</p>
                                    <p className="font-medium text-foreground">
                                        {previewContact.active_leads_count ?? 0} Leads • {previewContact.active_opportunities_count ?? 0} Deals • {previewContact.active_loans_count ?? 0} Loans
                                    </p>
                                </div>
                            </div>
                        </div>
                    )}
                    <DialogFooter className="flex-wrap gap-2">
                        {canEdit && previewContact && (
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => {
                                    const target = previewContact;
                                    setPreviewContact(null);
                                    openEditModal(target);
                                }}
                            >
                                <Pencil className="mr-1.5 h-3.5 w-3.5" /> Edit Contact
                            </Button>
                        )}
                        {previewContact && (
                            <Button type="button" size="sm" onClick={() => openContactPage(previewContact.id)}>
                                Open Full 360°
                            </Button>
                        )}
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            <Dialog open={!!editContact} onOpenChange={(o) => !o && setEditContact(null)}>
                <DialogContent className="max-w-md">
                    <DialogHeader>
                        <DialogTitle>Edit Contact</DialogTitle>
                        <DialogDescription>{editContact?.client_code}</DialogDescription>
                    </DialogHeader>
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            if (!editContact) return;
                            editForm.patch(`/lending/clients/${editContact.id}`, {
                                preserveScroll: true,
                                onSuccess: () => setEditContact(null),
                            });
                        }}
                        className="space-y-3"
                    >
                        <div className="space-y-1">
                            <Label htmlFor="edit-contact-name">Display / Business Name *</Label>
                            <Input
                                id="edit-contact-name"
                                value={editForm.data.display_name}
                                onChange={(e) => editForm.setData('display_name', e.target.value)}
                                required
                            />
                        </div>
                        <div className="space-y-1">
                            <Label htmlFor="edit-contact-email">Email</Label>
                            <Input
                                id="edit-contact-email"
                                type="email"
                                value={editForm.data.email}
                                onChange={(e) => editForm.setData('email', e.target.value)}
                            />
                        </div>
                        <div className="space-y-1">
                            <Label htmlFor="edit-contact-phone">Phone</Label>
                            <Input
                                id="edit-contact-phone"
                                value={editForm.data.phone}
                                onChange={(e) => editForm.setData('phone', e.target.value)}
                            />
                        </div>
                        <div className="space-y-1">
                            <Label htmlFor="edit-contact-cro">Assigned CRO</Label>
                            <select
                                id="edit-contact-cro"
                                value={editForm.data.assigned_cro_id}
                                onChange={(e) => editForm.setData('assigned_cro_id', e.target.value)}
                                className="flex h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                            >
                                <option value="">Unassigned</option>
                                {cros.map((cro) => (
                                    <option key={cro.id} value={String(cro.id)}>{cro.name}</option>
                                ))}
                            </select>
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setEditContact(null)}>Cancel</Button>
                            <Button type="submit" disabled={editForm.processing}>
                                {editForm.processing ? 'Saving...' : 'Save Changes'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </PageContainer>
    );
}
