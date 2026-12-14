<?php

namespace App\Services;

use App\Models\Dosen;
use App\Models\Jabatan;
use App\Models\Kalab;
use App\Models\KategoriBarang;
use App\Models\Mahasiswa;
use App\Models\MasterMatkul;
use App\Models\Plp;
use App\Models\Teknisi;
use App\Models\User;
use App\Support\UiHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

class AdminExcelService
{
    /**
     * Membuat file .xlsx sementara di storage/app/temp dengan header bergaya hijau tema Admin.
     *
     * @param  array<int, array{name: string, headers: array<int, string>, rows: array<int, array<int, mixed>>}>  $sheets
     */
    public function createXlsxFile(array $sheets, string $prefix = 'export'): string
    {
        $tempDir = storage_path('app/temp_excel');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0777, true);
        }

        $filePath = $tempDir . DIRECTORY_SEPARATOR . $prefix . '_' . uniqid('', true) . '.xlsx';

        $writer = new XlsxWriter();
        $writer->openToFile($filePath);

        $headerStyle = new Style(
            fontBold: true,
            fontSize: 11,
            fontColor: 'FFFFFF',
            backgroundColor: '165B33',
        );

        foreach ($sheets as $index => $sheetDef) {
            if ($index > 0) {
                $writer->addNewSheetAndMakeItCurrent();
            }

            $writer->getCurrentSheet()->setName($sheetDef['name']);
            $writer->addRow(Row::fromValuesWithStyle($sheetDef['headers'], $headerStyle));

            foreach ($sheetDef['rows'] as $rowValues) {
                $writer->addRow(Row::fromValues($rowValues));
            }
        }

        $writer->close();

        return $filePath;
    }

    /**
     * Membaca baris pada sheet pertama file .xlsx atau .csv menjadi array asosiatif berdasarkan header baris ke-1.
     *
     * @return array{headers: array<int, string>, rows: array<int, array{line: int, data: array<string, string>}>}
     */
    public function readRows(string $filePath, string $extension): array
    {
        $ext = strtolower($extension);
        $rawRows = [];

        if ($ext === 'csv') {
            $handle = fopen($filePath, 'r');
            if ($handle !== false) {
                while (($line = fgetcsv($handle)) !== false) {
                    $rawRows[] = $line;
                }
                fclose($handle);
            }
        } else {
            $reader = new XlsxReader();
            $reader->open($filePath);
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $rawRows[] = $row->toArray();
                }
                break; // hanya baca sheet pertama
            }
            $reader->close();
        }

        if (empty($rawRows)) {
            return ['headers' => [], 'rows' => []];
        }

        $headers = array_map(function ($h) {
            $clean = preg_replace('/^\xEF\xBB\xBF/', '', (string) $h);
            return strtolower(trim($clean));
        }, $rawRows[0]);

        $assocRows = [];
        for ($i = 1; $i < count($rawRows); $i++) {
            $vals = $rawRows[$i];
            $mapped = [];
            $hasAnyValue = false;

            foreach ($headers as $colIdx => $colName) {
                if ($colName === '') {
                    continue;
                }
                $val = $vals[$colIdx] ?? '';
                if ($val instanceof \DateTimeInterface) {
                    $strVal = $val->format('Y-m-d');
                } elseif (is_bool($val)) {
                    $strVal = $val ? '1' : '0';
                } elseif (is_array($val)) {
                    $strVal = '';
                } else {
                    $strVal = trim((string) $val);
                }
                if ($strVal !== '') {
                    $hasAnyValue = true;
                }
                $mapped[$colName] = $strVal;
            }

            if ($hasAnyValue) {
                $assocRows[] = [
                    'line' => $i + 1,
                    'data' => $mapped,
                ];
            }
        }

        return ['headers' => $headers, 'rows' => $assocRows];
    }

    // =========================================================================
    // 1. TEMPLATE, EXPORT & IMPORT PENGGUNA (MAHASISWA & SEMUA ROLE)
    // =========================================================================

    public function buildTemplateMahasiswa(): string
    {
        return $this->createXlsxFile([
            [
                'name' => 'Data_Mahasiswa',
                'headers' => ['nim', 'nama', 'email', 'prodi', 'kelas', 'password'],
                'rows' => [
                    ['231211099', 'Contoh Mahasiswa (Hapus/Ganti Baris Ini)', 'contoh.mhs@polban.ac.id', 'D3 Teknik Mesin', '2B-TM', 'password'],
                ],
            ],
            [
                'name' => 'Panduan',
                'headers' => ['Kolom', 'Keterangan'],
                'rows' => [
                    ['nim', 'Wajib diisi & unik (maks. 20 karakter). Otomatis menjadi username login mahasiswa.'],
                    ['nama', 'Wajib diisi. Nama lengkap mahasiswa.'],
                    ['email', 'Wajib diisi & unik. Email institusi mahasiswa.'],
                    ['prodi', 'Wajib diisi. Contoh: D3 Teknik Mesin atau D4 Proses Manufaktur.'],
                    ['kelas', 'Wajib diisi (maks. 20 karakter). Contoh: 2B-TM.'],
                    ['password', 'Wajib diisi (minimal 4 karakter). Contoh: password'],
                ],
            ],
        ], 'template_mahasiswa');
    }

    public function buildTemplateSemuaPengguna(): string
    {
        $jabatans = Jabatan::orderBy('id_jabatan')->get();
        $jabNote = $jabatans->map(fn ($j) => "{$j->id_jabatan}={$j->nama_jabatan}")->implode(', ');

        return $this->createXlsxFile([
            [
                'name' => 'Data_Pengguna',
                'headers' => ['role', 'nama', 'username', 'email', 'password', 'nip_nim', 'id_jabatan', 'prodi', 'kelas', 'lab'],
                'rows' => [
                    ['mahasiswa', 'Contoh Mahasiswa', '231211099', 'contoh.mhs@polban.ac.id', 'password', '231211099', '', 'D3 Teknik Mesin', '2B-TM', ''],
                    ['dosen', 'Contoh Dosen Pengampu', 'contoh.dosen', 'contoh.dosen@polban.ac.id', 'password', '198901012019031099', 'JAB-01', 'D3 Teknik Mesin', '', 'Lab Fabrikasi'],
                    ['plp', 'Contoh PLP', 'contoh.plp', 'contoh.plp@polban.ac.id', 'password', '198801012015041099', '', '', '', 'Lab Fabrikasi'],
                    ['teknisi', 'Contoh Teknisi', 'contoh.teknisi', 'contoh.teknisi@polban.ac.id', 'password', '199205102018031099', '', '', '', 'Lab Fabrikasi'],
                    ['admin', 'Contoh Admin', 'contoh.admin', 'contoh.admin@polban.ac.id', 'password', '', '', '', '', ''],
                ],
            ],
            [
                'name' => 'Panduan',
                'headers' => ['Kolom', 'Aturan Pengisian'],
                'rows' => [
                    ['role', 'Wajib: mahasiswa, dosen, plp, teknisi, atau admin.'],
                    ['nama', 'Wajib diisi untuk semua role.'],
                    ['username', 'Wajib & unik (jika kosong untuk mahasiswa, otomatis mengikuti nip_nim).'],
                    ['email', 'Wajib & unik untuk semua role.'],
                    ['password', 'Wajib diisi (minimal 4 karakter).'],
                    ['nip_nim', 'Wajib untuk mahasiswa (NIM), dosen (NIP), plp (NIP), dan teknisi (NIP). Kosongkan untuk admin.'],
                    ['id_jabatan', "Khusus role dosen. Pilihan: {$jabNote}. Default: JAB-01."],
                    ['prodi', 'Wajib untuk role mahasiswa dan dosen.'],
                    ['kelas', 'Wajib khusus role mahasiswa (maks. 20 karakter, contoh: 2B-TM).'],
                    ['lab', 'Opsional untuk dosen, plp, teknisi. Default: Lab Fabrikasi.'],
                ],
            ],
        ], 'template_semua_pengguna');
    }

    public function buildExportUsers(): string
    {
        $users = User::with(['dosen.jabatan', 'plp', 'teknisi', 'mahasiswa'])
            ->orderBy('id_user')
            ->get();

        $rows = [];
        foreach ($users as $u) {
            $nipNim = $u->dosen?->nip ?? $u->plp?->nip ?? $u->teknisi?->nip ?? $u->mahasiswa?->nim ?? '';
            $idJab = $u->dosen?->id_jabatan ?? '';
            $prodi = $u->mahasiswa?->prodi ?? $u->dosen?->prodi ?? '';
            $kelas = $u->mahasiswa?->kelas ?? '';
            $lab = $u->dosen?->lab ?? $u->plp?->lab ?? $u->teknisi?->lab ?? '';

            $rows[] = [
                $u->id_user,
                $u->role,
                $u->nama,
                $u->username,
                $u->email,
                $nipNim,
                $idJab,
                $prodi,
                $kelas,
                $lab,
            ];
        }

        return $this->createXlsxFile([
            [
                'name' => 'Data_Pengguna',
                'headers' => ['id_user', 'role', 'nama', 'username', 'email', 'nip_nim', 'id_jabatan', 'prodi', 'kelas', 'lab'],
                'rows' => $rows,
            ],
        ], 'export_pengguna');
    }

    /**
     * Import data pengguna dari file Excel (mendukung otomatis Template Mahasiswa & Template Semua Role).
     *
     * @return array{inserted: int, skipped: int, errors: array<int, string>}
     */
    public function importUsers(string $filePath, string $extension): array
    {
        $parsed = $this->readRows($filePath, $extension);
        $headers = $parsed['headers'];
        $rows = $parsed['rows'];

        $isMahasiswaTemplate = in_array('nim', $headers, true) && ! in_array('role', $headers, true);
        $isAllUsersTemplate = in_array('role', $headers, true) && in_array('email', $headers, true);

        if (! $isMahasiswaTemplate && ! $isAllUsersTemplate) {
            return [
                'inserted' => 0,
                'skipped' => 0,
                'errors' => ['Format header kolom tidak dikenali. Gunakan Template Mahasiswa (nim, nama, email, prodi, kelas, password) atau Template Semua Pengguna (role, nama, username, email, password, nip_nim, ...).'],
            ];
        }

        $validRoles = ['admin', 'dosen', 'plp', 'teknisi', 'mahasiswa'];
        $validJabatans = Jabatan::pluck('id_jabatan')->all();
        $nextIdNum = $this->getMaxUserIdNumber();

        $inserted = 0;
        $skipped = 0;
        $errors = [];

        foreach ($rows as $entry) {
            $line = $entry['line'];
            $r = $entry['data'];

            $role = $isMahasiswaTemplate ? 'mahasiswa' : strtolower($r['role'] ?? '');
            $nama = $r['nama'] ?? '';
            $email = strtolower($r['email'] ?? '');
            $password = $r['password'] ?? '';
            $nipNim = $isMahasiswaTemplate ? ($r['nim'] ?? '') : ($r['nip_nim'] ?? ($r['nim'] ?? ($r['nip'] ?? '')));
            $username = $isMahasiswaTemplate
                ? (($r['username'] ?? '') !== '' ? $r['username'] : $nipNim)
                : (($r['username'] ?? '') !== '' ? $r['username'] : ($role === 'mahasiswa' ? $nipNim : explode('@', $email)[0]));
            $idJabatan = strtoupper($r['id_jabatan'] ?? '') ?: 'JAB-01';
            $prodi = ($r['prodi'] ?? '') !== '' ? $r['prodi'] : 'D3 Teknik Mesin';
            $kelas = mb_substr(($r['kelas'] ?? '') !== '' ? $r['kelas'] : '2B-TM', 0, 20);
            $lab = ($r['lab'] ?? '') !== '' ? $r['lab'] : UiHelper::DEFAULT_LAB;

            if (! in_array($role, $validRoles, true)) {
                $skipped++;
                $errors[] = "Baris {$line}: role '{$role}' tidak valid.";
                continue;
            }
            if ($nama === '' || $email === '' || $username === '') {
                $skipped++;
                $errors[] = "Baris {$line}: nama, username, dan email wajib diisi.";
                continue;
            }
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $skipped++;
                $errors[] = "Baris {$line}: format email '{$email}' tidak valid.";
                continue;
            }
            if (strlen($password) < 4) {
                $skipped++;
                $errors[] = "Baris {$line}: kolom password wajib diisi minimal 4 karakter.";
                continue;
            }
            if (User::where('email', $email)->exists() || User::where('username', $username)->exists()) {
                $skipped++;
                $errors[] = "Baris {$line}: username '{$username}' atau email '{$email}' sudah terdaftar.";
                continue;
            }

            if ($role === 'mahasiswa') {
                if ($nipNim === '' || Mahasiswa::where('nim', $nipNim)->exists()) {
                    $skipped++;
                    $errors[] = "Baris {$line}: NIM '{$nipNim}' kosong atau sudah terdaftar.";
                    continue;
                }
            } elseif ($role === 'dosen') {
                if ($nipNim === '' || Dosen::where('nip', $nipNim)->exists()) {
                    $skipped++;
                    $errors[] = "Baris {$line}: NIP dosen '{$nipNim}' kosong atau sudah terdaftar.";
                    continue;
                }
                if (! in_array($idJabatan, $validJabatans, true)) {
                    $idJabatan = 'JAB-01';
                }
            } elseif ($role === 'plp') {
                if ($nipNim === '' || Plp::where('nip', $nipNim)->exists()) {
                    $skipped++;
                    $errors[] = "Baris {$line}: NIP PLP '{$nipNim}' kosong atau sudah terdaftar.";
                    continue;
                }
            } elseif ($role === 'teknisi') {
                if ($nipNim === '' || Teknisi::where('nip', $nipNim)->exists()) {
                    $skipped++;
                    $errors[] = "Baris {$line}: NIP Teknisi '{$nipNim}' kosong atau sudah terdaftar.";
                    continue;
                }
            }

            try {
                DB::transaction(function () use (
                    &$nextIdNum,
                    $role,
                    $nama,
                    $username,
                    $email,
                    $password,
                    $nipNim,
                    $idJabatan,
                    $prodi,
                    $kelas,
                    $lab
                ) {
                    $nextIdNum++;
                    $idUser = 'USR-' . str_pad((string) $nextIdNum, 3, '0', STR_PAD_LEFT);

                    User::create([
                        'id_user' => $idUser,
                        'username' => $username,
                        'password_hash' => Hash::make($password),
                        'nama' => $nama,
                        'email' => $email,
                        'role' => $role,
                    ]);

                    if ($role === 'mahasiswa') {
                        Mahasiswa::create([
                            'nim' => mb_substr($nipNim, 0, 20),
                            'id_user' => $idUser,
                            'prodi' => $prodi,
                            'kelas' => $kelas,
                        ]);
                    } elseif ($role === 'dosen') {
                        Dosen::create([
                            'nip' => $nipNim,
                            'id_user' => $idUser,
                            'id_jabatan' => $idJabatan,
                            'prodi' => $prodi,
                            'lab' => $lab,
                        ]);
                        if ($idJabatan === 'JAB-02') {
                            Kalab::firstOrCreate(['nip' => $nipNim]);
                        }
                    } elseif ($role === 'plp') {
                        Plp::create([
                            'nip' => $nipNim,
                            'id_user' => $idUser,
                            'lab' => $lab,
                        ]);
                    } elseif ($role === 'teknisi') {
                        Teknisi::create([
                            'nip' => $nipNim,
                            'id_user' => $idUser,
                            'lab' => $lab,
                        ]);
                    }
                });

                $inserted++;
            } catch (\Throwable $e) {
                $skipped++;
                $errors[] = "Baris {$line}: gagal disimpan ({$e->getMessage()}).";
            }
        }

        return [
            'inserted' => $inserted,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    // =========================================================================
    // 2. TEMPLATE, EXPORT & IMPORT MASTER MATA KULIAH
    // =========================================================================

    public function buildTemplateMatkul(): string
    {
        return $this->createXlsxFile([
            [
                'name' => 'Data_Matkul',
                'headers' => ['kode', 'nama', 'prodi', 'semester', 'lab', 'jobsheet', 'nip_dosen_pengampu'],
                'rows' => [
                    ['MK-04', 'Praktik CNC Dasar', 'D3 Teknik Mesin', 4, 'Lab Fabrikasi', 'Pemrograman G-Code Dasar', '198508192012121003'],
                ],
            ],
            [
                'name' => 'Panduan',
                'headers' => ['Kolom', 'Keterangan'],
                'rows' => [
                    ['kode', 'Wajib & unik (maks. 20 karakter). Contoh: MK-04.'],
                    ['nama', 'Wajib diisi. Nama mata kuliah praktikum.'],
                    ['prodi', 'Wajib diisi. Contoh: D3 Teknik Mesin.'],
                    ['semester', 'Wajib diisi angka 1 s.d. 8.'],
                    ['lab', 'Opsional. Default: Lab Fabrikasi.'],
                    ['jobsheet', 'Opsional. Nama jobsheet / modul praktikum.'],
                    ['nip_dosen_pengampu', 'Opsional. Isi NIP dosen pengampu; jika lebih dari 1, pisahkan dengan tanda koma (,).'],
                ],
            ],
        ], 'template_matkul');
    }

    public function buildExportMatkul(): string
    {
        $matkuls = MasterMatkul::with('dosens')->orderBy('kode')->get();
        $rows = [];
        foreach ($matkuls as $mk) {
            $rows[] = [
                $mk->kode,
                $mk->nama,
                $mk->prodi,
                (int) $mk->semester,
                $mk->lab,
                $mk->jobsheet ?? '',
                $mk->dosens->pluck('nip')->implode(', '),
            ];
        }

        return $this->createXlsxFile([
            [
                'name' => 'Data_Matkul',
                'headers' => ['kode', 'nama', 'prodi', 'semester', 'lab', 'jobsheet', 'nip_dosen_pengampu'],
                'rows' => $rows,
            ],
        ], 'export_matkul');
    }

    /**
     * @return array{inserted: int, skipped: int, errors: array<int, string>}
     */
    public function importMatkul(string $filePath, string $extension): array
    {
        $parsed = $this->readRows($filePath, $extension);
        if (! in_array('kode', $parsed['headers'], true) || ! in_array('nama', $parsed['headers'], true)) {
            return [
                'inserted' => 0,
                'skipped' => 0,
                'errors' => ['Header Excel tidak sesuai. Gunakan Template Master Mata Kuliah (kode, nama, prodi, semester, lab, jobsheet, nip_dosen_pengampu).'],
            ];
        }

        $inserted = 0;
        $skipped = 0;
        $errors = [];

        foreach ($parsed['rows'] as $entry) {
            $line = $entry['line'];
            $r = $entry['data'];

            $kode = strtoupper($r['kode'] ?? '');
            $nama = $r['nama'] ?? '';
            $prodi = ($r['prodi'] ?? '') !== '' ? $r['prodi'] : 'D3 Teknik Mesin';
            $semester = (int) ($r['semester'] ?? 1);
            $lab = ($r['lab'] ?? '') !== '' ? $r['lab'] : UiHelper::DEFAULT_LAB;
            $jobsheet = ($r['jobsheet'] ?? '') !== '' ? $r['jobsheet'] : null;
            $nipStr = $r['nip_dosen_pengampu'] ?? '';

            if ($kode === '' || $nama === '') {
                $skipped++;
                $errors[] = "Baris {$line}: kode dan nama mata kuliah wajib diisi.";
                continue;
            }
            if ($semester < 1 || $semester > 8) {
                $semester = 1;
            }
            if (MasterMatkul::where('kode', $kode)->exists()) {
                $skipped++;
                $errors[] = "Baris {$line}: kode mata kuliah '{$kode}' sudah terdaftar.";
                continue;
            }

            try {
                DB::transaction(function () use ($kode, $nama, $prodi, $semester, $lab, $jobsheet, $nipStr) {
                    $mk = MasterMatkul::create([
                        'kode' => mb_substr($kode, 0, 20),
                        'nama' => $nama,
                        'prodi' => $prodi,
                        'semester' => $semester,
                        'lab' => $lab,
                        'jobsheet' => $jobsheet,
                    ]);

                    if ($nipStr !== '') {
                        $nips = array_values(array_filter(array_map('trim', explode(',', $nipStr))));
                        $validNips = Dosen::whereIn('nip', $nips)->pluck('nip')->all();
                        if (! empty($validNips)) {
                            $mk->dosens()->sync($validNips);
                        }
                    }
                });
                $inserted++;
            } catch (\Throwable $e) {
                $skipped++;
                $errors[] = "Baris {$line}: gagal disimpan ({$e->getMessage()}).";
            }
        }

        return ['inserted' => $inserted, 'skipped' => $skipped, 'errors' => $errors];
    }

    // =========================================================================
    // 3. TEMPLATE, EXPORT & IMPORT MASTER KATEGORI BARANG
    // =========================================================================

    public function buildTemplateKategori(): string
    {
        return $this->createXlsxFile([
            [
                'name' => 'Data_Kategori',
                'headers' => ['kode_kategori', 'nama_kategori', 'deskripsi'],
                'rows' => [
                    ['KAT-LAS', 'Bahan Pengelasan', 'Elektroda las SMAW, kawat las MIG, dan fluks'],
                ],
            ],
            [
                'name' => 'Panduan',
                'headers' => ['Kolom', 'Keterangan'],
                'rows' => [
                    ['kode_kategori', 'Wajib & unik (maks. 10 karakter). Contoh: KAT-LAS.'],
                    ['nama_kategori', 'Wajib diisi. Nama kategori barang.'],
                    ['deskripsi', 'Opsional. Keterangan singkat kategori barang.'],
                ],
            ],
        ], 'template_kategori_barang');
    }

    public function buildExportKategori(): string
    {
        $kategoris = KategoriBarang::withCount('barangs')->orderBy('kode_kategori')->get();
        $rows = [];
        foreach ($kategoris as $kat) {
            $rows[] = [
                $kat->kode_kategori,
                $kat->nama_kategori,
                $kat->deskripsi ?? '',
                (int) $kat->barangs_count,
            ];
        }

        return $this->createXlsxFile([
            [
                'name' => 'Data_Kategori',
                'headers' => ['kode_kategori', 'nama_kategori', 'deskripsi', 'jumlah_barang'],
                'rows' => $rows,
            ],
        ], 'export_kategori_barang');
    }

    /**
     * @return array{inserted: int, skipped: int, errors: array<int, string>}
     */
    public function importKategori(string $filePath, string $extension): array
    {
        $parsed = $this->readRows($filePath, $extension);
        if (! in_array('kode_kategori', $parsed['headers'], true) || ! in_array('nama_kategori', $parsed['headers'], true)) {
            return [
                'inserted' => 0,
                'skipped' => 0,
                'errors' => ['Header Excel tidak sesuai. Gunakan Template Kategori Barang (kode_kategori, nama_kategori, deskripsi).'],
            ];
        }

        $inserted = 0;
        $skipped = 0;
        $errors = [];

        foreach ($parsed['rows'] as $entry) {
            $line = $entry['line'];
            $r = $entry['data'];

            $kode = strtoupper($r['kode_kategori'] ?? '');
            $nama = $r['nama_kategori'] ?? '';
            $desk = ($r['deskripsi'] ?? '') !== '' ? $r['deskripsi'] : null;

            if ($kode === '' || $nama === '') {
                $skipped++;
                $errors[] = "Baris {$line}: kode_kategori dan nama_kategori wajib diisi.";
                continue;
            }
            if (strlen($kode) > 10) {
                $skipped++;
                $errors[] = "Baris {$line}: kode_kategori '{$kode}' melebihi batas 10 karakter.";
                continue;
            }
            if (KategoriBarang::where('kode_kategori', $kode)->exists()) {
                $skipped++;
                $errors[] = "Baris {$line}: kode_kategori '{$kode}' sudah terdaftar.";
                continue;
            }

            KategoriBarang::create([
                'kode_kategori' => $kode,
                'nama_kategori' => $nama,
                'deskripsi' => $desk,
            ]);
            $inserted++;
        }

        return ['inserted' => $inserted, 'skipped' => $skipped, 'errors' => $errors];
    }

    private function getMaxUserIdNumber(): int
    {
        $max = 0;
        foreach (User::pluck('id_user') as $id) {
            if (preg_match('/(\d+)$/', (string) $id, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }

        return $max;
    }
}
