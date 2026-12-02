<?php

declare(strict_types=1);

namespace OCA\KdvnOpinion\Service;

/**
 * Builds a minimal .xlsx: one sheet, text cells only (inline strings, so a cell such as "=1+1" is shown as text and
 * never calculated), bold header row, wrapped text, per-column widths. Copy of kdvn_rooms' writer with widths and wrapping.
 */
class SheetWriter {
	/**
	 * @param string[][] $rows first row = header
	 * @param int[] $widths column widths in characters, by column index
	 */
	public function build(array $rows, string $sheetName = 'Sheet1', array $widths = []): string {
		$tmp = tempnam(sys_get_temp_dir(), 'kdvnopinion');
		$zip = new \ZipArchive();
		if ($tmp === false || $zip->open($tmp, \ZipArchive::OVERWRITE) !== true) {
			throw new \RuntimeException('Cannot build the Excel file.');
		}
		$zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
			. '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
			. '<Default Extension="xml" ContentType="application/xml"/>'
			. '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
			. '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
			. '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
			. '</Types>');
		$zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
			. '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
			. '</Relationships>');
		$zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
			. '<sheets><sheet name="' . htmlspecialchars($sheetName, ENT_XML1) . '" sheetId="1" r:id="rId1"/></sheets></workbook>');
		$zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
			. '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
			. '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
			. '</Relationships>');
		$zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
			. '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
			. '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
			. '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
			. '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
			. '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf></cellXfs>'
			. '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
			. '</styleSheet>');

		$xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . $this->cols($widths) . '<sheetData>';
		foreach ($rows as $r => $row) {
			$xml .= '<row r="' . ($r + 1) . '">';
			foreach ($row as $c => $value) {
				$ref = $this->columnName($c) . ($r + 1);
				$xml .= '<c r="' . $ref . '" t="inlineStr"' . ($r === 0 ? ' s="1"' : '') . '><is><t xml:space="preserve">'
					. htmlspecialchars((string)$value, ENT_XML1 | ENT_SUBSTITUTE) . '</t></is></c>';
			}
			$xml .= '</row>';
		}
		$xml .= '</sheetData></worksheet>';
		$zip->addFromString('xl/worksheets/sheet1.xml', $xml);
		$zip->close();
		$bytes = (string)file_get_contents($tmp);
		unlink($tmp);
		return $bytes;
	}

	/** @param int[] $widths */
	private function cols(array $widths): string {
		if ($widths === []) {
			return '<cols><col min="1" max="12" width="22" customWidth="1"/></cols>';
		}
		$xml = '<cols>';
		foreach (array_values($widths) as $i => $w) {
			$xml .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . (int)$w . '" customWidth="1"/>';
		}
		return $xml . '</cols>';
	}

	private function columnName(int $index): string {
		$name = '';
		for ($n = $index + 1; $n > 0; $n = intdiv($n - 1, 26)) {
			$name = chr(65 + ($n - 1) % 26) . $name;
		}
		return $name;
	}
}
