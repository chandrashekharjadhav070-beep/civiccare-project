<?php

namespace App\Services;

use App\Models\Complaint;
use App\Models\User;

class ComplaintPdfService
{
    public function generate(Complaint $complaint, ?User $citizen = null): string
    {
        $trackingId = (string) ($complaint->tracking_id ?? 'N/A');
        $submittedAt = $complaint->created_at
            ? $complaint->created_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') . ' IST'
            : date('d M Y, h:i A') . ' IST';
        $citizenName = (string) ($complaint->user_name ?? ($citizen?->name ?? 'Citizen'));
        $citizenEmail = (string) ($citizen?->email ?? 'Registered Citizen');
        $citizenPhone = (string) ($citizen?->phone ?? 'N/A');
        $citizenJurisdiction = $citizen ? $citizen->formattedLocation() : '';
        if ($citizenJurisdiction === '') {
            $citizenJurisdiction = (string) ($complaint->location ?? 'N/A');
        }

        $attachments = is_array($complaint->attachments) ? $complaint->attachments : [];
        $evidenceSummary = count($attachments) > 0
            ? count($attachments) . ' file(s) attached: ' . implode(', ', array_map(fn ($a) => $a['name'] ?? 'file', $attachments))
            : 'No media attachments uploaded';

        $stream = "";

        // Page border (A4: 595 x 842 pt)
        $stream .= "0.12 0.23 0.37 RG 1.8 w 28 28 539 786 re S\n";
        $stream .= "0.75 0.78 0.82 RG 0.6 w 34 34 527 774 re S\n";

        // Top Navy Header Banner
        $stream .= "0.10 0.22 0.38 rg 34 734 527 74 re f\n";
        $stream .= $this->text(52, 780, "CIVICCARE MUNICIPAL GRIEVANCE PORTAL", 16, true, "1 1 1");
        $stream .= $this->text(52, 760, "OFFICIAL COMPLAINT SUBMISSION ACKNOWLEDGEMENT RECEIPT", 10, true, "0.85 0.92 1");
        $stream .= $this->text(52, 744, "AI-Based Online Complaint & Grievance Management System  |  civiccare-project.onrender.com", 8.5, false, "0.80 0.88 0.98");

        // Tracking ID Highlight Strip
        $stream .= "0.94 0.96 0.99 rg 46 688 503 34 re f\n";
        $stream .= "0.70 0.78 0.88 RG 0.8 w 46 688 503 34 re S\n";
        $stream .= $this->text(58, 701, "TRACKING ID: " . $trackingId, 13, true, "0.08 0.20 0.42");
        $stream .= $this->text(330, 702, "DATE: " . $submittedAt, 9.5, true, "0.15 0.15 0.15");

        // Section 1: Citizen & Complaint Metadata Table
        $y = 666;
        $stream .= $this->text(46, $y, "1. COMPLAINT & CITIZEN DETAILS", 11, true, "0.10 0.22 0.38");
        $y -= 8;
        $stream .= "0.10 0.22 0.38 RG 1 w 46 {$y} m 549 {$y} l S\n";
        $y -= 20;

        $rows = [
            ["Citizen Name", $citizenName, "Current Status", (string) ($complaint->status ?? 'Submitted')],
            ["Email Address", $citizenEmail, "Priority Level", (string) ($complaint->priority ?? 'Medium')],
            ["Phone Number", $citizenPhone, "Department / Category", (string) ($complaint->category_name ?? 'General')],
            ["AI Classification", (string) ($complaint->ai_suggested_category ?: 'Manual / Direct'), "Evidence Uploaded", count($attachments) . " file(s)"],
        ];

        foreach ($rows as $row) {
            $stream .= "0.97 0.98 0.99 rg 46 " . ($y - 6) . " 503 22 re f\n";
            $stream .= "0.84 0.86 0.90 RG 0.5 w 46 " . ($y - 6) . " 503 22 re S\n";
            $stream .= $this->text(54, $y + 1, $row[0] . ":", 9, true, "0.25 0.25 0.25");
            $stream .= $this->text(148, $y + 1, $this->clip($row[1], 24), 9.5, false, "0.05 0.05 0.05");
            $stream .= $this->text(302, $y + 1, $row[2] . ":", 9, true, "0.25 0.25 0.25");
            $stream .= $this->text(412, $y + 1, $this->clip($row[3], 22), 9.5, true, "0.08 0.20 0.38");
            $y -= 24;
        }

        // Single-width rows for Location, Title, Evidence
        $wideRows = [
            ["Incident Location", (string) ($complaint->location ?? 'N/A')],
            ["Registered Area", $citizenJurisdiction],
            ["Complaint Title", (string) ($complaint->title ?? 'N/A')],
            ["Attached Media", $evidenceSummary],
        ];
        foreach ($wideRows as $wRow) {
            $stream .= "1 1 1 rg 46 " . ($y - 6) . " 503 22 re f\n";
            $stream .= "0.84 0.86 0.90 RG 0.5 w 46 " . ($y - 6) . " 503 22 re S\n";
            $stream .= $this->text(54, $y + 1, $wRow[0] . ":", 9, true, "0.25 0.25 0.25");
            $stream .= $this->text(154, $y + 1, $this->clip($wRow[1], 70), 9.5, false, "0.05 0.05 0.05");
            $y -= 24;
        }

        // Section 2: Complaint Description Box
        $y -= 10;
        $stream .= $this->text(46, $y, "2. DETAILED DESCRIPTION", 11, true, "0.10 0.22 0.38");
        $y -= 8;
        $stream .= "0.10 0.22 0.38 RG 1 w 46 {$y} m 549 {$y} l S\n";

        $descLines = $this->wrapText((string) ($complaint->description ?? ''), 86, 10);
        $boxH = max(72, count($descLines) * 14 + 22);
        $boxBottom = $y - $boxH - 6;
        $stream .= "0.98 0.98 0.99 rg 46 {$boxBottom} 503 {$boxH} re f\n";
        $stream .= "0.82 0.85 0.88 RG 0.6 w 46 {$boxBottom} 503 {$boxH} re S\n";

        $ty = $y - 22;
        foreach ($descLines as $line) {
            $stream .= $this->text(56, $ty, $line, 9.5, false, "0.10 0.10 0.10");
            $ty -= 14;
        }

        // Section 3: Official Remarks & Digital Submission Stamp
        $stampBaseY = max(145, $boxBottom - 135);
        $stream .= $this->text(46, $stampBaseY + 95, "3. OFFICIAL ACKNOWLEDGEMENT & VERIFICATION", 11, true, "0.10 0.22 0.38");
        $stream .= "0.10 0.22 0.38 RG 1 w 46 " . ($stampBaseY + 87) . " m 549 " . ($stampBaseY + 87) . " l S\n";

        $stream .= $this->text(46, $stampBaseY + 64, "Status Remarks:", 9.5, true, "0.20 0.20 0.20");
        $remarkLines = $this->wrapText((string) ($complaint->admin_remarks ?? 'Complaint registered and awaiting review.'), 46, 3);
        $ry = $stampBaseY + 48;
        foreach ($remarkLines as $rl) {
            $stream .= $this->text(46, $ry, $rl, 9.5, false, "0.15 0.15 0.15");
            $ry -= 14;
        }
        $stream .= $this->text(46, $stampBaseY + 2, "Citizen can track live updates anytime at:", 8.5, false, "0.35 0.35 0.35");
        $stream .= $this->text(46, $stampBaseY - 12, "https://civiccare-project.onrender.com/track?tracking_id=" . $trackingId, 8.5, true, "0.10 0.28 0.56");

        // --- OFFICIAL CIRCULAR CRIMSON DIGITAL SUBMISSION STAMP (Lower Right) ---
        $cx = 460;
        $cy = $stampBaseY + 22;
        $stream .= $this->drawCircle($cx, $cy, 58, "0.72 0.11 0.11", 2.2);
        $stream .= $this->drawCircle($cx, $cy, 52, "0.72 0.11 0.11", 0.9);
        // Inner horizontal stamp ribbon
        $stream .= "1 0.96 0.96 rg " . ($cx - 56) . " " . ($cy - 14) . " 112 28 re f\n";
        $stream .= "0.72 0.11 0.11 RG 1.4 w " . ($cx - 56) . " " . ($cy - 14) . " 112 28 re S\n";
        $stream .= $this->text($cx - 38, $cy + 26, "CIVICCARE PORTAL", 7.8, true, "0.72 0.11 0.11");
        $stream .= $this->text($cx - 37, $cy - 4, "SUBMITTED", 12, true, "0.72 0.11 0.11");
        $stream .= $this->text($cx - 32, $cy - 28, $trackingId, 7.5, true, "0.72 0.11 0.11");
        $stream .= $this->text($cx - 34, $cy - 40, date('d-m-Y'), 7.2, false, "0.72 0.11 0.11");

        // Footer Note
        $stream .= "0.78 0.80 0.84 RG 0.6 w 46 68 m 549 68 l S\n";
        $stream .= $this->text(46, 52, "This is an electronically generated official receipt from CivicCare Municipal Grievance Portal. No physical signature required.", 8, false, "0.40 0.40 0.40");
        $stream .= $this->text(46, 40, "Generated on: " . date('d M Y, h:i A') . "  |  Document Ref: " . $trackingId, 8, false, "0.45 0.45 0.45");

        return $this->assemblePdf($stream);
    }

    private function text(float $x, float $y, string $str, float $size, bool $bold, string $rgb): string
    {
        $font = $bold ? "/F2" : "/F1";
        $safe = $this->escapePdf($this->toAscii($str));
        return "BT {$rgb} rg {$font} {$size} Tf {$x} {$y} Td ({$safe}) Tj ET\n";
    }

    private function drawCircle(float $cx, float $cy, float $r, string $rgb, float $width): string
    {
        $k = 0.5522847498 * $r;
        $x0 = $cx + $r; $y0 = $cy;
        $s = "{$rgb} RG {$width} w ";
        $s .= sprintf("%.2f %.2f m ", $x0, $y0);
        $s .= sprintf("%.2f %.2f %.2f %.2f %.2f %.2f c ", $cx + $r, $cy + $k, $cx + $k, $cy + $r, $cx, $cy + $r);
        $s .= sprintf("%.2f %.2f %.2f %.2f %.2f %.2f c ", $cx - $k, $cy + $r, $cx - $r, $cy + $k, $cx - $r, $cy);
        $s .= sprintf("%.2f %.2f %.2f %.2f %.2f %.2f c ", $cx - $r, $cy - $k, $cx - $k, $cy - $r, $cx, $cy - $r);
        $s .= sprintf("%.2f %.2f %.2f %.2f %.2f %.2f c S\n", $cx + $k, $cy - $r, $cx + $r, $cy - $k, $cx + $r, $cy);
        return $s;
    }

    private function toAscii(string $s): string
    {
        $s = str_replace(["\r\n", "\r", "\n"], " ", $s);
        $s = preg_replace('/[^\x20-\x7E]/', ' ', $s);
        return trim(preg_replace('/\s+/', ' ', (string) $s));
    }

    private function escapePdf(string $s): string
    {
        return str_replace(["\\", "(", ")"], ["\\\\", "\\(", "\\)"], $s);
    }

    private function clip(string $s, int $max): string
    {
        $s = $this->toAscii($s);
        return strlen($s) > $max ? substr($s, 0, $max - 3) . '...' : $s;
    }

    private function wrapText(string $s, int $width, int $maxLines): array
    {
        $clean = $this->toAscii($s);
        if ($clean === '') {
            return ['N/A'];
        }
        $lines = explode("\n", wordwrap($clean, $width, "\n", true));
        if (count($lines) > $maxLines) {
            $lines = array_slice($lines, 0, $maxLines);
            $lines[$maxLines - 1] = $this->clip($lines[$maxLines - 1], $width);
        }
        return $lines;
    }

    private function assemblePdf(string $stream): string
    {
        $objs = [];
        $objs[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objs[2] = "<< /Type /Pages /Kids [3 0 R] /Count 1 >>";
        $objs[3] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>";
        $objs[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
        $objs[5] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>";
        $objs[6] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream";

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objs as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objs) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objs); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";
        return $pdf;
    }
}
