import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Building2,
    ExternalLink,
    LayoutGrid,
    List,
    Mail,
    Maximize2,
    Minimize2,
    Phone,
    Plus,
    Search,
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

    const openContact360Modal = async (clientId: number) => {
        setModalOpen(true);
        setModalLoading(true);
        try {
            const res = await fetch(`/lending/clients/${clientId}/workspace`, {
                headers: { Accept: 'application/json' },
            });
            if (res.ok) {
                setModalData(await res.json());
            }
        } finally {
            setModalLoading(false);
        }
    };

    return (
        <PageContainer width="full" className="space-y-4 p-4 sm:p-6">
            <Head title="Contacts | FINEX.PH" />

            {/* Header & Toolbar */}
            <div className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border bg-card p-4">
                <div>
                    <h1 className="text-lg font-bold tracking-tight sm:text-xl">Contacts</h1>
                    <p className="text-xs text-muted-foreground">
                        Canonical borrower &amp; corporate contacts directory ({clients.total} contacts)
                    </p>
                </div>

                <div className="flex w-full flex-wrap items-center gap-2 lg:w-auto">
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
                        const phone = c.individual_borrower?.phone ?? c.corporate_client?.phone ?? null;
                        const email = c.individual_borrower?.email ?? c.corporate_client?.email ?? null;
                        return (
                            <div
                                key={c.id}
                                role="button"
                                tabIndex={0}
                                onClick={() => openContact360Modal(c.id)}
                                onKeyDown={(e) => e.key === 'Enter' && openContact360Modal(c.id)}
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
                                                {email}
                                            </p>
                                        )}
                                        <p className="truncate">CRO: {c.assigned_cro?.name ?? 'Unassigned'}</p>
                                    </div>
                                </div>

                                <div className="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-border pt-2.5 text-[11px]">
                                    <div className="flex items-center gap-2 text-muted-foreground">
                                        <span>{c.active_leads_count ?? 0} Leads</span>
                                        <span>•</span>
                                        <span>{c.active_opportunities_count ?? 0} Deals</span>
                                        <span>•</span>
                                        <span>{c.active_loans_count ?? 0} Loans</span>
                                    </div>
                                    {(c.unread_conversations_count ?? 0) > 0 && (
                                        <Badge className="text-[10px]">{c.unread_conversations_count} unread</Badge>
                                    )}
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
                                const phone = c.individual_borrower?.phone ?? c.corporate_client?.phone ?? '';
                                const email = c.individual_borrower?.email ?? c.corporate_client?.email ?? '';
                                return (
                                    <tr key={c.id} onClick={() => openContact360Modal(c.id)} className="cursor-pointer hover:bg-muted/40">
                                        <td className="px-3 py-2.5">
                                            <p className="font-semibold text-foreground">{c.display_name}</p>
                                            <p className="font-mono text-[10px] text-muted-foreground">{c.client_code}</p>
                                        </td>
                                        <td className="px-3 py-2.5">
                                            <Badge variant="outline" className="text-[10px]">{formatStatusLabel(c.client_type)}</Badge>
                                        </td>
                                        <td className="px-3 py-2.5 text-muted-foreground">
                                            {phone || email ? `${phone}${phone && email ? ' • ' : ''}${email}` : '—'}
                                        </td>
                                        <td className="px-3 py-2.5 text-muted-foreground">{c.assigned_cro?.name ?? 'Unassigned'}</td>
                                        <td className="px-3 py-2.5 text-muted-foreground">
                                            {c.active_leads_count ?? 0}L / {c.active_opportunities_count ?? 0}O / {c.active_loans_count ?? 0}A
                                        </td>
                                        <td className="px-3 py-2.5 text-muted-foreground">
                                            {c.last_communication_at ? formatDateTimeManila(c.last_communication_at) : '—'}
                                        </td>
                                        <td className="px-3 py-2.5 text-right" onClick={(e) => e.stopPropagation()}>
                                            <Link href={`/lending/clients/${c.id}`} className="inline-flex items-center gap-1 text-primary hover:underline">
                                                Open <ExternalLink className="h-3 w-3" />
                                            </Link>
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

            {/* Contact 360° Modal (95vw x 92dvh on desktop, fullscreen on mobile) */}
            <Dialog open={modalOpen} onOpenChange={setModalOpen}>
                <DialogContent
                    className={
                        modalFullscreen
                            ? 'h-dvh w-screen max-w-none sm:max-w-none rounded-none p-4 sm:p-6 overflow-y-auto'
                            : 'h-[95dvh] w-[96vw] max-w-[95vw] sm:max-w-[95vw] sm:h-[92dvh] p-4 sm:p-6 overflow-y-auto'
                    }
                >
                    <DialogHeader className="flex flex-row items-center justify-between gap-2 border-b border-border pb-3 pr-8">
                        <div>
                            <DialogTitle className="text-base">Contact 360° Workspace</DialogTitle>
                            <DialogDescription className="text-xs">
                                {modalData?.client?.client_code ?? 'Loading contact profile...'}
                            </DialogDescription>
                        </div>
                        <div className="flex items-center gap-1.5">
                            {modalData?.client?.id && (
                                <Button asChild size="sm" variant="outline" className="h-7 gap-1 text-xs">
                                    <Link href={`/lending/clients/${modalData.client.id}`}>
                                        Full Page
                                        <ExternalLink className="h-3 w-3" />
                                    </Link>
                                </Button>
                            )}
                            <Button
                                type="button"
                                size="sm"
                                variant="ghost"
                                className="h-7 w-7 p-0"
                                onClick={() => setModalFullscreen((v) => !v)}
                                aria-label="Toggle fullscreen"
                            >
                                {modalFullscreen ? <Minimize2 className="h-3.5 w-3.5" /> : <Maximize2 className="h-3.5 w-3.5" />}
                            </Button>
                        </div>
                    </DialogHeader>

                    {modalLoading || !modalData?.client ? (
                        <div className="flex h-64 items-center justify-center text-xs text-muted-foreground">
                            Loading Contact 360° workspace...
                        </div>
                    ) : (
                        <Contact360Workspace
                            client={modalData.client}
                            leads={modalData.leads}
                            loanAccounts={modalData.loanAccounts}
                            conversations={modalData.conversations}
                            documents={modalData.documents}
                            history={modalData.history}
                            templates={modalData.templates}
                            canCommunicate={modalData.canCommunicate}
                            onMessageSent={() => openContact360Modal(modalData.client.id)}
                        />
                    )}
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
        </PageContainer>
    );
}
