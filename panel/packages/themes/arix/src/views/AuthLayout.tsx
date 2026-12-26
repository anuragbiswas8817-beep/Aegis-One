import { cn } from '@aegisone/sdk';
import { useThemeSettings, type ViewProps } from '@aegisone/sdk/theme';
import type { ThemeSettings } from '../theme-types';
import SchemeSwitch from '../SchemeSwitch';

/**
 * Keep classic's auth layout below this layer so its brand context and every auth page keep
 * working. The Arix layer supplies the artwork, branding and layout around that known-good form.
 */
export default function AuthLayout({ model, className, Default }: ViewProps<'layout.auth'>) {
    const { logo, loginBackground, loginLayout = 'split' } = useThemeSettings<ThemeSettings>();
    const background = loginBackground ?? '/assets/extensions/arix/background-login.png';
    const mark = logo ?? '/assets/extensions/arix/Arix.png';

    return (
        <div className={cn('arix-auth', `arix-login-${loginLayout}`, className)}>
            <img src={background} alt='' aria-hidden className='arix-auth-background' />
            <div className='arix-auth-shade' aria-hidden />
            {loginLayout === 'split' ? (
                <section className='arix-auth-artwork' aria-label={model.brand.name}>
                    <img src={mark} alt='' className='arix-auth-mark' />
                    <div>
                        <p className='arix-auth-kicker'>Arix Panel</p>
                        <h1>{model.brand.name}</h1>
                        <p>Your servers, beautifully organised.</p>
                    </div>
                </section>
            ) : null}
            <div className='arix-auth-form'>
                <div className='arix-auth-tools'>
                    <SchemeSwitch />
                </div>
                <Default className='arix-classic-auth' />
            </div>
            {loginLayout === 'banner' ? (
                <div className='arix-auth-banner-brand'>
                    <img src={mark} alt='' />
                    <span>{model.brand.name}</span>
                </div>
            ) : null}
        </div>
    );
}
