import { formatBytes } from '../format';
import type { ProviderVersion } from '../types';

interface Props {
    version: ProviderVersion | null;
    providerId: string;
    platformValue: string;
    onPlatformChange: (platform: string) => void;
    fileName: string;
    onFileNameChange: (fileName: string) => void;
    directory: '/plugins' | '/mods';
    onDirectoryChange: (directory: '/plugins' | '/mods') => void;
    needsPlatform: boolean;
    canDownload: boolean;
    canStart: boolean;
    starting: boolean;
    onStart: () => void;
}

export default function DownloadReview({
    version,
    providerId,
    platformValue,
    onPlatformChange,
    fileName,
    onFileNameChange,
    directory,
    onDirectoryChange,
    needsPlatform,
    canDownload,
    canStart,
    starting,
    onStart,
}: Props) {
    if (!version) {
        return null;
    }

    const files = version.files;
    const multipleFiles = files.length > 1;
    const singleFile = files.length === 1 ? files[0] : null;

    return (
        <section className='minecraft-tools__card minecraft-tools__download'>
            <h4>Review download · {version.name}</h4>
            <p className='minecraft-tools__muted'>
                {version.game_versions.length > 0
                    ? `Minecraft: ${version.game_versions.join(', ')}`
                    : 'Minecraft compatibility metadata unavailable'}
            </p>
            {providerId === 'hangar' && (
                <label>
                    <span>Platform</span>
                    <select value={platformValue} onChange={(event) => onPlatformChange(event.target.value)}>
                        <option value=''>Choose a platform</option>
                        <option value='paper'>Paper</option>
                        <option value='waterfall'>Waterfall</option>
                        <option value='velocity'>Velocity</option>
                    </select>
                </label>
            )}
            {multipleFiles && (
                <label>
                    <span>File</span>
                    <select value={fileName} onChange={(event) => onFileNameChange(event.target.value)}>
                        <option value=''>Choose a file</option>
                        {files.map((file) => (
                            <option key={file.id} value={file.name}>
                                {file.name} · {formatBytes(file.size)}
                            </option>
                        ))}
                    </select>
                </label>
            )}
            {singleFile && (
                <p>
                    {singleFile.name} · {formatBytes(singleFile.size)}
                </p>
            )}
            <label>
                <span>Destination</span>
                <select
                    value={directory}
                    onChange={(event) => onDirectoryChange(event.target.value as '/plugins' | '/mods')}
                >
                    <option value='/plugins'>/plugins</option>
                    <option value='/mods'>/mods</option>
                </select>
            </label>
            {needsPlatform && <p className='minecraft-tools__warning'>Choose a platform before reviewing the file.</p>}
            {!canDownload && (
                <p className='minecraft-tools__muted'>
                    You need extension download, file create, and file update permissions to queue this operation.
                </p>
            )}
            <button type='button' className='minecraft-tools__button' disabled={!canStart} onClick={onStart}>
                {starting ? 'Queueing…' : 'Queue download'}
            </button>
            <p className='minecraft-tools__muted'>
                The panel checks the destination and staged file size. It does not claim to verify the provider checksum
                after download.
            </p>
        </section>
    );
}
