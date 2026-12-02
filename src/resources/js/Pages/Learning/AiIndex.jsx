import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

const STATUS_LABEL = {
    pending: '生成中',
    done: '完了',
    failed: '失敗',
};

export default function AiIndex({ items }) {
    return (
        <AuthenticatedLayout>
            <Head title="学習 AI回答" />

            <div className="pb-[max(1.5rem,env(safe-area-inset-bottom))] pt-4 sm:py-8">
                <div className="mx-auto flex max-w-xl flex-col gap-4 px-3 sm:max-w-3xl sm:px-6 lg:px-8">
                    <div className="flex items-center justify-between gap-3 px-1">
                        <div>
                            <p className="text-xs font-semibold uppercase tracking-wide text-indigo-600 dark:text-indigo-300">
                                Learning
                            </p>
                            <h1 className="text-lg font-bold text-slate-900 dark:text-slate-50">
                                AI回答一覧
                            </h1>
                        </div>
                        <Link
                            href={route('learning.index')}
                            className="inline-flex min-h-10 items-center rounded-xl border border-slate-200 px-3 text-sm font-medium text-slate-700 dark:border-slate-700 dark:text-slate-200"
                        >
                            学習へ
                        </Link>
                    </div>

                    {items.length === 0 ? (
                        <section className="rounded-2xl border border-slate-200/80 bg-white p-6 text-sm text-slate-600 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300">
                            まだ AI への質問はありません。問題の解説から「AIに聞く」で作成できます。
                        </section>
                    ) : (
                        <div className="space-y-3">
                            {items.map((item) => (
                                <Link
                                    key={item.id}
                                    href={route('learning.ai.show', item.id)}
                                    className="block rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition hover:border-indigo-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-indigo-500"
                                >
                                    <div className="flex items-start justify-between gap-3">
                                        <p className="text-sm font-semibold text-slate-900 dark:text-slate-50">
                                            {item.user_prompt}
                                        </p>
                                        <span className="shrink-0 rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                                            {STATUS_LABEL[item.status] ?? item.status}
                                            {!item.read_at && item.status === 'done' ? ' · 未読' : ''}
                                        </span>
                                    </div>
                                    <p className="mt-2 line-clamp-2 text-xs text-slate-500 dark:text-slate-400">
                                        {item.question_text}
                                    </p>
                                    {item.preview && (
                                        <p className="mt-2 line-clamp-2 text-sm text-slate-700 dark:text-slate-200">
                                            {item.preview}
                                        </p>
                                    )}
                                </Link>
                            ))}
                        </div>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
