{{-- A date of the admin list on two lines: the day (the year only when it is not this one) over the time. ['at' => Carbon] --}}
<span title="{{ Str::dateTime($at) }}">{{ $at->isCurrentYear() ? Str::shortDate($at) : Str::date($at) }}</span>
<div class="small text-muted">{{ $at->translatedFormat(__('messages.ui.formats.time')) }}</div>
