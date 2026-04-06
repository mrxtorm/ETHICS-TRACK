<?php
// $proposals is expected to be a PDOStatement or similar
?>
<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    
    <style>
        body { font-family: DejaVu Sans, Arial, Helvetica, sans-serif; font-size:12px; margin: 0; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #333; padding: 6px; text-align: left; }
        /* Make the header layout table invisible (no borders/background) */
        .header-table, .header-table td { border: none !important; background: transparent !important; }
        th { background: #f2f2f2; }
        /* Header logo sizing to prevent oversized images in PDF */
        .header-logo img { max-width: 110px; max-height: 110px; width: auto; height: auto; }
        /* Left logo — match the small right-side logos */
        .left-logo { width: 90px; height: auto; max-width: 90px; max-height: 90px; }
        /* Page number using CSS counters (supported by some HTML->PDF renderers) */
        .page-number:before { content: "Page " counter(page) " of " counter(pages); }
        .report-content { margin-top: 50px !important; }
            /* Title spacing */
            h1 { font-size: 18px; margin: 0px 0 0px 0; }
        
    </style>
</head>
<body>
    <?php
    // Resolve image paths for PDF generation and browser viewing
    $projectRoot = realpath(__DIR__ . '/../../..');
    function _report_path_for_pdf($fsPath) {
        $real = realpath($fsPath);
        if ($real === false) return $fsPath;
        $real = str_replace('\\', '/', $real);
        if (stripos(PHP_OS, 'WIN') === 0) return 'file:///' . ltrim($real, '/');
        return $real;
    }
    function _report_resolve_image($path, $projectRoot) {
        if (empty($path)) return '';
        if (file_exists($path)) return _report_path_for_pdf($path);
        if (strpos($path, '/') === 0 && !empty($_SERVER['DOCUMENT_ROOT'])) {
            $fs = rtrim($_SERVER['DOCUMENT_ROOT'], DIRECTORY_SEPARATOR) . $path;
            if (file_exists($fs)) return _report_path_for_pdf($fs);
        }
        $candidate = $projectRoot . DIRECTORY_SEPARATOR . ltrim($path, "\/\\");
        if (file_exists($candidate)) return _report_path_for_pdf($candidate);
        $basename = basename($path);
        $candidate2 = $projectRoot . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'Logo' . DIRECTORY_SEPARATOR . $basename;
        if (file_exists($candidate2)) return _report_path_for_pdf($candidate2);
        return $path;
    }
    $left_logo_src = _report_resolve_image($left_logo ?? 'assets/Logo/left.png', $projectRoot);
    $right_logo1_src = _report_resolve_image($right_logo1 ?? 'assets/Logo/center.png', $projectRoot);
    $right_logo2_src = _report_resolve_image($right_logo2 ?? 'assets/Logo/right.png', $projectRoot);
    ?>
    <?php $skip_header = isset($skip_header) ? $skip_header : false; ?>
    <?php if (empty($skip_header)): ?>
    <?php
        // Ensure enough top margin so fixed header does not overlap content
        echo '<style>.report-content { margin-top: 100px !important; }</style>';
    ?>
    <header class="report-header">
        <table class="header-table">
            <tr>
                <td style="width:90px; text-align:left;" class="header-logo">
                    <img src="<?= htmlspecialchars($left_logo_src) ?>" alt="Left Logo" class="left-logo">
                </td>
                <td style="text-align:left; padding-left:10px;">
                    <div style="font-size:11px; color:#333;"><?= htmlspecialchars($republic_line ?? 'Republic of the Philippines') ?></div>
                    <div class="org-name"><?= htmlspecialchars($org_name ?? 'BOHOL ISLAND STATE UNIVERSITY') ?></div>
                    <div class="org-sub"><?= htmlspecialchars($org_address ?? 'Candijay, Cogtong, Candijay, 6312 Bohol, Philippines') ?></div>
                    <div class="office-line"><?= htmlspecialchars($office_line ?? 'Research Office') ?></div>
                    <div class="motto"><?= htmlspecialchars($motto_line ?? 'Balance I Integrity I Stewardship I Uprightness') ?></div>
                    <?php if (!empty($report_subtitle)): ?><div style="margin-top:6px; font-weight:600; font-size:12px;"><?= htmlspecialchars($report_subtitle) ?></div><?php endif; ?>
                </td>
                <td style="width:240px; text-align:right;" class="header-logo">
                    <div style="display:flex; align-items:center; justify-content:flex-end; gap:12px;">
                        <img src="<?= htmlspecialchars($right_logo1_src) ?>" alt="Right Logo 1" style="width:90px; height:auto;">
                        <img src="<?= htmlspecialchars($right_logo2_src) ?>" alt="Right Logo 2" style="width:100px; height:auto;">
                    </div>
                </td>
            </tr>
        </table>
        <hr>
    </header>
    <?php endif; ?>

    <?php if (empty($skip_header)): ?>
    <footer class="report-footer">
        <div class="footer-inner">
            <div class="footer-left">Generated: <?= date('F d, Y') ?></div>
            <div class="footer-center"><?= htmlspecialchars($footer_note ?? 'Confidential — For internal use only') ?></div>
            <div class="footer-right"><span class="page-number"></span></div>
        </div>
    </footer>
    <?php endif; ?>

    <!-- PDF page numbering fallback: inject via PHP when available -->
    <?php if (isset($pdf) || isset($dompdf) || isset($mpdf)): ?>
    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->get_font("DejaVu Sans", "normal");
            $size = 10;
            $text = "Page {PAGE_NUM} of {PAGE_COUNT}";
            $width = $fontMetrics->getTextWidth($text, $font, $size);
            $x = ($pdf->get_width() - $width) - 40;
            $y = $pdf->get_height() - 30;
            $pdf->page_text($x, $y, $text, $font, $size, array(0,0,0));
        }
    </script>
    <?php endif; ?>

    <div class="report-content">
        <div style="height:8px;"></div>
        <h1><?= htmlspecialchars($report_title ?? 'Research Proposal Report') ?></h1>
        <div class="meta">&nbsp;</div>
        <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Category</th>
                <th>Author</th>
                <th>Position</th>
                <th>Department</th>
                <th>Course</th>
                <th>Submitted</th>
                <th>Reviewer</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($report_rows) && count($report_rows) > 0): foreach ($report_rows as $row): ?>
            <tr>
                <td><?= htmlspecialchars($row['id']) ?></td>
                <td><?= htmlspecialchars($row['research_title']) ?></td>
                <td><?= htmlspecialchars($row['category_name']) ?></td>
                <td><?= htmlspecialchars(trim((($row['author_first_name'] ?? '') . ' ' . ($row['author_last_name'] ?? ''))) ?: 'Unknown') ?></td>
                <td><?= htmlspecialchars($row['position'] ?? '') ?></td>
                <td><?= htmlspecialchars($row['department'] ?? '') ?></td>
                <td><?= htmlspecialchars($row['course'] ?? '') ?></td>
                <td><?= !empty($row['submitted_at']) ? date('F d, Y', strtotime($row['submitted_at'])) : '' ?></td>
                <td><?= htmlspecialchars($row['reviewer'] ?: 'Unassigned') ?></td>
                <td><?= htmlspecialchars($row['current_status']) ?></td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="10">No proposals found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
    </div>
</body>
</html>