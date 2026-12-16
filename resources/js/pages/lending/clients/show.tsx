import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { Contact360Workspace } from '@/components/clients/Contact360Workspace';
import { PageContainer } from '@/components/page-container';

export default function ClientShowPage({
    client,
    leads = [],
    loanAccounts = [],
    conversations = [],
    documents = [],
    history = [],
    templates = [],
    canCommunicate = false,
}: {
    client: any;
    leads?: Array<any>;
    loanAccounts?: Array<any>;
    conversations?: Array<any>;
    documents?: Array<any>;
    history?: Array<any>;
    templates?: Array<any>;
    canCommunicate?: boolean;
}) {
    return (
        <PageContainer width="full" className="space-y-4 p-4 sm:p-6">
            <Head title={`${client.display_name} (${client.client_code}) | FINEX.PH`} />
            <div className="flex items-center gap-2 text-xs text-muted-foreground">
                <Link href="/lending/clients" className="inline-flex items-center gap-1 font-medium text-foreground hover:text-primary">
                    <ArrowLeft className="h-3.5 w-3.5" />
                    Contacts
                </Link>
                <span>/</span>
                <span className="font-mono">{client.client_code}</span>
            </div>
            <Contact360Workspace
                client={client}
                leads={leads}
                loanAccounts={loanAccounts}
                conversations={conversations}
                documents={documents}
                history={history}
                templates={templates}
                canCommunicate={canCommunicate}
            />
        </PageContainer>
    );
}
