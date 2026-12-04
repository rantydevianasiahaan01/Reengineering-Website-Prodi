// Field formulir + pesan error di bawahnya (dipakai ulang di semua formulir admin).
export default function Field({ label, error, children, lebar, className = 'field' }) {
    return (
        <label className={className} style={lebar ? { gridColumn: lebar } : undefined}>
            {label}
            {children}
            {error && <span className="field-error" role="alert" style={{ color: 'var(--danger, #b42318)', fontSize: 13 }}>{error}</span>}
        </label>
    );
}
