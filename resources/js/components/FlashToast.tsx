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
        <div className={`toast show ${error ? 'error' : 'success'}`} role={error ? 'alert' : 'status'}>
            {message}
        </div>
    );
}
