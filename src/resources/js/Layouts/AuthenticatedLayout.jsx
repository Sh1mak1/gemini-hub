import ApplicationLogo from '@/Components/ApplicationLogo';
import Dropdown from '@/Components/Dropdown';
import NavLink from '@/Components/NavLink';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink';
import ThemeToggle from '@/Components/ThemeToggle';
import {
    flushAttemptSyncQueue,
    registerLearningServiceWorker,
    warmLearningOfflineCache,
} from '@/learning/offline';
import { Link, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';

export default function AuthenticatedLayout({ header, children }) {
    const user = usePage().props.auth.user;
    const isGuest = user?.role === 'guest';
    const primaryLinks = isGuest
        ? [
            { href: route('debug.tourism'), label: '周辺案内', active: route().current('debug.tourism') },
            { href: route('debug.contact'), label: 'Stray Signal', active: route().current('debug.contact') },
        ]
        : [
            { href: route('tasks.index'), label: 'タスク', active: route().current('tasks.*') },
            // Full page load avoids stale SW/Inertia traps around /learning.
            { href: '/learning', label: '学習', active: route().current('learning.*'), external: true },
            { href: route('story.ui'), label: 'Story', active: false, external: true },
            { href: route('debug.logs'), label: 'ログ', active: route().current('debug.logs') },
            { href: route('debug.database'), label: 'DB', active: route().current('debug.database') },
        ];

    const [showingNavigationDropdown, setShowingNavigationDropdown] =
        useState(false);

    useEffect(() => {
        if (isGuest) {
            return undefined;
        }

        let cancelled = false;

        (async () => {
            await registerLearningServiceWorker();
            if (cancelled) {
                return;
            }
            await warmLearningOfflineCache();
            if (!cancelled) {
                await flushAttemptSyncQueue();
            }
        })();

        const onOnline = () => {
            flushAttemptSyncQueue();
        };
        window.addEventListener('online', onOnline);

        return () => {
            cancelled = true;
            window.removeEventListener('online', onOnline);
        };
    }, [isGuest]);

    return (
        <div className="min-h-screen bg-slate-100 text-slate-900 transition-colors dark:bg-slate-950 dark:text-slate-100">
            <nav className="border-b border-slate-200 bg-white transition-colors dark:border-slate-800 dark:bg-slate-900">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="flex h-16 justify-between">
                        <div className="flex">
                            <div className="flex shrink-0 items-center">
                                <Link href="/">
                                    <ApplicationLogo className="block h-9 w-auto fill-current text-slate-800 dark:text-slate-100" />
                                </Link>
                            </div>

                            <div className="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                                {primaryLinks.map((link) =>
                                    link.external ? (
                                        <a
                                            key={link.href}
                                            href={link.href}
                                            className="inline-flex items-center border-b-2 border-transparent px-1 pt-1 text-sm font-medium leading-5 text-slate-500 transition duration-150 ease-in-out hover:border-slate-300 hover:text-slate-700 focus:border-slate-300 focus:text-slate-700 focus:outline-none dark:text-slate-400 dark:hover:border-slate-600 dark:hover:text-slate-100 dark:focus:border-slate-600 dark:focus:text-slate-100"
                                        >
                                            {link.label}
                                        </a>
                                    ) : (
                                        <NavLink
                                            key={link.href}
                                            href={link.href}
                                            active={link.active}
                                        >
                                            {link.label}
                                        </NavLink>
                                    ),
                                )}
                            </div>
                        </div>

                        <div className="hidden sm:ms-6 sm:flex sm:items-center sm:gap-3">
                            <ThemeToggle />

                            <div className="relative ms-3">
                                <Dropdown>
                                    <Dropdown.Trigger>
                                        <span className="inline-flex rounded-md">
                                            <button
                                                type="button"
                                                className="inline-flex items-center rounded-md border border-transparent bg-white px-3 py-2 text-sm font-medium leading-4 text-slate-500 transition duration-150 ease-in-out hover:text-slate-700 focus:outline-none dark:bg-slate-900 dark:text-slate-300 dark:hover:text-white"
                                            >
                                                {user.name}

                                                <svg
                                                    className="-me-0.5 ms-2 h-4 w-4"
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    viewBox="0 0 20 20"
                                                    fill="currentColor"
                                                >
                                                    <path
                                                        fillRule="evenodd"
                                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                        clipRule="evenodd"
                                                    />
                                                </svg>
                                            </button>
                                        </span>
                                    </Dropdown.Trigger>

                                    <Dropdown.Content>
                                        {!isGuest && (
                                            <Dropdown.Link
                                                href={route('profile.edit')}
                                            >
                                                Profile
                                            </Dropdown.Link>
                                        )}
                                        <Dropdown.Link
                                            href={route('logout')}
                                            method="post"
                                            as="button"
                                        >
                                            Log Out
                                        </Dropdown.Link>
                                    </Dropdown.Content>
                                </Dropdown>
                            </div>
                        </div>

                        <div className="-me-2 flex items-center sm:hidden">
                            <ThemeToggle className="me-2 px-2.5" />

                            <button
                                onClick={() =>
                                    setShowingNavigationDropdown(
                                        (previousState) => !previousState,
                                    )
                                }
                                className="inline-flex items-center justify-center rounded-md p-2 text-slate-400 transition duration-150 ease-in-out hover:bg-slate-100 hover:text-slate-500 focus:bg-slate-100 focus:text-slate-500 focus:outline-none dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-slate-100 dark:focus:bg-slate-800 dark:focus:text-slate-100"
                            >
                                <svg
                                    className="h-6 w-6"
                                    stroke="currentColor"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        className={
                                            !showingNavigationDropdown
                                                ? 'inline-flex'
                                                : 'hidden'
                                        }
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        strokeWidth="2"
                                        d="M4 6h16M4 12h16M4 18h16"
                                    />
                                    <path
                                        className={
                                            showingNavigationDropdown
                                                ? 'inline-flex'
                                                : 'hidden'
                                        }
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                        strokeWidth="2"
                                        d="M6 18L18 6M6 6l12 12"
                                    />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div
                    className={
                        (showingNavigationDropdown ? 'block' : 'hidden') +
                        ' sm:hidden'
                    }
                >
                    <div className="space-y-1 pb-3 pt-2">
                        {primaryLinks.map((link) =>
                            link.external ? (
                                <a
                                    key={link.href}
                                    href={link.href}
                                    className="flex w-full items-start border-l-4 border-transparent py-2 pe-4 ps-3 text-base font-medium text-slate-600 transition duration-150 ease-in-out hover:border-slate-300 hover:bg-slate-50 hover:text-slate-800 focus:border-slate-300 focus:bg-slate-50 focus:text-slate-800 focus:outline-none dark:text-slate-300 dark:hover:border-slate-700 dark:hover:bg-slate-800 dark:hover:text-white dark:focus:border-slate-700 dark:focus:bg-slate-800 dark:focus:text-white"
                                >
                                    {link.label}
                                </a>
                            ) : (
                                <ResponsiveNavLink
                                    key={link.href}
                                    href={link.href}
                                    active={link.active}
                                >
                                    {link.label}
                                </ResponsiveNavLink>
                            ),
                        )}
                    </div>

                    <div className="border-t border-slate-200 pb-1 pt-4 dark:border-slate-800">
                        <div className="px-4">
                            <div className="text-base font-medium text-slate-800 dark:text-slate-100">
                                {user.name}
                            </div>
                            <div className="text-sm font-medium text-slate-500 dark:text-slate-400">
                                {user.email}
                            </div>
                        </div>

                        <div className="mt-3 space-y-1">
                            {!isGuest && (
                                <ResponsiveNavLink href={route('profile.edit')}>
                                    Profile
                                </ResponsiveNavLink>
                            )}
                            <ResponsiveNavLink
                                method="post"
                                href={route('logout')}
                                as="button"
                            >
                                Log Out
                            </ResponsiveNavLink>
                        </div>
                    </div>
                </div>
            </nav>

            {header && (
                <header className="bg-white shadow transition-colors dark:bg-slate-900 dark:shadow-slate-950/40">
                    <div className="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                        {header}
                    </div>
                </header>
            )}

            <main>{children}</main>
        </div>
    );
}
