import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { api } from '@/services/api';
import { toast } from '@/components/ui/use-toast';
import { useAuthStore } from '@/stores/authStore';

const leaveStatuses = ['Pending', 'Disetujui Atasan Langsung', 'Disetujui Kepala Bagian', 'Disetujui Direktur', 'Disetujui HRD', 'Ditolak Atasan Langsung', 'Ditolak Kepala Bagian', 'Ditolak Direktur', 'Ditolak HRD', 'Cancelled'];

export default function ReportPage() {
    const [leaveStatus, setLeaveStatus] = useState('');
    const [leaveTypeId, setLeaveTypeId] = useState('');
    const [leaveEmployeeId, setLeaveEmployeeId] = useState('');
    const [leaveFrom, setLeaveFrom] = useState('');
    const [leaveTo, setLeaveTo] = useState('');
    const [recapYear, setRecapYear] = useState(String(new Date().getFullYear()));
    const [recapScope, setRecapScope] = useState('all');
    const [recapUnit, setRecapUnit] = useState('');
    const [biodataEmployeeId, setBiodataEmployeeId] = useState('');
    const [biodataDetail, setBiodataDetail] = useState<'lite' | 'full'>('full');
    const [empFilterUnit, setEmpFilterUnit] = useState('');
    const [empFilterStatus, setEmpFilterStatus] = useState('');
    const { hasPermission, hasRole } = useAuthStore();
    const canExportEmployees = hasPermission('employee.export');
    const canExportLeaves = hasPermission('leave.export');
    const canViewRecap = ['HRD', 'DIREKTUR', 'PD_I', 'PD_II', 'PD_III'].some((r) => hasRole(r)) && hasPermission('leave.view');
    const { data: recap } = useQuery({
        queryKey: ['leave-recap', recapYear, recapScope, recapUnit],
        queryFn: async () => (await api.get('/reports/leaves/recap', {
            params: {
                year: recapYear,
                ...(recapScope === 'akademik' ? { scope: 'akademik' } : {}),
                ...(recapUnit ? { organizational_unit_id: recapUnit } : {}),
            },
        })).data.data,
    });
    const { data: units } = useQuery({
        queryKey: ['organizational-units'],
        queryFn: async () => (await api.get('/organizational-units')).data.data,
        enabled: canViewRecap || canExportEmployees,
    });
    const dosenCuti = (recap as any[] | undefined)
        ?.filter((r) => r.is_dosen)
        .flatMap((r) => (r.riwayat_cuti ?? [])
            .filter((c: any) => ['Pending', 'Disetujui Atasan Langsung', 'Disetujui Kepala Bagian', 'Disetujui Direktur', 'Disetujui HRD'].includes(c.status))
            .map((c: any) => ({ ...c, nama: r.nama_lengkap })));

    const { data: leaveTypes } = useQuery({
        queryKey: ['leave-types'],
        queryFn: async () => (await api.get('/leave-types')).data.data,
    });

    const leaveQuery = () => {
        const params = new URLSearchParams();
        if (leaveStatus) params.append('status', leaveStatus);
        if (leaveTypeId) params.append('leave_type_id', leaveTypeId);
        if (leaveEmployeeId) params.append('employee_id', leaveEmployeeId);
        if (leaveFrom) params.append('from', leaveFrom);
        if (leaveTo) params.append('to', leaveTo);
        const qs = params.toString();
        return qs ? `?${qs}` : '';
    };

const empParams = () => {
        const p: Record<string, string> = {};
        if (empFilterUnit) p.organizational_unit_id = empFilterUnit;
        if (empFilterStatus) p.status_kepegawaian = empFilterStatus;
        return p;
    };

const exportEmployees = async () => {
    try {
        const response = await api.get('/reports/employees/export', { params: empParams(), responseType: 'blob' });
        const url = window.URL.createObjectURL(new Blob([response.data]));
        const link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', `pegawai_${new Date().toISOString().slice(0,10)}.csv`);
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);
        toast({ title: 'Berhasil', description: 'Ekspor pegawai berhasil.' });
    } catch {
        toast({ title: 'Gagal', description: 'Terjadi kesalahan.', variant: 'destructive' });
    }
};

const exportLeaves = async () => {
    try {
        const response = await api.get(`/reports/leaves/export${leaveQuery()}`, { responseType: 'blob' });
        const url = window.URL.createObjectURL(new Blob([response.data]));
        const link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', `cuti_${new Date().toISOString().slice(0,10)}.csv`);
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);
        toast({ title: 'Berhasil', description: 'Ekspor cuti berhasil.' });
    } catch {
        toast({ title: 'Gagal', description: 'Terjadi kesalahan.', variant: 'destructive' });
    }
};

const downloadBlob = async (url: string, filename: string, params?: Record<string, string>) => {
    try {
        const response = await api.get(url, { params, responseType: 'blob' });
        const blobUrl = window.URL.createObjectURL(new Blob([response.data]));
        const link = document.createElement('a');
        link.href = blobUrl;
        link.setAttribute('download', filename);
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(blobUrl);
        toast({ title: 'Berhasil', description: filename + ' diunduh.' });
    } catch {
        toast({ title: 'Gagal', description: 'Terjadi kesalahan.', variant: 'destructive' });
    }
};

const downloadBiodata = async () => {
    if (!biodataEmployeeId) {
        toast({ title: 'Pilih Pegawai', description: 'Isi ID Pegawai terlebih dahulu.', variant: 'destructive' });
        return;
    }
    const detail = biodataDetail;
    try {
        const res = await api.get(`/reports/biodata-pdf/${biodataEmployeeId}`, {
            params: { detail },
            responseType: 'blob',
        });
        const url = window.URL.createObjectURL(new Blob([res.data]));
        const link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', `biodata_${detail}_${biodataEmployeeId}.pdf`);
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);
        toast({ title: 'Berhasil', description: `Biodata (${detail}) diunduh.` });
    } catch {
        toast({ title: 'Gagal', description: 'Terjadi kesalahan.', variant: 'destructive' });
    }
};

    return (
        <div className="space-y-6">
            <h1 className="text-2xl font-bold">Laporan</h1>
            <p className="text-muted-foreground">Ekspor data dalam format CSV atau PDF</p>
            {canExportEmployees && (
            <Card>
                <CardHeader>
                    <CardTitle>Ekspor Data Pegawai</CardTitle>
                </CardHeader>
                <CardContent className="space-y-4">
                    <div className="flex flex-wrap gap-3 items-end">
                        <div className="space-y-2">
                            <Label>Unit Kerja</Label>
                            <Select value={empFilterUnit || 'all'} onValueChange={(v) => setEmpFilterUnit(v === 'all' ? '' : v)}>
                                <SelectTrigger className="w-44"><SelectValue placeholder="Semua unit" /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">Semua unit</SelectItem>
                                    {units?.map((u: any) => (
                                        <SelectItem key={u.id} value={String(u.id)}>{u.name}</SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="space-y-2">
                            <Label>Status Kepegawaian</Label>
                            <Select value={empFilterStatus || 'all'} onValueChange={(v) => setEmpFilterStatus(v === 'all' ? '' : v)}>
                                <SelectTrigger className="w-36"><SelectValue placeholder="Semua status" /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">Semua status</SelectItem>
                                    <SelectItem value="Tetap">Tetap</SelectItem>
                                    <SelectItem value="Tidak Tetap">Tidak Tetap</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>
                    <div className="flex gap-2">
                        <Button onClick={exportEmployees}>CSV</Button>
                        <Button variant="outline" onClick={() => downloadBlob('/reports/employees/pdf', `pegawai_${new Date().toISOString().slice(0,10)}.pdf`, empParams())}>PDF</Button>
                    </div>
                    <p className="text-xs text-muted-foreground">
                        Tanpa filter: seluruh pegawai. Pilih unit dan/atau status untuk mempersempit hasil.
                    </p>
                </CardContent>
            </Card>
            )}
            {canExportEmployees && (
            <Card>
                <CardHeader>
                    <CardTitle>Ekspor Biodata Pegawai (per pegawai)</CardTitle>
                </CardHeader>
                <CardContent className="space-y-4">
                    <div className="flex flex-wrap gap-3 items-end">
                        <div className="space-y-2">
                            <Label>ID Pegawai</Label>
                            <Input
                                value={biodataEmployeeId}
                                onChange={(e) => setBiodataEmployeeId(e.target.value)}
                                placeholder="Isi ID pegawai"
                                inputMode="numeric"
                                className="w-40"
                            />
                        </div>
                        <div className="space-y-2">
                            <Label>Versi</Label>
                            <Select value={biodataDetail} onValueChange={(v) => setBiodataDetail(v as 'lite' | 'full')}>
                                <SelectTrigger className="w-32"><SelectValue /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="lite">Lite (ringkas)</SelectItem>
                                    <SelectItem value="full">Full (lengkap)</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <Button onClick={downloadBiodata}>Unduh PDF</Button>
                    </div>
                    <p className="text-xs text-muted-foreground">
                        <strong>Lite:</strong> data pribadi + kontak + jabatan.
                        <strong> Full:</strong> pendidikan, riwayat jabatan, SK dosen/jabatan, sertifikat, mata kuliah, penelitian, pernyataan.
                    </p>
                </CardContent>
            </Card>
            )}
            {canExportLeaves && (
            <Card>
                <CardHeader>
                    <CardTitle>Ekspor Data Cuti</CardTitle>
                </CardHeader>
                <CardContent className="space-y-4">
                    <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                        <div className="space-y-2">
                            <Label>Status</Label>
                            <Select value={leaveStatus || 'all'} onValueChange={(v) => setLeaveStatus(v === 'all' ? '' : v)}>
                                <SelectTrigger><SelectValue placeholder="Semua status" /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">Semua status</SelectItem>
                                    {leaveStatuses.map((s) => (
                                        <SelectItem key={s} value={s}>{s}</SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="space-y-2">
                            <Label>Jenis Cuti</Label>
                            <Select value={leaveTypeId || 'all'} onValueChange={(v) => setLeaveTypeId(v === 'all' ? '' : v)}>
                                <SelectTrigger><SelectValue placeholder="Semua jenis" /></SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">Semua jenis</SelectItem>
                                    {leaveTypes?.map((t: any) => (
                                        <SelectItem key={t.id} value={String(t.id)}>{t.name}</SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="space-y-2">
                            <Label>ID Pegawai</Label>
                            <Input value={leaveEmployeeId} onChange={(e) => setLeaveEmployeeId(e.target.value)} placeholder="ID Pegawai" inputMode="numeric" />
                        </div>
                        <div className="space-y-2">
                            <Label>Tanggal Mulai</Label>
                            <Input type="date" value={leaveFrom} onChange={(e) => setLeaveFrom(e.target.value)} />
                        </div>
                        <div className="space-y-2">
                            <Label>Tanggal Selesai</Label>
                            <Input type="date" value={leaveTo} onChange={(e) => setLeaveTo(e.target.value)} />
                        </div>
                    </div>
                    <div className="flex gap-2">
                        <Button onClick={exportLeaves}>CSV</Button>
                        <Button variant="outline" onClick={() => downloadBlob(`/reports/leaves/pdf${leaveQuery()}`, `cuti_${new Date().toISOString().slice(0,10)}.pdf`)}>PDF</Button>
                    </div>
                </CardContent>
            </Card>
            )}
            {canViewRecap && (
            <Card>
                <CardHeader className="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
                    <CardTitle>Rekap Sisa Cuti Tahunan per Pegawai</CardTitle>
                    <div className="flex flex-wrap gap-2">
                        <Select value={recapScope} onValueChange={setRecapScope}>
                            <SelectTrigger className="w-full sm:w-44"><SelectValue /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">Semua Pegawai</SelectItem>
                                <SelectItem value="akademik">Lingkungan Akademik (Dosen)</SelectItem>
                            </SelectContent>
                        </Select>
                        <Select value={recapUnit || 'all'} onValueChange={(v) => setRecapUnit(v === 'all' ? '' : v)}>
                            <SelectTrigger className="w-full sm:w-44"><SelectValue placeholder="Semua Unit" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="all">Semua Unit</SelectItem>
                                {units?.map((u: any) => (
                                    <SelectItem key={u.id} value={String(u.id)}>{u.name}</SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <div className="w-full sm:w-24">
                            <Input type="number" value={recapYear} onChange={(e) => setRecapYear(e.target.value)} placeholder="Tahun" />
                        </div>
                    </div>
                </CardHeader>
                <CardContent className="p-0">
                    {/* Mobile: kartu per pegawai — tabel 7 kolom tak muat di layar sempit. */}
                    <div className="divide-y md:hidden">
                        {!recap?.length ? (
                            <p className="py-8 text-center text-sm text-muted-foreground">Belum ada data saldo cuti.</p>
                        ) : (
                            recap.map((r: any) => (
                                <div key={r.employee_id} className="space-y-3 p-4">
                                    <div className="min-w-0">
                                        <p className="truncate font-medium" title={r.nama_lengkap}>{r.nama_lengkap}</p>
                                        <p className="font-mono text-xs text-muted-foreground">{r.nik}</p>
                                    </div>
                                    <dl className="grid grid-cols-2 gap-x-3 gap-y-2 text-xs">
                                        <div className="col-span-2 min-w-0">
                                            <dt className="text-muted-foreground">Jabatan</dt>
                                            <dd className="truncate" title={r.jabatan || ''}>{r.jabatan || '-'}</dd>
                                        </div>
                                        <div><dt className="text-muted-foreground">Hak</dt><dd>{r.entitled_days}</dd></div>
                                        <div><dt className="text-muted-foreground">Penyesuaian</dt><dd>{r.adjustment_days}</dd></div>
                                        <div><dt className="text-muted-foreground">Terpakai</dt><dd>{r.used_days}</dd></div>
                                        <div><dt className="text-muted-foreground">Sisa</dt><dd className="font-bold">{r.remaining_days}</dd></div>
                                    </dl>
                                </div>
                            ))
                        )}
                    </div>
                    <div className="hidden md:block">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Nomor Induk Kepegawaian</TableHead>
                                <TableHead>Nama</TableHead>
                                <TableHead>Jabatan</TableHead>
                                <TableHead className="whitespace-nowrap">Hak</TableHead>
                                <TableHead className="whitespace-nowrap">Penyesuaian</TableHead>
                                <TableHead className="whitespace-nowrap">Terpakai</TableHead>
                                <TableHead className="whitespace-nowrap">Sisa</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {!recap?.length ? (
                                <TableRow>
                                    <TableCell colSpan={7} className="text-center text-muted-foreground">Belum ada data saldo cuti.</TableCell>
                                </TableRow>
                            ) : (
                                recap.map((r: any) => (
                                    <TableRow key={r.employee_id}>
                                        <TableCell>{r.nik}</TableCell>
                                        <TableCell>{r.nama_lengkap}</TableCell>
                                        <TableCell>{r.jabatan || '-'}</TableCell>
                                        <TableCell>{r.entitled_days}</TableCell>
                                        <TableCell>{r.adjustment_days}</TableCell>
                                        <TableCell>{r.used_days}</TableCell>
                                        <TableCell className="font-bold whitespace-nowrap">{r.remaining_days}</TableCell>
                                    </TableRow>
                                ))
                            )}
                        </TableBody>
                    </Table>
                    </div>
                </CardContent>
            </Card>
            )}
            {canViewRecap && recapScope === 'akademik' && (
                <Card>
                    <CardHeader>
                        <CardTitle>Rencana Penggantian Dosen Pengajar (Cuti Aktif/Disetujui)</CardTitle>
                    </CardHeader>
                    <CardContent className="p-0">
                        {/* Mobile: kartu per dosen cuti. */}
                        <div className="divide-y md:hidden">
                            {!dosenCuti?.length ? (
                                <p className="py-8 text-center text-sm text-muted-foreground">Tidak ada dosen cuti pada tahun ini.</p>
                            ) : (
                                dosenCuti.map((c: any) => (
                                    <div key={c.id} className="space-y-3 p-4">
                                        <div className="min-w-0">
                                            <p className="truncate font-medium" title={c.nama}>{c.nama}</p>
                                            <p className="text-xs text-muted-foreground">{c.jenis}</p>
                                        </div>
                                        <dl className="grid grid-cols-2 gap-x-3 gap-y-2 text-xs">
                                            <div><dt className="text-muted-foreground">Mulai</dt><dd>{c.start_date}</dd></div>
                                            <div><dt className="text-muted-foreground">Selesai</dt><dd>{c.end_date}</dd></div>
                                            <div><dt className="text-muted-foreground">Lama (hari)</dt><dd>{c.total_days}</dd></div>
                                            <div><dt className="text-muted-foreground">Status</dt><dd>{c.status}</dd></div>
                                        </dl>
                                    </div>
                                ))
                            )}
                        </div>
                        <div className="hidden md:block">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Dosen</TableHead>
                                    <TableHead>Jenis</TableHead>
                                    <TableHead>Mulai</TableHead>
                                    <TableHead>Selesai</TableHead>
                                    <TableHead>Lama (hari)</TableHead>
                                    <TableHead>Status</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {!dosenCuti?.length ? (
                                    <TableRow>
                                        <TableCell colSpan={6} className="text-center text-muted-foreground">Tidak ada dosen cuti pada tahun ini.</TableCell>
                                    </TableRow>
                                ) : (
                                    dosenCuti.map((c: any) => (
                                        <TableRow key={c.id}>
                                            <TableCell>{c.nama}</TableCell>
                                            <TableCell>{c.jenis}</TableCell>
                                            <TableCell>{c.start_date}</TableCell>
                                            <TableCell>{c.end_date}</TableCell>
                                            <TableCell>{c.total_days}</TableCell>
                                            <TableCell>{c.status}</TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                        </div>
                    </CardContent>
                </Card>
            )}
        </div>
    );
}