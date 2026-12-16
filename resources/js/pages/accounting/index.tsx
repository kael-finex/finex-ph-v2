import { Head, router, useForm } from '@inertiajs/react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { DataTable, type DataTableColumn, type DataTableFilterDef } from '@/components/ui/data-table';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatPhp, formatStatusLabel } from '@/lib/format';
import { useState } from 'react';

interface Account {
    id: number;
    account_code: string;
    account_name: string;
    account_type: string;
    config_status: string;
    account_classification?: string | null;
    is_active?: boolean;
}

interface JournalLine {
    id: number;
    debit_amount: string;
    credit_amount: string;
    account?: { account_code: string; account_name: string };
}

interface JournalEntry {
    id: number;
    entry_number: string;
    entry_date: string;
    description: string;
    status: string;
    config_status: string;
    total_debit: string;
    total_credit: string;
    lines: JournalLine[];
}

export default function AccountingIndex({
    accounts,
    entries,
    canPost,
}: {
    accounts: Account[];
    entries: JournalEntry[];
    canPost: boolean;
}) {
    const accountForm = useForm({
        account_code: '',
        account_name: '',
        account_type: 'asset',
        account_classification: '',
    });
    const [editingAccount, setEditingAccount] = useState<Account | null>(null);
    const editAccountForm = useForm({ account_name: '', account_type: 'asset', account_classification: '', parent_id: '' });

    const entryForm = useForm({
        entry_date: new Date().toISOString().slice(0, 10),
        description: '',
        debit_account_id: accounts[0]?.id ? String(accounts[0].id) : '',
        credit_account_id: accounts[1]?.id ? String(accounts[1].id) : '',
        amount: '',
    });

    const submitAccount = (e: React.FormEvent) => {
        e.preventDefault();
        accountForm.post('/accounting/accounts', {
            onSuccess: () => accountForm.reset('account_code', 'account_name'),
        });
    };

    const submitEntry = (e: React.FormEvent) => {
        e.preventDefault();
        router.post('/accounting/entries', {
            entry_date: entryForm.data.entry_date,
            description: entryForm.data.description,
            lines: [
                { chart_of_account_id: Number(entryForm.data.debit_account_id), debit_amount: entryForm.data.amount, credit_amount: 0 },
                { chart_of_account_id: Number(entryForm.data.credit_account_id), debit_amount: 0, credit_amount: entryForm.data.amount },
            ],
        });
    };

    const beginEditAccount = (account: Account) => {
        setEditingAccount(account);
        editAccountForm.setData({ account_name: account.account_name, account_type: account.account_type, account_classification: account.account_classification ?? '', parent_id: '' });
    };

    return (
        <PageContainer width="wide" className="space-y-6 p-6">
            <Head title="Accounting & GL" />
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-2xl font-bold tracking-tight">Accounting &amp; General Ledger</h1>
                        <p className="text-sm text-muted-foreground">
                            Double-entry journal foundation. Chart of Accounts and automated posting rules remain marked pending accounting policy until approved.
                        </p>
                    </div>
                    <Badge variant="outline">Policy Status: Pending Accounting Policy</Badge>
                </div>

                {canPost && (
                    <div className="grid gap-6 lg:grid-cols-2">
                        <Card>
                            <CardHeader>
                                <CardTitle>Register Chart of Account</CardTitle>
                                <CardDescription>Add an account to the provisional COA register.</CardDescription>
                            </CardHeader>
                            <CardContent>
                                <form onSubmit={submitAccount} className="grid gap-3 sm:grid-cols-3">
                                    <div>
                                        <Label htmlFor="account_code">Code</Label>
                                        <Input id="account_code" value={accountForm.data.account_code} onChange={(e) => accountForm.setData('account_code', e.target.value)} placeholder="1010" required />
                                    </div>
                                    <div>
                                        <Label htmlFor="account_classification">Classification</Label>
                                        <Input id="account_classification" value={accountForm.data.account_classification} onChange={(e) => accountForm.setData('account_classification', e.target.value)} placeholder="current_asset" />
                                    </div>
                                    <div>
                                        <Label htmlFor="account_name">Account Name</Label>
                                        <Input id="account_name" value={accountForm.data.account_name} onChange={(e) => accountForm.setData('account_name', e.target.value)} placeholder="Cash in Bank" required />
                                    </div>
                                    <div>
                                        <Label htmlFor="account_type">Type</Label>
                                        <select id="account_type" value={accountForm.data.account_type} onChange={(e) => accountForm.setData('account_type', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm">
                                            <option value="asset">Asset</option>
                                            <option value="liability">Liability</option>
                                            <option value="equity">Equity</option>
                                            <option value="revenue">Revenue</option>
                                            <option value="expense">Expense</option>
                                        </select>
                                    </div>
                                    <div className="sm:col-span-3">
                                        <Button type="submit" disabled={accountForm.processing}>Create Account</Button>
                                    </div>
                                </form>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>Record Balanced Journal Entry</CardTitle>
                                <CardDescription>Total debits must equal total credits in centavos.</CardDescription>
                            </CardHeader>
                            <CardContent>
                                <form onSubmit={submitEntry} className="grid gap-3 sm:grid-cols-2">
                                    <div>
                                        <Label htmlFor="entry_date">Date</Label>
                                        <Input id="entry_date" type="date" value={entryForm.data.entry_date} onChange={(e) => entryForm.setData('entry_date', e.target.value)} required />
                                    </div>
                                    <div>
                                        <Label htmlFor="entry_amount">Amount (PHP)</Label>
                                        <Input id="entry_amount" type="number" step="0.01" value={entryForm.data.amount} onChange={(e) => entryForm.setData('amount', e.target.value)} required />
                                    </div>
                                    <div className="sm:col-span-2">
                                        <Label htmlFor="entry_desc">Description</Label>
                                        <Input id="entry_desc" value={entryForm.data.description} onChange={(e) => entryForm.setData('description', e.target.value)} required />
                                    </div>
                                    <div>
                                        <Label htmlFor="debit_acct">Debit Account</Label>
                                        <select id="debit_acct" value={entryForm.data.debit_account_id} onChange={(e) => entryForm.setData('debit_account_id', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm" required>
                                            <option value="">Select account</option>
                                            {accounts.map((a) => <option key={a.id} value={a.id}>{a.account_code} - {a.account_name}</option>)}
                                        </select>
                                    </div>
                                    <div>
                                        <Label htmlFor="credit_acct">Credit Account</Label>
                                        <select id="credit_acct" value={entryForm.data.credit_account_id} onChange={(e) => entryForm.setData('credit_account_id', e.target.value)} className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm" required>
                                            <option value="">Select account</option>
                                            {accounts.map((a) => <option key={a.id} value={a.id}>{a.account_code} - {a.account_name}</option>)}
                                        </select>
                                    </div>
                                    <div className="sm:col-span-2">
                                        <Button type="submit" disabled={accounts.length < 2}>Save Draft Entry</Button>
                                    </div>
                                </form>
                            </CardContent>
                        </Card>
                    </div>
                )}

                <div className="grid gap-6 lg:grid-cols-2">
                    <DataTable
                        title={`Chart of Accounts (${accounts.length})`}
                        data={accounts}
                        rowKey={(a) => a.id}
                        searchPlaceholder="Search code or account name..."
                        searchValue={(a) => `${a.account_code} ${a.account_name} ${a.account_type} ${a.config_status}`}
                        filters={[
                            {
                                key: 'account_type',
                                label: 'Type',
                                options: Array.from(new Set(accounts.map((a) => a.account_type))).map((t) => ({
                                    value: t,
                                    label: t,
                                })),
                                match: (a, val) => a.account_type === val,
                            } satisfies DataTableFilterDef<Account>,
                        ]}
                        columns={[
                            {
                                key: 'account_code',
                                header: 'Code',
                                sortable: true,
                                sortValue: (a) => a.account_code,
                                render: (a) => <span className="font-mono">{a.account_code}</span>,
                            },
                            {
                                key: 'account_name',
                                header: 'Name',
                                sortable: true,
                                sortValue: (a) => a.account_name,
                                render: (a) => a.account_name,
                            },
                            {
                                key: 'account_type',
                                header: 'Type',
                                sortable: true,
                                sortValue: (a) => a.account_type,
                                render: (a) => <span className="capitalize">{a.account_type}</span>,
                            },
                            {
                                key: 'config_status',
                                header: 'Status',
                                sortable: true,
                                sortValue: (a) => a.config_status,
                                render: (a) => <Badge variant={a.config_status === 'approved' ? 'default' : 'secondary'}>{formatStatusLabel(a.config_status)}</Badge>,
                            },
                            {
                                key: 'actions',
                                header: 'Actions',
                                render: (a) => canPost ? <div className="flex gap-2"><Button size="sm" variant="outline" onClick={() => beginEditAccount(a)}>Edit</Button><Button size="sm" variant="ghost" onClick={() => router.post(`/accounting/accounts/${a.id}/archive`)}>Archive</Button></div> : null,
                            },
                        ] satisfies DataTableColumn<Account>[]}
                        printable
                    />

                    {editingAccount && canPost && (
                        <Card>
                            <CardHeader><CardTitle>Edit {editingAccount.account_code}</CardTitle><CardDescription>Referenced accounts cannot change type; archival is audited.</CardDescription></CardHeader>
                            <CardContent>
                                <form className="grid gap-3" onSubmit={(e) => { e.preventDefault(); editAccountForm.patch(`/accounting/accounts/${editingAccount.id}`, { onSuccess: () => setEditingAccount(null) }); }}>
                                    <Label>Name<Input value={editAccountForm.data.account_name} onChange={(e) => editAccountForm.setData('account_name', e.target.value)} required /></Label>
                                    <Label>Type<select value={editAccountForm.data.account_type} onChange={(e) => editAccountForm.setData('account_type', e.target.value)} className="h-9 rounded-md border px-2 text-sm"><option value="asset">Asset</option><option value="liability">Liability</option><option value="equity">Equity</option><option value="income">Income</option><option value="expense">Expense</option></select></Label>
                                    <Label>Classification<Input value={editAccountForm.data.account_classification} onChange={(e) => editAccountForm.setData('account_classification', e.target.value)} /></Label>
                                    <div className="flex gap-2"><Button type="submit" disabled={editAccountForm.processing}>Save changes</Button><Button type="button" variant="ghost" onClick={() => setEditingAccount(null)}>Cancel</Button></div>
                                </form>
                            </CardContent>
                        </Card>
                    )}

                    <Card>
                        <CardHeader><CardTitle>Journal Entries ({entries.length})</CardTitle></CardHeader>
                        <CardContent className="space-y-3">
                            {entries.map((entry) => (
                                <div key={entry.id} className="rounded-lg border p-3 text-sm">
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="font-semibold">{entry.entry_number}</span>
                                        <div className="flex items-center gap-2">
                                            <Badge variant={entry.status === 'posted' ? 'default' : 'outline'}>{formatStatusLabel(entry.status)}</Badge>
                                            {canPost && entry.status === 'draft' && (
                                                <Button size="sm" variant="outline" onClick={() => router.post(`/accounting/entries/${entry.id}/post`)}>Post</Button>
                                            )}
                                        </div>
                                    </div>
                                    <p className="mt-1 text-muted-foreground">{entry.description}</p>
                                    <p className="mt-1 font-mono text-xs tabular-nums">DR {formatPhp(entry.total_debit)} / CR {formatPhp(entry.total_credit)}</p>
                                </div>
                            ))}
                        </CardContent>
                    </Card>
                </div>
            </PageContainer>
    );
}
