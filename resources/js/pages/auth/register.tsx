import { Head, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler } from 'react';

import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AuthLayout from '@/layouts/auth-layout';

interface RegisterForm extends Record<string, string> {
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
    role: string;
    driver_id: string;
}

type DriverOption = { id: number; driver_name: string };

export default function Register({ isFirstAccount, drivers }: { isFirstAccount: boolean; drivers: DriverOption[] }) {
    const { data, setData, post, processing, errors, reset } = useForm<RegisterForm>({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        role: isFirstAccount ? 'admin' : 'driver',
        driver_id: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('register'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <AuthLayout title="Create an account" description="Enter your details below to create your account">
            <Head title="Register" />
            <form className="flex flex-col gap-6" onSubmit={submit}>
                <div className="grid gap-6">
                    <div className="grid gap-2">
                        <Label htmlFor="name">Name</Label>
                        <Input
                            id="name"
                            type="text"
                            required
                            autoFocus
                            tabIndex={1}
                            autoComplete="name"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            disabled={processing}
                            placeholder="Full name"
                        />
                        <InputError message={errors.name} className="mt-2" />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="email">Email address</Label>
                        <Input
                            id="email"
                            type="email"
                            required
                            tabIndex={2}
                            autoComplete="email"
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                            disabled={processing}
                            placeholder="email@example.com"
                        />
                        <InputError message={errors.email} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="role">Account type</Label>
                        <Select value={data.role} onValueChange={(value) => setData('role', value)} disabled={processing || isFirstAccount}>
                            <SelectTrigger id="role" tabIndex={3}>
                                <SelectValue placeholder="Select an account type" />
                            </SelectTrigger>
                            <SelectContent>
                                {isFirstAccount ? (
                                    <SelectItem value="admin">Admin</SelectItem>
                                ) : (
                                    <SelectItem value="driver">Driver</SelectItem>
                                )}
                            </SelectContent>
                        </Select>
                        <p className="text-muted-foreground text-sm">
                            {isFirstAccount
                                ? 'The first account is automatically assigned the Admin role.'
                                : 'Only Driver accounts can register. Admin access is reserved for the first account.'}
                        </p>
                        <InputError message={errors.role} />
                    </div>

                    {!isFirstAccount && (
                        <div className="grid gap-2">
                            <Label htmlFor="driver_id">Driver profile</Label>
                            <Select
                                value={data.driver_id}
                                onValueChange={(value) => setData('driver_id', value)}
                                disabled={processing || drivers.length === 0}
                            >
                                <SelectTrigger id="driver_id" tabIndex={4}>
                                    <SelectValue placeholder="Select your driver profile" />
                                </SelectTrigger>
                                <SelectContent>
                                    {drivers.map((driver) => (
                                        <SelectItem key={driver.id} value={String(driver.id)}>
                                            {driver.driver_name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <p className="text-muted-foreground text-sm">
                                {drivers.length
                                    ? 'Your account will only show trips assigned to this driver profile.'
                                    : 'Ask an administrator to add your driver profile first.'}
                            </p>
                            <InputError message={errors.driver_id} />
                        </div>
                    )}

                    <div className="grid gap-2">
                        <Label htmlFor="password">Password</Label>
                        <Input
                            id="password"
                            type="password"
                            required
                            tabIndex={5}
                            autoComplete="new-password"
                            value={data.password}
                            onChange={(e) => setData('password', e.target.value)}
                            disabled={processing}
                            placeholder="Password"
                        />
                        <InputError message={errors.password} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="password_confirmation">Confirm password</Label>
                        <Input
                            id="password_confirmation"
                            type="password"
                            required
                            tabIndex={6}
                            autoComplete="new-password"
                            value={data.password_confirmation}
                            onChange={(e) => setData('password_confirmation', e.target.value)}
                            disabled={processing}
                            placeholder="Confirm password"
                        />
                        <InputError message={errors.password_confirmation} />
                    </div>

                    <Button
                        type="submit"
                        className="mt-2 w-full"
                        tabIndex={7}
                        disabled={processing || (!isFirstAccount && drivers.length === 0)}
                    >
                        {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                        Create account
                    </Button>
                </div>

                <div className="text-muted-foreground text-center text-sm">
                    Already have an account?{' '}
                    <TextLink href={route('login')} tabIndex={8}>
                        Log in
                    </TextLink>
                </div>
            </form>
        </AuthLayout>
    );
}
