import { Head } from '@inertiajs/react';
import { ShieldCheck } from 'lucide-react';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { login } from '@/routes';

export default function Register() {
    return (
        <>
            <Head title="Internal Account Provisioning" />
            <div className="space-y-4 text-center">
                <div className="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                    <ShieldCheck className="h-5 w-5" />
                </div>
                <p className="text-sm text-muted-foreground">
                    FINEX.PH Lending Solutions Corp. uses internal role-based account provisioning. Please use the activation link sent by your System Administrator.
                </p>
                <div className="pt-2">
                    <TextLink href={login()} className="inline-block w-full">
                        <Button type="button" className="w-full">
                            Go to Staff Sign In
                        </Button>
                    </TextLink>
                </div>
            </div>
        </>
    );
}

Register.layout = {
    title: 'Internal Account Provisioning',
    description: 'Public self-registration is disabled for enterprise security.',
};
