@php
    /** @var \App\Filament\Pages\ImportExport $this */
    $templates = $this->templates();
    $exports = $this->exports();
    $report = $this->report;
    $labels = ['pages' => 'pages', 'posts' => 'posts', 'sections' => 'reusable sections', 'forms' => 'forms', 'media' => 'media files', 'categories' => 'categories', 'tags' => 'tags', 'theme_presets' => 'theme presets'];
@endphp

<x-filament-panels::page>
    <x-filament::section icon="heroicon-o-squares-2x2" heading="Starter templates" description="A ready-made website to start from. Installed as normal content you can edit." collapsible>
        <div class="cp-templates">
            @foreach ($templates as $key => $template)
                <div class="cp-template" data-template="{{ $key }}">
                    <x-filament::icon :icon="$template->icon()" class="cp-template-icon" />
                    <div class="cp-template-body">
                        <p class="cp-template-name">{{ $template->name() }}</p>
                        <p class="cp-template-text">{{ $template->description() }}</p>
                    </div>
                    {{ ($this->useTemplateAction)(['template' => $key]) }}
                </div>
            @endforeach
        </div>
    </x-filament::section>

    <x-filament::section icon="heroicon-o-archive-box-arrow-down" heading="Export" description="A copy of your content to move to another Press by C website. Not a backup: it leaves out accounts and settings." collapsible>
        <x-slot name="afterHeader">
            {{ $this->exportAction }}
        </x-slot>

        @if ($exports === [])
            <p class="cp-transfer-empty">No exports yet. Exports are kept for {{ \App\Jobs\ExportWebsite::KEEP_DAYS }} days.</p>
        @else
            <ul class="cp-transfer-list">
                @foreach ($exports as $export)
                    <li>
                        <x-filament::icon icon="heroicon-m-document-arrow-down" class="cp-transfer-icon" />
                        <span class="cp-transfer-name">{{ $export['name'] }}</span>
                        <span class="cp-transfer-meta">{{ \Illuminate\Support\Number::fileSize($export['size'], 1) }} · {{ \Illuminate\Support\Carbon::createFromTimestamp($export['created'])->diffForHumans() }}</span>
                        <x-filament::link tag="button" wire:click="download('{{ $export['name'] }}')" icon="heroicon-m-arrow-down-tray" size="sm">Download</x-filament::link>
                        <x-filament::link tag="button" color="danger" wire:click="deleteExport('{{ $export['name'] }}')" wire:confirm="Delete this export?" icon="heroicon-m-trash" size="sm">Delete</x-filament::link>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>

    <x-filament::section icon="heroicon-o-arrow-up-tray" heading="Import" description="Add the content of an export to this website. Check the file first: nothing changes until you import." collapsible>
        <form wire:submit="checkImport" class="cp-transfer-form">
            {{ $this->form }}

            <div class="cp-transfer-actions">
                <x-filament::button type="submit" color="gray" icon="heroicon-m-magnifying-glass" wire:target="checkImport,data.file">Check file</x-filament::button>
                {{ $this->importAction }}
            </div>
        </form>

        @if ($report)
            <div class="cp-report" data-state="{{ $report['ok'] ? 'ok' : 'failed' }}">
                <p class="cp-report-title">
                    @if (! $report['ok'])
                        <x-filament::icon icon="heroicon-m-x-circle" /> {{ $report['dry_run'] ? 'This file cannot be imported yet' : 'Nothing was imported' }}
                    @elseif ($report['dry_run'])
                        <x-filament::icon icon="heroicon-m-check-circle" /> Ready to import
                    @else
                        <x-filament::icon icon="heroicon-m-check-circle" /> Imported
                    @endif
                </p>

                @php($created = collect($report['created'] ?? [])->filter()->map(fn ($n, $k) => $n.' '.$labels[$k])->implode(', '))
                @php($reused = collect($report['reused'] ?? [])->filter()->map(fn ($n, $k) => $n.' '.$labels[$k])->implode(', '))
                @if ($report['ok'] && $created !== '')
                    <p>{{ $report['dry_run'] ? 'Will add' : 'Added' }} {{ $created }}.</p>
                @endif
                @if ($report['ok'] && $reused !== '')
                    <p>{{ $report['dry_run'] ? 'Will reuse' : 'Reused' }} {{ $reused }} already on this website.</p>
                @endif

                @foreach ([
                    'errors' => ['Problems to fix', 'danger'],
                    'renamed' => ['New addresses', 'warning'],
                    'skipped' => ['Left out', 'gray'],
                    'warnings' => ['Good to know', 'warning'],
                ] as $key => [$heading, $tone])
                    @if (! empty($report[$key]))
                        <details class="cp-report-group" data-tone="{{ $tone }}" @if ($key === 'errors') open @endif>
                            <summary>{{ $heading }} ({{ count($report[$key]) }})</summary>
                            <ul>
                                @foreach ($report[$key] as $from => $line)
                                    <li>{{ $key === 'renamed' ? $from.' → '.$line : $line }}</li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                @endforeach
            </div>
        @endif
    </x-filament::section>

</x-filament-panels::page>
