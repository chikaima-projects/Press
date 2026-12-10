import MemberLayout, { type MemberLayoutProps } from '@/layouts/member-layout';

/** Every signed-in member page uses the member area layout. */
export default function AppLayout(props: MemberLayoutProps) {
    return <MemberLayout {...props} />;
}
