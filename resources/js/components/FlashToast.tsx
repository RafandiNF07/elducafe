interface FlashToastProps {
    success?: string | null;
    error?: string | null;
}

export default function FlashToast({ success, error }: FlashToastProps) {
    const message = error ?? success;

    if (!message) {
        return null;
    }

    return (
        <div className={error ? 'toast error' : 'toast'} role={error ? 'alert' : 'status'}>
            <span className="toast-icon">
                <svg
                    width="14"
                    height="14"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="1.9"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    aria-hidden="true"
                >
                    <path d="m5 12 4 4L19 6" />
                </svg>
            </span>
            {message}
        </div>
    );
}
