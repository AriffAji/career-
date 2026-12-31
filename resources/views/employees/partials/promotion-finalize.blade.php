<div class="bg-white rounded-xl border border-slate-200 p-6 mb-6">
    <h3 class="font-semibold mb-2">SK kenaikan pangkat</h3>
    @if ($record->status->isOpen())
        <p class="text-sm text-slate-500 mb-3">Simpan dulu data SK di atas, lalu unggah filenya. Setelah selesai, rencana terkunci.</p>
        <form method="POST" enctype="multipart/form-data" class="flex flex-wrap gap-3"
            action="{{ route('employees.promotion.record.finalize', [$employee, $record]) }}"
            onsubmit="return confirm('Data SK dan checklist sudah benar? Selesaikan sekarang?')">
            @csrf
            <input type="file" name="file" accept=".pdf,.docx,.jpg,.jpeg,.png" class="text-sm">
            <button class="bg-slate-800 text-white rounded-lg px-4 py-2 text-sm">Unggah SK dan selesaikan</button>
        </form>
    @elseif ($record->sk_document_id)
        <a class="text-sm underline" href="{{ route('employees.documents.download', [$employee, $record->sk_document_id]) }}">Unduh SK</a>
    @else
        <p class="text-sm text-slate-500">Tidak ada SK.</p>
    @endif
</div>
