<form method="POST" action="{{ $action }}" data-confirm="هل أنت متأكد من الحذف؟">
    @csrf
    @method('DELETE')
    <button class="btn sm red">حذف</button>
</form>
