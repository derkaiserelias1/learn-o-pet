export default function Progress({ label, value, total }) {
  return (
    <div className="progress" role="progressbar" aria-label={label}
      aria-valuemin={0} aria-valuemax={total} aria-valuenow={value}>
      <div className="progress__fill" style={{ width: `${(value / total) * 100}%` }} />
    </div>
  );
}
