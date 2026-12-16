import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useMemo } from 'react';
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
    const initialAction = useMemo<'sms' | 'email' | 'note' | 'call'>(() => {
        if (typeof window === 'undefined') return 'note';
        const act = new URLSearchParams(window.location.search).get('action');
        if (act === 'sms' || act === 'email' || act === 'call') return act;
        return 'note';
    }, []);

    return (
        <PageContainer width="full" className="flex flex-col gap-3 p-4 sm:p-5 xl:h-[calc(100dvh-4rem)]">
            <Head title={`${client.display_name} (${client.client_code}) | FINEX.PH`} />
            <div className="flex shrink-0 items-center gap-2 text-xs text-muted-foreground">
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
                initialAction={initialAction}
                fullHeight
            />
        </PageContainer>
    );
}
