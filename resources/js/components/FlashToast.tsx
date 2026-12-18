import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

interface FlashToastProps {
    success?: string | null;
    error?: string | null;
}

export default function FlashToast({ success, error }: FlashToastProps) {
    const { props } = usePage();
    const flashRef = props.flash;
    const message = error ?? success ?? '';
    const [dismissedRef, setDismissedRef] = useState<unknown>(null);

    useEffect(() => {
        if (message === '') {
            return;
        }

        const timer = window.setTimeout(() => setDismissedRef(flashRef), 3000);

        return () => window.clearTimeout(timer);
    }, [flashRef, message]);

    if (message === '' || dismissedRef === flashRef) {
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
