export type IconName =
    | 'chart'
    | 'menu'
    | 'clock'
    | 'logout'
    | 'plus'
    | 'minus'
    | 'search'
    | 'user'
    | 'lock'
    | 'eye'
    | 'eyeOff'
    | 'receipt'
    | 'check'
    | 'trash'
    | 'plate'
    | 'cup'
    | 'calendar'
    | 'chevron';

interface IconProps {
    name: IconName;
    size?: number;
    className?: string;
}

export default function Icon({ name, size = 20, className = '' }: IconProps) {
    return (
        <svg
            width={size}
            height={size}
            className={className}
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            strokeWidth="1.9"
            strokeLinecap="round"
            strokeLinejoin="round"
            aria-hidden="true"
        >
            {name === 'chart' && <path d="M5 20v-9M12 20V5m7 15v-7" />}
            {name === 'menu' && <path d="M4 6h16M4 12h16M4 18h10" />}
            {name === 'clock' && (
                <>
                    <circle cx="12" cy="12" r="9" />
                    <path d="M12 7v5l3 2" />
                </>
            )}
            {name === 'logout' && (
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4m7 14 5-5-5-5m5 5H9" />
            )}
            {name === 'plus' && <path d="M12 5v14M5 12h14" />}
            {name === 'minus' && <path d="M5 12h14" />}
            {name === 'search' && (
                <>
                    <circle cx="11" cy="11" r="7" />
                    <path d="m20 20-3.5-3.5" />
                </>
            )}
            {name === 'user' && (
                <>
                    <circle cx="12" cy="8" r="4" />
                    <path d="M4 21c0-4 4-6 8-6s8 2 8 6" />
                </>
            )}
            {name === 'lock' && (
                <>
                    <rect x="5" y="11" width="14" height="10" rx="2" />
                    <path d="M8 11V7a4 4 0 0 1 8 0v4" />
                </>
            )}
            {name === 'eye' && (
                <>
                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z" />
                    <circle cx="12" cy="12" r="3" />
                </>
            )}
            {name === 'eyeOff' && (
                <path d="m3 3 18 18M10.6 10.7a2 2 0 0 0 2.7 2.7M9.9 5.2A9.8 9.8 0 0 1 12 5c6.4 0 10 7 10 7a15 15 0 0 1-2.1 3M6.6 6.6C3.7 8.4 2 12 2 12s3.6 7 10 7a9.8 9.8 0 0 0 3.4-.6" />
            )}
            {name === 'receipt' && (
                <>
                    <path d="M6 3h12v18l-3-2-3 2-3-2-3 2Z" />
                    <path d="M9 8h6M9 12h6" />
                </>
            )}
            {name === 'check' && <path d="m5 12 4 4L19 6" />}
            {name === 'trash' && (
                <path d="M4 7h16M9 7V4h6v3m3 0-1 14H7L6 7m4 4v6m4-6v6" />
            )}
            {name === 'plate' && (
                <>
                    <circle cx="12" cy="12" r="8.5" />
                    <circle cx="12" cy="12" r="4.5" />
                </>
            )}
            {name === 'cup' && (
                <>
                    <path d="M5 8h12v6a5 5 0 0 1-5 5h-2a5 5 0 0 1-5-5Z" />
                    <path d="M17 10h2a2 2 0 0 1 0 4h-2M8 4.5V6M11 4v2M14 4.5V6" />
                </>
            )}
            {name === 'calendar' && (
                <>
                    <rect x="3" y="5" width="18" height="16" rx="2" />
                    <path d="M3 10h18M8 3v4M16 3v4" />
                </>
            )}
            {name === 'chevron' && <path d="m9 18 6-6-6-6" />}
        </svg>
    );
}
