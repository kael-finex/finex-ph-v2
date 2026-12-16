import { Head, Link, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { DataTable, type DataTableColumn, type DataTableFilterDef, type LaravelPaginationMeta } from '@/components/ui/data-table';
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { PageHeader } from '@/components/ui/page-header';
import { usePermissions } from '@/hooks/use-permissions';

type ClientRow = {
    id: number;
    client_code: string;
    client_type: string;
    display_name: string;
    status: string;
    duplicate_review_status: string;
    assigned_cro?: { name: string } | null;
    individual_borrower?: { id_number_masked: string | null } | null;
    corporate_client?: { registration_number_masked: string | null; industry_code: string | null } | null;
};

interface ClientsIndexProps {
    clients: {
        data: ClientRow[];
    } & LaravelPaginationMeta;
    industries: Array<{ id: number; code: string; name: string }>;
    filters: { search: string; type: string };
}

export default function ClientsIndex({ clients, industries }: ClientsIndexProps) {
    const { can } = usePermissions();
    const [createOpen, setCreateOpen] = useState(false);
    const form = useForm({
        client_type: 'individual',
        email: '',
        phone: '',
        first_name: '',
        last_name: '',
        id_type: 'National ID',
        id_number: '',
        registered_name: '',
        trade_name: '',
        registration_number: '',
        industry_code: '',
    });

    const handleCreate = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/lending/clients', {
            onSuccess: () => {
                form.reset();
                setCreateOpen(false);
            },
        });
    };

    return (
        <PageContainer width="standard" className="space-y-6 p-6">
            <Head title="Clients & Borrowers" />

            <PageHeader
                title="Clients & Borrowers"
                description="Centralized individual and corporate borrower registry with masked identifiers and duplicate review."
                actions={
                    can('clients.create') ? (
                        <Dialog open={createOpen} onOpenChange={setCreateOpen}>
                            <DialogTrigger asChild>
                                <Button size="sm" className="gap-1.5">
                                    <Plus className="h-4 w-4" /> Register Client
                                </Button>
                            </DialogTrigger>
                            <DialogContent className="sm:max-w-lg">
                                <DialogHeader>
                                    <DialogTitle>Register New Client</DialogTitle>
                                </DialogHeader>
                                <form onSubmit={handleCreate} className="grid gap-3 pt-2 sm:grid-cols-2">
                                    <div className="sm:col-span-2">
                                        <select
                                            value={form.data.client_type}
                                            onChange={(e) => form.setData('client_type', e.target.value)}
                                            className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                        >
                                            <option value="individual">Individual Borrower</option>
                                            <option value="corporate">Corporate Client</option>
                                        </select>
                                    </div>

                                    {form.data.client_type === 'individual' ? (
                                        <>
                                            <Input
                                                placeholder="First name *"
                                                value={form.data.first_name}
                                                onChange={(e) => form.setData('first_name', e.target.value)}
                                                required
                                            />
                                            <Input
                                                placeholder="Last name *"
                                                value={form.data.last_name}
                                                onChange={(e) => form.setData('last_name', e.target.value)}
                                                required
                                            />
                                            <Input
                                                placeholder="ID number (stored masked)"
                                                value={form.data.id_number}
                                                onChange={(e) => form.setData('id_number', e.target.value)}
                                                className="sm:col-span-2"
                                            />
                                        </>
                                    ) : (
                                        <>
                                            <Input
                                                placeholder="Registered business name *"
                                                value={form.data.registered_name}
                                                onChange={(e) => form.setData('registered_name', e.target.value)}
                                                required
                                                className="sm:col-span-2"
                                            />
                                            <Input
                                                placeholder="Trade name"
                                                value={form.data.trade_name}
                                                onChange={(e) => form.setData('trade_name', e.target.value)}
                                            />
                                            <Input
                                                placeholder="Registration number (stored masked)"
                                                value={form.data.registration_number}
                                                onChange={(e) => form.setData('registration_number', e.target.value)}
                                            />
                                            <select
                                                value={form.data.industry_code}
                                                onChange={(e) => form.setData('industry_code', e.target.value)}
                                                className="h-9 rounded-md border border-input bg-background px-3 text-sm sm:col-span-2"
                                            >
                                                <option value="">Select Industry...</option>
                                                {industries.map((ind) => (
                                                    <option key={ind.id} value={ind.code}>{ind.name}</option>
                                                ))}
                                            </select>
                                        </>
                                    )}

                                    <Input
                                        placeholder="Email"
                                        type="email"
                                        value={form.data.email}
                                        onChange={(e) => form.setData('email', e.target.value)}
                                    />
                                    <Input
                                        placeholder="Phone"
                                        value={form.data.phone}
                                        onChange={(e) => form.setData('phone', e.target.value)}
                                    />
                                    <div className="sm:col-span-2 flex justify-end gap-2 pt-2">
                                        <Button type="button" variant="outline" size="sm" onClick={() => setCreateOpen(false)}>Cancel</Button>
                                        <Button type="submit" size="sm" disabled={form.processing}>Create Client</Button>
                                    </div>
                                </form>
                            </DialogContent>
                        </Dialog>
                    ) : undefined
                }
            />

            <DataTable
                title="Client Registry"
                data={clients.data}
                rowKey={(c) => c.id}
                searchPlaceholder="Search client code or name..."
                searchValue={(c) => `${c.client_code} ${c.display_name} ${c.client_type} ${c.status}`}
                filters={[
                    {
                        key: 'client_type',
                        label: 'Types',
                        options: [
                            { value: 'individual', label: 'Individual' },
                            { value: 'corporate', label: 'Corporate' },
                        ],
                        match: (c, val) => c.client_type === val,
                    } satisfies DataTableFilterDef<ClientRow>,
                    {
                        key: 'status',
                        label: 'Statuses',
                        options: Array.from(new Set(clients.data.map((c) => c.status).filter(Boolean))).map((s) => ({
                            value: s,
                            label: s,
                        })),
                        match: (c, val) => c.status === val,
                    } satisfies DataTableFilterDef<ClientRow>,
                ]}
                columns={[
                    {
                        key: 'client_code',
                        header: 'Client Code',
                        sortable: true,
                        sortValue: (c) => c.client_code,
                        render: (c) => (
                            <Link href={`/lending/clients/${c.id}`} className="font-mono text-xs font-semibold text-primary hover:underline">
                                {c.client_code}
                            </Link>
                        ),
                    },
                    {
                        key: 'display_name',
                        header: 'Name',
                        sortable: true,
                        sortValue: (c) => c.display_name,
                        render: (c) => <span className="font-medium">{c.display_name}</span>,
                    },
                    {
                        key: 'identifier',
                        header: 'Masked ID / Reg #',
                        render: (c) => (
                            <span className="font-mono text-xs text-muted-foreground">
                                {c.client_type === 'individual'
                                    ? (c.individual_borrower?.id_number_masked ?? 'Not provided')
                                    : (c.corporate_client?.registration_number_masked ?? 'Not provided')}
                            </span>
                        ),
                    },
                    {
                        key: 'client_type',
                        header: 'Type',
                        sortable: true,
                        sortValue: (c) => c.client_type,
                        render: (c) => <Badge variant="outline" className="capitalize">{c.client_type}</Badge>,
                    },
                    {
                        key: 'status',
                        header: 'Status',
                        sortable: true,
                        sortValue: (c) => c.status,
                        render: (c) => (
                            <div className="flex items-center gap-1.5">
                                <Badge variant="secondary" className="capitalize">{c.status}</Badge>
                                {c.duplicate_review_status === 'pending_review' && (
                                    <Badge variant="destructive">Duplicate</Badge>
                                )}
                            </div>
                        ),
                    },
                    {
                        key: 'actions',
                        header: 'Actions',
                        align: 'right',
                        render: (c) => (
                            <Button asChild size="sm" variant="ghost">
                                <Link href={`/lending/clients/${c.id}`}>View</Link>
                            </Button>
                        ),
                    },
                ] satisfies DataTableColumn<ClientRow>[]}
                pagination={clients}
                emptyMessage="No clients found."
                printable
            />
        </PageContainer>
    );
}
