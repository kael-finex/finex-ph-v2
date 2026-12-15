import { Head, useForm } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export default function ActivateAccount({ token }: { token: string }) {
    const { data, setData, post, processing, errors } = useForm({
        token,
        password: '',
        password_confirmation: '',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/activate-account');
    };

    return (
        <>
            <Head title="Activate Account" />
            <form onSubmit={submit} className="space-y-4">
                <InputError message={errors.token} />

                <div className="space-y-2">
                    <Label htmlFor="password">New Password</Label>
                    <Input
                        id="password"
                        type="password"
                        value={data.password}
                        onChange={(e) => setData('password', e.target.value)}
                        required
                        autoComplete="new-password"
                    />
                    <InputError message={errors.password} />
                </div>

                <div className="space-y-2">
                    <Label htmlFor="password_confirmation">Confirm Password</Label>
                    <Input
                        id="password_confirmation"
                        type="password"
                        value={data.password_confirmation}
                        onChange={(e) => setData('password_confirmation', e.target.value)}
                        required
                        autoComplete="new-password"
                    />
                </div>

                <Button type="submit" className="w-full" disabled={processing}>
                    {processing ? 'Activating...' : 'Activate Account'}
                </Button>
            </form>
        </>
    );
}

ActivateAccount.layout = {
    title: 'Activate Your FINEX Account',
    description: 'Set a strong password to activate your internal account.',
};
