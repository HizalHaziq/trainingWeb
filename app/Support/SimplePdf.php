<?php

namespace App\Support;

/**
 * Lightweight, zero-dependency PHP PDF 1.4 generator for transaction receipts and certificates.
 * Produces clean, standards-compliant PDF documents with text, boxes, lines, tables, and watermarks.
 */
class SimplePdf
{
    protected array $objects = [];

    protected array $offsets = [];

    protected int $nextObjectNumber = 1;

    protected string $contentStream = '';

    protected float $pageWidth = 595.28; // A4 portrait points (72 dpi)

    protected float $pageHeight = 841.89;

    public function __construct()
    {
        // Standard A4 setup
    }

    public function addWatermark(string $text): self
    {
        // Add semi-translucent, rotated diagonal watermark in Helvetica-Bold
        $this->contentStream .= "q\n";
        $this->contentStream .= "0.85 0.85 0.85 rg\n"; // Light gray
        $this->contentStream .= "BT\n";
        $this->contentStream .= "/F2 26 Tf\n"; // Bold font
        $this->contentStream .= "0.7071 0.7071 -0.7071 0.7071 120 250 Tm\n"; // 45 degree rotation
        $this->contentStream .= '('.self::escapeText($text).") Tj\n";
        $this->contentStream .= "ET\n";
        $this->contentStream .= "Q\n";

        return $this;
    }

    public function addRect(float $x, float $y, float $width, float $height, ?string $fillColor = null, ?string $strokeColor = null, float $lineWidth = 1.0): self
    {
        $this->contentStream .= "q\n";
        if ($lineWidth !== 1.0) {
            $this->contentStream .= sprintf("%.2f w\n", $lineWidth);
        }
        if ($fillColor !== null) {
            $this->contentStream .= $fillColor." rg\n";
        }
        if ($strokeColor !== null) {
            $this->contentStream .= $strokeColor." RG\n";
        }
        $this->contentStream .= sprintf("%.2f %.2f %.2f %.2f re\n", $x, $y, $width, $height);
        if ($fillColor !== null && $strokeColor !== null) {
            $this->contentStream .= "B\n";
        } elseif ($fillColor !== null) {
            $this->contentStream .= "f\n";
        } elseif ($strokeColor !== null) {
            $this->contentStream .= "S\n";
        }
        $this->contentStream .= "Q\n";

        return $this;
    }

    public function addLine(float $x1, float $y1, float $x2, float $y2, string $strokeColor = '0.7 0.7 0.7', float $lineWidth = 1.0): self
    {
        $this->contentStream .= "q\n";
        $this->contentStream .= sprintf("%.2f w\n", $lineWidth);
        $this->contentStream .= $strokeColor." RG\n";
        $this->contentStream .= sprintf("%.2f %.2f m %.2f %.2f l S\n", $x1, $y1, $x2, $y2);
        $this->contentStream .= "Q\n";

        return $this;
    }

    public function addText(float $x, float $y, string $text, float $size = 10, bool $bold = false, string $color = '0.1 0.15 0.2'): self
    {
        $font = $bold ? '/F2' : '/F1';
        $this->contentStream .= "q\n";
        $this->contentStream .= $color." rg\n";
        $this->contentStream .= "BT\n";
        $this->contentStream .= sprintf("%s %.2f Tf\n", $font, $size);
        $this->contentStream .= sprintf("%.2f %.2f Td\n", $x, $y);
        $this->contentStream .= '('.self::escapeText($text).") Tj\n";
        $this->contentStream .= "ET\n";
        $this->contentStream .= "Q\n";

        return $this;
    }

    public function addRightAlignedText(float $xRight, float $y, string $text, float $size = 10, bool $bold = false, string $color = '0.1 0.15 0.2'): self
    {
        // Approximate character width in points for standard Helvetica
        $charWidth = $bold ? ($size * 0.58) : ($size * 0.52);
        $estWidth = strlen($text) * $charWidth;
        $x = max(20.0, $xRight - $estWidth);

        return $this->addText($x, $y, $text, $size, $bold, $color);
    }

    public static function escapeText(string $text): string
    {
        // Sanitize ASCII/UTF-8 for standard Type 1 Helvetica font
        $text = iconv('UTF-8', 'Windows-1252//TRANSLIT', $text) ?: $text;
        $text = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);

        return $text;
    }

    public function output(): string
    {
        $out = "%PDF-1.4\n";

        // Object 1: Catalog
        $catalogObj = $this->allocateObject();
        // Object 2: Outlines
        $outlinesObj = $this->allocateObject();
        // Object 3: Pages
        $pagesObj = $this->allocateObject();
        // Object 4: Page 1
        $page1Obj = $this->allocateObject();
        // Object 5: Font 1 (Helvetica Regular)
        $font1Obj = $this->allocateObject();
        // Object 6: Font 2 (Helvetica Bold)
        $font2Obj = $this->allocateObject();
        // Object 7: Content stream
        $contentObj = $this->allocateObject();

        // 1: Catalog
        $this->recordOffset($catalogObj, strlen($out));
        $out .= sprintf("%d 0 obj\n<< /Type /Catalog /Pages %d 0 R /Outlines %d 0 R >>\nendobj\n", $catalogObj, $pagesObj, $outlinesObj);

        // 2: Outlines
        $this->recordOffset($outlinesObj, strlen($out));
        $out .= sprintf("%d 0 obj\n<< /Type /Outlines /Count 0 >>\nendobj\n", $outlinesObj);

        // 3: Pages
        $this->recordOffset($pagesObj, strlen($out));
        $out .= sprintf("%d 0 obj\n<< /Type /Pages /Kids [%d 0 R] /Count 1 >>\nendobj\n", $pagesObj, $page1Obj);

        // 4: Page 1
        $this->recordOffset($page1Obj, strlen($out));
        $out .= sprintf(
            "%d 0 obj\n<< /Type /Page /Parent %d 0 R /MediaBox [0 0 %.2f %.2f] /Contents %d 0 R /Resources << /Font << /F1 %d 0 R /F2 %d 0 R >> >> >>\nendobj\n",
            $page1Obj,
            $pagesObj,
            $this->pageWidth,
            $this->pageHeight,
            $contentObj,
            $font1Obj,
            $font2Obj
        );

        // 5: Font 1
        $this->recordOffset($font1Obj, strlen($out));
        $out .= sprintf("%d 0 obj\n<< /Type /Font /Subtype /Type1 /Name /F1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>\nendobj\n", $font1Obj);

        // 6: Font 2
        $this->recordOffset($font2Obj, strlen($out));
        $out .= sprintf("%d 0 obj\n<< /Type /Font /Subtype /Type1 /Name /F2 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>\nendobj\n", $font2Obj);

        // 7: Content stream
        $streamLen = strlen($this->contentStream);
        $this->recordOffset($contentObj, strlen($out));
        $out .= sprintf("%d 0 obj\n<< /Length %d >>\nstream\n%sendstream\nendobj\n", $contentObj, $streamLen, $this->contentStream);

        // Xref table
        $xrefOffset = strlen($out);
        $out .= sprintf("xref\n0 %d\n", $this->nextObjectNumber);
        $out .= "0000000000 65535 f \n";
        for ($i = 1; $i < $this->nextObjectNumber; $i++) {
            $out .= sprintf("%010d 00000 n \n", $this->offsets[$i]);
        }

        // Trailer
        $out .= sprintf("trailer\n<< /Size %d /Root %d 0 R >>\nstartxref\n%d\n%%%%EOF", $this->nextObjectNumber, $catalogObj, $xrefOffset);

        return $out;
    }

    protected function allocateObject(): int
    {
        return $this->nextObjectNumber++;
    }

    protected function recordOffset(int $objNumber, int $offset): void
    {
        $this->offsets[$objNumber] = $offset;
    }
}
