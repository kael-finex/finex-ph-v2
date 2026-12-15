import { Link, usePage } from '@inertiajs/react';
import { LayoutGrid, Search, Star } from 'lucide-react';
import { useMemo, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { resolveAppIcon } from '@/lib/app-registry';
import type { Auth, ServerAppRegistration } from '@/types';

const FAVORITES_KEY = 'finex.app_favorites';
const RECENTS_KEY = 'finex.app_recents';

function readStringList(key: string): string[] {
    if (typeof window === 'undefined') return [];
    try {
        const raw = window.localStorage.getItem(key);
        return raw ? (JSON.parse(raw) as string[]) : [];
    } catch {
        return [];
    }
}

export function AppLauncher({ expanded = false }: { expanded?: boolean }) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const [open, setOpen] = useState(false);
    const [search, setSearch] = useState('');
    const [favorites, setFavorites] = useState<string[]>(() => readStringList(FAVORITES_KEY));
    const [recents, setRecents] = useState<string[]>(() => readStringList(RECENTS_KEY));

    const activeApps: ServerAppRegistration[] = auth?.applications ?? [];

    const filteredApps = useMemo(() => {
        const q = search.trim().toLowerCase();
        if (!q) return activeApps;
        return activeApps.filter(
            (a) =>
                a.name.toLowerCase().includes(q)
                || a.description.toLowerCase().includes(q)
                || a.group.toLowerCase().includes(q),
        );
    }, [activeApps, search]);

    const grouped = useMemo(() => {
        const map = new Map<string, ServerAppRegistration[]>();
        for (const app of filteredApps) {
            const list = map.get(app.group) ?? [];
            list.push(app);
            map.set(app.group, list);
        }
        return Array.from(map.entries());
    }, [filteredApps]);

    const toggleFavorite = (id: string, e: React.MouseEvent) => {
        e.preventDefault();
        e.stopPropagation();
        const next = favorites.includes(id) ? favorites.filter((f) => f !== id) : [...favorites, id];
        setFavorites(next);
        try {
            window.localStorage.setItem(FAVORITES_KEY, JSON.stringify(next));
        } catch {
            // ignore
        }
    };

    const recordRecent = (id: string) => {
        const next = [id, ...recents.filter((r) => r !== id)].slice(0, 6);
        setRecents(next);
        try {
            window.localStorage.setItem(RECENTS_KEY, JSON.stringify(next));
        } catch {
            // ignore
        }
        setOpen(false);
    };

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                {expanded ? (
                    <Button
                        variant="ghost"
                        className="w-full justify-start gap-3 px-3 py-2 text-sm font-medium text-muted-foreground hover:bg-muted hover:text-foreground"
                        aria-label="Open Application Launcher"
                    >
                        <LayoutGrid className="size-5 shrink-0 stroke-[1.75]" />
                        <span className="truncate">Applications ({activeApps.length})</span>
                    </Button>
                ) : (
                    <Button variant="ghost" size="icon" aria-label="Open Application Launcher" title="App Launcher">
                        <LayoutGrid className="size-5 stroke-[1.75]" />
                    </Button>
                )}
            </DialogTrigger>
            <DialogContent className="max-h-[85vh] overflow-y-auto sm:max-w-3xl">
                <DialogHeader>
                    <DialogTitle>Finex Enterprise Application Launcher</DialogTitle>
                    <DialogDescription>
                        Server-authorized applications for {auth?.primary_role ?? 'your account'} ({activeApps.length} available).
                    </DialogDescription>
                </DialogHeader>

                <div className="relative">
                    <Search className="absolute left-2.5 top-2.5 h-4 w-4 text-muted-foreground" />
                    <Input
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                        placeholder="Search applications or departments..."
                        className="pl-9"
                    />
                </div>

                {!search && favorites.length > 0 && (
                    <div className="space-y-2">
                        <div className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">Favorites</div>
                        <div className="grid grid-cols-2 gap-2 sm:grid-cols-3">
                            {activeApps
                                .filter((a) => favorites.includes(a.id))
                                .map((app) => {
                                    const Icon = resolveAppIcon(app.icon);
                                    return (
                                        <Link
                                            key={`fav-${app.id}`}
                                            href={app.route}
                                            onClick={() => recordRecent(app.id)}
                                            className="flex items-center gap-2 rounded-lg border border-emerald-500/40 bg-emerald-500/5 p-2.5 text-xs font-medium hover:border-primary"
                                        >
                                            <Icon className="h-4 w-4 shrink-0 text-primary" />
                                            <span className="truncate">{app.name}</span>
                                        </Link>
                                    );
                                })}
                        </div>
                    </div>
                )}

                <div className="space-y-5">
                    {grouped.map(([groupName, apps]) => (
                        <div key={groupName} className="space-y-2">
                            <div className="flex items-center justify-between border-b pb-1">
                                <span className="text-xs font-semibold uppercase tracking-wide text-muted-foreground">{groupName}</span>
                                <Badge variant="secondary" className="text-[10px]">{apps.length}</Badge>
                            </div>
                            <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                                {apps.map((app) => {
                                    const Icon = resolveAppIcon(app.icon);
                                    const isFav = favorites.includes(app.id);
                                    return (
                                        <Link
                                            key={app.id}
                                            href={app.route}
                                            onClick={() => recordRecent(app.id)}
                                            className="group flex flex-col justify-between gap-1.5 rounded-lg border p-3 text-left text-sm transition hover:border-primary hover:bg-muted/50"
                                        >
                                            <div className="flex items-start justify-between gap-2">
                                                <div className="flex items-center gap-2 font-medium">
                                                    <Icon className="h-4 w-4 shrink-0 text-primary" />
                                                    <span>{app.name}</span>
                                                </div>
                                                <button
                                                    type="button"
                                                    onClick={(e) => toggleFavorite(app.id, e)}
                                                    aria-label={`Favorite ${app.name}`}
                                                    className="text-muted-foreground hover:text-amber-500"
                                                >
                                                    <Star className={`h-3.5 w-3.5 ${isFav ? 'fill-amber-400 text-amber-500' : ''}`} />
                                                </button>
                                            </div>
                                            <span className="text-xs text-muted-foreground">{app.description}</span>
                                        </Link>
                                    );
                                })}
                            </div>
                        </div>
                    ))}
                </div>
            </DialogContent>
        </Dialog>
    );
}
