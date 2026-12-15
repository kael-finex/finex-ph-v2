import { Check, ChevronsUpDown, Search } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';

export interface IndustryOption {
    id: number;
    code: string;
    name: string;
}

interface SearchableIndustryComboboxProps {
    industries: IndustryOption[];
    value: string;
    onChange: (industryId: string) => void;
    placeholder?: string;
    disabled?: boolean;
    allowAllOption?: boolean;
    allLabel?: string;
}

export function SearchableIndustryCombobox({
    industries,
    value,
    onChange,
    placeholder = 'Select industry...',
    disabled = false,
    allowAllOption = false,
    allLabel = 'All Industries',
}: SearchableIndustryComboboxProps) {
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const containerRef = useRef<HTMLDivElement | null>(null);

    const selected = useMemo(
        () => industries.find((ind) => String(ind.id) === String(value)) ?? null,
        [industries, value],
    );

    const filtered = useMemo(() => {
        const q = query.trim().toLowerCase();
        if (!q) return industries;
        return industries.filter(
            (ind) => ind.name.toLowerCase().includes(q) || ind.code.toLowerCase().includes(q),
        );
    }, [industries, query]);

    useEffect(() => {
        const handleOutside = (e: MouseEvent) => {
            if (containerRef.current && !containerRef.current.contains(e.target as Node)) {
                setOpen(false);
            }
        };
        document.addEventListener('mousedown', handleOutside);
        return () => document.removeEventListener('mousedown', handleOutside);
    }, []);

    return (
        <div ref={containerRef} className="relative w-full">
            <button
                type="button"
                disabled={disabled}
                onClick={() => setOpen((o) => !o)}
                aria-expanded={open}
                data-testid="industry-combobox-trigger"
                className="flex h-9 w-full items-center justify-between rounded-md border border-input bg-background px-3 py-1.5 text-sm text-foreground shadow-xs transition hover:bg-muted/40 focus:outline-none focus:ring-2 focus:ring-ring disabled:cursor-not-allowed disabled:opacity-50"
            >
                <span className="truncate text-left">
                    {selected ? (
                        <>
                            <span className="mr-1.5 font-mono text-xs text-muted-foreground">{selected.code}</span>
                            {selected.name}
                        </>
                    ) : allowAllOption && value === '' ? (
                        allLabel
                    ) : (
                        <span className="text-muted-foreground">{placeholder}</span>
                    )}
                </span>
                <ChevronsUpDown className="ml-2 h-4 w-4 shrink-0 text-muted-foreground" />
            </button>

            {open && (
                <div className="absolute z-50 mt-1 w-full rounded-lg border border-border bg-popover p-1.5 text-popover-foreground shadow-lg">
                    <div className="relative mb-1.5">
                        <Search className="pointer-events-none absolute top-2.5 left-2.5 h-3.5 w-3.5 text-muted-foreground" />
                        <input
                            type="text"
                            autoFocus
                            value={query}
                            onChange={(e) => setQuery(e.target.value)}
                            placeholder="Search 75 industries..."
                            data-testid="industry-combobox-search"
                            className="h-8 w-full rounded-md border border-input bg-background pr-2 pl-8 text-xs focus:outline-none focus:ring-1 focus:ring-ring"
                        />
                    </div>
                    <div className="max-h-56 overflow-y-auto">
                        {allowAllOption && (
                            <button
                                type="button"
                                onClick={() => {
                                    onChange('');
                                    setOpen(false);
                                    setQuery('');
                                }}
                                className={`flex w-full items-center justify-between rounded-md px-2.5 py-1.5 text-left text-xs hover:bg-muted ${
                                    value === '' ? 'bg-primary/10 font-medium text-primary' : ''
                                }`}
                            >
                                <span>{allLabel}</span>
                                {value === '' && <Check className="h-3.5 w-3.5" />}
                            </button>
                        )}
                        {filtered.length === 0 ? (
                            <div className="px-3 py-4 text-center text-xs text-muted-foreground">
                                No matching industry found.
                            </div>
                        ) : (
                            filtered.map((ind) => {
                                const isSelected = String(ind.id) === String(value);
                                return (
                                    <button
                                        key={ind.id}
                                        type="button"
                                        data-testid={`industry-option-${ind.code}`}
                                        onClick={() => {
                                            onChange(String(ind.id));
                                            setOpen(false);
                                            setQuery('');
                                        }}
                                        className={`flex w-full items-center justify-between rounded-md px-2.5 py-1.5 text-left text-xs hover:bg-muted ${
                                            isSelected ? 'bg-primary/10 font-medium text-primary' : ''
                                        }`}
                                    >
                                        <span className="truncate">
                                            <span className="mr-1.5 font-mono text-[11px] text-muted-foreground">{ind.code}</span>
                                            {ind.name}
                                        </span>
                                        {isSelected && <Check className="h-3.5 w-3.5 shrink-0" />}
                                    </button>
                                );
                            })
                        )}
                    </div>
                </div>
            )}
        </div>
    );
}
