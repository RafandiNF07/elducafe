import { usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import Icon from './Icon';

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
            <span className="toast-icon">{error ? '!' : <Icon name="check" size={14} />}</span>
            {message}
        </div>
    );
}
