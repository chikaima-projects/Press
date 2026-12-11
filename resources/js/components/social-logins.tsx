import type { SocialProvider } from '@/types';
import { JSX } from 'react';
import { FaGithub } from 'react-icons/fa';
import { FcGoogle } from 'react-icons/fc';

interface SocialLoginProps {
    providers: SocialProvider[];
}

const providerLinks: Record<SocialProvider, { label: string; icon: JSX.Element }> = {
    google: { label: 'Google', icon: <FcGoogle className="size-4" aria-hidden="true" /> },
    github: { label: 'GitHub', icon: <FaGithub className="size-4" aria-hidden="true" /> },
};

export default function SocialLogins({ providers }: SocialLoginProps): JSX.Element | null {
    if (providers.length === 0) {
        return null;
    }

    return (
        <div className="grid gap-3">
            <div className="text-muted-foreground flex items-center gap-3 text-xs">
                <div className="bg-border h-px flex-1" />
                or continue with
                <div className="bg-border h-px flex-1" />
            </div>
            <div className="flex items-center justify-center gap-2">
                {providers.map((provider) => (
                    <a
                        key={provider}
                        href={route(`${provider}.login`)}
                        className="hover:bg-muted flex flex-1 items-center justify-center gap-2 rounded-lg border px-3 py-2 text-sm font-medium"
                    >
                        {providerLinks[provider].icon}
                        {providerLinks[provider].label}
                    </a>
                ))}
            </div>
        </div>
    );
}
