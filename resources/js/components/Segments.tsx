interface SegmentsProps<T extends string> {
    value: T;
    options: readonly T[];
    onChange: (value: T) => void;
}

export default function Segments<T extends string>({ value, options, onChange }: SegmentsProps<T>) {
    return (
        <div className="segments">
            {options.map((option) => (
                <button
                    key={option}
                    type="button"
                    className={value === option ? 'active' : ''}
                    onClick={() => onChange(option)}
                    aria-pressed={value === option}
                >
                    {option}
                </button>
            ))}
        </div>
    );
}
