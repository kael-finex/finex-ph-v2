import {
    Archive,
    Briefcase,
    Building2,
    Clock,
    FolderGit2,
    FolderPlus,
    GitBranch,
    Home,
    Share2,
    Star,
    Upload,
    UserCheck,
    Users,
} from 'lucide-react';
import { Button } from '@/components/ui/button';

export const FILE_SECTIONS = [
    { id: 'home', label: 'Home', icon: Home },
    { id: 'my-files', label: 'My Files', icon: UserCheck },
    { id: 'company-files', label: 'Company Files', icon: Building2 },
    { id: 'shared-with-me', label: 'Shared with Me', icon: Share2 },
    { id: 'recent', label: 'Recent', icon: Clock },
    { id: 'starred', label: 'Starred', icon: Star },
    { id: 'departments', label: 'Departments', icon: FolderGit2 },
    { id: 'clients', label: 'Clients', icon: Users },
    { id: 'leads', label: 'Leads', icon: Briefcase },
    { id: 'opportunities', label: 'Opportunities', icon: GitBranch },
    { id: 'archived', label: 'Archived', icon: Archive },
] as const;

export function FileExplorerSidebar({
    activeSection,
    onSelectSection,
    canUpload,
    onOpenUpload,
    onOpenNewFolder,
}: {
    activeSection: string;
    onSelectSection: (section: string) => void;
    canUpload: boolean;
    onOpenUpload: () => void;
    onOpenNewFolder: () => void;
}) {
    return (
        <>
            {/* Mobile Section Switcher */}
            <div className="space-y-2 lg:hidden">
                <div className="flex flex-wrap items-center gap-2">
                    <select
                        aria-label="File Explorer Section"
                        value={activeSection}
                        onChange={(e) => onSelectSection(e.target.value)}
                        className="h-9 min-w-[180px] flex-1 rounded-lg border border-border bg-card px-3 text-sm font-medium"
                    >
                        {FILE_SECTIONS.map((s) => (
                            <option key={s.id} value={s.id}>
                                {s.label}
                            </option>
                        ))}
                    </select>
                    {canUpload && (
                        <>
                            <Button type="button" size="sm" onClick={onOpenUpload} className="gap-1.5">
                                <Upload className="h-3.5 w-3.5" />
                                Upload
                            </Button>
                            <Button type="button" size="sm" variant="outline" onClick={onOpenNewFolder} className="gap-1.5">
                                <FolderPlus className="h-3.5 w-3.5" />
                                Folder
                            </Button>
                        </>
                    )}
                </div>
            </div>

            {/* Desktop Secondary Sidebar */}
            <aside className="hidden w-56 shrink-0 space-y-3 rounded-xl border border-border bg-card p-3 lg:sticky lg:top-20 lg:block lg:max-h-[calc(100vh-6rem)] lg:overflow-y-auto">
                {canUpload && (
                    <div className="space-y-1.5">
                        <Button type="button" size="sm" className="w-full justify-start gap-2" onClick={onOpenUpload}>
                            <Upload className="h-3.5 w-3.5" />
                            Upload File
                        </Button>
                        <Button type="button" size="sm" variant="outline" className="w-full justify-start gap-2" onClick={onOpenNewFolder}>
                            <FolderPlus className="h-3.5 w-3.5" />
                            New Folder
                        </Button>
                    </div>
                )}

                <nav className="space-y-1" aria-label="Company Drive Navigation">
                    {FILE_SECTIONS.map((item) => {
                        const Icon = item.icon;
                        const isActive = activeSection === item.id;
                        return (
                            <button
                                key={item.id}
                                type="button"
                                onClick={() => onSelectSection(item.id)}
                                className={`flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-xs font-medium transition ${
                                    isActive
                                        ? 'bg-primary-subtle text-primary'
                                        : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                                }`}
                            >
                                <Icon className="h-3.5 w-3.5 shrink-0" />
                                <span className="truncate">{item.label}</span>
                            </button>
                        );
                    })}
                </nav>
            </aside>
        </>
    );
}
