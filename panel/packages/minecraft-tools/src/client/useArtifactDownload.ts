import { useState } from 'react';
import { httpErrorToHuman } from '@aegisone/sdk/api';
import { startOperation, type StartOperationInput } from './api';
import type { MinecraftOperation, ProviderProject, ProviderVersion } from './types';

interface ArtifactDownloadInput {
    serverUuid: string;
    providerId: string;
    project: ProviderProject | null;
    projectIdentifier: string;
    version: ProviderVersion | null;
    fileName: string;
    platformValue: string;
    directory: '/plugins' | '/mods';
    canStart: boolean;
    onStarted: () => void;
}

export function useArtifactDownload(input: ArtifactDownloadInput) {
    const [starting, setStarting] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [notice, setNotice] = useState<string | null>(null);

    const clearError = () => setError(null);
    const clearMessages = () => {
        setError(null);
        setNotice(null);
    };

    const start = async () => {
        if (!input.canStart || starting || !input.project || !input.version) {
            return;
        }

        setStarting(true);
        setError(null);
        setNotice(null);
        const request: StartOperationInput = {
            provider: input.providerId,
            project: input.projectIdentifier,
            version: input.version.id,
            directory: input.directory,
        };

        if (input.fileName !== '') {
            request.file = input.fileName;
        }

        if (input.platformValue !== '') {
            request.platform = input.platformValue;
        }

        try {
            const operation: MinecraftOperation = await startOperation(input.serverUuid, request);

            setNotice(`${operation.file_name} was queued in ${operation.directory}.`);
            input.onStarted();
        } catch (cause) {
            setError(httpErrorToHuman(cause));
        } finally {
            setStarting(false);
        }
    };

    return { starting, error, notice, start, clearError, clearMessages };
}
