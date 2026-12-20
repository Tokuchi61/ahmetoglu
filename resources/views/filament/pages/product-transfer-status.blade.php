<div wire:key="transfer-{{ $tab }}" @if ($transfer?->isRunning() || $transfer?->status === 'cancelling') wire:poll.2s.visible @endif class="fi-sc fi-sc-has-gap fi-sc-dense" style="display: grid">
    @if ($transfer)
        @if ($history->count() > 1)
            <label class="fi-sc-text fi-font-medium" for="product-transfer-history">Son 50 işlem</label>
            <x-filament::input.wrapper>
                <x-filament::input.select id="product-transfer-history" wire:change="inspectTransfer($event.target.value)">
                    @foreach ($history as $entry)
                        <option value="{{ $entry->id }}" @selected($entry->id === $transfer->id)>
                            #{{ $entry->id }} · {{ $entry->filename }}
                        </option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
        @endif

        <div class="fi-sc fi-sc-has-gap fi-sc-dense" style="display: grid" aria-live="polite">
            <p class="fi-sc-text fi-font-medium" style="overflow-wrap: anywhere">{{ $transfer->filename }}</p>
            <div class="fi-sc fi-inline fi-sc-has-gap fi-sc-dense">
                <x-filament::badge :color="match ($transfer->status) {
                    'completed' => $errors->total() > 0 ? 'danger' : 'success',
                    'failed' => 'danger',
                    'running' => 'info',
                    default => 'gray',
                }">
                    {{ $transfer->statusLabel() }}
                </x-filament::badge>
                <span class="fi-sc-text fi-font-medium">%{{ $transfer->progress() }}</span>
            </div>
            <progress aria-label="Aktarım ilerlemesi" style="width: 100%; accent-color: var(--primary-600)" max="100" value="{{ $transfer->progress() }}"></progress>
            @if ($transfer->status === 'pending')
                <p class="fi-sc-text">İşlem, kuyruk işleyicisi tarafından alındığında başlayacak.</p>
            @endif
            @if ($transfer->direction === 'import' && ! in_array($transfer->format, ['zip', 'data'], true) && ! $transfer->prepared_at && $transfer->status === 'running')
                <p class="fi-sc-text">Dosya kontrol ediliyor ve satırlar hazırlanıyor. Ürünler hazırlık tamamlandıktan sonra işlenecek.</p>
            @endif
            @if ($transfer->total_rows > 0)
                <p class="fi-sc-text">{{ $transfer->processed_rows }} / {{ $transfer->total_rows }} satır işlendi</p>
            @endif
            @if ($transfer->failure_message)
                <p class="fi-sc-text">{{ $transfer->failure_message }}</p>
            @endif
            @if ($transfer->media_total > 0)
                <p class="fi-sc-text">{{ $transfer->media_processed }} / {{ $transfer->media_total }} görsel dönüştürüldü · {{ $transfer->media_failed }} hata</p>
            @endif
            @if ($transfer->canResumeImport())
                <x-filament::button wire:click="resumeImport({{ $transfer->id }})" wire:loading.attr="disabled" icon="heroicon-o-arrow-path">
                    Kaldığı yerden sürdür
                </x-filament::button>
            @endif
            @if ($transfer->direction === 'export' && ! in_array($transfer->status, ['completed', 'cancelled', 'cancelling'], true))
                <x-filament::button wire:click="resumeExport({{ $transfer->id }})" wire:loading.attr="disabled" icon="heroicon-o-arrow-path">
                    Kaldığı yerden sürdür
                </x-filament::button>
            @endif
            @if ($transfer->isRunning())
                {{ ($this->cancelTransferAction)(['id' => $transfer->id]) }}
            @endif
            @unless ($transfer->isRunning() || $transfer->status === 'cancelling')
                {{ ($this->deleteTransferAction)(['id' => $transfer->id]) }}
            @endunless
        </div>

        @if ($canDownload)
            <x-filament::button tag="a" :href="route('admin.data-files.export', $transfer->filename)" icon="heroicon-o-arrow-down-tray">
                {{ str_ends_with($transfer->filename, '.zip') ? 'Tüm parçaları ZIP olarak indir' : 'Dosyayı indir' }}
            </x-filament::button>
        @endif
        @if (count($parts) > 1 || (!$canDownload && $parts !== []))
                <ul class="fi-sc fi-sc-has-gap fi-sc-dense" style="display: grid">
                    @foreach ($parts as $part)
                        <li>
                            <x-filament::button tag="a" :href="route('admin.data-files.export', $part['filename'])" color="gray" icon="heroicon-o-document-arrow-down">
                                {{ $part['filename'] }} · {{ $part['rows'] }} satır
                            </x-filament::button>
                        </li>
                    @endforeach
                </ul>
        @endif

        @if ($errors->total() > 0)
            <div class="fi-sc fi-sc-has-gap fi-sc-dense" style="display: grid">
                <h3 class="fi-sc-text fi-font-medium">Hatalı satırlar ({{ $errors->total() }})</h3>
                <ul class="fi-sc fi-sc-has-gap fi-sc-dense" style="display: grid">
                    @foreach ($errors as $error)
                        <li class="fi-sc fi-inline fi-sc-has-gap fi-sc-dense">
                            <x-filament::badge color="warning">Satır {{ $error['row'] }}</x-filament::badge>
                            {{ $error['message'] }}
                        </li>
                    @endforeach
                </ul>
                @if ($errors->hasPages())
                    <x-filament::pagination :paginator="$errors" />
                @endif
            </div>
        @endif
    @else
        <x-filament::empty-state
            heading="Henüz aktarım başlatılmadı."
            heading-tag="h3"
            icon="heroicon-o-clock"
            icon-color="gray"
            :contained="false"
            compact
        />
    @endif
</div>
