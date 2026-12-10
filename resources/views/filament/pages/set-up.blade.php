<x-filament-panels::page>
    <p class="cp-setup-intro">Three short steps and your website is ready to edit. Everything here can be changed later.</p>

    <form wire:submit="finish" class="cp-setup">
        {{ $this->form }}
    </form>

    <div class="cp-setup-skip">
        {{ $this->skipAction }}
    </div>
</x-filament-panels::page>
