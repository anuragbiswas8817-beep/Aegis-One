import { Monitor, Moon, Sun } from 'lucide-react';
import { useTheme, type ThemeSchemePreference } from '@aegisone/sdk/theme';

const options = [
    { value: 'light', label: 'Light', icon: Sun },
    { value: 'dark', label: 'Dark', icon: Moon },
    { value: 'system', label: 'System', icon: Monitor },
] satisfies { value: ThemeSchemePreference; label: string; icon: typeof Sun }[];

/** The same cookie-backed light/dark/system preference as the panel, in Arix's treatment. */
export default function SchemeSwitch() {
    const { preference, schemes, setScheme } = useTheme();

    if (schemes.length < 2) {
        return null;
    }

    return (
        <div role='group' aria-label='Colour scheme' className='arix-surface inline-flex rounded-lg p-0.5'>
            {options.map(({ value, label, icon: Glyph }) => (
                <button
                    key={value}
                    type='button'
                    aria-label={label}
                    aria-pressed={value === preference}
                    onClick={() => setScheme(value)}
                    className='rounded-lg p-1.5 text-muted-foreground transition-colors aria-pressed:bg-primary aria-pressed:text-primary-foreground hover:text-foreground'
                >
                    <Glyph className='size-4' aria-hidden />
                </button>
            ))}
        </div>
    );
}
