<?php
defined('MOODLE_INTERNAL') || die();

if (!function_exists('local_sega_pdf_print_styles')) {
    function local_sega_pdf_print_styles(): string {
        return <<<CSS
<style>
body {
    font-family: Arial, Helvetica, sans-serif;
    color: #1f2937;
    font-size: 12px;
}

.report-wrap {
    max-width: 980px;
    margin: 0 auto;
}

.report-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 14px;
}

.report-title {
    font-size: 26px;
    font-weight: 700;
    margin: 0 0 4px 0;
}

.report-subtitle {
    font-size: 15px;
    font-weight: 700;
    margin: 0;
}

.print-btn {
    display: inline-block;
    background: #0d6efd;
    color: #fff !important;
    text-decoration: none;
    padding: 8px 14px;
    border-radius: 8px;
    font-weight: 600;
}

.meta-box,
.section-box {
    border: 1px solid #dfe3e8;
    border-radius: 10px;
    overflow: hidden;
    margin-bottom: 14px;
    background: #fff;
}

.meta-header,
.section-header {
    background: #f8fafc;
    padding: 10px 14px;
    font-weight: 700;
    border-bottom: 1px solid #e5e7eb;
    font-size: 13px;
}

.meta-body,
.section-body {
    padding: 12px 14px;
    background: #fff;
}

.meta-body p,
.section-body p {
    margin: 0 0 8px 0;
}

.summary-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
}

.summary-card {
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    padding: 10px;
    background: #fff;
}

.summary-card .k {
    color: #6b7280;
    font-size: 11px;
    margin-bottom: 4px;
}

.summary-card .v {
    font-size: 22px;
    font-weight: 700;
}

.badge {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
}

.badge-red {
    background: #fdeaea;
    color: #a61b1b;
    border: 1px solid #f4bcbc;
}

.badge-yellow {
    background: #fff4d6;
    color: #8a5a00;
    border: 1px solid #f1d38a;
}

.badge-green {
    background: #eaf7ee;
    color: #1f6b3b;
    border: 1px solid #b8e0c4;
}

.badge-gray {
    background: #eef2f7;
    color: #4b5563;
    border: 1px solid #d1d5db;
}

.report-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
    margin-top: 10px;
}

.report-table th,
.report-table td {
    border: 1px solid #e5e7eb;
    padding: 6px 8px;
    vertical-align: top;
}

.report-table th {
    background: #f8fafc;
    font-weight: 700;
}

.note {
    color: #6b7280;
    font-size: 11px;
    margin-top: 8px;
}

/* ===== Gráficas reales en PDF ===== */
.report-chart-wrap {
    width: 100%;
    max-width: 100%;
    overflow: hidden;
    margin-bottom: 8px;
}

.report-chart-wrap .card,
.report-chart-wrap .chart-container,
.report-chart-wrap .chart-image,
.report-chart-wrap .chart-output,
.report-chart-wrap .chart-area,
.report-chart-wrap .chart-wrapper {
    border: 0 !important;
    box-shadow: none !important;
    overflow: hidden !important;
    max-width: 100% !important;
    background: transparent !important;
    margin: 0 !important;
    padding: 0 !important;
}

.report-chart-wrap canvas,
.report-chart-wrap svg,
.report-chart-wrap img {
    max-width: 100% !important;
    height: auto !important;
    max-height: 220px !important;
}

/* Compactar títulos internos */
.report-chart-wrap h1,
.report-chart-wrap h2,
.report-chart-wrap h3,
.report-chart-wrap h4,
.report-chart-wrap h5,
.report-chart-wrap h6,
.report-chart-wrap strong,
.report-chart-wrap span,
.report-chart-wrap div,
.report-chart-wrap p {
    max-width: 100% !important;
    font-size: 12px !important;
}

/* Ocultar elementos interactivos del gráfico */
.report-chart-wrap .chart-table,
.report-chart-wrap .downloadlinks,
.report-chart-wrap .showtable,
.report-chart-wrap .collapsibleregioncaption,
.report-chart-wrap .collapsible-actions,
.report-chart-wrap .card-footer,
.report-chart-wrap .chart-actions,
.report-chart-wrap .paging,
.report-chart-wrap .btn,
.report-chart-wrap button,
.report-chart-wrap input,
.report-chart-wrap select,
.report-chart-wrap form,
.report-chart-wrap a {
    display: none !important;
}

/* ===== Firmas ===== */
.signature-section {
    margin-top: 30px;
    display: flex;
    justify-content: space-between;
    gap: 40px;
}

.signature-box {
    width: 45%;
    text-align: center;
    padding-top: 22px;
}

.signature-line {
    border-top: 1px solid #111827;
    margin-bottom: 8px;
    width: 100%;
}

.signature-label {
    font-weight: 700;
    margin-bottom: 6px;
}

.signature-name {
    font-size: 12px;
    color: #374151;
}

/* ===== Impresión ===== */
@media print {
    .print-only-hide {
        display: none !important;
    }

    body {
        background: #fff;
        font-size: 11px;
    }

    /* Solo protegemos bloques pequeños/importantes */
    .meta-box,
    .signature-section,
    .summary-grid {
        page-break-inside: avoid;
        break-inside: avoid;
    }

    .report-chart-wrap {
        width: 100% !important;
        max-width: 100% !important;
        overflow: hidden !important;
    }

    .report-chart-wrap * {
        max-width: 100% !important;
    }

    .report-chart-wrap canvas,
    .report-chart-wrap svg,
    .report-chart-wrap img {
        max-height: 210px !important;
    }

    .summary-grid {
        grid-template-columns: repeat(4, 1fr);
    }
}
</style>
CSS;
    }
}