export interface ThemeSettings {
    readonly accent: string;
    readonly radius: number;
    readonly navigation: 'sidebar' | 'top' | 'compact';
    readonly loginLayout: 'split' | 'centered' | 'banner';
    readonly compact: boolean;
    readonly logo: string | null;
    readonly loginBackground: string | null;
    readonly serverBanner: string | null;
    readonly announcementEnabled: boolean;
    readonly announcement: string;
}
