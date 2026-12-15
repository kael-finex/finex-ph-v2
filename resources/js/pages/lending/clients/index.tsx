import { Head, Link, router, useForm } from '@inertiajs/react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { PageHeader } from '@/components/ui/page-header';
import { usePermissions } from '@/hooks/use-permissions';
import { useState } from 'react';

interface ClientsIndexProps {
    clients: {
        data: Array<{
            id: number;
            client_code: string;
            client_type: string;
            display_name: string;
            status: string;
            duplicate_review_status: string;
            assigned_cro?: { name: string } | null;
            individual_borrower?: { id_number_masked: string | null } | null;
            corporate_client?: { registration_number_masked: string | null; industry_code: string | null } | null;
        }>;
    };
    industries: Array<{ id: number; code: string; name: string }>;
    filters: { search: string; type: string };
}

export default function ClientsIndex({ clients, industries, filters }: ClientsIndexProps) {
    const { can } = usePermissions();
    const [search, setSearch] = useState(filters.search);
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
            onSuccess: () => form.reset(),
        });
    };

    return (
        <PageContainer width="standard" className="space-y-6 p-6">
            <Head title="Clients & Borrowers" />

            <PageHeader
                title="Clients & Borrowers"
                description="Centralized individual and corporate borrower registry with masked identifiers and duplicate review."
            />

            <div className="flex flex-wrap items-center gap-2">
                <Input
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                    placeholder="Search client code or name..."
                    className="max-w-xs"
                />
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    onClick={() => router.get('/lending/clients', { search }, { preserveState: true })}
                >
                    Search
                </Button>
            </div>

            {can('clients.create') && (
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Register New Client</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={handleCreate} className="grid gap-3 sm:grid-cols-3">
                            <select
                                value={form.data.client_type}
                                onChange={(e) => form.setData('client_type', e.target.value)}
                                className="h-9 rounded-md border border-input bg-background px-3 text-sm"
                            >
                                <option value="individual">Individual Borrower</option>
                                <option value="corporate">Corporate Client</option>
                            </select>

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
                                    />
                                </>
                            ) : (
                                <>
                                    <Input
                                        placeholder="Registered business name *"
                                        value={form.data.registered_name}
                                        onChange={(e) => form.setData('registered_name', e.target.value)}
                                        required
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
                                        className="h-9 rounded-md border border-input bg-background px-3 text-sm"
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
                            <div>
                                <Button type="submit" size="sm" disabled={form.processing}>
                                    Create Client
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            )}

            <Card>
                <CardContent className="pt-6">
                    {clients.data.length === 0 ? (
                        <p className="text-sm text-muted-foreground">No clients found.</p>
                    ) : (
                        <div className="divide-y divide-border">
                            {clients.data.map((c) => (
                                <div key={c.id} className="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                                    <div>
                                        <Link href={`/lending/clients/${c.id}`} className="font-semibold text-primary hover:underline">
                                            {c.client_code}
                                        </Link>
                                        <span className="ml-2 font-medium">{c.display_name}</span>
                                        <div className="text-xs text-muted-foreground">
                                            {c.client_type === 'individual'
                                                ? `ID: ${c.individual_borrower?.id_number_masked ?? 'Not provided'}`
                                                : `Reg: ${c.corporate_client?.registration_number_masked ?? 'Not provided'}`}
                                        </div>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        {c.duplicate_review_status === 'pending_review' && (
                                            <Badge variant="destructive">Duplicate Review Pending</Badge>
                                        )}
                                        <Badge variant="outline">{c.client_type}</Badge>
                                        <Badge variant="secondary">{c.status}</Badge>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </CardContent>
            </Card>
        </PageContainer>
    );
}
