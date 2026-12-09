import { Download, FileText, Image } from 'lucide-react';
import { BlockHeading, BlockShell } from '../block-shell';
import type { BlockProps } from './types';

export default function FilesBlock({ block, nested }: BlockProps<'files'>) {
    const { heading, files } = block.data;

    return (
        <BlockShell settings={block.settings} nested={nested} defaultWidth="narrow">
            {heading && <BlockHeading className="mb-6">{heading}</BlockHeading>}
            <ul className="divide-site-border border-site-border rounded-site divide-y border text-left">
                {files.map((file) => {
                    const Icon = file.is_image ? Image : FileText;

                    return (
                        <li key={file.id}>
                            <a
                                href={file.url}
                                download
                                className="hover:bg-site-surface focus-visible:outline-site-primary group flex items-center gap-4 px-4 py-3 transition focus-visible:outline-2"
                            >
                                <span className="bg-site-primary/10 text-site-primary rounded-site grid size-10 shrink-0 place-items-center">
                                    <Icon className="size-5" aria-hidden="true" />
                                </span>
                                <span className="min-w-0 flex-1">
                                    <span className="block truncate font-semibold">{file.name}</span>
                                    <span className="text-site-text-muted block text-sm">
                                        {file.description ? `${file.description} · ` : ''}
                                        {file.extension}, {file.size}
                                    </span>
                                </span>
                                <Download className="text-site-text-muted group-hover:text-site-primary size-5 shrink-0" aria-hidden="true" />
                                <span className="sr-only">Download</span>
                            </a>
                        </li>
                    );
                })}
            </ul>
        </BlockShell>
    );
}
