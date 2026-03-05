<?php
/**
 * ============================================
 * FILE: cetak_pdf.php
 * Deskripsi: Generate Surat Keterangan Lulus (SKL) dalam format PDF
 * Library: FPDF
 * Versi: 2.0 - Dengan Logo & Format Lengkap
 * ============================================
 */

require_once 'config/config.php';

// Cek parameter
if (!isset($_GET['id']) || !isset($_GET['token'])) {
    die('Parameter tidak lengkap.');
}

$id = (int) $_GET['id'];
$token = sanitize($_GET['token']);

// Ambil data siswa dengan informasi lengkap
$sql = "SELECT s.*, 
        p.nama_sekolah, p.npsn, p.nss, p.alamat, p.kode_pos, p.telepon, p.email, p.website,
        p.logo_sekolah, p.kepala_sekolah, p.nip_kepala_sekolah 
        FROM siswa s 
        CROSS JOIN pengaturan p 
        WHERE s.id = ? AND s.token = ? AND s.status = 'LULUS'";

$siswa = fetchOne($pdo, $sql, [$id, $token]);

if (!$siswa) {
    die('Data siswa tidak ditemukan atau siswa tidak lulus.');
}

// Ambil nilai siswa (maksimal 12 mata pelajaran untuk SKL)
$sqlNilai = "SELECT * FROM nilai_siswa 
             WHERE siswa_id = ? 
             ORDER BY 
             CASE 
                WHEN mata_pelajaran LIKE 'Pendidikan Agama%' THEN 1
                WHEN mata_pelajaran LIKE 'Pendidikan Pancasila%' THEN 2
                WHEN mata_pelajaran = 'Bahasa Indonesia' THEN 3
                WHEN mata_pelajaran = 'Matematika' THEN 4
                WHEN mata_pelajaran = 'Bahasa Inggris' THEN 5
                ELSE 6
             END,
             mata_pelajaran ASC
             LIMIT 12";
$nilaiSiswa = fetchAll($pdo, $sqlNilai, [$id]);

// ============================================
// FPDF CLASS CUSTOMIZATION
// ============================================

require_once 'vendor/fpdf/fpdf.php';

class SKL_PDF extends FPDF
{
    private $schoolName;
    private $schoolAddress;
    private $schoolLogo;
    private $npsn;
    private $nss;
    private $telepon;
    private $email;
    private $website;
    private $kodePos;

    function setSchoolInfo($data)
    {
        $this->schoolName = $data['nama_sekolah'];
        $this->schoolAddress = $data['alamat'];
        $this->schoolLogo = $data['logo_sekolah'];
        $this->npsn = $data['npsn'];
        $this->nss = $data['nss'];
        $this->telepon = $data['telepon'];
        $this->email = $data['email'];
        $this->website = $data['website'];
        $this->kodePos = $data['kode_pos'];
    }

    // Header Kop Surat
    function Header()
    {
        // Margin: Kiri 20mm, Atur otomatis
        $leftMargin = 20;

        // Base directory dari script ini
        $baseDir = dirname(__FILE__);

        $logoPath = null;

        // Cek logo dari database (tersimpan sebagai 'uploads/logo/namafile.png')
        if (!empty($this->schoolLogo)) {
            $path = $baseDir . '/' . $this->schoolLogo;
            if (file_exists($path) && @getimagesize($path) !== false) {
                $logoPath = $path;
            }
        }

        // Fallback: ambil file pertama dari folder uploads/logo/
        if (!$logoPath) {
            $logoDir = $baseDir . '/uploads/logo/';
            if (is_dir($logoDir)) {
                $files = glob($logoDir . '*.{jpg,jpeg,png,gif}', GLOB_BRACE);
                if (!empty($files) && @getimagesize($files[0]) !== false) {
                    $logoPath = $files[0];
                }
            }
        }

        // Tampilkan logo
        if ($logoPath) {
            $this->Image($logoPath, $leftMargin, 10, 22, 22);
        } else {
            // Placeholder jika logo tidak ada
            $this->SetXY($leftMargin, 10);
            $this->SetFont('Helvetica', 'B', 10);
            $this->Cell(22, 22, 'LOGO', 1, 0, 'C');
        }

        // Header Teks
        $this->SetXY($leftMargin + 26, 10);
        $this->SetFont('Helvetica', 'B', 14);
        $this->Cell(0, 6, 'PEMERINTAH KABUPATEN/KOTA CONTOH', 0, 1, 'C');

        $this->SetX($leftMargin + 26);
        $this->SetFont('Helvetica', 'B', 16);
        $this->Cell(0, 8, strtoupper($this->schoolName), 0, 1, 'C');

        $this->SetX($leftMargin + 26);
        $this->SetFont('Helvetica', '', 9);
        $this->Cell(0, 5, 'NSS: ' . ($this->nss ?? '-') . '   NPSN: ' . ($this->npsn ?? '-'), 0, 1, 'C');

        $this->SetX($leftMargin + 26);
        $this->SetFont('Helvetica', '', 8);
        $this->MultiCell(0, 4, $this->schoolAddress . ($this->kodePos ? ' Kode Pos: ' . $this->kodePos : ''), 0, 'C');

        if ($this->telepon || $this->email || $this->website) {
            $this->SetX($leftMargin + 26);
            $this->SetFont('Helvetica', '', 8);
            $kontak = [];
            if ($this->telepon)
                $kontak[] = 'Telp. ' . $this->telepon;
            if ($this->email)
                $kontak[] = 'Email: ' . $this->email;
            if ($this->website)
                $kontak[] = 'Website: ' . $this->website;
            $this->Cell(0, 4, implode(' | ', $kontak), 0, 1, 'C');
        }

        // Garis Double
        $y = $this->GetY() + 2;
        $this->SetLineWidth(0.8);
        $this->Line($leftMargin, $y, 190, $y);
        $this->SetLineWidth(0.3);
        $this->Line($leftMargin, $y + 1.5, 190, $y + 1.5);
        $this->Ln(8);
    }

    // Footer
    function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Helvetica', 'I', 7);
        $this->SetTextColor(128, 128, 128);
        $this->Cell(0, 10, 'Dokumen ini dicetak secara elektronik pada: ' . date('d/m/Y H:i:s') . ' WIB', 0, 0, 'L');
        $this->Cell(0, 10, 'Halaman ' . $this->PageNo(), 0, 0, 'R');
    }
}

// ============================================
// GENERATE PDF
// ============================================

$pdf = new SKL_PDF();
$pdf->setSchoolInfo($siswa);
$pdf->SetLeftMargin(20);
$pdf->SetRightMargin(20);
$pdf->SetTopMargin(10);
$pdf->AddPage();
$pdf->SetAutoPageBreak(true, 20);

// Judul Surat
$pdf->SetFont('Helvetica', 'B', 14);
$pdf->Cell(0, 10, 'SURAT KETERANGAN LULUS', 0, 1, 'C');
$pdf->SetFont('Helvetica', '', 10);
$pdf->Cell(0, 6, 'Nomor: ' . ($siswa['no_ijazah'] ?? 'SKL/' . date('Y') . '/' . str_pad($siswa['id'], 4, '0', STR_PAD_LEFT)), 0, 1, 'C');
$pdf->Ln(5);

// Pembuka
$pdf->SetFont('Helvetica', '', 11);
$pdf->MultiCell(0, 6, 'Yang bertanda tangan di bawah ini, Kepala ' . $siswa['nama_sekolah'] . ', menerangkan bahwa:', 0, 'J');
$pdf->Ln(4);

// Data Siswa - Format Tabel Rapi
$pdf->SetFont('Helvetica', '', 11);

// Fungsi untuk baris data
function dataRow($pdf, $label, $value, $width1 = 50, $width2 = 5, $width3 = 0)
{
    $pdf->SetFont('Helvetica', '', 11);
    $pdf->Cell($width1, 7, $label, 0, 0);
    $pdf->Cell($width2, 7, ':', 0, 0);
    $pdf->SetFont('Helvetica', 'B', 11);
    $pdf->Cell($width3 > 0 ? $width3 : 0, 7, $value, 0, 1);
}

// Data Siswa
dataRow($pdf, 'Nama', $siswa['nama']);
dataRow($pdf, 'NISN', $siswa['nisn']);
dataRow($pdf, 'Tempat, Tgl. Lahir', ($siswa['tempat_lahir'] ?? '-') . ', ' . formatTanggalIndonesia($siswa['tgl_lahir']));
dataRow($pdf, 'Program Keahlian', $siswa['jurusan'] ?? '-');
dataRow($pdf, 'Kelas', $siswa['kelas'] ?? '-');
$pdf->Ln(5);

// Isi Surat
$pdf->SetFont('Helvetica', '', 11);
$pdf->MultiCell(0, 6, 'Adalah benar-benar siswa/siswi dari ' . $siswa['nama_sekolah'] . ', dan telah menyelesaikan pendidikan serta dinyatakan:', 0, 'J');
$pdf->Ln(3);

// Status Lulus
$pdf->SetFont('Helvetica', 'B', 12);
$pdf->SetTextColor(0, 128, 0);
$pdf->Cell(0, 8, 'LULUS', 0, 1, 'C');
$pdf->SetTextColor(0, 0, 0);
$pdf->Ln(3);

// Informasi Kelulusan
$pdf->SetFont('Helvetica', '', 11);
$pdf->Cell(50, 7, 'Tahun Pelajaran', 0, 0);
$pdf->Cell(5, 7, ':', 0, 0);
$pdf->SetFont('Helvetica', 'B', 11);
$pdf->Cell(0, 7, date('Y') . '/' . (date('Y') + 1), 0, 1);

$pdf->SetFont('Helvetica', '', 11);
$pdf->Cell(50, 7, 'Nilai Rata-Rata Ijazah', 0, 0);
$pdf->Cell(5, 7, ':', 0, 0);
$pdf->SetFont('Helvetica', 'B', 11);
$pdf->Cell(0, 7, number_format($siswa['nilai_akhir'], 2), 0, 1);
$pdf->Ln(6);

// Tabel Nilai
if (!empty($nilaiSiswa)) {
    $pdf->SetFont('Helvetica', 'B', 10);
    $pdf->Cell(0, 7, 'DAFTAR NILAI:', 0, 1, 'L');
    $pdf->Ln(2);

    // Header tabel
    $pdf->SetFont('Helvetica', 'B', 9);
    $pdf->SetFillColor(240, 240, 240);
    $pdf->Cell(8, 8, 'No', 1, 0, 'C', true);
    $pdf->Cell(95, 8, 'Mata Pelajaran', 1, 0, 'C', true);
    $pdf->Cell(25, 8, 'Semester', 1, 0, 'C', true);
    $pdf->Cell(22, 8, 'Nilai', 1, 1, 'C', true);

    // Data nilai
    $pdf->SetFont('Helvetica', '', 9);
    $no = 1;
    $totalNilai = 0;
    foreach ($nilaiSiswa as $nilai) {
        $pdf->Cell(8, 7, $no++, 1, 0, 'C');
        $pdf->Cell(95, 7, $nilai['mata_pelajaran'], 1, 0);
        $pdf->Cell(25, 7, $nilai['semester'], 1, 0, 'C');
        $pdf->Cell(22, 7, number_format($nilai['nilai'], 0), 1, 1, 'C');
        $totalNilai += $nilai['nilai'];
    }

    // Rata-rata
    $rataRata = count($nilaiSiswa) > 0 ? $totalNilai / count($nilaiSiswa) : 0;
    $pdf->SetFont('Helvetica', 'B', 9);
    $pdf->Cell(128, 7, 'RATA-RATA', 1, 0, 'C', true);
    $pdf->Cell(22, 7, number_format($rataRata, 2), 1, 1, 'C', true);
    $pdf->Ln(6);
}

// Penutup
$pdf->SetFont('Helvetica', '', 11);
$pdf->MultiCell(0, 6, 'Demikian surat keterangan ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.', 0, 'J');
$pdf->Ln(12);

// Tanda Tangan
$pdf->SetFont('Helvetica', '', 11);
$pdf->Cell(95, 6, '', 0, 0);
$pdf->Cell(0, 6, formatTanggalIndonesia(date('Y-m-d')), 0, 1, 'C');

$pdf->Cell(95, 6, '', 0, 0);
$pdf->SetFont('Helvetica', 'B', 11);
$pdf->Cell(0, 6, 'Kepala Sekolah,', 0, 1, 'C');
$pdf->Ln(22);

$pdf->Cell(95, 6, '', 0, 0);
$pdf->SetFont('Helvetica', 'B', 11);
$pdf->Cell(0, 6, $siswa['kepala_sekolah'], 0, 1, 'C');

$pdf->Cell(95, 6, '', 0, 0);
$pdf->SetFont('Helvetica', '', 10);
$pdf->Cell(0, 6, 'NIP. ' . $siswa['nip_kepala_sekolah'], 0, 1, 'C');

// Output PDF
$filename = 'SKL_' . str_replace([' ', "'"], '_', $siswa['nama']) . '_' . $siswa['nisn'] . '.pdf';
$pdf->Output('D', $filename); // 'D' untuk download, 'I' untuk inline display
