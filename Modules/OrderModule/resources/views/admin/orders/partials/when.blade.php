{{-- A date and time of the admin list on one line (the year only when it is not this one). ['at' => Carbon] --}}
<span title="{{ Str::dateTime($at) }}">{{ __('ui.formats.date_time', [
    'date' => $at->isCurrentYear() ? Str::shortDate($at) : Str::date($at),
    'time' => $at->translatedFormat(__('ui.formats.time')),
]) }}</span>
