import { Head } from '@inertiajs/react';
import TextLink from '@/components/text-link';
import { login } from '@/routes';

export default function Register() {
    return (
        <>
            <Head title="Registration Disabled" />
            <div className="text-center text-sm text-muted-foreground">
                Already have an account?{' '}
                <TextLink href={login()}>Sign in</TextLink>
            </div>
        </>
    );
}

Register.layout = {
    title: 'Internal Account Provisioning',
    description: 'Public self-registration is disabled. Contact your System Administrator for an activation link.',
};
