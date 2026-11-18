<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Biodata Pegawai</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; font-size: 13px; }
        h1 { color: #D30000; border-bottom: 2px solid #D30000; padding-bottom: 10px; }
        h2 { font-size: 14px; margin-top: 24px; border-bottom: 1px solid #333; padding-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #999; padding: 6px 8px; text-align: left; }
        th { background: #f2f2f2; }
        .row { margin: 4px 0; }
        .label { font-weight: bold; display: inline-block; width: 180px; }
        .ttd { margin-top: 32px; text-align: right; }
        .footer { margin-top: 40px; border-top: 1px solid #ccc; padding-top: 20px; font-size: 12px; color: #666; }
        .foto { width: 70px; float: right; }
        .foto img { width: 68px; height: 86px; object-fit: cover; border: 1px solid #ccc; }
        .foto .no-foto { width: 68px; height: 86px; background: #e5e5e5; display: flex; align-items: center; justify-content: center; color: #999; font-size: 10px; }
    </style>
</head>
<body>
    @if($fotoUrl ?? null)
    <div class="foto"><img src="{{ $fotoUrl }}" alt="Foto"></div>
    @else
    <div class="foto"><div class="no-foto">Tanpa Foto</div></div>
    @endif
    <h1>Biodata Pegawai</h1>

    <h2>A. DATA PRIBADI</h2>
    <div>
        <div class="row"><span class="label">Nama Lengkap</span> {{ trim(($employee->gelar_depan ? $employee->gelar_depan.' ' : '').$employee->nama_lengkap.($employee->gelar_belakang ? ', '.$employee->gelar_belakang : '')) }}</div>
        <div class="row"><span class="label">Nomor Induk Kepegawaian</span> {{ $employee->nik }}</div>
        <div class="row"><span class="label">Tempat, Tanggal Lahir</span> {{ $employee->tempat_lahir ?? '-' }}, {{ $employee->tanggal_lahir ?? '-' }}</div>
        <div class="row"><span class="label">Jenis Kelamin</span> {{ $employee->jenis_kelamin === 'L' ? 'Laki-laki' : ($employee->jenis_kelamin === 'P' ? 'Perempuan' : '-') }}</div>
        <div class="row"><span class="label">Agama</span> {{ $employee->agama ?? '-' }}</div>
        <div class="row"><span class="label">Status Pernikahan</span> {{ $employee->status_pernikahan ?? '-' }}</div>
        <div class="row"><span class="label">Alamat KTP</span> {{ $employee->alamat_ktp ?? $employee->alamat ?? '-' }}</div>
        <div class="row"><span class="label">Alamat Domisili</span> {{ $employee->alamat_domisili ?? '-' }}</div>
        <div class="row"><span class="label">Email</span> {{ $employee->email }}</div>
        <div class="row"><span class="label">Nomor HP</span> {{ $employee->nomor_hp ?? '-' }}</div>
    </div>

    @if(($detail ?? 'full') !== 'lite')
    <h2>B. DATA PENDIDIKAN (FORMAL)</h2>
    @php($byJenjang = $employee->educations->keyBy('jenjang'))
    <table>
        <tr><th>Jenjang</th><th>Perguruan Tinggi</th><th>Jurusan</th><th>Masuk</th><th>Lulus</th></tr>
        @foreach(['S1', 'S2', 'S3'] as $jenjang)
        <tr>
            <td>{{ $jenjang }}</td>
            <td>{{ $byJenjang->get($jenjang)?->nama_pt ?? '-' }}</td>
            <td>{{ $byJenjang->get($jenjang)?->jurusan ?? '-' }}</td>
            <td>{{ $byJenjang->get($jenjang)?->tahun_masuk ?? '-' }}</td>
            <td>{{ $byJenjang->get($jenjang)?->tahun_lulus ?? '-' }}</td>
        </tr>
        @endforeach
    </table>
    <div class="row"><span class="label">Sertifikasi</span> {{ $employee->functional?->sertifikasi ?? $employee->strukturalProfil?->sertifikasi ?? '-' }}</div>

    <h2>C. DATA KEPEGAWAIAN DAN JABATAN FUNGSIONAL</h2>
    <div>
        <div class="row"><span class="label">NIP</span> {{ $employee->nip ?? '-' }}</div>
        <div class="row"><span class="label">NIDN</span> {{ $employee->dosenProfil?->nidn ?? $employee->nidn ?? '-' }}</div>
        <div class="row"><span class="label">Status Kepegawaian</span> {{ $employee->strukturalProfil?->status_kepegawaian ?? $employee->functional?->status_kepegawaian_detail ?? $employee->status_kepegawaian ?? '-' }}</div>
        <div class="row"><span class="label">Pangkat / Golongan</span> {{ $employee->strukturalProfil?->pangkat ?? $employee->functional?->pangkat ?? '-' }} / {{ $employee->strukturalProfil?->golongan_ruang ?? $employee->functional?->golongan_ruang ?? '-' }}</div>
        <div class="row"><span class="label">TMT Pangkat</span> {{ $employee->strukturalProfil?->tmt_pangkat ?? $employee->functional?->tmt_pangkat ?? '-' }}</div>
        <div class="row"><span class="label">Unit Kerja</span> {{ $employee->strukturalProfil?->unit_kerja ?? $employee->functional?->unit_kerja ?? $employee->organizationalUnit?->name ?? '-' }}</div>
        <div class="row"><span class="label">Jabatan</span> {{ $employee->position?->name ?? '-' }}@if($employee->jabatan_utama) (Merangkap: {{ $employee->jabatan_utama }}) @endif</div>
        <div class="row"><span class="label">Tanggal Masuk</span> {{ $employee->tanggal_masuk_kerja ?? '-' }}</div>
        <div class="row"><span class="label">Lama Kerja</span> @if($employee->tanggal_masuk_kerja) @php($tahun = now()->diffInYears($employee->tanggal_masuk_kerja, true)) {{ $tahun >= 1 ? (int) floor($tahun) . ' tahun' : '< 1 tahun' }} @else - @endif</div>
    </div>

    <h2>C.1 RIWAYAT JABATAN</h2>
    @forelse($employee->positionHistories as $rh)
        <div class="row">{{ $rh->start_date?->format('Y') ?? '-' }}{{ $rh->end_date ? ' - ' . $rh->end_date->format('Y') : ' - sekarang' }} : {{ $rh->jabatan }}{{ $rh->unit_kerja ? ' (' . $rh->unit_kerja . ')' : '' }}{{ $rh->no_sk ? ' — SK: ' . $rh->no_sk : '' }}</div>
    @empty
        <div class="row">-</div>
    @endforelse

    @if($employee->dosenProfil)
    <h2>D. PROFIL AKADEMIK (DOSEN)</h2>
    <div>
        <div class="row"><span class="label">Jabatan Fungsional</span> {{ $employee->dosenProfil->jabatan_fungsional ?? '-' }}{{ $employee->dosenProfil->tmt_jabatan_fungsional ? ' (TMT ' . $employee->dosenProfil->tmt_jabatan_fungsional->format('d M Y') . ')' : '' }}</div>
        <div class="row"><span class="label">Bidang Keahlian</span> {{ $employee->dosenProfil->bidang_keahlian ?? '-' }}</div>
        <div class="row"><span class="label">Fakultas</span> {{ $employee->dosenProfil->fakultas?->name ?? '-' }}</div>
        <div class="row"><span class="label">Program Studi</span> {{ $employee->dosenProfil->programStudi?->name ?? '-' }}</div>
    </div>

    <h2>D.1 RIWAYAT SK DOSEN</h2>
    @forelse($employee->dosenProfil->skRecords as $sk)
        <div class="row">
            <strong>{{ $sk->jenis_sk === 'JABATAN_FUNGSIONAL' ? 'SK Jabatan Fungsional' : 'SK Angka Kredit (PAK)' }}</strong>
            — {{ $sk->nomor_sk ?? '-' }}
            @if($sk->tanggal_sk) (Terbit: {{ $sk->tanggal_sk->format('d-m-Y') }}) @endif
            @if($sk->tmt) (TMT: {{ $sk->tmt->format('d-m-Y') }}) @endif
            @if($sk->keterangan)<br><small>{{ $sk->keterangan }}</small>@endif
        </div>
    @empty
        <div class="row">-</div>
    @endforelse

    @if(($isPegawai ?? $isDosen ?? false))
    <h2>E. DATA MENGAJAR</h2>
    <table>
        <tr><th>Kode</th><th>Mata Kuliah</th><th>SKS</th><th>Semester</th><th>Program Studi</th><th>Kelas</th></tr>
        @forelse($employee->teachingAssignments as $ajar)
        <tr>
            <td>{{ $ajar->kode_matkul ?? '-' }}</td>
            <td>{{ $ajar->nama_matkul ?? '-' }}</td>
            <td>{{ $ajar->sks ?? '-' }}</td>
            <td>{{ $ajar->semester ?? '-' }}</td>
            <td>{{ $ajar->program_studi ?? '-' }}</td>
            <td>{{ $ajar->kelas ?? '-' }}</td>
        </tr>
        @empty
        <tr><td colspan="6">-</td></tr>
        @endforelse
    </table>
    @endif
    @endif
    @endif

    @if($employee->strukturalProfil)
    <h2>F. RIWAYAT SK JABATAN STRUKTURAL</h2>
    @forelse($employee->strukturalProfil->skRecords as $sk)
        <div class="row">
            <strong>SK Jabatan</strong>
            — No: {{ $sk->nomor_sk ?? '-' }}
            @if($sk->tanggal_sk) (Terbit: {{ $sk->tanggal_sk->format('d-m-Y') }}) @endif
            @if($sk->tmt) (TMT: {{ $sk->tmt->format('d-m-Y') }}) @endif
            @if($sk->jabatan)<br><small>Dari: {{ $sk->jabatan['dari'] ?? '-' }} → Ke: {{ $sk->jabatan['ke'] ?? '-' }}</small>@endif
            @if($sk->keterangan)<br><small>{{ $sk->keterangan }}</small>@endif
        </div>
    @empty
        <div class="row">-</div>
    @endforelse
    @endif

    <h2>RIWAYAT PENGEMBANGAN KOMPETENSI</h2>
    @forelse($employee->certifications as $cert)
        <div class="row">
            <strong>[{{ strtoupper($cert->category) }}]</strong>
            {{ $cert->name ?? '-' }}
            @if($cert->organizer) — {{ $cert->organizer }} @endif
            @if($cert->issued_at) (Terbit: {{ $cert->issued_at->format('d-m-Y') }}) @endif
            @if($cert->description)<br><small>{{ $cert->description }}</small>@endif
        </div>
    @empty
        <div class="row">Belum ada data.</div>
    @endforelse

    @if($isDosen)
    <h2>G. RIWAYAT PENELITIAN &amp; PENGABDIAN</h2>
    <p>{{ $employee->functional?->riwayat_penelitian_pengabdian ?? '-' }}</p>

    <h2>H. PERNYATAAN</h2>
    <p>Data ini saya buat dengan sebenarnya.</p>
    <div class="ttd">
        <p>{{ $employee->alamat_domisili ?? $employee->tempat_lahir ?? '-' }}, {{ now()->format('d-m-Y') }}</p>
        <br><br><br>
        <p><strong>{{ $employee->nama_lengkap }}</strong></p>
        <p>(NIP/NIDN. {{ $employee->nip ?? $employee->nidn ?? '-' }})</p>
    </div>
    @endif


    <div class="footer">Dicetak dari ASM HRIS pada {{ now()->format('d-m-Y H:i') }}</div>
</body>
</html>
