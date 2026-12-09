import { Dribbble, Facebook, Github, Globe, Instagram, Linkedin, Twitter, Youtube, type LucideIcon } from 'lucide-react';

/**
 * Social networks editors can link to. Keys must match
 * App\Services\Design\DesignDocument::SOCIAL_NETWORKS.
 */
export const socialNetworks: Record<string, { label: string; icon: LucideIcon }> = {
    x: { label: 'X', icon: Twitter },
    facebook: { label: 'Facebook', icon: Facebook },
    instagram: { label: 'Instagram', icon: Instagram },
    linkedin: { label: 'LinkedIn', icon: Linkedin },
    youtube: { label: 'YouTube', icon: Youtube },
    github: { label: 'GitHub', icon: Github },
    dribbble: { label: 'Dribbble', icon: Dribbble },
    tiktok: { label: 'TikTok', icon: Globe },
    mastodon: { label: 'Mastodon', icon: Globe },
    bluesky: { label: 'Bluesky', icon: Globe },
    threads: { label: 'Threads', icon: Globe },
    website: { label: 'Website', icon: Globe },
};

export function socialNetwork(network: string) {
    return socialNetworks[network] ?? socialNetworks.website;
}
