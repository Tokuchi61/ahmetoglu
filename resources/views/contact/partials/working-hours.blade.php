<section aria-labelledby="hours-title" class="mt-6 border-t border-slate-200 pt-6">
    <h3 id="hours-title" class="flex items-center gap-2 text-base font-semibold"><x-ui.icon name="clock" class="size-5 text-electric" />Çalışma saatleri</h3>
    <dl class="mt-5 grid gap-3 text-sm">
        @foreach(\App\Settings\ContactSettings::weekdays() as $day => $label)
            @php($hours = $contact->working_hours[$day] ?? ['is_closed' => true, 'opening_time' => null, 'closing_time' => null])
            <div class="flex justify-between gap-4"><dt class="text-slate-600">{{ $label }}</dt><dd class="font-medium tabular-nums">{{ $hours['is_closed'] ? 'Kapalı' : (($hours['opening_time'] ?: '—').' – '.($hours['closing_time'] ?: '—')) }}</dd></div>
        @endforeach
    </dl>
</section>
