import { Head } from '@inertiajs/react';
import TextLink from '@/components/text-link';
import { logout } from '@/routes';

export default function VerifyEmail() {
    return (
        <>
            <Head title="Email Verification" />
            <div className="text-center text-sm">
                <TextLink href={logout()} method="post" as="button">
                    Log out
                </TextLink>
            </div>
        </>
    );
}

VerifyEmail.layout = {
    title: 'Email Verification',
    description: 'Internal account activation is managed by your System Administrator.',
};
