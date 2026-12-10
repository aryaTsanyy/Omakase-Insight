/**
 * Gaya label dan panel kecil di atas peta. Ditulis di sini (bukan kelas Tailwind) karena Tailwind tidak memindai
 * folder resources/js, dan elemen-elemen ini dibuat oleh JavaScript.
 */
const CSS = `
.rm-root { position: relative; overflow: hidden; touch-action: pan-y; }
.rm-root canvas { display: block; width: 100%; height: 100%; outline: none; }
.rm-labels { position: absolute; inset: 0; pointer-events: none; }
.rm-pill {
    display: inline-flex; align-items: center; gap: 6px; transform: translateY(-2px);
    padding: 5px 10px; border: 1px solid #DED2C7; border-radius: 999px;
    background: #F7F5F0; color: #431D0D; box-shadow: 0 4px 12px rgba(43, 36, 31, 0.08);
    font: 500 11px/1.1 Inter, ui-sans-serif, system-ui, sans-serif; white-space: nowrap; user-select: none;
    transition: background-color .15s, color .15s, border-color .15s;
}
.rm-pill[data-status="selected"] { background: #431D0D; border-color: #431D0D; color: #F5F1EB; }
.rm-pill[data-status="held"], .rm-pill[data-status="booked"], .rm-pill[data-status="blocked"] {
    background: #EEE8E1; color: #B89C86;
}
.rm-pill[data-status="inactive"] { background: #F5F1EB; border-color: #E4D9CE; color: #B89C86; box-shadow: none; }
.rm-pill[data-detail] { background: #F7F5F0; color: #431D0D; }
.rm-pill[data-detail][data-tone="danger"] { background: #431D0D; border-color: #431D0D; color: #F5F1EB; }
.rm-labels > * { transition: opacity .15s ease-out; }
.rm-labels--switching > * { opacity: 0 !important; }
@media (prefers-reduced-motion: reduce) { .rm-labels > * { transition: none; } }
.rm-root[data-mode="select"] .rm-pill[data-selectable] { pointer-events: auto; cursor: pointer; }
.rm-dot { width: 7px; height: 7px; border-radius: 999px; background: #B89C86; flex: none; }
.rm-dot[data-tone="success"] { background: #22C55E; }
.rm-dot[data-tone="danger"] { background: #A63A2B; }
.rm-dot[data-tone="dark"] { background: #2B231F; }
.rm-note {
    padding: 6px 12px; border: 1px solid #DED2C7; border-radius: 999px; background: #F7F5F0; color: #5C5552;
    font: 400 11px/1.2 Inter, ui-sans-serif, system-ui, sans-serif; white-space: nowrap;
}
.rm-brewer { color: #431D0D; font: italic 400 20px/1 "Instrument Serif", ui-serif, Georgia, serif; white-space: nowrap; }
.rm-in { color: #5C5552; font: 500 10px/1 Inter, ui-sans-serif, system-ui, sans-serif; letter-spacing: .12em; }
.rm-hud {
    position: absolute; left: 14px; bottom: 10px; display: flex; align-items: center; gap: 6px; pointer-events: none;
    color: #5C5552; font: 700 10px/1.4 Inter, ui-sans-serif, system-ui, sans-serif; letter-spacing: 1.2px; text-transform: uppercase;
}
.rm-live-dot { width: 6px; height: 6px; border-radius: 999px; background: #B89C86; }
.rm-hud[data-state="live"] .rm-live-dot { background: #22C55E; }
.rm-hud[data-state="offline"] .rm-live-dot { background: #A63A2B; }
.rm-toast {
    position: absolute; left: 50%; top: 12px; max-width: calc(100% - 24px); transform: translate(-50%, -6px); opacity: 0;
    padding: 8px 14px; border-radius: 999px; background: #2B231F; color: #F5F1EB; pointer-events: none;
    font: 400 12px/1.3 Inter, ui-sans-serif, system-ui, sans-serif; text-align: center; transition: opacity .2s, transform .2s;
}
.rm-toast.is-visible { opacity: 1; transform: translate(-50%, 0); }
.rm-reset {
    position: absolute; right: 12px; top: 12px; padding: 6px 12px; border: 1px solid #DED2C7; border-radius: 999px;
    background: rgba(247, 245, 240, .9); color: #431D0D; cursor: pointer; opacity: 0; pointer-events: none;
    font: 500 11px/1 Inter, ui-sans-serif, system-ui, sans-serif; transition: opacity .2s;
}
.rm-reset.is-visible { opacity: 1; pointer-events: auto; }
.rm-fallback {
    display: flex; height: 100%; align-items: center; justify-content: center; padding: 16px; text-align: center;
    color: #5C5552; font: 400 13px/1.5 Inter, ui-sans-serif, system-ui, sans-serif;
}
.rm-root.rm-compact .rm-pill, .rm-root.rm-compact .rm-note, .rm-root.rm-compact .rm-in { display: none; }
.rm-root.rm-compact .rm-brewer { font-size: 11px; }
.rm-root.rm-compact .rm-hud { left: 10px; bottom: 6px; font-size: 9px; }
.rm-seat-btn {
    display: inline-flex; width: 44px; height: 44px; align-items: center; justify-content: center; border-radius: 999px;
    border: 1.5px solid #431D0D; background: #F7F5F0; color: #431D0D; cursor: pointer;
    font: 500 13px/1 Inter, ui-sans-serif, system-ui, sans-serif; transition: background-color .15s, color .15s, border-color .15s;
}
.rm-seat-btn:focus-visible { outline: 2px solid #431D0D; outline-offset: 2px; }
.rm-seat-btn[data-status="selected"] { background: #2B231F; border-color: #2B231F; color: #F5F1EB; }
.rm-seat-btn[data-status="held"], .rm-seat-btn[data-status="booked"], .rm-seat-btn[data-status="blocked"] {
    background: #DED2C7; border-color: #DED2C7; color: #B89C86; cursor: not-allowed;
}
.rm-seat-btn[data-status="inactive"] { border-color: #DED2C7; color: #B89C86; cursor: not-allowed; }
@media (prefers-reduced-motion: reduce) { .rm-toast, .rm-pill, .rm-reset, .rm-seat-btn { transition: none; } }
`;

let injected = false;

export function injectStyles() {
    if (injected) {
        return;
    }

    const style = document.createElement('style');
    style.dataset.roomMapStyles = '';
    style.textContent = CSS;
    document.head.append(style);
    injected = true;
}
