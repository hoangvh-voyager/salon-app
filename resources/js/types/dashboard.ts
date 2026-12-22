/**
 * Widget shapes sent by App\Support\Dashboard\Widget. Text arrives translated.
 * `scope` is 'branch' when a figure follows the branch filter, 'salon' when it
 * always covers the whole salon (or platform).
 */
type Base = { key: string; order: number };
type Scoped = { scope: 'branch' | 'salon' };

export type StatWidget = Base &
    Scoped & {
        type: 'stat';
        label: string;
        value: number;
        hint: string | null;
        delta: number | null;
        href: string | null;
        format: 'number' | 'money';
    };

export type PlaceholderWidget = Base & {
    type: 'placeholder';
    label: string;
    description: string;
};

export type TimeseriesWidget = Base &
    Scoped & {
        type: 'timeseries';
        title: string;
        description: string;
        points: { date: string; value: number }[];
        href: string | null;
    };

export type BreakdownWidget = Base &
    Scoped & {
        type: 'breakdown';
        title: string;
        description: string;
        items: { label: string; value: number; hint?: string | null }[];
        empty: string;
        href: string | null;
    };

export type TaskWidget = Base & {
    type: 'task';
    label: string;
    done: boolean;
    href: string | null;
};

export type AlertWidget = Base & {
    type: 'alert';
    label: string;
    href: string | null;
};

export type ListWidget = Base & {
    type: 'list';
    title: string;
    items: {
        id: number | string;
        title: string;
        subtitle?: string | null;
        badge?: {
            label: string;
            tone: 'success' | 'neutral' | 'destructive';
        } | null;
        at?: string | null;
    }[];
    empty: string;
    href: string | null;
};

export type ActionWidget = Base & {
    type: 'action';
    label: string;
    href: string;
    icon: string;
};

export type DashboardWidget =
    | StatWidget
    | PlaceholderWidget
    | TimeseriesWidget
    | BreakdownWidget
    | TaskWidget
    | AlertWidget
    | ListWidget
    | ActionWidget;

export type DashboardFilters = { range: number; branch: number | null };

export type DashboardScope = {
    label: string;
    branches: { id: number; name: string }[];
} | null;
