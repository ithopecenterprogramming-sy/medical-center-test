<form method="POST" action="{{ $action }}" @isset($confirm) data-confirm="{{ $confirm }}" @endisset>
    @csrf
    <button class="btn sm {{ $class ?? '' }}">{{ $label }}</button>
</form>
