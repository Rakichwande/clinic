import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';

type Props = {
    status?: string;
};

export default function Login({ status }: Props) {
    return (
        <>
            <Head title="Log in" />

            <Form
                {...store.form()}
                resetOnSuccess={['password']}
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <div className="grid gap-6">
                        <div className="grid gap-2">
                            <Label htmlFor="facility_code">
                                Facility code
                            </Label>
                            <Input
                                id="facility_code"
                                type="text"
                                name="facility_code"
                                required
                                autoFocus
                                tabIndex={1}
                                autoComplete="organization"
                                placeholder="FAC-001"
                            />
                            <InputError message={errors.facility_code} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="branch_code">Branch code</Label>
                            <Input
                                id="branch_code"
                                type="text"
                                name="branch_code"
                                required
                                tabIndex={2}
                                placeholder="BR-001"
                            />
                            <InputError message={errors.branch_code} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="username">Username</Label>
                            <Input
                                id="username"
                                type="text"
                                name="username"
                                required
                                tabIndex={3}
                                autoComplete="username"
                            />
                            <InputError message={errors.username} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password">Password</Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                required
                                tabIndex={4}
                                autoComplete="current-password"
                                placeholder="Password"
                            />
                            <InputError message={errors.password} />
                        </div>

                        <Button
                            type="submit"
                            className="mt-4 w-full"
                            tabIndex={5}
                            disabled={processing}
                            data-test="login-button"
                        >
                            {processing && <Spinner />}
                            Log in
                        </Button>
                    </div>
                )}
            </Form>

            {status && (
                <div className="mb-4 text-center text-sm font-medium text-green-600">
                    {status}
                </div>
            )}
        </>
    );
}

Login.layout = {
    title: 'Clinic staff login',
    description: 'Enter your facility, branch, username, and password',
};
