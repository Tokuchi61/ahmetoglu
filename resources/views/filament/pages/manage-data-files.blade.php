<x-filament-panels::page>
    <x-filament::tabs label="Veri işlemleri">
        @foreach ($tabs as $key => $label)
            <x-filament::tabs.item :active="$tab === $key" wire:click="$set('activeTab', '{{ $key }}')">
                {{ $label }}
            </x-filament::tabs.item>
        @endforeach
    </x-filament::tabs>

    @php
        [$form, $submit, $label] = match ($tab) {
            'import' => ['importForm', 'startImport', 'İçe aktarma başlat'],
            'export' => ['exportForm', 'startExport', 'Dışa aktarma başlat'],
            default => ['backupForm', 'createBackup', 'Yedek oluştur'],
        };
    @endphp

    <x-filament::section :heading="$label" wire:key="data-file-form-{{ $tab }}">
        <form wire:submit="{{ $submit }}" class="space-y-4">
            {{ $this->{$form} }}

            <x-filament::button type="submit" wire:target="{{ $submit }}">
                {{ $label }}
            </x-filament::button>
        </form>
    </x-filament::section>

    @if ($tab !== 'backup')
        <x-filament::section heading="Aktarım durumu">
            <div wire:key="transfer-{{ $tab }}" @if ($transfer?->isRunning()) wire:poll.2s.visible @endif class="space-y-4">
                @if ($transfer)
                    @if ($history->count() > 1)
                        <label class="block text-sm" for="product-transfer-history">Son 20 işlem</label>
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

                    <div class="space-y-2" aria-live="polite">
                        <p class="break-all text-sm">{{ $transfer->filename }}</p>
                        <p class="text-sm font-medium">{{ $transfer->statusLabel() }} · %{{ $transfer->progress() }}</p>
                        <progress aria-label="Aktarım ilerlemesi" class="w-full" max="100" value="{{ $transfer->progress() }}"></progress>
                        @if ($transfer->status === 'pending')
                            <p class="text-sm">İşlem, kuyruk işleyicisi tarafından alındığında başlayacak.</p>
                        @endif
                        @if ($transfer->total_rows > 0)
                            <p class="text-sm">{{ $transfer->processed_rows }} / {{ $transfer->total_rows }} satır işlendi</p>
                        @endif
                        @if ($transfer->failure_message)
                            <p class="text-sm text-danger-600 dark:text-danger-400">{{ $transfer->failure_message }}</p>
                        @endif
                    </div>

                    @if ($tab === 'export' && isset($downloadableFiles[$transfer->filename]))
                        <x-filament::button tag="a" :href="route('admin.data-files.export', $transfer->filename)" icon="heroicon-o-arrow-down-tray">
                            Dosyayı indir
                        </x-filament::button>
                        @if ($transfer->last_product_id)
                            <p class="text-sm">Son ürün kimliği {{ $transfer->last_product_id }}</p>
                        @endif
                    @endif

                    @if ($errorCount > 0)
                        <div class="space-y-2">
                            <h3 class="text-sm font-medium">Hatalı satırlar ({{ $errorCount }})</h3>
                            <ul class="space-y-1 text-sm">
                                @foreach ($errors as $error)
                                    <li><strong>Satır {{ $error['row'] }}</strong> · {{ $error['message'] }}</li>
                                @endforeach
                            </ul>
                            @if ($errorPageCount > 1)
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-filament::button size="sm" color="gray" wire:click="showErrorPage({{ $errorPage - 1 }})" :disabled="$errorPage === 1">
                                        Önceki
                                    </x-filament::button>
                                    <span class="text-sm">{{ $errorPage }} / {{ $errorPageCount }}</span>
                                    <x-filament::button size="sm" color="gray" wire:click="showErrorPage({{ $errorPage + 1 }})" :disabled="$errorPage === $errorPageCount">
                                        Sonraki
                                    </x-filament::button>
                                </div>
                            @endif
                        </div>
                    @endif
                @else
                    <p class="text-sm text-gray-500 dark:text-gray-400">Henüz aktarım başlatılmadı.</p>
                @endif
            </div>
        </x-filament::section>
    @endif

    @php
        $fileHeading = match ($tab) {
            'import' => 'İçe Aktarma Dosyaları',
            'export' => 'Dışa Aktarma Dosyaları',
            default => 'Yedekler',
        };
    @endphp

    <x-filament::section :heading="$fileHeading">
        @if ($tab === 'import')
            <p class="mb-3 text-sm">İlk satıra <code>product_code</code> ve <code>name</code> sütunlarını ekleyin. <code>image_paths</code> sütununa mevcut ürün görselinin yolunu yazın. Ek yolları yeni satırla veya <code>|</code> ile ayırın.</p>
        @endif

        @if ($files === [])
            <p class="text-sm text-gray-500 dark:text-gray-400">Bu klasörde henüz dosya yok.</p>
        @else
            <ul class="space-y-2 text-sm">
                @foreach ($files as $filename)
                    <li class="break-all">
                        @if (isset($downloadableFiles[$filename]))
                            <x-filament::link :href="route('admin.data-files.export', $filename)">{{ $filename }}</x-filament::link>
                        @else
                            {{ $filename }}
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-panels::page>
