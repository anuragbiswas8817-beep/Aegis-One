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
        footer: (_state, below) => below('rounded-b-lg'),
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
    DropdownMenu: skin('DropdownMenu', {
        root: (_state, below) => below('arix-surface rounded-lg'),
    }),
    DropdownMenuItem: skin('DropdownMenuItem', {
        root: (_state, below) => below('rounded-lg'),
        icon: (_state, below) => below('rounded-lg'),
    }),
    NumberInput: skin('NumberInput', {
        input: (_state, below) => below('rounded-lg'),
    }),
    FileInput: skin('FileInput', {
        root: (_state, below) => below('rounded-lg file:rounded-lg'),
    }),
    Checkbox: skin('Checkbox', {
        root: (_state, below) => below('rounded-md'),
    }),
    Label: skin('Label', {
        root: (_state, below) => below('normal-case tracking-normal'),
    }),
    Table: skin('Table', {
        root: (_state, below) => below('arix-surface rounded-lg'),
        head: (_state, below) => below('bg-muted/60'),
        headerCell: (_state, below) => below('text-primary'),
        row: (_state, below) => below('transition-colors hover:bg-primary/5'),
    }),
    PageHeading: skin('PageHeading', {
        title: (_state, below) => below('tracking-tight'),
        description: (_state, below) => below('text-muted-foreground'),
    }),
    Pagination: skin('Pagination', {
        root: (_state, below) => below('mt-6'),
        page: (_state, below) => below('rounded-lg'),
    }),
    Alert: skin('Alert', {
        root: (_state, below) => below('rounded-lg border-l-0'),
    }),
    Badge: skin('Badge', {
        root: (_state, below) => below('rounded-full font-medium'),
    }),
    Empty: skin('Empty', {
        root: (_state, below) => below('arix-surface rounded-lg'),
        media: (_state, below) => below('rounded-lg bg-primary/10 text-primary'),
    }),
    ProgressBar: skin('ProgressBar', {
        root: (_state, below) => below('rounded-full'),
        indicator: (_state, below) => below('rounded-full'),
    }),
    Code: skin('Code', {
        root: (_state, below) => below('rounded-md'),
    }),
} satisfies ThemeSkins;
