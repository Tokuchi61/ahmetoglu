<div
    x-data="{
        message: '',
        async copyCommand() {
            const field = this.$refs.command;
            try {
                if (window.isSecureContext && navigator.clipboard) {
                    await navigator.clipboard.writeText(field.value);
                    this.message = 'Komut kopyalandı.';
                    return;
                }
            } catch (error) {
                // Continue with selection-based copying when clipboard access is denied.
            }
            field.focus();
            field.select();
            field.setSelectionRange(0, field.value.length);
            try {
                if (document.execCommand('copy')) {
                    this.message = 'Komut kopyalandı.';
                    return;
                }
            } catch (error) {
                // Keep the command selected for manual copying.
            }
            this.message = 'Komut seçildi. Ctrl+C veya cihazınızın Kopyala seçeneğini kullanın.';
        }
    }"
    class="fi-sc fi-sc-has-gap"
>
    <label class="fi-sc-text fi-font-medium">
        {{ $label }}
        <textarea
            x-ref="command"
            readonly
            rows="4"
            spellcheck="false"
            dir="ltr"
            style="display:block;width:100%;margin-top:0.5rem;padding:1rem;border:1px solid #71717a;border-radius:0.5rem;font-family:monospace;line-height:1.7;resize:vertical;background:transparent;"
            @focus="$el.select()"
        >{{ $command }}</textarea>
    </label>
    <x-filament::button type="button" icon="heroicon-o-clipboard-document" x-on:click="copyCommand()">
        Komutu kopyala
    </x-filament::button>
    <p x-text="message" aria-live="polite" class="fi-sc-text"></p>
    <p class="fi-sc-text">{{ $note }}</p>
</div>
