import React, { useState } from 'react';
import { UploadCloud } from 'lucide-react';
import {
    extensionReplacement,
    installAdminExtensionInput,
    useInstallAdminExtension,
    type AdminExtensionReplacement,
    type InstallExtensionKind,
} from '@/api/admin/extensions/queries';
import { Alert } from '@/components/elements/alert';
import Button from '@/components/elements/Button';
import { Dialog } from '@/components/elements/dialog';
import Label from '@/components/elements/Label';
import { NewButton } from '@/components/elements/NewButton';
import SpinnerOverlay from '@/components/elements/SpinnerOverlay';
import Checkbox from '@/components/ui/Checkbox';
import { FileInput } from '@/components/form/controls';

type InstallExtensionDialogProps = {
    open: boolean;
    onClose: () => void;
    kind?: InstallExtensionKind;
};

const packageName = (kind: InstallExtensionKind): string => (kind === 'theme' ? 'theme' : 'extension');

function ReplacementNotice({
    replacement,
    kind,
}: {
    replacement: AdminExtensionReplacement;
    kind: InstallExtensionKind;
}) {
    const noun = packageName(kind);
    const installed = replacement.installedVersion ? `v${replacement.installedVersion}` : 'a copy';

    return (
        <Alert type='warning' title={`Replace an installed ${noun}?`}>
            This package is <code className='font-mono'>{replacement.id}</code> v{replacement.version}, and {installed}{' '}
            of <code className='font-mono'>{replacement.id}</code> is already installed. Installing it replaces the
            installed files.
            {replacement.enabled &&
                ` The ${noun} is enabled and stays enabled, so the new version runs its migrations and code right away.`}
        </Alert>
    );
}

export function InstallExtensionDialog({ open, onClose, kind = 'extension' }: InstallExtensionDialogProps) {
    const [file, setFile] = useState<File | null>(null);
    const [enable, setEnable] = useState(kind === 'theme');
    const [replacement, setReplacement] = useState<AdminExtensionReplacement | null>(null);
    const installExtension = useInstallAdminExtension(kind);
    const submitting = installExtension.isPending;
    const noun = packageName(kind);
    const inputId = `${kind}_package`;
    const inputLabel = `${noun === 'theme' ? 'Theme' : 'Extension'} package`;

    const chooseFile = (files: FileList | File[] | null | undefined) => {
        setFile(files?.[0] ?? null);
        setReplacement(null);
    };

    const submit = async () => {
        if (!file) {
            return;
        }

        try {
            await installExtension.mutateAsync(installAdminExtensionInput(file, enable, replacement !== null));
            onClose();
        } catch (error) {
            // A package with an installed id waits for the admin to confirm; other errors are toasted by the mutation.
            const conflict = extensionReplacement(error);

            if (conflict) {
                setReplacement(conflict);
            }
        }
    };

    return (
        <Dialog
            open={open}
            title={`Install ${noun}`}
            preventExternalClose={submitting}
            hideCloseIcon={submitting}
            onClose={onClose}
        >
            <SpinnerOverlay visible={submitting} />
            <div className='space-y-5'>
                <div
                    className='rounded-sm border border-dashed border-border p-4'
                    onDragOver={(event) => event.preventDefault()}
                    onDrop={(event) => {
                        event.preventDefault();

                        if (!submitting) {
                            chooseFile(event.dataTransfer.files);
                        }
                    }}
                >
                    <Label htmlFor={inputId}>{inputLabel}</Label>
                    <FileInput
                        id={inputId}
                        accept='.pteroext,.zip,application/zip'
                        aria-label={inputLabel}
                        disabled={submitting}
                        onChange={(event) => chooseFile(event.currentTarget.files)}
                    />
                    <p className='mt-2 text-xs text-muted-foreground'>
                        Drop a .pteroext or .zip file here, or choose one.
                    </p>
                    {file && <p className='mt-2 break-all text-sm text-foreground'>{file.name}</p>}
                </div>
                <label className='flex items-center gap-3 text-sm text-foreground'>
                    <Checkbox checked={enable} onChange={setEnable} disabled={submitting} />
                    Enable after install
                </label>
                {replacement && <ReplacementNotice replacement={replacement} kind={kind} />}
            </div>
            <div className='flex flex-wrap justify-end mt-6'>
                <Button
                    type='button'
                    isSecondary
                    className='w-full sm:w-auto sm:mr-2'
                    disabled={submitting}
                    onClick={onClose}
                >
                    Cancel
                </Button>
                <Button
                    type='button'
                    color={replacement ? 'red' : 'primary'}
                    className='w-full mt-4 sm:w-auto sm:mt-0'
                    disabled={!file || submitting}
                    isLoading={submitting}
                    onClick={() => void submit()}
                >
                    {replacement ? `Replace ${replacement.id}` : 'Install'}
                </Button>
            </div>
        </Dialog>
    );
}

export function InstallExtensionButton({ kind = 'extension' }: { kind?: InstallExtensionKind }) {
    return (
        <Dialog.Trigger
            trigger={({ onClick }) => (
                <NewButton icon={UploadCloud} onClick={onClick}>
                    Install
                </NewButton>
            )}
        >
            {({ open, onClose }) => <InstallExtensionDialog open={open} onClose={onClose} kind={kind} />}
        </Dialog.Trigger>
    );
}
