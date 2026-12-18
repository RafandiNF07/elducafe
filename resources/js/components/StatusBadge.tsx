interface StatusBadgeProps {
    status: string;
}

export default function StatusBadge({ status }: StatusBadgeProps) {
    return <span className={`badge ${status === 'Lunas' ? 'paid' : 'pending'}`}>{status}</span>;
}
