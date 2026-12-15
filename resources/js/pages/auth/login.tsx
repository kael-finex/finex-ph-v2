import { Form, Head, router } from '@inertiajs/react';
import { KeyRound, Search } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import PasskeyVerify from '@/components/passkey-verify';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

type Props = {
    status?: string;
    canResetPassword: boolean;
    devQuickRoles?: string[];
};

export default function Login({ status, canResetPassword, devQuickRoles = [] }: Props) {
    const [roleSearch, setRoleSearch] = useState('');
    const [quickLoginOpen, setQuickLoginOpen] = useState(false);

    const filteredRoles = devQuickRoles.filter((role) =>
        role.toLowerCase().includes(roleSearch.trim().toLowerCase())
    );

    return (
        <>
            <Head title="Log in" />

            <PasskeyVerify />

            <Form
                {...store.form()}
                resetOnSuccess={['password']}
                className="flex flex-col gap-5"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-4">
                            <div className="grid gap-2">
                                <Label htmlFor="email">Email address</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    required
                                    autoFocus
                                    tabIndex={1}
                                    autoComplete="email"
                                    placeholder="name@finex.ph"
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <div className="flex items-center">
                                    <Label htmlFor="password">Password</Label>
                                    {canResetPassword && (
                                        <TextLink
                                            href={request()}
                                            className="ml-auto text-xs"
                                            tabIndex={5}
                                        >
                                            Forgot your password?
                                        </TextLink>
                                    )}
                                </div>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    required
                                    tabIndex={2}
                                    autoComplete="current-password"
                                    placeholder="Enter your password"
                                />
                                <InputError message={errors.password} />
                            </div>

                            <div className="flex items-center space-x-2.5">
                                <Checkbox
                                    id="remember"
                                    name="remember"
                                    tabIndex={3}
                                />
                                <Label htmlFor="remember" className="text-sm font-normal">
                                    Remember me
                                </Label>
                            </div>

                            <Button
                                type="submit"
                                className="mt-1 w-full"
                                tabIndex={4}
                                disabled={processing}
                                data-test="login-button"
                            >
                                {processing && <Spinner />}
                                Sign In
                            </Button>
                        </div>

                        {devQuickRoles.length > 0 && (
                            <Dialog open={quickLoginOpen} onOpenChange={setQuickLoginOpen}>
                                <DialogTrigger asChild>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        className="w-full gap-2 border-dashed border-emerald-500/50 text-emerald-700 hover:bg-emerald-500/10 dark:text-emerald-400"
                                        data-test="quick-login-modal-trigger"
                                    >
                                        <KeyRound className="h-3.5 w-3.5" />
                                        Quick Login by Role (Dev)
                                        <Badge variant="secondary" className="ml-auto text-[10px]">
                                            {devQuickRoles.length}
                                        </Badge>
                                    </Button>
                                </DialogTrigger>
                                <DialogContent className="max-w-xl">
                                    <DialogHeader>
                                        <DialogTitle>Development Quick Login (Local Only)</DialogTitle>
                                        <DialogDescription>
                                            Select a FINEX role to sign in immediately with a local synthetic development account. Disabled in production.
                                        </DialogDescription>
                                    </DialogHeader>

                                    <div className="relative">
                                        <Search className="absolute left-2.5 top-2.5 h-4 w-4 text-muted-foreground" />
                                        <Input
                                            value={roleSearch}
                                            onChange={(e) => setRoleSearch(e.target.value)}
                                            placeholder="Filter roles..."
                                            className="pl-9"
                                        />
                                    </div>

                                    <div className="grid max-h-72 grid-cols-1 gap-2 overflow-y-auto pr-1 sm:grid-cols-2">
                                        {filteredRoles.map((role) => (
                                            <Button
                                                key={role}
                                                type="button"
                                                variant="outline"
                                                className="h-auto justify-start px-3 py-2 text-left text-xs font-medium hover:border-emerald-500 hover:bg-emerald-500/10"
                                                onClick={() => {
                                                    setQuickLoginOpen(false);
                                                    router.post('/dev/quick-login', { role });
                                                }}
                                            >
                                                {role}
                                            </Button>
                                        ))}
                                    </div>
                                </DialogContent>
                            </Dialog>
                        )}

                        <div className="text-center text-xs text-muted-foreground">
                            Internal access only. Contact your System Administrator for an account.
                        </div>
                    </>
                )}
            </Form>

            {status && (
                <div className="mt-4 text-center text-sm font-medium text-emerald-600">
                    {status}
                </div>
            )}
        </>
    );
}

Login.layout = {
    title: 'Log in to your account',
    description: 'Enter your FINEX.PH staff credentials to continue',
};
