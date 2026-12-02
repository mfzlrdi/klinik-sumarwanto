<?php

namespace App\Support;

class PenulisXlsx
{
    /**
     * @param  array<int, array<int, string|int|float|null>>  $baris
     */
    public static function buat(array $baris, string $namaSheet = 'Analitik'): string
    {
        $berkas = [
            '[Content_Types].xml' => self::contentTypes(),
            '_rels/.rels' => self::relsUtama(),
            'xl/workbook.xml' => self::workbook($namaSheet),
            'xl/_rels/workbook.xml.rels' => self::relsWorkbook(),
            'xl/styles.xml' => self::styles(),
            'xl/worksheets/sheet1.xml' => self::sheetXml($baris),
        ];

        return self::zip($berkas);
    }

    /**
     * @param  array<int, array<int, string|int|float|null>>  $baris
     */
    private static function sheetXml(array $baris): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<cols><col min="1" max="1" width="42" customWidth="1"/><col min="2" max="6" width="18" customWidth="1"/></cols>'
            .'<sheetData>';

        foreach ($baris as $indeks => $barisData) {
            $nomor = $indeks + 1;
            $xml .= '<row r="'.$nomor.'">';

            foreach (array_values($barisData) as $kolomIndeks => $nilai) {
                if ($nilai === null || $nilai === '') {
                    continue;
                }

                $referensi = self::kolom($kolomIndeks + 1).$nomor;

                if (is_int($nilai) || is_float($nilai)) {
                    $xml .= '<c r="'.$referensi.'"><v>'.$nilai.'</v></c>';
                } else {
                    $teks = htmlspecialchars((string) $nilai, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $xml .= '<c r="'.$referensi.'" t="inlineStr"><is><t xml:space="preserve">'.$teks.'</t></is></c>';
                }
            }

            $xml .= '</row>';
        }

        return $xml.'</sheetData></worksheet>';
    }

    private static function kolom(int $nomor): string
    {
        $huruf = '';

        while ($nomor > 0) {
            $sisa = ($nomor - 1) % 26;
            $huruf = chr(65 + $sisa).$huruf;
            $nomor = intdiv($nomor - 1, 26);
        }

        return $huruf;
    }

    /**
     * @param  array<string, string>  $berkas
     */
    private static function zip(array $berkas): string
    {
        $lokal = '';
        $pusat = '';
        $offset = 0;
        $waktu = 0;
        $tanggal = ((2026 - 1980) << 9) | (1 << 5) | 1;

        foreach ($berkas as $nama => $isi) {
            $crc = crc32($isi);
            $terkompresi = gzdeflate($isi, 9);
            $ukuranAsli = strlen($isi);
            $ukuranKompres = strlen($terkompresi);

            $headerLokal = pack('VvvvvvVVVvv', 0x04034B50, 20, 0x0800, 8, $waktu, $tanggal, $crc, $ukuranKompres, $ukuranAsli, strlen($nama), 0);
            $lokal .= $headerLokal.$nama.$terkompresi;

            $headerPusat = pack('VvvvvvvVVVvvvvvVV', 0x02014B50, 20, 20, 0x0800, 8, $waktu, $tanggal, $crc, $ukuranKompres, $ukuranAsli, strlen($nama), 0, 0, 0, 0, 0, $offset);
            $pusat .= $headerPusat.$nama;

            $offset += strlen($headerLokal) + strlen($nama) + $ukuranKompres;
        }

        $akhir = pack('VvvvvVVv', 0x06054B50, 0, 0, count($berkas), count($berkas), strlen($pusat), strlen($lokal), 0);

        return $lokal.$pusat.$akhir;
    }

    private static function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>';
    }

    private static function relsUtama(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';
    }

    private static function workbook(string $namaSheet): string
    {
        $nama = htmlspecialchars($namaSheet, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.$nama.'" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';
    }

    private static function relsWorkbook(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private static function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="1"><font><sz val="11"/><color theme="1"/><name val="Calibri"/><family val="2"/><scheme val="minor"/></font></fonts>'
            .'<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/></cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'<dxfs count="0"/>'
            .'<tableStyles count="0" defaultTableStyle="TableStyleMedium2" defaultPivotStyle="PivotStyleLight16"/>'
            .'</styleSheet>';
    }
}
