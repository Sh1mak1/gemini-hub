import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';

export default function AiShow({ item }) {
    const [deleting, setDeleting] = useState(false);

    const onDelete = () => {
        if (deleting) {
            return;
        }
        if (!window.confirm('この AI 回答を削除しますか？')) {
            return;
        }
        setDeleting(true);
        router.delete(route('learning.ai.destroy', item.id), {
            onFinish: () => setDeleting(false),
        });
    };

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
                                AI回答
                            </h1>
                        </div>
                        <Link
                            href={route('learning.ai.index')}
                            className="inline-flex min-h-10 items-center rounded-xl border border-slate-200 px-3 text-sm font-medium text-slate-700 dark:border-slate-700 dark:text-slate-200"
                        >
                            一覧へ
                        </Link>
                    </div>

                    <section className="space-y-4 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6">
                        <div>
                            <h2 className="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                あなたの疑問
                            </h2>
                            <p className="mt-2 whitespace-pre-wrap text-sm leading-relaxed text-slate-900 dark:text-slate-50">
                                {item.user_prompt}
                            </p>
                        </div>

                        <div>
                            <h2 className="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                元の問題
                            </h2>
                            <p className="mt-2 whitespace-pre-wrap text-sm leading-relaxed text-slate-800 dark:text-slate-100">
                                {item.question_text}
                            </p>
                            {item.code && (
                                <pre className="mt-3 overflow-x-auto rounded-xl bg-slate-950 p-3 text-[11px] leading-relaxed text-slate-100">
                                    <code>{item.code}</code>
                                </pre>
                            )}
                        </div>

                        {item.explanation && (
                            <div>
                                <h2 className="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                                    既存の解説
                                </h2>
                                <p className="mt-2 whitespace-pre-wrap text-sm leading-relaxed text-slate-700 dark:text-slate-200">
                                    {item.explanation}
                                </p>
                            </div>
                        )}

                        <div className="rounded-2xl border border-indigo-200 bg-indigo-50 px-4 py-3 dark:border-indigo-800 dark:bg-indigo-950/40">
                            <h2 className="text-xs font-semibold uppercase tracking-wide text-indigo-700 dark:text-indigo-300">
                                AI回答
                            </h2>
                            {item.status === 'failed' ? (
                                <p className="mt-2 text-sm text-rose-700 dark:text-rose-300">
                                    生成に失敗しました。{item.error_message}
                                </p>
                            ) : (
                                <p className="mt-2 whitespace-pre-wrap text-sm leading-relaxed text-slate-900 dark:text-slate-50">
                                    {item.ai_answer || '生成中または未取得です。'}
                                </p>
                            )}
                        </div>

                        <button
                            type="button"
                            onClick={onDelete}
                            disabled={deleting}
                            className="inline-flex min-h-12 w-full items-center justify-center rounded-2xl border border-rose-300 bg-white px-4 py-3 text-sm font-semibold text-rose-700 transition hover:bg-rose-50 disabled:opacity-50 dark:border-rose-700 dark:bg-slate-950 dark:text-rose-300"
                        >
                            {deleting ? '削除中…' : '納得したので削除'}
                        </button>
                    </section>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
