<?php
/* Planilha .xlsx mínima (uma aba, textos, cabeçalho em negrito), sem depender de extensões do PHP:
   o pacote ZIP é montado aqui mesmo, com os arquivos guardados sem compressão. */

final class Xlsx {
  // $headers: títulos das colunas; $rows: lista de linhas (cada uma, lista de textos); devolve os bytes do arquivo
  static function build($sheetName, array $headers, array $rows) {
    $all = array_merge([$headers], $rows);
    $cols = max(array_map('count', $all));
    $widths = array_fill(0, $cols, 10);
    foreach ($all as $r) foreach (array_values($r) as $i => $v) {
      $longest = max(array_map(fn($l) => mb_strlen($l), explode("\n", (string)$v)) ?: [0]);
      $widths[$i] = min(70, max($widths[$i], $longest + 2));
    }
    $colXml = '';
    foreach ($widths as $i => $w) $colXml .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';
    $rowXml = '';
    foreach ($all as $ri => $r) {
      $rowXml .= '<row r="' . ($ri + 1) . '">';
      foreach (array_values($r) as $ci => $v) {
        $ref = self::col($ci) . ($ri + 1);
        $rowXml .= '<c r="' . $ref . '" t="inlineStr" s="' . ($ri === 0 ? 1 : 2) . '"><is><t xml:space="preserve">' . self::esc($v) . '</t></is></c>';
      }
      $rowXml .= '</row>';
    }
    $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
      . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
      . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
      . '<cols>' . $colXml . '</cols><sheetData>' . $rowXml . '</sheetData></worksheet>';
    $name = self::esc(mb_substr(preg_replace('/[\[\]\*\?\/\\\\:]/u', ' ', $sheetName), 0, 31) ?: 'Planilha');
    $files = [
      '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '</Types>',
      '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>',
      'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="' . $name . '" sheetId="1" r:id="rId1"/></sheets></workbook>',
      'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>',
      // estilos: 0 padrão; 1 cabeçalho (negrito, fundo verde-claro); 2 texto com quebra de linha, alinhado ao topo
      'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FF00626D"/><name val="Calibri"/></font></fonts>'
        . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFE1F0F1"/><bgColor indexed="64"/></patternFill></fill></fills>'
        . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"><alignment vertical="top" wrapText="1"/></xf>'
        . '<xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf></cellXfs>'
        . '</styleSheet>',
      'xl/worksheets/sheet1.xml' => $sheet,
    ];
    return self::zip($files);
  }

  private static function col($i) { $s = ''; for ($i++; $i > 0; $i = intdiv($i - 1, 26)) $s = chr(65 + ($i - 1) % 26) . $s; return $s; }
  // escapa para XML e tira caracteres de controle que o Excel recusa
  private static function esc($v) {
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', (string)$v);
    return htmlspecialchars($v, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8');
  }
  // ZIP sem compressão (método "store")
  private static function zip(array $files) {
    $out = ''; $dir = ''; $n = 0;
    $t = getdate(); $time = ($t['hours'] << 11) | ($t['minutes'] << 5) | intdiv($t['seconds'], 2);
    $date = (($t['year'] - 1980) << 9) | ($t['mon'] << 5) | $t['mday'];
    foreach ($files as $name => $data) {
      $crc = crc32($data); $len = strlen($data); $off = strlen($out);
      $out .= pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0800, 0, $time, $date, $crc, $len, $len, strlen($name), 0) . $name . $data;
      $dir .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0x0800, 0, $time, $date, $crc, $len, $len, strlen($name), 0, 0, 0, 0, 0, $off) . $name;
      $n++;
    }
    return $out . $dir . pack('VvvvvVVv', 0x06054b50, 0, 0, $n, $n, strlen($dir), strlen($out), 0);
  }
}
