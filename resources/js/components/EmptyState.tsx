interface EmptyStateProps {
    title: string;
    text: string;
    error?: boolean;
}

export default function EmptyState({ title, text, error = false }: EmptyStateProps) {
    return (
        <div className="empty-state">
            <div className={error ? 'empty-icon error' : 'empty-icon'}>{error ? '!' : 'i'}</div>
            <b>{title}</b>
            <p>{text}</p>
        </div>
    );
}
