import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';

export function LeadConversionDialog({
    open,
    onOpenChange,
    leadName,
    missingCount,
    canOverride,
    reason,
    onReasonChange,
    onConfirm,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    leadName: string;
    missingCount: number;
    canOverride: boolean;
    reason: string;
    onReasonChange: (reason: string) => void;
    onConfirm: () => void;
}) {
    const hasReason = reason.trim().length >= 10;

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="w-[95vw] max-w-lg">
                <DialogHeader>
                    <DialogTitle>Convert with Requirements Pending?</DialogTitle>
                    <DialogDescription>
                        {leadName} has {missingCount} required initial requirement{missingCount === 1 ? '' : 's'} still pending.
                        A CEO or COO may approve an exception so the Lead moves to Converted / Won and the Opportunity is created immediately.
                    </DialogDescription>
                </DialogHeader>

                <div className="space-y-2">
                    <label htmlFor="lead-conversion-override-reason" className="text-sm font-medium">
                        Exception description <span className="text-destructive">*</span>
                    </label>
                    <textarea
                        id="lead-conversion-override-reason"
                        value={reason}
                        onChange={(event) => onReasonChange(event.target.value)}
                        rows={4}
                        maxLength={2000}
                        placeholder="Explain why the remaining requirements will follow after conversion..."
                        className="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs outline-none placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring"
                    />
                    <p className="text-xs text-muted-foreground">Minimum 10 characters. This explanation is recorded in the audit trail and Opportunity activity history.</p>
                </div>

                {!canOverride && (
                    <p role="alert" className="rounded-md border border-destructive/40 bg-destructive/10 px-3 py-2 text-xs text-destructive">
                        Only the CEO or COO can approve this incomplete-requirements exception.
                    </p>
                )}

                <DialogFooter className="flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <Button type="button" variant="outline" onClick={() => onOpenChange(false)}>
                        No, Continue Requirements
                    </Button>
                    <Button type="button" disabled={!canOverride || !hasReason} onClick={onConfirm}>
                        Yes, Convert Anyway
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
