{{-- Kesan keputusan Pra JTICT / JTICT (dipaparkan dalam panel dan dialog pengesahan). --}}
@switch($choice)
    @case(\App\Enums\ApplicationDecision::Accepted)
        Permohonan akan dibawa ke peringkat Mesyuarat JTICT{{ $meeting ? ' (' . $meeting->label() . ')' : '' }} dan berstatus Dalam Proses JTICT.
        @break
    @case(\App\Enums\ApplicationDecision::AmendmentRequired)
        Permohonan akan dikembalikan kepada pemohon untuk dipinda dan dihantar semula (rekod permohonan yang sama), kemudian disemak semula melalui semakan kelengkapan.
        @break
    @case(\App\Enums\ApplicationDecision::Rejected)
        Permohonan akan ditutup dan tidak boleh dipinda atau dihantar semula. Rekod kekal dalam sejarah permohonan agensi.
        @break
    @case(\App\Enums\ApplicationDecision::Approved)
        Permohonan akan ditutup dengan keputusan Lulus. Pemantauan Projek boleh dimulakan selepas itu.
        @break
    @case(\App\Enums\ApplicationDecision::Review)
        Permohonan akan ditutup dengan keputusan Kaji Semula. Agensi boleh menyalin permohonan sekali sebagai Draf baharu untuk dihantar semula.
        @break
    @case(\App\Enums\ApplicationDecision::NotApproved)
        Permohonan akan ditutup dengan keputusan Tidak Lulus.
        @break
@endswitch
