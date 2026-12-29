<style>
/* ============================================================
   TUJUAN PEMBELAJARAN — UI/UX Enhancements
   ============================================================ */

/* Header tabel rapi & ramah dark mode */
#tpTable thead th {
    background: var(--color-surface-muted, #f8fafc);
    box-shadow: inset 0 -1px 0 var(--color-line, #e2e8f0);
}
/* Area gulir horizontal di layar sempit tanpa inner vertical scroll agar footer tetap rapi di bawah */
.tp-table-wrap {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

/* Filter chips — badges for active filters with remove */
.tp-filter-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 0.7rem;
    font-weight: 600;
    color: var(--color-ink-strong, #1e293b);
    background: var(--color-surface-muted, #f1f5f9);
    border: 1px solid var(--color-line, #e2e8f0);
    border-radius: 999px;
    padding: 0.15rem 0.25rem 0.15rem 0.65rem;
    margin: 0.1rem 0.25rem 0.1rem 0;
    white-space: nowrap;
    cursor: pointer;
    transition: all 0.15s ease;
}
.tp-filter-chip:hover {
    background: color-mix(in srgb, var(--ynex-primary, #0b5fef) 10%, transparent);
    border-color: color-mix(in srgb, var(--ynex-primary, #0b5fef) 30%, transparent);
    color: var(--ynex-primary, #0b5fef);
}
.tp-filter-chip-remove {
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: color-mix(in srgb, var(--color-ink-muted, #64748b) 25%, transparent);
    color: var(--color-ink-strong, #334155);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.65rem;
    line-height: 1;
    cursor: pointer;
    transition: background 0.15s, color 0.15s;
}
.tp-filter-chip-remove:hover { background: #ef4444; color: #fff; }

/* Toast notification system */
#tp-toast-container {
    position: fixed;
    top: 1.5rem;
    right: 1.5rem;
    z-index: 9999;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    pointer-events: none;
}
.tp-toast {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.85rem 1rem;
    border-radius: 10px;
    box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1), 0 8px 10px -6px rgba(0,0,0,0.1);
    min-width: 300px;
    max-width: 450px;
    animation: tpSlideIn 0.3s ease-out, tpSlideOut 0.3s ease-in 2.7s forwards;
    pointer-events: auto;
    font-size: 0.85rem;
}
.tp-toast-info { background: #dbeafe; border-left: 4px solid #2563eb; color: #1e3a8a; }
.tp-toast-success { background: #dcfce7; border-left: 4px solid #16a34a; color: #14532d; }
.tp-toast-warning { background: #fef3c7; border-left: 4px solid #d97706; color: #92400e; }
.tp-toast-error { background: #fee2e2; border-left: 4px solid #dc2626; color: #991b1b; }
.tp-toast-icon {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.85rem;
    flex: none;
}
.tp-toast-info .tp-toast-icon { background: #bfdbfe; color: #2563eb; }
.tp-toast-success .tp-toast-icon { background: #bbf7d0; color: #16a34a; }
.tp-toast-warning .tp-toast-icon { background: #fde68a; color: #d97706; }
.tp-toast-error .tp-toast-icon { background: #fecaca; color: #dc2626; }
.tp-toast-msg { font-weight: 600; }
.tp-toast-close {
    background: none;
    border: 0;
    cursor: pointer;
    padding: 0.2rem;
    margin-left: auto;
    opacity: 0.6;
    transition: opacity 0.15s;
}
.tp-toast-close:hover { opacity: 1; }

@keyframes tpSlideIn {
    from { transform: translateX(120%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}
@keyframes tpSlideOut {
    to { transform: translateX(120%); opacity: 0; }
}

/* Keyboard shortcut hint */
.tp-kbd-hint {
    display: inline-flex;
    align-items: center;
    gap: 0.2rem;
    background: #f1f5f9;
    border: 1px solid #cbd5e1;
    border-radius: 4px;
    padding: 0.1rem 0.4rem;
    font-size: 0.7rem;
    color: #475569;
    font-family: ui-monospace, SFMono-Regular, monospace;
}
.tp-kbd-hint kbd {
    background: #e2e8f0;
    border-radius: 3px;
    padding: 0.05rem 0.25rem;
    font-size: 0.65rem;
    font-weight: 700;
}

/* Keyboard shortcut help modal */
.tp-shortcut-list {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 0.75rem;
}
.tp-shortcut-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.5rem 0.75rem;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    font-size: 0.85rem;
}
.tp-shortcut-item .tp-kbd-hint { font-size: 0.65rem; }

/* Row status visual indicators */
.tp-row[data-status="nonaktif"] {
    opacity: 0.7;
    filter: grayscale(0.3);
}
/* Action button group */
.tp-btn-action-group {
    display: flex;
    gap: 0.2rem;
    justify-content: center;
}
.tp-btn-action {
    width: 34px; height: 34px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    border: 1px solid transparent;
    background: #f1f5f9;
    color: #64748b;
    cursor: pointer;
    transition: all 0.15s;
    font-size: 0.85rem;
}
.tp-btn-action:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
}
.tp-btn-action-magic:hover { background: #dbeafe; color: #2563eb; border-color: #bfdbfe; }
.tp-btn-action-edit:hover { background: #dcfce7; color: #16a34a; border-color: #bbf7d0; }
.tp-btn-action-delete:hover { background: #fee2e2; color: #dc2626; border-color: #fecaca; }
.tp-btn-action.is-disabled { opacity: 0.5; cursor: not-allowed; }

/* Bulk actions slide-in */
@keyframes tpSlideDown {
    from { transform: translateY(-10px); opacity: 0; }
    to { transform: translateY(0); opacity: 1; }
}
#bulk-actions {
    animation: tpSlideDown 0.2s ease-out;
}

/* Status switch tunggal: satu kontrol jelas */
.tp-switch {
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    cursor: pointer;
    user-select: none;
    border: 0;
    background: transparent;
    padding: 0.25rem 0.2rem;
    border-radius: 999px;
}
.tp-switch:focus-visible {
    outline: 2px solid #4f46e5;
    outline-offset: 2px;
}
.tp-switch .track {
    position: relative;
    width: 38px;
    height: 21px;
    border-radius: 999px;
    background: #cbd5e1;
    transition: background 0.2s ease;
    flex: none;
}
.tp-switch .track::after {
    content: "";
    position: absolute;
    top: 2.5px;
    left: 2.5px;
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: #fff;
    box-shadow: 0 1px 2px rgba(0,0,0,0.2);
    transition: transform 0.2s ease;
}
.tp-switch[aria-checked="true"] .track { background: linear-gradient(135deg, #22c55e, #16a34a); }
.tp-switch[aria-checked="true"] .track::after { transform: translateX(17px); }
.tp-switch .lbl { font-size: 0.72rem; font-weight: 600; color: var(--color-ink-muted, #475569); min-width: 48px; text-align: left; }
.tp-switch[aria-checked="true"] .lbl { color: #15803d; }
.tp-switch.is-locked { cursor: not-allowed; opacity: 0.65; }
.tp-switch.is-busy { pointer-events: none; opacity: 0.6; }

/* Rumusan panjang: clamp 3 baris, klik untuk bentang */
.tp-text {
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
    cursor: pointer;
}
.tp-row.expanded .tp-text {
    -webkit-line-clamp: unset;
    display: block;
}
.tp-more {
    font-size: 0.72rem;
    font-weight: 600;
    color: #4f46e5;
    background: none;
    border: 0;
    padding: 0;
    margin-top: 2px;
}
.tp-more:hover { text-decoration: underline; }

/* Header grup per kelas/fase */
.tp-group-row td {
    background: color-mix(in srgb, var(--color-surface-muted, #f1f5f9) 85%, transparent);
    padding: 0.45rem 0.9rem;
    border-top: 1px solid var(--color-line, #e2e8f0);
    border-bottom: 1px solid var(--color-line, #e2e8f0);
}
.tp-group-label {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    font-size: 0.7rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: var(--color-ink-strong, #334155);
}
.tp-group-label i { color: var(--ynex-primary, #0b5fef); }

/* Baris terpilih */
.tp-row.row-selected { background-color: color-mix(in srgb, var(--ynex-primary, #0b5fef) 6%, transparent) !important; }
.tp-row.row-selected:hover { background-color: color-mix(in srgb, var(--ynex-primary, #0b5fef) 10%, transparent) !important; }

/* Header sortir */
.th-sort { user-select: none; }
.th-sort:hover { color: var(--ynex-primary, #0b5fef) !important; }
.th-sort-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.15rem;
    font: inherit;
    text-transform: inherit;
    letter-spacing: inherit;
    color: inherit;
    background: none;
    border: 0;
    padding: 0;
    cursor: pointer;
    white-space: nowrap;
}
.th-sort-btn:focus-visible {
    outline: 2px solid #0b5fef;
    outline-offset: 2px;
    border-radius: 4px;
}
.sort-ind { font-size: 0.7rem; color: var(--ynex-primary, #0b5fef); margin-left: 2px; }

/* Salin rumusan */
.tp-copy {
    font-size: 0.72rem;
    font-weight: 600;
    color: #64748b;
    background: none;
    border: 0;
    padding: 0 2px;
    opacity: 0;
    transition: opacity 0.15s ease;
}
.tp-row:hover .tp-copy, .tp-row:focus-within .tp-copy { opacity: 1; }
.tp-copy:hover { color: #4f46e5; }
@media (hover: none) { .tp-copy { opacity: 1; } }

.kko-pick { font-size: 0.72rem; padding: 0.15rem 0.7rem; }

/* Pagination Custom Styles */
#tp-pagination-nav .tp-page-btn {
    border-radius: 8px;
    padding: 0.3rem 0.65rem;
    font-size: 0.825rem;
    font-weight: 600;
    color: #4f46e5;
    background-color: #ffffff;
    border: 1px solid #e2e8f0;
    transition: all 0.15s ease-in-out;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 32px;
    height: 32px;
    text-decoration: none;
}
#tp-pagination-nav .tp-page-btn:hover {
    background-color: #eef2ff;
    border-color: #c7d2fe;
    color: #3730a3;
}
#tp-pagination-nav .tp-page-btn.is-active {
    background-color: #4f46e5;
    border-color: #4f46e5;
    color: #ffffff;
    box-shadow: 0 2px 6px rgba(79, 70, 229, 0.3);
}
#tp-pagination-nav .tp-page-btn.is-disabled {
    color: #94a3b8;
    background-color: #f8fafc;
    border-color: #e2e8f0;
    pointer-events: none;
}

#tpTable th {
    padding: 0.65rem 0.75rem;
    font-size: 0.68rem;
    font-weight: 600;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: var(--color-ink-muted, #64748b);
}
#tpTable tbody td {
    padding: 0.7rem 0.75rem;
    vertical-align: middle;
}
.tp-row {
    border-bottom: 1px solid var(--color-line, #e2e8f0);
    transition: background-color 0.15s ease;
}
.tp-row:hover {
    background-color: color-mix(in srgb, var(--color-surface-muted, #f8fafc) 70%, transparent) !important;
}

/* Filter toolbar: kontrol boleh menyusut mengikuti lebar kartu, bukan meluber. */
.tp-filter-form select,
.tp-filter-form input {
    min-width: 0;
}

/* Fokus keyboard pada chip filter aktif. */
.tp-filter-chip:focus-visible {
    outline: 2px solid #0b5fef;
    outline-offset: 2px;
}
</style>
