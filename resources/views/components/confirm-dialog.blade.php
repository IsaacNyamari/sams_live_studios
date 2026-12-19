{{--
    One confirmation dialog for the whole app. Place it once per layout.
    Open it from any button with an Alpine expression, for example:

        x-on:click="askConfirm({ title: 'Delete?', body: 'This cannot be undone.', confirm: 'Delete', run: () => $wire.delete(3) })"

    `run` is called only when the person presses the confirm button.
--}}
<div
    x-data="{ options: { title: '', body: '', confirm: '', run: null } }"
    x-on:confirm-action.window="options = $event.detail; $flux.modal('confirm-action').show()"
>
    <flux:modal name="confirm-action" class="max-w-md">
        <div class="space-y-6">
            <div class="flex items-start gap-4">
                <span class="mt-0.5 flex size-10 shrink-0 items-center justify-center rounded-full bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-300">
                    <flux:icon.exclamation-triangle variant="outline" class="size-5" />
                </span>
                <div class="min-w-0 space-y-2">
                    <flux:heading size="lg" x-text="options.title"></flux:heading>
                    <flux:text x-show="options.body" x-text="options.body"></flux:text>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <flux:modal.close>
                    <flux:button variant="ghost" class="w-full sm:w-auto">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button
                    variant="danger"
                    class="w-full sm:w-auto"
                    x-text="options.confirm || '{{ __('Confirm') }}'"
                    x-on:click="const run = options.run; $flux.modal('confirm-action').close(); if (run) run();"
                ></flux:button>
            </div>
        </div>
    </flux:modal>
</div>
