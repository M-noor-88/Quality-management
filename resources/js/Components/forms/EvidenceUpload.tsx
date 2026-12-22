import axios from 'axios';
import { FileText, Paperclip, Upload, X } from 'lucide-react';
import { useId, useRef, useState, type DragEvent } from 'react';

import { Button } from '@/Components/ui/button';
import { formatBytes } from '@/lib/bytes';
import { cn } from '@/lib/utils';
import type { EvidenceNode } from '@/types';

interface EvidenceUploadProps {
    value: number | null;
    onChange: (id: number | null) => void;
    initial?: EvidenceNode | null;
    disabled?: boolean;
    error?: string;
}

const ACCEPT = '.pdf,.png,.jpg,.jpeg,.gif,.webp,.doc,.docx,.xls,.xlsx,.csv,.txt';

/**
 * Drag-or-click evidence control. Uploads the file straight away (XHR → /evidence), keeps the
 * returned evidence id in the form, and shows a thumbnail (image) or file chip with a signed
 * "view" link. The file is private — it is only ever reachable through that temporary URL.
 */
export function EvidenceUpload({
    value,
    onChange,
    initial = null,
    disabled = false,
    error,
}: EvidenceUploadProps) {
    const inputId = useId();
    const inputRef = useRef<HTMLInputElement>(null);
    const [meta, setMeta] = useState<EvidenceNode | null>(initial);
    const [uploading, setUploading] = useState(false);
    const [dragging, setDragging] = useState(false);
    const [uploadError, setUploadError] = useState<string | null>(null);

    // Keep the preview in step if the form value is reset/cleared from outside.
    const [syncedValue, setSyncedValue] = useState(value);
    if (syncedValue !== value) {
        setSyncedValue(value);
        if (value === null) setMeta(null);
    }

    async function upload(file: File) {
        setUploading(true);
        setUploadError(null);
        try {
            const form = new FormData();
            form.append('file', file);
            const { data } = await axios.post<EvidenceNode>('/evidence', form);
            setMeta(data);
            onChange(data.id);
        } catch {
            setUploadError('Upload failed. Check the file type and size, then try again.');
        } finally {
            setUploading(false);
        }
    }

    function onDrop(event: DragEvent<HTMLDivElement>) {
        event.preventDefault();
        setDragging(false);
        if (disabled || uploading) return;
        const file = event.dataTransfer.files?.[0];
        if (file) void upload(file);
    }

    function remove() {
        setMeta(null);
        onChange(null);
        if (inputRef.current) inputRef.current.value = '';
    }

    const message = uploadError ?? error;

    if (meta) {
        return (
            <div className="space-y-1.5">
                <div className="flex items-center gap-3 rounded-md border border-input bg-card px-3 py-2">
                    {meta.isImage ? (
                        <img
                            src={meta.downloadUrl}
                            alt={meta.originalName}
                            className="size-10 shrink-0 rounded object-cover"
                        />
                    ) : (
                        <span className="flex size-10 shrink-0 items-center justify-center rounded bg-muted text-muted-foreground">
                            <FileText className="size-5" aria-hidden />
                        </span>
                    )}
                    <div className="min-w-0 flex-1">
                        <a
                            href={meta.downloadUrl}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="block truncate text-sm font-medium text-foreground hover:underline"
                        >
                            {meta.originalName}
                        </a>
                        <p className="text-xs text-muted-foreground">
                            {formatBytes(meta.sizeBytes)}
                        </p>
                    </div>
                    {!disabled && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            aria-label="Remove file"
                            onClick={remove}
                        >
                            <X className="size-4" />
                        </Button>
                    )}
                </div>
                {message && <p className="text-xs text-destructive">{message}</p>}
            </div>
        );
    }

    return (
        <div className="space-y-1.5">
            <div
                onDragOver={(e) => {
                    e.preventDefault();
                    if (!disabled) setDragging(true);
                }}
                onDragLeave={() => setDragging(false)}
                onDrop={onDrop}
                className={cn(
                    'flex flex-col items-center gap-1.5 rounded-md border border-dashed px-3 py-4 text-center text-sm transition-colors',
                    dragging ? 'border-primary bg-accent' : 'border-input bg-muted/40',
                    disabled && 'cursor-not-allowed opacity-60',
                )}
            >
                <Paperclip className="size-5 text-muted-foreground" aria-hidden />
                <label
                    htmlFor={inputId}
                    className={cn('cursor-pointer', disabled && 'cursor-not-allowed')}
                >
                    <span className="font-medium text-foreground">
                        {uploading ? 'Uploading…' : 'Drop a file or browse'}
                    </span>
                    <input
                        ref={inputRef}
                        id={inputId}
                        type="file"
                        accept={ACCEPT}
                        disabled={disabled || uploading}
                        className="sr-only"
                        onChange={(e) => {
                            const file = e.target.files?.[0];
                            if (file) void upload(file);
                        }}
                    />
                </label>
                <p className="text-xs text-muted-foreground">
                    PDF, image, or Office document · up to 10 MB
                </p>
            </div>
            {message && <p className="text-xs text-destructive">{message}</p>}
            {disabled && (
                <p className="flex items-center gap-1 text-xs text-muted-foreground">
                    <Upload className="size-3" aria-hidden /> You don’t have permission to upload
                    evidence.
                </p>
            )}
        </div>
    );
}
