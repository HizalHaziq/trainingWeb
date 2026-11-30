<x-filament-panels::page>
    <form wire:submit.prevent="save" class="space-y-6">
        {{ $this->form }}

        <div class="flex justify-end pt-2">
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="px-5 py-2.5 bg-[var(--color-accent-fill)] hover:bg-[var(--color-accent-hover)] text-[var(--color-accent-ink)] rounded-lg text-sm font-medium shadow-sm transition active:translate-y-px">
                <span wire:loading.remove wire:target="save">Save settings</span>
                <span wire:loading wire:target="save" role="status">Saving settings…</span>
            </button>
        </div>
    </form>
</x-filament-panels::page>

