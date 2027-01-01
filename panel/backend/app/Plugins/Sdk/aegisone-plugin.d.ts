/**
 * AegisOne Plugin Client SDK typings.
 * Load the script from /components/_sdk/aegisone-plugin.js
 */
export interface AegisOnePluginContext {
    serverUuid: string | null;
    vdsId: string | null;
    webspaceUuid: string | null;
    userUuid: string | null;
    userId: string | null;
    username: string | null;
    theme: string;
    route: string | null;
    widgetId: string | null;
    area: string | null;
}

export interface AegisOnePluginApi {
    version: number;
    context: () => AegisOnePluginContext;
    getTheme: () => string;
    onThemeChange: (fn: (theme: string, tokens?: Record<string, string> | null) => void) => () => void;
    toast: {
        success: (message: string) => void;
        error: (message: string) => void;
        info: (message: string) => void;
        message: (message: string) => void;
    };
    navigate: (path: string) => void;
    modal: (options?: Record<string, unknown>) => void;
    confirm: (message: string, options?: Record<string, unknown>) => Promise<boolean>;
    resize: () => void;
    ready: () => void;
}

declare global {
    interface Window {
        AegisOnePlugin?: AegisOnePluginApi;
    }
}

export {};
