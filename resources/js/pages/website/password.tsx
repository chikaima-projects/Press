import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import PublicLayout from '@/website/public-layout';
import { useForm } from '@inertiajs/react';
import { LockKeyhole } from 'lucide-react';
import type { FormEvent } from 'react';

export default function WebsitePassword({ action, document_title }: { action: string; document_title: string }) {
    const { data, setData, post, processing, errors, reset } = useForm({ password: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        post(action, { preserveScroll: true, onFinish: () => reset('password') });
    };

    return (
        <PublicLayout title={document_title}>
            <div className="mx-auto flex max-w-md flex-col items-center px-6 py-24 text-center">
                <span className="bg-site-muted text-site-primary mb-6 inline-flex size-14 items-center justify-center rounded-full">
                    <LockKeyhole className="size-6" aria-hidden="true" />
                </span>
                <h1 className="font-site-heading text-3xl font-bold tracking-tight">Password required</h1>
                <p className="text-site-text-muted mt-3">This content is protected. Enter the password to continue.</p>
                <form onSubmit={submit} className="mt-8 w-full space-y-3 text-left">
                    <Label htmlFor="password">Password</Label>
                    <Input
                        id="password"
                        type="password"
                        autoComplete="current-password"
                        value={data.password}
                        onChange={(event) => setData('password', event.target.value)}
                        required
                        autoFocus
                    />
                    <InputError message={errors.password} />
                    <Button type="submit" className="w-full" disabled={processing}>
                        Continue
                    </Button>
                </form>
            </div>
        </PublicLayout>
    );
}
