import { useEffect, useState } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { z } from 'zod';
import { api } from '@/services/api';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { toast } from '@/components/ui/use-toast';
import PhotoUploadField from '@/components/photo-upload-field';

interface Position { id: number; name: string; code?: string | null }
interface Employee {
    id: number; nik?: string | null; nama_lengkap?: string | null; nip?: string | null;
    nidn?: string | null; tempat_lahir?: string | null; tanggal_lahir?: string | null;
    jenis_kelamin?: string | null; agama?: string | null; status_pernikahan?: string | null;
    jabatan_utama?: string | null; position?: Position | null;
    alamat_ktp?: string | null; alamat_domisili?: string | null; nomor_hp?: string | null;
    tanggal_masuk_kerja?: string | null;
}
interface Role { name: string; code?: string }
interface ProfileData {
    nik: string; name: string; email: string; roles?: Role[];
    has_dosen_profil?: boolean; has_structural_profil?: boolean; employee?: Employee | null;
}
interface EducationRow { nama_pt?: string | null; jurusan?: string | null; tahun_masuk?: number | null; tahun_lulus?: number | null }
interface EducationData { S1?: EducationRow | null; S2?: EducationRow | null; S3?: EducationRow | null }
interface Fakultas { id: number; name: string }
interface ProgramStudi { id: number; name: string }
interface DosenProfil {
    id: number; nidn?: string | null; nidk?: string | null; fakultas?: Fakultas | null; program_studi?: ProgramStudi | null;
    jabatan_fungsional?: string | null; tmt_jabatan_fungsional?: string | null;
    bidang_keahlian?: string | null; unit_kerja?: string | null;
}
interface StrukturalProfil {
    id: number; status_kepegawaian?: string | null; pangkat?: string | null;
    golongan_ruang?: string | null; tmt_pangkat?: string | null; sertifikasi?: string | null;
}
interface CertificationItem {
    id: number; category: 'SERTIFIKAT' | 'PELATIHAN' | 'SEMINAR' | 'NONFORMAL';
    name?: string | null; organizer?: string | null; certificate_number?: string | null;
    issued_at?: string | null; valid_until?: string | null; duration?: string | null;
    description?: string | null; document?: { file_name?: string | null } | null;
}
interface SkDosenItem {
    id: number; jenis_sk: 'JABATAN_FUNGSIONAL' | 'ANGKA_KREDIT_PAK';
    nomor_sk?: string | null; tanggal_sk?: string | null; tmt?: string | null;
    pejabat_penetap?: string | null; keterangan?: string | null;
}
interface SkStrukturalItem {
    id: number; nomor_sk?: string | null; tanggal_sk?: string | null; tmt?: string | null;
    jabatan?: { dari?: string; ke?: string } | null; pejabat_penetap?: string | null; keterangan?: string | null;
}
interface TeachingAssignment {
    id: number; kode_matkul?: string | null; nama_matkul?: string | null;
    sks?: number | null; semester?: string | null; program_studi?: string | null; kelas?: string | null;
}

const BLOCKED_CATEGORIES: CertificationItem['category'][] = ['PELATIHAN', 'SEMINAR'];
const PANGKAT_BY_ROLE: Record<string, string> = {
    DIREKTUR: 'Pembina', PD_I: 'Penata Tk.I', PD_II: 'Penata Tk.I', PD_III: 'Penata Tk.I',
    KABAG: 'Penata', HRD: 'Penata Muda Tk.I', DOSEN: 'Penata Muda', PEGAWAI: 'Pengatur',
};
const PANGKAT_ROLE_PRIORITY = ['DIREKTUR','PD_I','PD_II','PD_III','KABAG','HRD','DOSEN','PEGAWAI'];
function pangkatDariRole(roles?: Role[] | null): string {
    const codes = (roles ?? []).map(r => (r.code ?? r.name ?? '').toUpperCase());
    for (const code of PANGKAT_ROLE_PRIORITY) { if (codes.includes(code)) return PANGKAT_BY_ROLE[code] ?? ''; }
    return '';
}
const SK_JENIS_LABELS: Record<SkDosenItem['jenis_sk'], string> = { JABATAN_FUNGSIONAL: 'SK Jabatan Fungsional', ANGKA_KREDIT_PAK: 'SK Angka Kredit (PAK)' };
const CERT_CATEGORY_LABELS: Record<CertificationItem['category'], string> = { SERTIFIKAT: 'Sertifikat', PELATIHAN: 'Pelatihan', SEMINAR: 'Seminar', NONFORMAL: 'Non-Formal' };
function hitungMasaKerja(tanggalMasuk?: string | null): string {
    if (!tanggalMasuk) return '-';
    const start = new Date(tanggalMasuk); const now = new Date();
    let years = now.getFullYear() - start.getFullYear(); let months = now.getMonth() - start.getMonth();
    if (months < 0) { years--; months += 12; }
    return `${years} tahun ${months} bulan`;
}
const toYear = (v?: string) => (v && v.trim() !== '' ? Number(v) : null);
const toStr = (v?: string | number | null) => (v === null || v === undefined ? '' : String(v));

const identitasSchema = z.object({
    nama_lengkap: z.string().max(150).optional(),
    nip: z.string().regex(/^[0-9]{9}$/, 'NIP harus tepat 9 digit angka.').or(z.literal('')).optional(),
    tempat_lahir: z.string().max(100).optional(), tanggal_lahir: z.string().optional(),
    jenis_kelamin: z.string().optional(), agama: z.string().max(30).optional(),
    status_pernikahan: z.string().optional(),
});
type IdentitasForm = z.infer<typeof identitasSchema>;
const kontakSchema = z.object({ alamat_ktp: z.string().optional(), alamat_domisili: z.string().optional(), nomor_hp: z.string().optional() });
type KontakForm = z.infer<typeof kontakSchema>;
const jenjangSchema = z.object({ nama_pt: z.string().optional(), jurusan: z.string().optional(), tahun_masuk: z.string().optional(), tahun_lulus: z.string().optional() });
const pendidikanSchema = z.object({ S1: jenjangSchema, S2: jenjangSchema, S3: jenjangSchema });
type PendidikanForm = z.infer<typeof pendidikanSchema>;
const dosenSchema = z.object({
    nidn: z.string().regex(/^[0-9]{10}$/, 'NIDN harus tepat 10 digit angka.').or(z.literal('')).optional(),
    nidk: z.string().max(20).optional(),
    fakultas_id: z.string().optional(), program_studi_id: z.string().optional(),
    jabatan_fungsional: z.string().optional(), tmt_jabatan_fungsional: z.string().optional(),
    bidang_keahlian: z.string().optional(), unit_kerja: z.string().optional(),
});
type DosenForm = z.infer<typeof dosenSchema>;
const strukturalSchema = z.object({ status_kepegawaian: z.string().optional(), golongan_ruang: z.string().optional(), tmt_pangkat: z.string().optional(), sertifikasi: z.string().optional() });
type StrukturalForm = z.infer<typeof strukturalSchema>;

function Row({ label, value }: { label: string; value?: string | number | null }) {
    return (<div><p className="text-sm text-muted-foreground">{label}</p><p className="font-medium">{value ?? '-'}</p></div>);
}

export default function ProfilePage() {
    const queryClient = useQueryClient();
    const [editing, setEditing] = useState(false);
    const [jabatanUtama, setJabatanUtama] = useState<string | null>(null);
    const [certCategory, setCertCategory] = useState<'SERTIFIKAT' | 'PELATIHAN' | 'SEMINAR' | 'NONFORMAL'>('SERTIFIKAT');
    const [skJenis, setSkJenis] = useState<SkDosenItem['jenis_sk']>('JABATAN_FUNGSIONAL');

    const { data: profile, isLoading } = useQuery({
        queryKey: ['profile'],
        queryFn: async () => { const res = await api.get('/profile'); return res.data.data as ProfileData; },
    });
    const { data: education } = useQuery({ queryKey: ['profile-education'], queryFn: async () => { const res = await api.get('/profile/education'); return res.data.data as EducationData; } });
    const { data: dosenProfil } = useQuery({ queryKey: ['profile-dosen'], queryFn: async () => { const res = await api.get('/profile/dosen'); return res.data.data as DosenProfil | null; }, enabled: Boolean(profile?.has_dosen_profil) });
    const { data: strukturalProfil } = useQuery({ queryKey: ['profile-struktural'], queryFn: async () => { const res = await api.get('/profile/struktural'); return res.data.data as StrukturalProfil | null; }, enabled: Boolean(profile?.has_structural_profil) });
    const { data: certifications } = useQuery({ queryKey: ['profile-certifications'], queryFn: async () => { const res = await api.get('/profile/certifications'); return res.data.data as CertificationItem[]; } });
    const { data: skDosen } = useQuery({ queryKey: ['profile-dosen-sk'], queryFn: async () => { const res = await api.get('/profile/dosen/sk'); return res.data.data as SkDosenItem[]; }, enabled: Boolean(profile?.has_dosen_profil) });
    const { data: skStruktural } = useQuery({ queryKey: ['profile-struktural-sk'], queryFn: async () => { const res = await api.get('/profile/struktural/sk'); return res.data.data as SkStrukturalItem[]; }, enabled: Boolean(profile?.has_structural_profil) });
    const { data: assignments } = useQuery({ queryKey: ['profile-teaching-assignments'], queryFn: async () => { const res = await api.get('/profile/teaching-assignments'); return res.data.data as TeachingAssignment[]; }, enabled: Boolean(profile?.has_dosen_profil) });

    const employee = profile?.employee ?? null;
    const isDosen = Boolean(profile?.has_dosen_profil);
    const isStruktural = Boolean(profile?.has_structural_profil);

    useEffect(() => { setJabatanUtama(employee?.jabatan_utama ?? null); }, [employee?.jabatan_utama]);

    const identitasForm = useForm<IdentitasForm>({ resolver: zodResolver(identitasSchema) });
    const kontakForm = useForm<KontakForm>({ resolver: zodResolver(kontakSchema) });
    const pendidikanForm = useForm<PendidikanForm>({ resolver: zodResolver(pendidikanSchema) });
    const dosenForm = useForm<DosenForm>({ resolver: zodResolver(dosenSchema) });
    const strukturalForm = useForm<StrukturalForm>({ resolver: zodResolver(strukturalSchema) });

    useEffect(() => { if (employee) { kontakForm.reset({ alamat_ktp: employee.alamat_ktp ?? '', alamat_domisili: employee.alamat_domisili ?? '', nomor_hp: employee.nomor_hp ?? '' }); } }, [employee, kontakForm]);
    useEffect(() => { if (employee) { identitasForm.reset({ nama_lengkap: employee.nama_lengkap ?? '', nip: employee.nip ?? '', tempat_lahir: employee.tempat_lahir ?? '', tanggal_lahir: employee.tanggal_lahir ? String(employee.tanggal_lahir).slice(0, 10) : '', jenis_kelamin: employee.jenis_kelamin ?? '', agama: employee.agama ?? '', status_pernikahan: employee.status_pernikahan ?? '' }); } }, [employee, identitasForm]);
    useEffect(() => { if (education) { pendidikanForm.reset({ S1: { nama_pt: education.S1?.nama_pt ?? '', jurusan: education.S1?.jurusan ?? '', tahun_masuk: toStr(education.S1?.tahun_masuk), tahun_lulus: toStr(education.S1?.tahun_lulus) }, S2: { nama_pt: education.S2?.nama_pt ?? '', jurusan: education.S2?.jurusan ?? '', tahun_masuk: toStr(education.S2?.tahun_masuk), tahun_lulus: toStr(education.S2?.tahun_lulus) }, S3: { nama_pt: education.S3?.nama_pt ?? '', jurusan: education.S3?.jurusan ?? '', tahun_masuk: toStr(education.S3?.tahun_masuk), tahun_lulus: toStr(education.S3?.tahun_lulus) } }); } }, [education, pendidikanForm]);
    useEffect(() => { if (dosenProfil) { dosenForm.reset({ nidn: dosenProfil.nidn ?? '', nidk: dosenProfil.nidk ?? '', fakultas_id: dosenProfil.fakultas?.id ? String(dosenProfil.fakultas.id) : '', program_studi_id: dosenProfil.program_studi?.id ? String(dosenProfil.program_studi.id) : '', jabatan_fungsional: dosenProfil.jabatan_fungsional ?? '', tmt_jabatan_fungsional: dosenProfil.tmt_jabatan_fungsional ? String(dosenProfil.tmt_jabatan_fungsional).slice(0, 10) : '', bidang_keahlian: dosenProfil.bidang_keahlian ?? '', unit_kerja: dosenProfil.unit_kerja ?? '' }); } }, [dosenProfil, dosenForm]);
    useEffect(() => { if (strukturalProfil) { strukturalForm.reset({ status_kepegawaian: strukturalProfil.status_kepegawaian ?? '', golongan_ruang: strukturalProfil.golongan_ruang ?? '', tmt_pangkat: strukturalProfil.tmt_pangkat ? String(strukturalProfil.tmt_pangkat).slice(0, 10) : '', sertifikasi: strukturalProfil.sertifikasi ?? '' }); } }, [strukturalProfil, strukturalForm]);

    const exitEdit = () => setEditing(false);

    const onIdentitas = async (data: IdentitasForm) => {
        try { await api.put('/profile', { ...data, jabatan_utama: jabatanUtama === null ? undefined : jabatanUtama }); toast({ title: 'Berhasil', description: 'Data identitas diperbarui.' }); queryClient.invalidateQueries({ queryKey: ['profile'] }); exitEdit(); }
        catch { toast({ title: 'Gagal', description: 'Terjadi kesalahan.', variant: 'destructive' }); }
    };
    const onKontak = async (data: KontakForm) => {
        try { await api.put('/profile', data); toast({ title: 'Berhasil', description: 'Data kontak diperbarui.' }); queryClient.invalidateQueries({ queryKey: ['profile'] }); exitEdit(); }
        catch { toast({ title: 'Gagal', description: 'Terjadi kesalahan.', variant: 'destructive' }); }
    };
    const onPendidikan = async (data: PendidikanForm) => {
        try { await api.put('/profile/education', { pendidikan: (['S1', 'S2', 'S3'] as const).map(j => ({ jenjang: j, nama_pt: data[j].nama_pt || null, jurusan: data[j].jurusan || null, tahun_masuk: toYear(data[j].tahun_masuk), tahun_lulus: toYear(data[j].tahun_lulus) })) }); toast({ title: 'Berhasil', description: 'Data pendidikan diperbarui.' }); queryClient.invalidateQueries({ queryKey: ['profile-education'] }); exitEdit(); }
        catch { toast({ title: 'Gagal', description: 'Terjadi kesalahan.', variant: 'destructive' }); }
    };
    const onDosen = async (data: DosenForm) => {
        try { await api.put('/profile/dosen', { ...data, fakultas_id: data.fakultas_id && data.fakultas_id !== '' ? Number(data.fakultas_id) : null, program_studi_id: data.program_studi_id && data.program_studi_id !== '' ? Number(data.program_studi_id) : null }); toast({ title: 'Berhasil', description: 'Profil dosen diperbarui.' }); queryClient.invalidateQueries({ queryKey: ['profile-dosen'] }); exitEdit(); }
        catch { toast({ title: 'Gagal', description: 'Terjadi kesalahan.', variant: 'destructive' }); }
    };
    const onStruktural = async (data: StrukturalForm) => {
        try { await api.put('/profile/struktural', data); toast({ title: 'Berhasil', description: 'Profil struktural diperbarui.' }); queryClient.invalidateQueries({ queryKey: ['profile-struktural'] }); exitEdit(); }
        catch { toast({ title: 'Gagal', description: 'Terjadi kesalahan.', variant: 'destructive' }); }
    };

    if (isLoading) return <div className="p-6">Memuat profil...</div>;
    if (!profile) return <div className="p-6 text-destructive">Gagal memuat data.</div>;

    // Dua tab tetap: Profil Dosen + Profil Struktural, muncul untuk semua role.
    // Data diri, pendidikan, dan sertifikat selalu ada di kedua tab.
    // Tab Dosen: NIDN, NIDK, jabatan fungsional, fakultas, prodi, SK dosen, matkul.
    // Tab Struktural: status kepegawaian, pangkat, golongan ruang, SK jabatan.
    const tabs = ['dosen', 'struktural'];

    return (
        <div className="max-w-4xl mx-auto space-y-6">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-2xl font-bold">Profil Saya</h1>
                <div className="flex flex-wrap gap-2">
                    <a href="/profile/password"><Button variant="outline">Ganti Kata Sandi</Button></a>
                    {editing ? <Button variant="outline" onClick={exitEdit}>Batal Ubah</Button> : <Button onClick={() => setEditing(true)}>Ubah Profil</Button>}
                </div>
            </div>
            {!editing && <p className="text-sm text-muted-foreground">Mode Lihat - klik Ubah Profil untuk mengedit semua bagian.</p>}

            <Tabs defaultValue={tabs[0]}>
                <TabsList className="flex-wrap">
                    {tabs.map(t => (
                        <TabsTrigger key={t} value={t}>
                            {t === 'dosen' ? 'Profil Dosen' : 'Profil Struktural'}
                        </TabsTrigger>
                    ))}
                </TabsList>

                {/* Data Diri */}
                <TabsContent value="pribadi" className="space-y-6">
                    <Card><CardHeader><CardTitle>Informasi Akun</CardTitle></CardHeader>
                        <CardContent className="space-y-3">
                            <div className="flex items-center gap-5">
                                <div className="w-20 h-20 rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center text-white text-2xl font-bold shrink-0">{(profile.name || '?').slice(0, 2).toUpperCase()}</div>
                                <div className="flex-1">
                                    <p className="text-lg font-bold">{profile.name}</p>
                                    <p className="text-sm text-muted-foreground">NIK: {profile.nik} · Email: {profile.email}</p>
                                    <p className="text-sm text-muted-foreground">Role: {(profile.roles ?? []).map(r => r.name).join(', ') || '-'}</p>
                                </div>
                                <div className="text-right"><p className="text-sm text-muted-foreground">Masa Kerja</p><p className="text-2xl font-bold text-blue-700">{hitungMasaKerja(employee?.tanggal_masuk_kerja)}</p></div>
                            </div>
                            {employee?.position && <p className="text-sm"><span className="font-medium">Jabatan:</span> {employee.position.name}</p>}
                            {editing && (
                                <div className="pt-2">
                                    <Label>Jabatan Utama (untuk merangkap)</Label>
                                    <Input value={jabatanUtama ?? ''} onChange={e => setJabatanUtama(e.target.value)} placeholder="mis. DOSEN, KABAG, DIREKTUR" />
                                    <p className="text-xs text-muted-foreground mt-1">Kosongkan jika tidak merangkap.</p>
                                </div>
                            )}
                        </CardContent>
                    </Card>
                    <Card><CardHeader><CardTitle>Data Identitas</CardTitle></CardHeader>
                        <CardContent>
                            {editing ? (
                                <form onSubmit={identitasForm.handleSubmit(onIdentitas)} className="space-y-4">
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div><Label>Nama Lengkap</Label><Input {...identitasForm.register('nama_lengkap')} /></div>
                                        <div><Label>NIP</Label><Input {...identitasForm.register('nip')} /><p className="text-xs text-destructive mt-1">{identitasForm.formState.errors.nip?.message}</p></div>
                                        <div><Label>Tempat Lahir</Label><Input {...identitasForm.register('tempat_lahir')} /></div>
                                        <div><Label>Tanggal Lahir</Label><Input type="date" {...identitasForm.register('tanggal_lahir')} /></div>
                                        <div><Label>Jenis Kelamin</Label><Select value={identitasForm.watch('jenis_kelamin') ?? ''} onValueChange={v => identitasForm.setValue('jenis_kelamin', v)}><SelectTrigger><SelectValue placeholder="Pilih" /></SelectTrigger><SelectContent><SelectItem value="L">Laki-laki</SelectItem><SelectItem value="P">Perempuan</SelectItem></SelectContent></Select></div>
                                        <div><Label>Agama</Label><Input {...identitasForm.register('agama')} /></div>
                                        <div><Label>Status Pernikahan</Label><Select value={identitasForm.watch('status_pernikahan') ?? ''} onValueChange={v => identitasForm.setValue('status_pernikahan', v)}><SelectTrigger><SelectValue placeholder="Pilih" /></SelectTrigger><SelectContent><SelectItem value="Kawin">Kawin</SelectItem><SelectItem value="Belum Kawin">Belum Kawin</SelectItem><SelectItem value="Cerai">Cerai</SelectItem></SelectContent></Select></div>
                                    </div>
                                    <Button type="submit">Simpan</Button>
                                </form>
                            ) : (
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Row label="Nama Lengkap" value={employee?.nama_lengkap} />
                                    <Row label="NIP" value={employee?.nip} />
                                    {isDosen && <Row label="NIDN" value={employee?.nidn} />}
                                    <Row label="Tempat, Tgl Lahir" value={employee?.tempat_lahir ? `${employee.tempat_lahir}, ${employee.tanggal_lahir ? String(employee.tanggal_lahir).slice(0, 10) : '-'}` : null} />
                                    <Row label="Jenis Kelamin" value={employee?.jenis_kelamin === 'L' ? 'Laki-laki' : employee?.jenis_kelamin === 'P' ? 'Perempuan' : employee?.jenis_kelamin} />
                                    <Row label="Agama" value={employee?.agama} />
                                    <Row label="Status Pernikahan" value={employee?.status_pernikahan} />
                                </div>
                            )}
                        </CardContent>
                    </Card>
                    <Card><CardHeader><CardTitle>Data Kontak</CardTitle></CardHeader>
                        <CardContent>
                            {editing && <div className="mb-4"><p className="mb-2 text-sm font-medium">Foto</p><PhotoUploadField employeeId={employee!.id} /></div>}
                            {editing ? (
                                <form onSubmit={kontakForm.handleSubmit(onKontak)} className="space-y-4">
                                    <div><Label>Alamat KTP</Label><Textarea {...kontakForm.register('alamat_ktp')} /></div>
                                    <div><Label>Alamat Domisili</Label><Textarea {...kontakForm.register('alamat_domisili')} /></div>
                                    <div><Label>Nomor HP</Label><Input {...kontakForm.register('nomor_hp')} /></div>
                                    <Button type="submit">Simpan</Button>
                                </form>
                            ) : (
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Row label="Alamat KTP" value={employee?.alamat_ktp} />
                                    <Row label="Alamat Domisili" value={employee?.alamat_domisili} />
                                    <Row label="Nomor HP" value={employee?.nomor_hp} />
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </TabsContent>

                {/* Profil Dosen — selalu tampil */}
                <TabsContent value="dosen" className="space-y-6">
                    {!dosenProfil && !editing && (
                        <Card>
                            <CardContent className="py-8 text-center space-y-2">
                                <p className="text-3xl">★</p>
                                <p className="font-semibold">Profil Dosen Belum Diisi</p>
                                <p className="text-sm text-muted-foreground">Klik "Ubah Profil" lalu tab Dosen untuk mengisi NIDN, jabatan fungsional, dan riwayat SK.</p>
                            </CardContent>
                        </Card>
                    )}
                    {dosenProfil && (<>
                    <Card><CardHeader><CardTitle><span className="inline-block px-2 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-700 mr-2">Fungsional</span>Profil Dosen</CardTitle></CardHeader>
                        <CardContent>
                            {editing ? (
                                <form onSubmit={dosenForm.handleSubmit(onDosen)} className="space-y-4">
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div><Label>NIDN</Label><Input {...dosenForm.register('nidn')} /></div>
                                        <div><Label>NIDK</Label><Input {...dosenForm.register('nidk')} placeholder="Opsional" /></div>
                                        <div><Label>Jabatan Fungsional</Label><Select value={dosenForm.watch('jabatan_fungsional') ?? ''} onValueChange={v => dosenForm.setValue('jabatan_fungsional', v)}><SelectTrigger><SelectValue placeholder="Pilih" /></SelectTrigger><SelectContent><SelectItem value="Asisten Ahli">Asisten Ahli</SelectItem><SelectItem value="Lektor">Lektor</SelectItem><SelectItem value="Lektor Kepala">Lektor Kepala</SelectItem><SelectItem value="Guru Besar">Guru Besar</SelectItem></SelectContent></Select></div>
                                        <div><Label>TMT Jabatan Fungsional</Label><Input type="date" {...dosenForm.register('tmt_jabatan_fungsional')} /></div>
                                        <div><Label>Bidang Keahlian</Label><Input {...dosenForm.register('bidang_keahlian')} /></div>
                                        <div><Label>Fakultas</Label><Select value={dosenForm.watch('fakultas_id') ?? ''} onValueChange={v => dosenForm.setValue('fakultas_id', v)}><SelectTrigger><SelectValue placeholder="Pilih" /></SelectTrigger><SelectContent><SelectItem value="">Tanpa fakultas</SelectItem><SelectItem value="1">Fakultas Ilmu Administrasi</SelectItem></SelectContent></Select></div>
                                        <div><Label>Program Studi ID</Label><Input {...dosenForm.register('program_studi_id')} /></div>
                                        <div className="col-span-2"><Label>Unit Kerja</Label><Input {...dosenForm.register('unit_kerja')} /></div>
                                    </div>
                                    <Button type="submit">Simpan</Button>
                                </form>
                            ) : (
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Row label="NIDN" value={dosenProfil.nidn} />
                                    <Row label="NIDK" value={dosenProfil.nidk} />
                                    <Row label="Jabatan Fungsional" value={dosenProfil.jabatan_fungsional} />
                                    <Row label="TMT Jabatan Fungsional" value={dosenProfil.tmt_jabatan_fungsional} />
                                    <Row label="Bidang Keahlian" value={dosenProfil.bidang_keahlian} />
                                    <Row label="Fakultas" value={dosenProfil.fakultas?.name} />
                                    <Row label="Program Studi" value={dosenProfil.program_studi?.name} />
                                    <Row label="Unit Kerja" value={dosenProfil.unit_kerja} />
                                </div>
                            )}
                        </CardContent>
                    </Card>
                    <Card><CardHeader><CardTitle>Riwayat SK Dosen</CardTitle></CardHeader>
                        <CardContent className="space-y-3">
                            {(!skDosen || skDosen.length === 0) ? <p className="text-sm text-muted-foreground">Belum ada riwayat SK.</p> :
                                skDosen.map(s => (
                                    <div key={s.id} className="rounded-md border p-3 text-sm flex justify-between items-start">
                                        <div>
                                            <span className="badge-dosen px-2 py-0.5 rounded text-xs font-semibold">{SK_JENIS_LABELS[s.jenis_sk]}</span>
                                            <p className="font-medium mt-1">{SK_JENIS_LABELS[s.jenis_sk]}</p>
                                            <p className="text-muted-foreground text-xs mt-1">
                                                {s.nomor_sk ? `No: ${s.nomor_sk}` : ''}{s.tanggal_sk ? ` - Tanggal: ${String(s.tanggal_sk).slice(0, 10)}` : ''}{s.tmt ? ` - TMT: ${String(s.tmt).slice(0, 10)}` : ''}
                                            </p>
                                            {s.keterangan && <p className="text-xs mt-1">{s.keterangan}</p>}
                                        </div>
                                        {editing && <Button variant="ghost" size="sm" className="shrink-0 text-red-500" onClick={() => { api.delete(`/profile/dosen/sk/${s.id}`).then(() => { toast({ title: 'Terhapus' }); queryClient.invalidateQueries({ queryKey: ['profile-dosen-sk'] }); }); }}>Hapus</Button>}
                                    </div>
                                ))}
                            {editing && (
                                <form onSubmit={async (e) => {
                                    e.preventDefault(); const fd = new FormData(e.currentTarget);
                                    try {
                                        await api.post('/profile/dosen/sk', { jenis_sk: skJenis, nomor_sk: fd.get('nomor_sk') || null, tanggal_sk: fd.get('tanggal_sk') || null, tmt: fd.get('tmt') || null, pejabat_penetap: fd.get('pejabat_penetap') || null, keterangan: fd.get('keterangan') || null });
                                        toast({ title: 'Berhasil', description: 'Riwayat SK ditambahkan.' }); e.target.reset(); queryClient.invalidateQueries({ queryKey: ['profile-dosen-sk'] });
                                    } catch { toast({ title: 'Gagal', description: 'Terjadi kesalahan.', variant: 'destructive' }); }
                                }} className="space-y-4 rounded-md border p-4">
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div><Label>Jenis SK</Label><Select value={skJenis} onValueChange={v => setSkJenis(v as SkDosenItem['jenis_sk'])}><SelectTrigger><SelectValue /></SelectTrigger><SelectContent><SelectItem value="JABATAN_FUNGSIONAL">SK Fungsional</SelectItem><SelectItem value="ANGKA_KREDIT_PAK">SK PAK</SelectItem></SelectContent></Select></div>
                                        <div><Label>Nomor SK</Label><Input name="nomor_sk" /></div>
                                        <div><Label>Tanggal SK</Label><Input name="tanggal_sk" type="date" /></div>
                                        <div><Label>TMT</Label><Input name="tmt" type="date" /></div>
                                        <div className="col-span-2"><Label>Keterangan</Label><Input name="keterangan" /></div>
                                    </div>
                                    <Button type="submit">Tambah SK</Button>
                                </form>
                            )}
                        </CardContent>
                    </Card>
                    </>)}
                </TabsContent>

                {/* Profil Struktural — selalu tampil */}
                <TabsContent value="struktural" className="space-y-6">
                    {!strukturalProfil && !editing && (
                        <Card>
                            <CardContent className="py-8 text-center space-y-2">
                                <p className="text-3xl">▲</p>
                                <p className="font-semibold">Profil Struktural Belum Diisi</p>
                                <p className="text-sm text-muted-foreground">Klik "Ubah Profil" lalu tab Struktural untuk mengisi data jabatan.</p>
                            </CardContent>
                        </Card>
                    )}
                    {strukturalProfil && (<>
                    <Card><CardHeader><CardTitle><span className="inline-block px-2 py-0.5 rounded-full text-xs font-semibold bg-pink-100 text-pink-700 mr-2">Struktural</span>Profil Struktural</CardTitle></CardHeader>
                        <CardContent>
                            {editing ? (
                                <form onSubmit={strukturalForm.handleSubmit(onStruktural)} className="space-y-4">
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div><Label>Status Kepegawaian</Label><Select value={strukturalForm.watch('status_kepegawaian') ?? ''} onValueChange={v => strukturalForm.setValue('status_kepegawaian', v)}><SelectTrigger><SelectValue placeholder="Pilih" /></SelectTrigger><SelectContent><SelectItem value="Tetap">Tetap</SelectItem><SelectItem value="Tidak Tetap">Tidak Tetap</SelectItem></SelectContent></Select></div>
                                        <div><Label>Pangkat (otomatis)</Label><Input value={pangkatDariRole(profile?.roles)} readOnly disabled className="bg-muted text-muted-foreground" /></div>
                                        <div><Label>Golongan Ruang</Label><Input {...strukturalForm.register('golongan_ruang')} /></div>
                                        <div><Label>TMT Pangkat</Label><Input type="date" {...strukturalForm.register('tmt_pangkat')} /></div>
                                        <div className="col-span-2"><Label>Sertifikasi</Label><Input {...strukturalForm.register('sertifikasi')} /></div>
                                    </div>
                                    <Button type="submit">Simpan</Button>
                                </form>
                            ) : strukturalProfil ? (
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Row label="Status Kepegawaian" value={strukturalProfil.status_kepegawaian} />
                                    <Row label="Pangkat" value={pangkatDariRole(profile?.roles)} />
                                    <Row label="Golongan Ruang" value={strukturalProfil.golongan_ruang} />
                                    <Row label="TMT Pangkat" value={strukturalProfil.tmt_pangkat} />
                                    <Row label="Sertifikasi" value={strukturalProfil.sertifikasi} />
                                </div>
                            ) : <p className="text-sm text-muted-foreground">Belum ada profil struktural.</p>}
                        </CardContent>
                    </Card>
                    <Card><CardHeader><CardTitle>Riwayat SK Jabatan</CardTitle></CardHeader>
                        <CardContent className="space-y-3">
                            {(!skStruktural || skStruktural.length === 0) ? <p className="text-sm text-muted-foreground">Belum ada riwayat SK.</p> :
                                skStruktural.map(s => (
                                    <div key={s.id} className="rounded-md border p-3 text-sm flex justify-between items-start">
                                        <div>
                                            <span className="badge-struktural px-2 py-0.5 rounded text-xs font-semibold">SK Jabatan</span>
                                            <p className="font-medium mt-1">SK Jabatan</p>
                                            <p className="text-muted-foreground text-xs mt-1">
                                                {s.nomor_sk ? `No: ${s.nomor_sk}` : ''}{s.tanggal_sk ? ` - Tanggal: ${String(s.tanggal_sk).slice(0, 10)}` : ''}{s.tmt ? ` - TMT: ${String(s.tmt).slice(0, 10)}` : ''}
                                            </p>
                                            {s.jabatan?.dari && <p className="text-xs text-slate-500">Dari: {s.jabatan.dari}</p>}
                                            {s.jabatan?.ke && <p className="text-xs text-slate-500">Ke: {s.jabatan.ke}</p>}
                                            {s.keterangan && <p className="text-xs mt-1">{s.keterangan}</p>}
                                        </div>
                                        {editing && <Button variant="ghost" size="sm" className="shrink-0 text-red-500" onClick={() => { api.delete(`/profile/struktural/sk/${s.id}`).then(() => { toast({ title: 'Terhapus' }); queryClient.invalidateQueries({ queryKey: ['profile-struktural-sk'] }); }); }}>Hapus</Button>}
                                    </div>
                                ))}
                            {editing && (
                                <form onSubmit={async (e) => {
                                    e.preventDefault(); const fd = new FormData(e.currentTarget);
                                    try {
                                        await api.post('/profile/struktural/sk', { nomor_sk: fd.get('nomor_sk') || null, tanggal_sk: fd.get('tanggal_sk') || null, tmt: fd.get('tmt') || null, pejabat_penetap: fd.get('pejabat_penetap') || null, keterangan: fd.get('keterangan') || null, jabatan: { dari: fd.get('jabatan_dari') || null, ke: fd.get('jabatan_ke') || null } });
                                        toast({ title: 'Berhasil', description: 'Riwayat SK ditambahkan.' }); e.target.reset(); queryClient.invalidateQueries({ queryKey: ['profile-struktural-sk'] });
                                    } catch { toast({ title: 'Gagal', description: 'Terjadi kesalahan.', variant: 'destructive' }); }
                                }} className="space-y-4 rounded-md border p-4">
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div><Label>Nomor SK</Label><Input name="nomor_sk" /></div>
                                        <div><Label>Tanggal SK</Label><Input name="tanggal_sk" type="date" /></div>
                                        <div><Label>TMT</Label><Input name="tmt" type="date" /></div>
                                        <div><Label>Jabatan Dari</Label><Input name="jabatan_dari" /></div>
                                        <div><Label>Jabatan Ke</Label><Input name="jabatan_ke" /></div>
                                        <div className="col-span-2"><Label>Keterangan</Label><Input name="keterangan" /></div>
                                    </div>
                                    <Button type="submit">Tambah SK</Button>
                                </form>
                            )}
                        </CardContent>
                    </Card>
                    </>)}
                </TabsContent>

                {/* Mata Kuliah — hanya untuk dosen */}
                {isDosen && <TabsContent value="matkul" className="space-y-6">
                    <Card><CardHeader><CardTitle>Mata Kuliah</CardTitle></CardHeader>
                        <CardContent className="space-y-3">
                            {(!assignments || assignments.length === 0) ? <p className="text-sm text-muted-foreground">Belum ada mata kuliah.</p> :
                                assignments.map(a => (
                                    <div key={a.id} className="rounded-md border p-3 text-sm flex justify-between items-start">
                                        <div>
                                            <p className="font-medium">{a.nama_matkul || '-'} ({a.kode_matkul || '-'})</p>
                                            <p className="text-muted-foreground text-xs mt-1">{a.sks ?? '-'} SKS - {a.semester || '-'} - {a.program_studi || '-'} - Kelas {a.kelas || '-'}</p>
                                        </div>
                                        {editing && <Button variant="ghost" size="sm" className="shrink-0 text-red-500" onClick={() => { api.delete(`/profile/teaching-assignments/${a.id}`).then(() => { toast({ title: 'Terhapus' }); queryClient.invalidateQueries({ queryKey: ['profile-teaching-assignments'] }); }); }}>Hapus</Button>}
                                    </div>
                                ))}
                            {editing && (
                                <form onSubmit={(e) => {
                                    e.preventDefault(); const fd = new FormData(e.currentTarget);
                                    api.post('/profile/teaching-assignments', {
                                        kode_matkul: fd.get('kode_matkul') || null, nama_matkul: fd.get('nama_matkul') || null,
                                        sks: fd.get('sks') ? Number(fd.get('sks')) : null, semester: fd.get('semester') || null,
                                        program_studi: fd.get('program_studi') || null, kelas: fd.get('kelas') || null,
                                    }).then(() => { toast({ title: 'Berhasil', description: 'Mata kuliah ditambahkan.' }); e.target.reset(); queryClient.invalidateQueries({ queryKey: ['profile-teaching-assignments'] }); }).catch(() => { toast({ title: 'Gagal', description: 'Terjadi kesalahan.', variant: 'destructive' }); });
                                }} className="space-y-4 rounded-md border p-4">
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div><Label>Kode Matkul</Label><Input name="kode_matkul" /></div>
                                        <div><Label>Nama Matkul</Label><Input name="nama_matkul" /></div>
                                        <div><Label>SKS</Label><Input name="sks" type="number" step="0.5" /></div>
                                        <div><Label>Semester</Label><Input name="semester" /></div>
                                        <div><Label>Program Studi</Label><Input name="program_studi" /></div>
                                        <div><Label>Kelas</Label><Input name="kelas" /></div>
                                    </div>
                                    <Button type="submit">Tambah Matkul</Button>
                                </form>
                            )}
                        </CardContent>
                    </Card>
                </TabsContent>}

                {/* Pendidikan */}
                <TabsContent value="pendidikan" className="space-y-6">
                    <Card><CardHeader><CardTitle>Riwayat Pendidikan</CardTitle></CardHeader>
                        <CardContent>
                            {editing ? (
                                <form onSubmit={pendidikanForm.handleSubmit(onPendidikan)} className="space-y-6">
                                    {(['S1', 'S2', 'S3'] as const).map(j => (
                                        <div key={j} className="space-y-4 rounded-md border p-4">
                                            <h3 className="font-semibold">{j}</h3>
                                            <div className="grid gap-4 sm:grid-cols-2">
                                                <div><Label>Nama PT</Label><Input {...pendidikanForm.register(`${j}.nama_pt`)} /></div>
                                                <div><Label>Jurusan</Label><Input {...pendidikanForm.register(`${j}.jurusan`)} /></div>
                                                <div><Label>Tahun Masuk</Label><Input {...pendidikanForm.register(`${j}.tahun_masuk`)} /></div>
                                                <div><Label>Tahun Lulus</Label><Input {...pendidikanForm.register(`${j}.tahun_lulus`)} /></div>
                                            </div>
                                        </div>
                                    ))}
                                    <Button type="submit">Simpan</Button>
                                </form>
                            ) : (
                                <div className="space-y-4">
                                    {(['S1', 'S2', 'S3'] as const).map(j => (
                                        <div key={j} className="rounded-md border p-4">
                                            <h3 className="font-semibold text-blue-700">{j}</h3>
                                            <div className="grid gap-4 sm:grid-cols-2 mt-2">
                                                <Row label="Nama PT" value={education?.[j]?.nama_pt} />
                                                <Row label="Jurusan" value={education?.[j]?.jurusan} />
                                                <Row label="Tahun Masuk" value={education?.[j]?.tahun_masuk} />
                                                <Row label="Tahun Lulus" value={education?.[j]?.tahun_lulus} />
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </TabsContent>

                {/* Sertifikat */}
                <TabsContent value="sertifikat" className="space-y-6">
                    <Card><CardHeader><CardTitle>Sertifikat, Pelatihan & Seminar</CardTitle></CardHeader>
                        <CardContent className="space-y-4">
                            {(!certifications?.filter(c => !BLOCKED_CATEGORIES.includes(c.category)).length) ? <p className="text-sm text-muted-foreground">Belum ada data.</p> :
                                certifications.filter(c => !BLOCKED_CATEGORIES.includes(c.category)).map(c => (
                                    <div key={c.id} className="rounded-md border p-3 text-sm flex justify-between items-start">
                                        <div>
                                            <span className="font-medium">{c.name || '-'} <span className="text-muted-foreground">({CERT_CATEGORY_LABELS[c.category] ?? c.category})</span></span>
                                            <p className="text-muted-foreground text-xs mt-1">
                                                {c.organizer || '-'}{c.certificate_number ? ` - No: ${c.certificate_number}` : ''}{c.issued_at ? ` - Terbit: ${String(c.issued_at).slice(0, 10)}` : ''}
                                            </p>
                                            {c.description && <p className="text-xs mt-1">{c.description}</p>}
                                        </div>
                                        {editing && <Button variant="ghost" size="sm" className="shrink-0 text-red-500" onClick={() => { api.delete(`/profile/certifications/${c.id}`).then(() => { toast({ title: 'Terhapus' }); queryClient.invalidateQueries({ queryKey: ['profile-certifications'] }); }); }}>Hapus</Button>}
                                    </div>
                                ))}
                            {editing && (
                                <form onSubmit={async (e) => {
                                    e.preventDefault(); const fd = new FormData(e.currentTarget);
                                    try {
                                        await api.post('/profile/certifications', { category: certCategory, name: fd.get('name'), organizer: fd.get('organizer') || null, certificate_number: fd.get('certificate_number') || null, issued_at: fd.get('issued_at') || null, valid_until: fd.get('valid_until') || null, duration: fd.get('duration') || null, participant_role: fd.get('participant_role') || null, description: fd.get('description') || null, document_id: null });
                                        toast({ title: 'Berhasil', description: 'Data ditambahkan.' }); e.target.reset(); queryClient.invalidateQueries({ queryKey: ['profile-certifications'] });
                                    } catch { toast({ title: 'Gagal', description: 'Terjadi kesalahan.', variant: 'destructive' }); }
                                }} className="space-y-4 rounded-md border p-4">
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div><Label>Kategori</Label><Select value={certCategory} onValueChange={(v: string) => setCertCategory(v as 'SERTIFIKAT' | 'PELATIHAN' | 'SEMINAR' | 'NONFORMAL')}><SelectTrigger><SelectValue /></SelectTrigger><SelectContent><SelectItem value="SERTIFIKAT">Sertifikat</SelectItem><SelectItem value="PELATIHAN">Pelatihan</SelectItem><SelectItem value="SEMINAR">Seminar</SelectItem><SelectItem value="NONFORMAL">Non-Formal</SelectItem></SelectContent></Select></div>
                                        <div><Label>Nama</Label><Input name="name" required /></div>
                                        <div><Label>Penyelenggara</Label><Input name="organizer" /></div>
                                        <div><Label>Nomor</Label><Input name="certificate_number" /></div>
                                        <div><Label>Tanggal Terbit</Label><Input name="issued_at" type="date" /></div>
                                        <div><Label>Durasi</Label><Input name="duration" /></div>
                                        <div className="col-span-2"><Label>Keterangan</Label><Input name="description" /></div>
                                    </div>
                                    <Button type="submit">Tambah Data</Button>
                                </form>
                            )}
                        </CardContent>
                    </Card>
                    {(['PELATIHAN', 'SEMINAR'] as const).map(kat => (
                        <Card key={kat} className="mt-4">
                            <CardHeader><CardTitle>{CERT_CATEGORY_LABELS[kat]}</CardTitle></CardHeader>
                            <CardContent className="space-y-4">
                                {(!certifications?.filter(c => c.category === kat).length) ? <p className="text-sm text-muted-foreground">Belum ada data.</p> :
                                    certifications.filter(c => c.category === kat).map(c => (
                                        <div key={c.id} className="rounded-md border p-3 text-sm flex justify-between items-start">
                                            <div>
                                                <span className="font-medium">{c.name || '-'}</span>
                                                <p className="text-muted-foreground text-xs mt-1">{c.organizer || '-'}{c.certificate_number ? ` - No: ${c.certificate_number}` : ''}{c.issued_at ? ` - Terbit: ${String(c.issued_at).slice(0, 10)}` : ''}</p>
                                                {c.description && <p className="text-xs mt-1">{c.description}</p>}
                                            </div>
                                            {editing && <Button variant="ghost" size="sm" className="shrink-0 text-red-500" onClick={() => { api.delete(`/profile/certifications/${c.id}`).then(() => { toast({ title: 'Terhapus' }); queryClient.invalidateQueries({ queryKey: ['profile-certifications'] }); }); }}>Hapus</Button>}
                                        </div>
                                    ))}
                                {editing && (
                                    <form onSubmit={async (e) => {
                                        e.preventDefault(); const fd = new FormData(e.currentTarget);
                                        try { await api.post('/profile/certifications', { category: kat, name: fd.get('name'), organizer: fd.get('organizer') || null, certificate_number: fd.get('certificate_number') || null, issued_at: fd.get('issued_at') || null, valid_until: fd.get('valid_until') || null, duration: fd.get('duration') || null, participant_role: fd.get('participant_role') || null, description: fd.get('description') || null, document_id: null }); toast({ title: 'Berhasil', description: 'Data ditambahkan.' }); e.target.reset(); queryClient.invalidateQueries({ queryKey: ['profile-certifications'] }); } catch { toast({ title: 'Gagal', description: 'Terjadi kesalahan.', variant: 'destructive' }); }
                                    }} className="space-y-4 rounded-md border p-4">
                                        <div className="grid gap-4 sm:grid-cols-2">
                                            <div><Label>Nama</Label><Input name="name" required /></div>
                                            <div><Label>Penyelenggara</Label><Input name="organizer" /></div>
                                            <div><Label>Nomor</Label><Input name="certificate_number" /></div>
                                            <div><Label>Tanggal Terbit</Label><Input name="issued_at" type="date" /></div>
                                            <div className="col-span-2"><Label>Keterangan</Label><Input name="description" /></div>
                                        </div>
                                        <Button type="submit">{`Tambah ${CERT_CATEGORY_LABELS[kat]}`}</Button>
                                    </form>
                                )}
                            </CardContent>
                        </Card>
                    ))}
                </TabsContent>
            </Tabs>

            {/* Export */}
            <Card className="p-5 flex items-center justify-between">
                <div><h3 className="font-bold text-slate-800 text-sm">Export Biodata</h3><p className="text-xs text-muted-foreground mt-0.5">Unduh ringskas biodata dalam format PDF atau Word</p></div>
                <div className="flex gap-2">
                    <Button onClick={async () => { const res = await api.get(`/reports/biodata-pdf/${employee?.id}`, { responseType: 'blob' }); const url = window.URL.createObjectURL(new Blob([res.data])); const link = document.createElement('a'); link.href = url; link.setAttribute('download', `biodata_${employee?.nik || employee?.id}.pdf`); document.body.appendChild(link); link.click(); link.remove(); window.URL.revokeObjectURL(url); }}>Unduh PDF</Button>
                    <Button variant="outline" onClick={async () => { const res = await api.get(`/reports/biodata-word/${employee?.id}`, { responseType: 'blob' }); const url = window.URL.createObjectURL(new Blob([res.data])); const link = document.createElement('a'); link.href = url; link.setAttribute('download', `biodata_${employee?.nik || employee?.id}.doc`); document.body.appendChild(link); link.click(); link.remove(); window.URL.revokeObjectURL(url); }}>Unduh Word</Button>
                </div>
            </Card>
        </div>
    );
}
