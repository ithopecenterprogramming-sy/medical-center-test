<div class="field">
    <label>الموعد</label>
    <div class="slots">
        @foreach ($slots as $time => $slot)
            <label><input type="radio" name="time" value="{{ $time }}" required @checked(old('time', $current ?? null) === $time)> {{ $time }} <span class="muted">{{ $slot['clinic'] }}</span></label>
        @endforeach
    </div>
</div>
