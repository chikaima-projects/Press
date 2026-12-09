import type { SocialProvider } from '@/types';
import { JSX } from 'react';
import { FaGithub } from 'react-icons/fa';
import { FcGoogle } from 'react-icons/fc';

interface SocialLoginProps {
    providers: SocialProvider[];
}

const providerLinks: Record<SocialProvider, { label: string; icon: JSX.Element }> = {
    google: { label: 'Google', icon: <FcGoogle className="rounded-lg border border-gray-400 p-2 hover:border-2" /> },
    github: { label: 'GitHub', icon: <FaGithub className="rounded-lg border border-gray-400 p-2 hover:border-2" /> },
};

export default function SocialLogins({ providers }: SocialLoginProps): JSX.Element | null {
    if (providers.length === 0) {
        return null;
    }

    return (
        <>
            <div className="flex w-full items-center justify-center">
                <div className="flex-1 border-t border-gray-400"></div>
                <span className="text-ms px-4 font-semibold text-gray-500">or login using</span>
                <div className="flex-1 border-t border-gray-400"></div>
            </div>
            <div className="flex items-center justify-center space-x-2 text-5xl">
                {providers.map((provider) => (
                    <a key={provider} href={route(`${provider}.login`)} aria-label={`Continue with ${providerLinks[provider].label}`}>
                        {providerLinks[provider].icon}
                    </a>
                ))}
            </div>
        </>
    );
}
