import { Link, usePage } from '@inertiajs/react';

const TABS = [
    {
        key: 'tasks',
        label: 'ToDoリスト',
        href: () => route('tasks.index'),
    },
    {
        key: 'learning',
        label: '学習',
        href: () => '/learning',
        external: true,
    },
    {
        key: 'story',
        label: 'Story',
        href: () => route('story.ui'),
        external: true,
    },
    {
        key: 'logs',
        label: '操作ログ',
        href: () => route('debug.logs'),
    },
    {
        key: 'database',
        label: 'DB',
        href: () => route('debug.database'),
    },
    {
        key: 'tourism',
        label: '周辺案内',
        href: () => route('debug.tourism'),
    },
    {
        key: 'contact',
        label: 'Stray Signal',
        href: () => route('debug.contact'),
    },
];

const tabClassName = (isActive) =>
    `rounded-xl px-4 py-2.5 text-center text-sm font-semibold transition ${
        isActive
            ? 'bg-indigo-600 text-white shadow-sm'
            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-slate-100'
    }`;

export default function AppSectionTabs({ activeTab }) {
    const isGuest = usePage().props.auth?.user?.role === 'guest';
    const tabs = isGuest
        ? TABS.filter((tab) => tab.key === 'tourism' || tab.key === 'contact')
        : TABS;

    return (
        <nav
            aria-label="表示切り替え"
            className="rounded-2xl border border-slate-200/80 bg-white p-1 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:shadow-slate-950/40"
        >
            <div className="grid grid-cols-2 gap-1 sm:grid-cols-3 lg:grid-cols-7" role="tablist">
                {tabs.map((tab) => {
                    const isActive = tab.key === activeTab;
                    const href = tab.href();

                    if (tab.external) {
                        return (
                            <a
                                key={tab.key}
                                href={href}
                                role="tab"
                                aria-selected={isActive}
                                className={tabClassName(isActive)}
                            >
                                {tab.label}
                            </a>
                        );
                    }

                    return (
                        <Link
                            key={tab.key}
                            href={href}
                            role="tab"
                            aria-selected={isActive}
                            className={tabClassName(isActive)}
                        >
                            {tab.label}
                        </Link>
                    );
                })}
            </div>
        </nav>
    );
}
