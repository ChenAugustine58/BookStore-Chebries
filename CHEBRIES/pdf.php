<?php
// Pembuat PDF sederhana (tanpa library), huruf Courier ukuran 9, tiap baris turun 12.
// Struk kecil 1 halaman : echo buatPdf($daftarBaris);
// Kertas A4 (laporan)   : echo buatPdf($daftarBaris, 595, 80, 842);   // otomatis pindah halaman
function buatPdf($baris, $lebar = 226, $maks = 36, $tinggiTetap = 0) {
    // Bagi baris ke halaman-halaman
    if ($tinggiTetap > 0) {
        $tinggi = $tinggiTetap;
        $halaman = array_chunk($baris, (int) (($tinggi - 50) / 12));
    } else {
        $tinggi = 40 + count($baris) * 12;   // tinggi kertas mengikuti jumlah baris
        $halaman = [$baris];
    }

    // Susunan file PDF: objek 1 = katalog, 2 = daftar halaman, 3 = font,
    // lalu tiap halaman memakai 2 objek (halaman + isinya)
    $objek = [];
    $kids = "";
    foreach ($halaman as $i => $barisHalaman) {
        $noHalaman = 4 + $i * 2;
        $kids .= "$noHalaman 0 R ";

        $isi = "BT /F1 9 Tf 12 TL 16 " . ($tinggi - 13) . " Td\n";
        foreach ($barisHalaman as $teks) {
            $teks = preg_replace('/[^\x20-\x7E]/', '?', $teks);    // buang karakter aneh
            $teks = substr($teks, 0, $maks);                       // potong kalau terlalu panjang
            $teks = str_replace(["\\", "(", ")"], ["\\\\", "\\(", "\\)"], $teks);
            $isi .= "($teks) '\n";
        }
        $isi .= "ET";

        $objek[$noHalaman] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 $lebar $tinggi] /Contents " . ($noHalaman + 1) . " 0 R /Resources << /Font << /F1 3 0 R >> >> >>";
        $objek[$noHalaman + 1] = "<< /Length " . strlen($isi) . " >>\nstream\n$isi\nendstream";
    }
    $objek[1] = "<< /Type /Catalog /Pages 2 0 R >>";
    $objek[2] = "<< /Type /Pages /Kids [$kids] /Count " . count($halaman) . " >>";
    $objek[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>";
    ksort($objek);

    $pdf = "%PDF-1.4\n";
    $posisi = [];
    foreach ($objek as $no => $isiObjek) {
        $posisi[$no] = strlen($pdf);
        $pdf .= "$no 0 obj\n$isiObjek\nendobj\n";
    }

    // Daftar posisi objek (xref) supaya PDF reader bisa menemukan tiap objek
    $jumlah = count($objek) + 1;
    $xref = strlen($pdf);
    $pdf .= "xref\n0 $jumlah\n0000000000 65535 f \n";
    foreach ($posisi as $p) {
        $pdf .= sprintf("%010d 00000 n \n", $p);
    }
    $pdf .= "trailer\n<< /Size $jumlah /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";

    return $pdf;
}
