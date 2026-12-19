import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasskeyVerify from '@/components/passkey-verify';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useTranslation } from '@/lib/i18n';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

type Props = {
    status?: string;
    canResetPassword: boolean;
    canRegister: boolean;
};

export default function Login({
    status,
    canResetPassword,
    canRegister,
}: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('Sign in')} />

            {status && (
                <p
                    role="status"
                    className="mb-6 rounded-lg border border-success/30 bg-success/10 px-4 py-3 text-sm text-success"
                >
                    {status}
                </p>
            )}

            <Form
                {...store.form()}
                resetOnSuccess={['password']}
                className="grid gap-5"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor="email">{t('Email address')}</Label>
                            <Input
                                id="email"
                                type="email"
                                name="email"
                                required
                                autoFocus
                                autoComplete="username webauthn"
                                placeholder={t('you@company.com')}
                                className="h-12 rounded-lg px-4 text-base md:text-[15px]"
                                aria-invalid={!!errors.email}
                                aria-describedby={
                                    errors.email ? 'email-error' : undefined
                                }
                            />
                            <InputError
                                id="email-error"
                                message={errors.email}
                            />
                        </div>

                        <div className="grid gap-2">
                            <div className="flex items-baseline justify-between">
                                <Label htmlFor="password">
                                    {t('Password')}
                                </Label>
                                {canResetPassword && (
                                    <TextLink
                                        href={request()}
                                        className="text-[13px] text-muted-foreground hover:text-foreground"
                                    >
                                        {t('Forgot password?')}
                                    </TextLink>
                                )}
                            </div>
                            <PasswordInput
                                id="password"
                                name="password"
                                required
                                autoComplete="current-password"
                                className="h-12 rounded-lg px-4 text-base md:text-[15px]"
                                aria-invalid={!!errors.password}
                                aria-describedby={
                                    errors.password
                                        ? 'password-error'
                                        : undefined
                                }
                            />
                            <InputError
                                id="password-error"
                                message={errors.password}
                            />
                        </div>

                        <label className="flex w-fit cursor-pointer items-center gap-3 text-sm">
                            <Checkbox id="remember" name="remember" />
                            {t('Keep me signed in on this device')}
                        </label>

                        <Button
                            type="submit"
                            size="lg"
                            className="mt-1 w-full"
                            disabled={processing}
                            data-test="login-button"
                        >
                            {processing && <Spinner />}
                            {t('Sign in')}
                        </Button>
                    </>
                )}
            </Form>

            <PasskeyVerify placement="after" />

            {canRegister && (
                <p className="mt-8 text-sm text-muted-foreground">
                    {t('New here?')}{' '}
                    <TextLink href="/register">
                        {t('Create an account')}
                    </TextLink>
                </p>
            )}
        </>
    );
}

Login.layout = {
    title: 'Sign in',
    description: 'Use the email and password your admin gave you.',
};
