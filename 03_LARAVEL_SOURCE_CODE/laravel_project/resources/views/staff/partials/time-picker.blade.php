<div class="staff-time-field" data-time-picker data-default-hour="{{ $defaultHour }}" data-default-minute="{{ $defaultMinute ?? '00' }}" data-default-period="{{ $defaultPeriod }}">
    <label for="{{ $id }}">{{ $label }}</label>
    <input id="{{ $id }}" class="staff-time-picker-display" type="text" name="{{ $name }}" value="{{ $value ?? '' }}" placeholder="Choose time" readonly aria-haspopup="dialog" aria-expanded="false" aria-controls="{{ $id }}Drawer" data-time-picker-display @if($required ?? false) required @endif>
    <div id="{{ $id }}Drawer" class="staff-time-picker-drawer" role="dialog" aria-label="Choose {{ strtolower($label) }}" hidden data-time-picker-drawer>
        <div class="staff-time-picker-columns">
            <label>Hour<select size="5" aria-label="{{ $label }} hour" data-time-part="hour">@foreach (range(1, 12) as $hour)<option value="{{ sprintf('%02d', $hour) }}">{{ $hour }}</option>@endforeach</select></label>
            <label>Minute<select size="5" aria-label="{{ $label }} minute" data-time-part="minute">@foreach (range(0, 59) as $minute)<option value="{{ sprintf('%02d', $minute) }}">{{ sprintf('%02d', $minute) }}</option>@endforeach</select></label>
            <label>AM/PM<select size="5" aria-label="{{ $label }} AM or PM" data-time-part="period"><option value="AM">AM</option><option value="PM">PM</option></select></label>
        </div>
        <div class="staff-time-picker-actions">
            <button class="secondary" type="button" data-time-picker-cancel>Cancel</button>
            <button class="primary" type="button" data-time-picker-set>Use time</button>
        </div>
    </div>
</div>
