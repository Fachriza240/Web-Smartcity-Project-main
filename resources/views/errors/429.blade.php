<x-layout.error code="429" title="Terlalu banyak permintaan" message="Anda mengirim permintaan terlalu sering. Silakan tunggu beberapa menit lalu coba kembali." icon="bi-hourglass-split">
    <a href="{{ url()->previous() }}" class="err-btn err-btn--primary">
        <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali
    </a>
</x-layout.error>