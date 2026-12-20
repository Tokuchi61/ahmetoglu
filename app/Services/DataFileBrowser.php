<?php

namespace App\Services;

use App\Models\ProductTransfer;
use Illuminate\Pagination\LengthAwarePaginator;

final class DataFileBrowser
{
    public function __construct(private readonly ProductTransferService $transfers) {}

    /** @return array<string, array{filename: string, format: string, downloadable: bool}> */
    public function records(string $tab): array
    {
        $files = $this->transfers->files($tab);
        $downloadable = $tab === 'export'
            ? ProductTransfer::query()->where('direction', 'export')->where('status', 'completed')
                ->whereIn('filename', array_keys($files))->pluck('filename')->flip()->all()
            : [];

        return array_map(fn (string $file): array => [
            'filename' => $file,
            'format' => strtoupper(pathinfo($file, PATHINFO_EXTENSION)),
            'downloadable' => isset($downloadable[$file]),
        ], $files);
    }

    /** @return array<string, mixed> */
    public function history(string $tab, ?int $selectedId, int $requestedPage): array
    {
        $query = ProductTransfer::query()->where('direction', $tab)->latest('id');
        $history = (clone $query)->limit(20)->get(['id', 'filename', 'created_at']);
        $selected = $selectedId ?? $history->first()?->id;
        $transfer = $selected ? $query->whereKey($selected)->first() : null;
        $errors = array_merge($transfer?->row_errors ?? [], $transfer?->media_errors ?? []);
        $pageCount = max(1, (int) ceil(count($errors) / 25));
        $page = max(1, min($requestedPage, $pageCount));

        return [
            'tab' => $tab,
            'history' => $history,
            'transfer' => $transfer,
            'errors' => new LengthAwarePaginator(array_slice($errors, ($page - 1) * 25, 25), count($errors), 25, $page, ['pageName' => 'transferErrors']),
            'canDownload' => $tab === 'export' && $transfer?->status === 'completed'
                && $this->transfers->privateFile('export', $transfer->filename) !== null,
        ];
    }
}
