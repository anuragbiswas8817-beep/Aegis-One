import { replaceable, useSkin } from '@/themes/skins';

const copyrightYear = new Date().getFullYear();

export interface PageFooterProps {
    className?: string;
}

/** The copyright line below each page's content. Replace it with a component that renders nothing to drop it. */
function CorePageFooter({ className }: PageFooterProps) {
    const ui = useSkin('PageFooter', {});

    return (
        <div {...ui('root', className)}>
            <p {...ui('text')}>
                <a rel='noopener nofollow noreferrer' href='https://aegisone.io' target='_blank' {...ui('link')}>
                    AegisOne&reg;
                </a>
                &nbsp;&copy; 2015 - <span suppressHydrationWarning>{copyrightYear}</span>
            </p>
        </div>
    );
}

const PageFooter = replaceable('PageFooter', CorePageFooter);

export default PageFooter;
