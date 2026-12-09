<style>
    .svm-banner {
        background: linear-gradient(135deg, #111827 0%, #1f2937 55%, #7f1d1d 100%);
        color: #ffffff;
        border-radius: 14px;
        padding: 20px 24px;
        margin-bottom: 24px;
        box-shadow: 0 8px 24px rgba(17, 24, 39, 0.14);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
    }

    .svm-banner-title-wrap {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .svm-banner-icon {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.14);
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .svm-banner-metrics {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
    }

    .svm-metric-pill {
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.2);
        padding: 6px 12px;
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 500;
        color: #f9fafb;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .svm-pulse {
        width: 8px;
        height: 8px;
        border-radius: 9999px;
        background: #34d399;
        display: inline-block;
        box-shadow: 0 0 0 3px rgba(52, 211, 153, 0.25);
    }

    .svm-grid-4 {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }

    .svm-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 24px;
        margin-bottom: 24px;
    }

    @media (max-width: 1024px) {
        .svm-grid-4 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
        .svm-grid-2 {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 640px) {
        .svm-grid-4 {
            grid-template-columns: 1fr;
        }
    }

    .svm-stat-card {
        background: #ffffff;
        border-radius: 12px;
        border: 1px solid #f3f4f6;
        padding: 18px 20px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        transition: box-shadow 0.2s ease;
    }

    .svm-stat-card:hover {
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.07);
    }

    .svm-stat-critical { border-left: 4px solid #dc2626; }
    .svm-stat-high { border-left: 4px solid #ea580c; }
    .svm-stat-medium { border-left: 4px solid #d97706; }
    .svm-stat-low { border-left: 4px solid #0284c7; }

    .svm-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 600;
        line-height: 1.4;
        white-space: nowrap;
    }

    .svm-urg-critical {
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }

    .svm-urg-high {
        background: #ffedd5;
        color: #9a3412;
        border: 1px solid #fed7aa;
    }

    .svm-urg-medium {
        background: #fef3c7;
        color: #92400e;
        border: 1px solid #fde68a;
    }

    .svm-urg-low {
        background: #dbeafe;
        color: #1e40af;
        border: 1px solid #bfdbfe;
    }

    .svm-cat-chip {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 500;
        background: #f3f4f6;
        color: #1f2937;
        border: 1px solid #e5e7eb;
    }

    .svm-token-chip {
        display: inline-block;
        padding: 2px 7px;
        border-radius: 6px;
        font-size: 11px;
        background: #fef2f2;
        color: #b91c1c;
        border: 1px solid #fecaca;
        margin: 2px 3px 0 0;
    }

    .svm-source-live {
        display: inline-block;
        padding: 2px 7px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 600;
        background: #d1fae5;
        color: #065f46;
    }

    .svm-source-sim {
        display: inline-block;
        padding: 2px 7px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 500;
        background: #eef2ff;
        color: #3730a3;
    }

    .svm-sla-track {
        width: 100%;
        height: 7px;
        border-radius: 9999px;
        background: #e5e7eb;
        overflow: hidden;
        margin-top: 6px;
    }

    .svm-sla-bar {
        height: 100%;
        border-radius: 9999px;
        transition: width 0.4s ease;
    }

    .svm-sla-bar-critical { background: #dc2626; }
    .svm-sla-bar-high { background: #ea580c; }
    .svm-sla-bar-medium { background: #f59e0b; }
    .svm-sla-bar-low { background: #0284c7; }
    .svm-sla-bar-done { background: #059669; }

    .svm-filter-group {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        align-items: center;
    }

    .svm-filter-btn {
        padding: 6px 12px;
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 600;
        border: 1px solid #d1d5db;
        background: #ffffff;
        color: #374151;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .svm-filter-btn:hover {
        border-color: #dc2626;
        color: #dc2626;
    }

    .svm-filter-btn.active {
        background: #dc2626;
        border-color: #dc2626;
        color: #ffffff;
    }

    .svm-table td {
        white-space: normal !important;
        vertical-align: top;
        padding: 11px 12px;
        font-size: 13px;
    }

    .svm-table th {
        white-space: normal;
        padding: 10px 12px;
        font-size: 11px;
    }

    .svm-ticket-code {
        font-weight: 700;
        color: #111827;
        white-space: nowrap;
    }

    .svm-sim-box {
        background: #ffffff;
        border-radius: 12px;
        border: 1px solid #e5e7eb;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        margin-bottom: 24px;
        overflow: hidden;
    }

    .svm-sim-result {
        background: #f9fafb;
        border: 1px solid #e5e7eb;
        border-radius: 10px;
        padding: 16px;
    }

    .svm-preset-btn {
        padding: 4px 10px;
        font-size: 12px;
        border-radius: 6px;
        border: 1px solid #d1d5db;
        background: #f9fafb;
        color: #374151;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .svm-preset-btn:hover {
        background: #fef2f2;
        border-color: #fca5a5;
        color: #b91c1c;
    }

    .svm-alert-banner {
        background: linear-gradient(135deg, #991b1b 0%, #dc2626 100%);
        color: #ffffff;
        border-radius: 12px;
        padding: 18px 22px;
        margin-bottom: 20px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        box-shadow: 0 6px 18px rgba(220, 38, 38, 0.22);
    }
</style>
