import { skin, type ThemeSkins } from '@aegisone/sdk/theme';

/**
 * Keep the engine's stateful recipes and add Arix's surface treatment. In particular,
 * loading, disabled, error and popup states continue to come from classic.
 */
export const arixSkins = {
    Button: skin('Button', {
        root: (_state, below) =>
            below(
                'rounded-lg border-0 font-medium normal-case tracking-normal shadow-sm transition-[background-color,box-shadow,transform] hover:not-disabled:-translate-y-px'
            ),
    }),
    Card: skin('Card', {
        root: (_state, below) => below('arix-surface rounded-lg border-border/70 shadow-lg'),
        header: (_state, below) => below('rounded-t-lg border-border/70 bg-muted/45'),
        title: (_state, below) => below('font-header tracking-normal'),
    }),
    ListRow: skin('ListRow', {
        root: (_state, below) => below('arix-surface rounded-lg border-border/70'),
        icon: (_state, below) => below('rounded-lg bg-primary/12 text-primary'),
    }),
    Input: skin('Input', {
        root: (_state, below) => below('rounded-lg border-input-border bg-input/80'),
    }),
    TextArea: skin('TextArea', {
        root: (_state, below) => below('rounded-lg border-input-border bg-input/80'),
    }),
    Select: skin('Select', {
        root: (_state, below) => below('rounded-lg border-input-border bg-input/80'),
        popup: (_state, below) => below('arix-surface rounded-lg'),
    }),
    Dialog: skin('Dialog', {
        backdrop: (_state, below) => below('backdrop-blur-sm'),
        root: (_state, below) => below('arix-surface rounded-lg'),
    }),
    Tooltip: skin('Tooltip', {
        root: (_state, below) => below('arix-surface rounded-lg'),
    }),
    Stat: skin('Stat', {
        root: (_state, below) => below('arix-stat rounded-lg'),
        icon: (_state, below) => below('rounded-lg'),
    }),
    ChartCard: skin('ChartCard', {
        root: (_state, below) => below('arix-surface rounded-lg border-border/70'),
    }),
} satisfies ThemeSkins;
